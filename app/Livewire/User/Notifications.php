<?php

namespace App\Livewire\User;

use App\Models\Announcement;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class Notifications extends Component
{
    protected $layout = 'components.user-dashboard-layout';

    public array $notifications = [];
    public int $notificationCount = 0;

    public function mount()
    {
        $this->loadNotifications();
    }

    public function markAllAsRead(): void
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }

        // 1. Mark all active notification-announcements as read in user cache + session
        $activeAnnouncementIds = Announcement::where('is_active', true)
            ->where('is_notification', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $existingRead = $this->getReadAnnouncementIds($user->id);
        $mergedRead = array_values(array_unique(array_merge($existingRead, $activeAnnouncementIds)));

        Cache::put($this->cacheKey($user->id), $mergedRead, now()->addDays(90));
        session(['read_announcement_ids' => $mergedRead]);

        // 2. Mark all Laravel database notifications as read
        try {
            $user->unreadNotifications->markAsRead();
        } catch (\Throwable $e) {
            // Gracefully ignore if notifications table is unavailable
        }

        $this->loadNotifications();
        $this->dispatch('notify', message: 'All notifications marked as read.', type: 'success');
    }

    public function render()
    {
        return view('livewire.user.notifications');
    }

    private function cacheKey(int $userId): string
    {
        return 'user_read_announcements_' . $userId;
    }

    private function getReadAnnouncementIds(int $userId): array
    {
        $cached = Cache::get($this->cacheKey($userId), []);
        $sessionIds = session('read_announcement_ids', []);

        return array_values(array_unique(array_map(
            'intval',
            array_merge(is_array($cached) ? $cached : [], is_array($sessionIds) ? $sessionIds : [])
        )));
    }

    private function loadNotifications(): void
    {
        $user = Auth::user();
        if (!$user) {
            $this->notifications = [];
            $this->notificationCount = 0;
            return;
        }

        $readAnnouncementIds = $this->getReadAnnouncementIds($user->id);
        $items = [];

        // 1. Global notification announcements
        $announcements = Announcement::where('is_active', true)
            ->where('is_notification', true)
            ->where(function ($query) {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', Carbon::now());
            })
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>=', Carbon::now());
            })
            ->latest()
            ->take(15)
            ->get();

        foreach ($announcements as $ann) {
            $ts = $ann->published_at ?? $ann->created_at;
            $items[] = [
                'id' => 'ann_' . $ann->id,
                'title' => (string) $ann->title,
                'content' => (string) $ann->content,
                'url' => null,
                'time' => $ts ? Carbon::parse($ts)->diffForHumans() : 'Just now',
                'timestamp' => $ts ? Carbon::parse($ts)->timestamp : time(),
                'is_unread' => !in_array((int) $ann->id, $readAnnouncementIds, true),
                'icon' => 'campaign',
            ];
        }

        // 2. Laravel database notifications
        try {
            $dbNotifications = $user->notifications()->latest()->take(15)->get();
            foreach ($dbNotifications as $n) {
                $data = is_array($n->data) ? $n->data : [];
                $items[] = [
                    'id' => 'db_' . $n->id,
                    'title' => (string) ($data['title'] ?? $data['subject'] ?? 'Account Notification'),
                    'content' => (string) ($data['message'] ?? $data['body'] ?? $data['content'] ?? ''),
                    'url' => $data['url'] ?? $data['action_url'] ?? null,
                    'time' => $n->created_at ? $n->created_at->diffForHumans() : 'Just now',
                    'timestamp' => $n->created_at ? $n->created_at->timestamp : time(),
                    'is_unread' => $n->read_at === null,
                    'icon' => (string) ($data['icon'] ?? 'notifications'),
                ];
            }
        } catch (\Throwable $e) {
            // Gracefully skip if notifications table does not exist
        }

        usort($items, fn (array $a, array $b) => $b['timestamp'] <=> $a['timestamp']);

        $this->notifications = array_slice($items, 0, 20);
        $this->notificationCount = count(array_filter($this->notifications, fn (array $i) => $i['is_unread']));
    }
}
