<?php

namespace App\Livewire\User;

use App\Jobs\CheckDeadLinksJob;
use App\Models\Link;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class DeadLinkChecker extends Component
{
    protected $layout = 'components.user-dashboard-layout';

    public $links = [];
    public $results = [];
    public $isScanning = false;
    public $progress = 0;

    public string $cacheKey = '';

    public function mount(): void
    {
        $this->links = Link::where('user_id', Auth::id())
            ->latest()
            ->take(20)
            ->get();
    }

    public function startScan(): void
    {
        $this->dispatchJob(collect($this->links)->pluck('id')->all());
    }

    public function scanAllLinks(): void
    {
        $this->links = Link::where('user_id', Auth::id())
            ->latest()
            ->take(100)
            ->get();

        $this->dispatchJob($this->links->pluck('id')->all());
    }

    public function pollJobResult(): void
    {
        if (!$this->isScanning || !$this->cacheKey) {
            return;
        }

        $cached = Cache::get($this->cacheKey);

        if (!$cached) {
            return;
        }

        if (($cached['status'] ?? '') === 'done') {
            $this->results = $cached['results'] ?? [];
            $this->progress = 100;
            $this->dispatch('notify', message: 'Dead link scan completed!', type: 'success');
        } elseif (($cached['status'] ?? '') === 'failed') {
            $errMsg = 'Scan failed: ' . ($cached['error'] ?? 'Unknown error');
            session()->flash('error', $errMsg);
            $this->dispatch('notify', message: $errMsg, type: 'error');
        } else {
            return;
        }

        $this->isScanning = false;
        Cache::forget($this->cacheKey);
        $this->cacheKey = '';
    }

    public function deleteLink(int $linkId): void
    {
        $link = Auth::user()->links()->find($linkId);
        if (!$link) {
            return;
        }

        $link->delete();
        $this->links = collect($this->links)->reject(fn ($l) => (int) $l->id === $linkId)->values();
        unset($this->results[$linkId]);

        $this->dispatch('notify', message: 'Dead link permanently deleted.', type: 'success');
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $headers = [
            'Content-type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename=links-report.csv',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $links   = $this->links;
        $results = $this->results;

        $callback = static function () use ($links, $results) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Short Link', 'Original URL', 'Created At', 'Status']);

            foreach ($links as $link) {
                $statusData = $results[$link->id] ?? null;
                $statusText = 'Not Scanned';

                if ($statusData) {
                    $statusText = match ($statusData['status']) {
                        'alive' => 'Alive',
                        'dead'  => 'Dead',
                        default => 'Warning',
                    };
                    $statusText .= " ({$statusData['code']})";
                }

                fputcsv($file, [
                    $link->shortLink(),
                    $link->original_url,
                    $link->created_at->format('Y-m-d H:i:s'),
                    $statusText,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function dispatchJob(array $linkIds): void
    {
        if (empty($linkIds)) {
            return;
        }

        $this->cacheKey = 'dead_link_scan_' . Auth::id() . '_' . uniqid();
        $this->isScanning = true;
        $this->results = [];
        $this->progress = 0;

        Cache::put($this->cacheKey, ['status' => 'pending'], now()->addMinutes(10));

        CheckDeadLinksJob::dispatch(Auth::id(), $linkIds, $this->cacheKey);
    }

    public function render()
    {
        return view('livewire.user.dead-link-checker');
    }
}
