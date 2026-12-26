<?php

namespace App\Livewire\User;

use App\Models\CampaignTemplate;
use App\Models\Domain;
use App\Models\Link;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class Links extends Component
{
    use WithPagination;

    protected $layout = 'components.user-dashboard-layout';

    // Filters & Sorting
    public $search = '';
    public $filterDate = '';
    public $sortStr = 'newest';

    // Bulk Actions
    public $selectedLinks = [];
    public $selectAll = false;

    // Creating
    public $original_url = '';
    public $createAlias = '';
    public $createPassword = '';
    public $createExpiresAt = '';
    public $createDomainId = '';
    public $createCampaignTemplateId = '';

    // Editing
    public $editingLink = null;
    public $newOriginalUrl = '';
    public $newShortLink = '';
    public $newTitle = '';
    public $newExpiresAt = null;
    public bool $hasPasswordProtection = false;
    public string $newPassword = '';
    public $newDomainId = '';
    public $newCampaignTemplateId = '';

    // Stats
    public $showingStats = null;
    public $statsData = [];
    public $performanceData = [];

    // Reset pagination when filters change
    public function updatedSearch() { $this->resetPage(); }
    public function updatedFilterDate() { $this->resetPage(); }
    public function updatedSortStr() { $this->resetPage(); }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedLinks = $this->getLinksQuery()
                ->forPage($this->getPage(), 10)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->toArray();
        } else {
            $this->selectedLinks = [];
        }
    }

    public function updatedSelectedLinks()
    {
        $this->selectAll = false;
    }

    public function render()
    {
        $links = $this->getLinksQuery()->paginate(10);
        $this->loadPerformanceData($links->items());

        $domains = collect();
        $campaignTemplates = collect();

        try {
            $domains = Domain::where('is_active', true)->get();
        } catch (\Throwable $e) {}

        try {
            $campaignTemplates = CampaignTemplate::where('is_active', true)->get();
        } catch (\Throwable $e) {}

        return view('livewire.user.links', [
            'links' => $links,
            'domains' => $domains,
            'campaignTemplates' => $campaignTemplates,
        ]);
    }

    protected function getLinksQuery()
    {
        $query = Auth::user()->links()->where('is_hidden', false);

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('original_url', 'like', '%' . $this->search . '%')
                    ->orWhere('code', 'like', '%' . $this->search . '%')
                    ->orWhere('title', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->filterDate) {
            $query->whereDate('created_at', $this->filterDate);
        }

        switch ($this->sortStr) {
            case 'oldest':
                $query->oldest();
                break;
            case 'clicks_high':
                $query->orderByDesc('clicks');
                break;
            case 'clicks_low':
                $query->orderBy('clicks');
                break;
            case 'newest':
            default:
                $query->latest();
                break;
        }

        return $query;
    }

    public function shortenLink()
    {
        $this->original_url = trim((string) $this->original_url);
        if ($this->original_url !== '' && !preg_match('#^https?://#i', $this->original_url)) {
            $this->original_url = 'https://' . $this->original_url;
        }

        $minAlias = max(3, (int) setting('alias_min_length', 4));
        $maxAlias = max($minAlias, (int) setting('alias_max_length', 20));
        $aliasInput = trim((string) $this->createAlias);
        $this->createAlias = $aliasInput;

        $this->validate([
            'original_url' => ['required', 'url', 'max:2048'],
            'createAlias' => $aliasInput !== ''
                ? ['string', 'alpha_dash', "min:{$minAlias}", "max:{$maxAlias}", Rule::unique('links', 'code')]
                : ['nullable'],
            'createPassword' => ['nullable', 'string', 'min:3', 'max:64'],
            'createExpiresAt' => ['nullable', 'date', 'after:now'],
            'createDomainId' => ['nullable', Rule::exists('domains', 'id')->where('is_active', true)],
            'createCampaignTemplateId' => ['nullable', Rule::exists('campaign_templates', 'id')->where('is_active', true)],
        ]);

        if ($aliasInput !== '' && Link::isReservedCode($aliasInput)) {
            $this->addError('createAlias', 'This custom alias is reserved and cannot be used.');
            return;
        }

        $validator = app(\App\Services\LinkValidationService::class);
        $errors = $validator->validate($this->original_url);

        if (!empty($errors)) {
            $this->addError('original_url', $errors[0]);
            return;
        }

        if (setting('url_safety_enabled', false)) {
            $safetyErrors = $validator->checkUrlSafety($this->original_url);
            if (!empty($safetyErrors)) {
                $this->addError('original_url', $safetyErrors[0]);
                return;
            }
        }

        if ($aliasInput !== '') {
            $code = $aliasInput;
        } else {
            $codeLength = max(4, min(12, (int) setting('link_code_length', 6)));
            $attempts = 0;
            do {
                $code = Str::random($codeLength);
                $attempts++;
            } while (Link::where('code', $code)->exists() && $attempts < 15);
        }

        $link = new Link();
        $link->forceFill([
            'user_id'              => Auth::id(),
            'original_url'         => $this->original_url,
            'code'                 => $code,
            'password'             => $this->createPassword !== '' ? Hash::make($this->createPassword) : null,
            'expires_at'           => $this->createExpiresAt ?: null,
            'domain_id'            => $this->createDomainId ?: null,
            'campaign_template_id' => $this->createCampaignTemplateId ?: null,
        ]);
        $link->save();

        $this->reset([
            'original_url',
            'createAlias',
            'createPassword',
            'createExpiresAt',
            'createDomainId',
            'createCampaignTemplateId',
        ]);
        $this->resetPage();

        $this->dispatch('notify', message: 'Link successfully shortened.', type: 'success');
    }

    public function deleteLink($linkId)
    {
        $link = Auth::user()->links()->find($linkId);

        if ($link) {
            $link->delete();
            $this->dispatch('notify', message: 'Link successfully deleted.', type: 'success');
        }
    }

    public function hideLink($linkId)
    {
        $link = Auth::user()->links()->find($linkId);

        if ($link) {
            $link->is_hidden = true;
            $link->save();
            $this->dispatch('notify', message: 'Link hidden from active list.', type: 'info');
        }
    }

    public function hideSelected()
    {
        if (empty($this->selectedLinks)) {
            return;
        }

        Auth::user()->links()->whereIn('id', $this->selectedLinks)->update(['is_hidden' => true]);

        $this->selectedLinks = [];
        $this->selectAll = false;

        $this->dispatch('notify', message: 'Selected links hidden successfully.', type: 'info');
    }

    public function deleteSelected()
    {
        if (empty($this->selectedLinks)) {
            return;
        }

        Auth::user()->links()->whereIn('id', $this->selectedLinks)->delete();

        $this->selectedLinks = [];
        $this->selectAll = false;

        $this->dispatch('notify', message: 'Selected links deleted successfully.', type: 'success');
    }

    public function editLink($linkId)
    {
        $this->resetErrorBag();
        $this->editingLink = Auth::user()->links()->find($linkId);
        if ($this->editingLink) {
            $this->newOriginalUrl = $this->editingLink->original_url;
            $this->newShortLink = $this->editingLink->code;
            $this->newTitle = $this->editingLink->title;
            $this->newExpiresAt = $this->editingLink->expires_at ? $this->editingLink->expires_at->format('Y-m-d\TH:i') : null;
            $this->hasPasswordProtection = !empty($this->editingLink->password);
            $this->newPassword = '';
            $this->newDomainId = $this->editingLink->domain_id ?? '';
            $this->newCampaignTemplateId = $this->editingLink->campaign_template_id ?? '';
        }
    }

    public function updateLink()
    {
        if (!$this->editingLink || $this->editingLink->user_id !== Auth::id()) {
            abort(403);
        }

        $this->newOriginalUrl = trim((string) $this->newOriginalUrl);
        if ($this->newOriginalUrl !== '' && !preg_match('#^https?://#i', $this->newOriginalUrl)) {
            $this->newOriginalUrl = 'https://' . $this->newOriginalUrl;
        }

        $minAlias = max(3, (int) setting('alias_min_length', 4));
        $maxAlias = max($minAlias, (int) setting('alias_max_length', 20));
        $this->newShortLink = trim((string) $this->newShortLink);

        $this->validate([
            'newOriginalUrl' => ['required', 'url', 'max:2048'],
            'newShortLink' => [
                'required',
                'string',
                'alpha_dash',
                "min:{$minAlias}",
                "max:{$maxAlias}",
                Rule::unique('links', 'code')->ignore($this->editingLink->id),
            ],
            'newTitle' => ['nullable', 'string', 'max:255'],
            'newExpiresAt' => ['nullable', 'date', 'after:now'],
            'newPassword' => ['nullable', 'string', 'min:3', 'max:64'],
            'newDomainId' => ['nullable', Rule::exists('domains', 'id')->where('is_active', true)],
            'newCampaignTemplateId' => ['nullable', Rule::exists('campaign_templates', 'id')->where('is_active', true)],
        ]);

        if ($this->newShortLink !== $this->editingLink->code && Link::isReservedCode($this->newShortLink)) {
            $this->addError('newShortLink', 'This custom alias is reserved and cannot be used.');
            return;
        }

        if ($this->newShortLink === $this->editingLink->code && Link::isReservedCode($this->newShortLink)) {
            $this->addError('newShortLink', 'This custom alias is reserved and cannot be used.');
            return;
        }

        if ($this->hasPasswordProtection && empty($this->editingLink->password) && trim($this->newPassword) === '') {
            $this->addError('newPassword', 'Please enter a password or uncheck password protection.');
            return;
        }

        $validator = app(\App\Services\LinkValidationService::class);
        $urlErrors = $validator->validate($this->newOriginalUrl);
        if (!empty($urlErrors)) {
            $this->addError('newOriginalUrl', $urlErrors[0]);
            return;
        }

        if (setting('url_safety_enabled', false)) {
            $safetyErrors = $validator->checkUrlSafety($this->newOriginalUrl);
            if (!empty($safetyErrors)) {
                $this->addError('newOriginalUrl', $safetyErrors[0]);
                return;
            }
        }

        $passwordToSave = $this->editingLink->password;
        if (!$this->hasPasswordProtection) {
            $passwordToSave = null;
        } elseif (trim($this->newPassword) !== '') {
            $passwordToSave = Hash::make($this->newPassword);
        }

        $this->editingLink->forceFill([
            'original_url'         => $this->newOriginalUrl,
            'code'                 => $this->newShortLink,
            'title'                => $this->newTitle ?: null,
            'expires_at'           => $this->newExpiresAt ?: null,
            'password'             => $passwordToSave,
            'domain_id'            => $this->newDomainId ?: null,
            'campaign_template_id' => $this->newCampaignTemplateId ?: null,
        ]);
        $this->editingLink->save();

        $this->cancelEdit();
        $this->dispatch('notify', message: 'Link settings updated successfully.', type: 'success');
    }

    public function cancelEdit()
    {
        $this->editingLink = null;
        $this->newOriginalUrl = '';
        $this->newShortLink = '';
        $this->newTitle = '';
        $this->newExpiresAt = null;
        $this->hasPasswordProtection = false;
        $this->newPassword = '';
        $this->newDomainId = '';
        $this->newCampaignTemplateId = '';
    }

    public function toggleStats($linkId)
    {
        if ($this->showingStats === $linkId) {
            $this->showingStats = null;
            $this->statsData = [];
        } else {
            $this->showingStats = $linkId;
            $this->statsData = [];
            $this->loadStats($linkId);
        }
    }

    public function loadStats($linkId)
    {
        $link = Auth::user()->links()->find($linkId);

        if ($link) {
            $this->statsData = $link->clicks()
                ->selectRaw('DATE(created_at) as click_date, count(*) as total_clicks')
                ->where('created_at', '>=', now()->subDays(7))
                ->groupBy('click_date')
                ->orderBy('click_date')
                ->get();
        }
    }

    protected function loadPerformanceData($currentLinks)
    {
        $currentLinksCollection = collect($currentLinks);
        if ($currentLinksCollection->isEmpty()) {
            $this->performanceData = [];
            return;
        }

        $linkIds = $currentLinksCollection->pluck('id');
        $startDate = Carbon::now()->subDays(6)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        $clicks = DB::table('link_clicks')
            ->whereIn('link_id', $linkIds)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                'link_id',
                DB::raw('DATE(created_at) as date'),
                DB::raw('count(*) as clicks')
            )
            ->groupBy('link_id', 'date')
            ->get()
            ->groupBy('link_id');

        $this->performanceData = [];
        foreach ($currentLinks as $link) {
            $linkClicks = $clicks->get($link->id, collect())->keyBy('date');
            $dailyClicks = [];
            for ($i = 0; $i < 7; $i++) {
                $date = Carbon::now()->subDays($i)->format('Y-m-d');
                $dailyClicks[$date] = $linkClicks->get($date)->clicks ?? 0;
            }
            $this->performanceData[$link->id] = array_reverse(array_values($dailyClicks));
        }
    }
}
