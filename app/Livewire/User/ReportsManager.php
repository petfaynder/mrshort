<?php

namespace App\Livewire\User;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use App\Models\LinkClick;
use Carbon\Carbon;

class ReportsManager extends Component
{
    protected $layout = 'components.user-dashboard-layout';

    #[\Livewire\Attributes\Locked]
    public $targetUserId;

    public $startDate;
    public $endDate;
    public $selectedPreset = 'last_30_days';
    public $reportData = [];
    public $totalClicks = 0;
    public $totalEarnings = 0.0;
    public float $avgCpm = 0.0;
    public $clicksByCountryChartData = ['labels' => [], 'data' => []];
    public array $clicksByCountryList = [];
    public $heatmapData = [];
    public $clicksOverTime = [];
    public $clicksByDeviceType = [];
    public $clicksByOs = [];
    public $clicksByBrowser = [];
    public $clicksByLink = [];
    public $uniqueClicksByLink = [];
    public $clicksByReferrer = [];
    public $clicksByBotStatus = [];
    public $clicksByRecentClickCount = [];

    public $sortBy = 'total_clicks';
    public $sortDirection = 'desc';

    protected $listeners = ['generateReport' => 'generateReport'];

    public function mount($user = null)
    {
        if (!Auth::check()) {
            abort(403);
        }

        if ($user) {
            $requestedId = $user instanceof \App\Models\User ? (int) $user->id : (int) $user;
            if ($requestedId !== (int) Auth::id() && !Auth::user()->is_admin) {
                abort(403);
            }
            $this->targetUserId = $requestedId;
        } else {
            $this->targetUserId = (int) Auth::id();
        }

        $this->setDatesFromPreset();
        $this->generateReport();
    }

    public function updatedSelectedPreset($value)
    {
        $this->setDatesFromPreset();
        $this->generateReport();
    }

    public function updatedStartDate($value)
    {
        $this->generateReport();
    }

    public function updatedEndDate($value)
    {
        $this->generateReport();
    }

    private function setDatesFromPreset()
    {
        switch ($this->selectedPreset) {
            case 'last_7_days':
                $this->startDate = Carbon::now()->subDays(7)->format('Y-m-d');
                break;
            case 'last_30_days':
                $this->startDate = Carbon::now()->subDays(30)->format('Y-m-d');
                break;
            case 'last_90_days':
                $this->startDate = Carbon::now()->subDays(90)->format('Y-m-d');
                break;
            case 'last_365_days':
                $this->startDate = Carbon::now()->subDays(365)->format('Y-m-d');
                break;
            case 'all_time':
                $this->startDate = null;
                break;
        }
        $this->endDate = Carbon::now()->format('Y-m-d');
    }

    private function resolveCountryName(?string $isoCode, ?string $relationName = null): string
    {
        if ($relationName && trim($relationName) !== '') {
            return trim($relationName);
        }
        $iso = strtoupper(trim((string) $isoCode));
        if ($iso === '' || strlen($iso) !== 2) {
            return 'Unknown';
        }
        if (class_exists(\Locale::class)) {
            $display = \Locale::getDisplayRegion('-' . $iso, 'en');
            if ($display && strtoupper($display) !== $iso) {
                return $display;
            }
        }

        $fallbackMap = [
            'US' => 'United States', 'GB' => 'United Kingdom', 'TR' => 'Turkey', 'DE' => 'Germany',
            'IN' => 'India', 'BR' => 'Brazil', 'FR' => 'France', 'CA' => 'Canada', 'ID' => 'Indonesia',
            'PH' => 'Philippines', 'VN' => 'Vietnam', 'MX' => 'Mexico', 'ES' => 'Spain', 'IT' => 'Italy',
            'RU' => 'Russia', 'NL' => 'Netherlands', 'PL' => 'Poland', 'AU' => 'Australia', 'PK' => 'Pakistan',
            'BD' => 'Bangladesh', 'EG' => 'Egypt', 'NG' => 'Nigeria', 'AR' => 'Argentina', 'CO' => 'Colombia',
            'SA' => 'Saudi Arabia', 'AE' => 'United Arab Emirates', 'JP' => 'Japan', 'KR' => 'South Korea',
            'MY' => 'Malaysia', 'TH' => 'Thailand', 'UA' => 'Ukraine', 'RO' => 'Romania', 'ZA' => 'South Africa',
            'AZ' => 'Azerbaijan', 'SE' => 'Sweden', 'CH' => 'Switzerland', 'BE' => 'Belgium', 'AT' => 'Austria',
            'PT' => 'Portugal', 'GR' => 'Greece', 'CZ' => 'Czechia', 'HU' => 'Hungary', 'CL' => 'Chile',
            'PE' => 'Peru', 'MA' => 'Morocco', 'DZ' => 'Algeria', 'KE' => 'Kenya', 'SG' => 'Singapore',
        ];

        return $fallbackMap[$iso] ?? $iso;
    }

    public function generateReport()
    {
        if (!Auth::check()) {
            abort(403);
        }

        $userId = (int) ($this->targetUserId ?: Auth::id());
        if ($userId !== (int) Auth::id() && !Auth::user()->is_admin) {
            abort(403);
        }

        $baseQuery = LinkClick::whereHas('link', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->where('is_skipped', false);

        if ($this->startDate && $this->endDate) {
            $baseQuery->whereBetween('created_at', [$this->startDate . ' 00:00:00', $this->endDate . ' 23:59:59']);
        }

        // ── Aggregate scalars ──────────────────────────────────────────────────
        $this->totalClicks = (clone $baseQuery)->count();
        $this->totalEarnings = (float) ((clone $baseQuery)
            ->selectRaw('COALESCE(SUM((cpm_rate / 1000) + COALESCE(bonus_amount, 0)), 0) as total')
            ->value('total') ?? 0);
        $this->avgCpm = $this->totalClicks > 0
            ? round(($this->totalEarnings / $this->totalClicks) * 1000, 4)
            : 0.0;

        // ── Country distribution ───────────────────────────────────────────────
        $countryRows = (clone $baseQuery)
            ->selectRaw('country_id, COUNT(*) as total')
            ->groupBy('country_id')
            ->orderByDesc('total')
            ->with('countryRelation')
            ->get();

        $validCountryRows = $countryRows->filter(fn ($r) => $r->countryRelation !== null);

        $this->clicksByCountryChartData = [
            'labels' => $validCountryRows->pluck('countryRelation.iso_code')->values()->toArray(),
            'data'   => $validCountryRows->pluck('total')->map(fn ($v) => (int) $v)->values()->toArray(),
        ];

        $this->clicksByCountryList = $countryRows->map(function ($r) {
            $iso = $r->countryRelation?->iso_code ? strtoupper($r->countryRelation->iso_code) : null;
            return [
                'iso_code' => $iso,
                'name'     => $this->resolveCountryName($iso, $r->countryRelation?->name),
                'total'    => (int) $r->total,
            ];
        })->values()->toArray();

        $this->heatmapData = $countryRows->map(function ($r) {
            if ($r->countryRelation && $r->countryRelation->latitude && $r->countryRelation->longitude) {
                return [
                    'lat'   => $r->countryRelation->latitude,
                    'lng'   => $r->countryRelation->longitude,
                    'count' => (int) $r->total,
                ];
            }
            return null;
        })->filter()->values()->toArray();

        $this->dispatch('heatmap-data-updated', data: $this->clicksByCountryChartData);

        // ── Time trends ───────────────────────────────────────────────────────
        $this->clicksOverTime = (clone $baseQuery)
            ->selectRaw('DATE(created_at) as click_date, COUNT(*) as total')
            ->groupBy('click_date')
            ->orderBy('click_date')
            ->get()
            ->map(fn ($r) => ['click_date' => $r->click_date, 'total' => (int) $r->total])
            ->values()
            ->toArray();

        // ── Device type ───────────────────────────────────────────────────────
        $this->clicksByDeviceType = (clone $baseQuery)
            ->selectRaw('device_type, COUNT(*) as total')
            ->groupBy('device_type')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['device_type' => $r->device_type, 'total' => (int) $r->total])
            ->values()
            ->toArray();

        // ── OS ────────────────────────────────────────────────────────────────
        $this->clicksByOs = (clone $baseQuery)
            ->selectRaw('os, COUNT(*) as total')
            ->groupBy('os')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['os' => $r->os, 'total' => (int) $r->total])
            ->values()
            ->toArray();

        // ── Browser ───────────────────────────────────────────────────────────
        $this->clicksByBrowser = (clone $baseQuery)
            ->selectRaw('browser, COUNT(*) as total')
            ->groupBy('browser')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['browser' => $r->browser, 'total' => (int) $r->total])
            ->values()
            ->toArray();

        // ── Per-link stats (total + unique clicks + CPM & bonus earnings) ─────
        $linkRows = (clone $baseQuery)
            ->selectRaw('
                link_id,
                COUNT(*) as total_clicks,
                SUM(COALESCE(cpm_rate, 0)) as total_cpm,
                SUM(COALESCE(bonus_amount, 0)) as total_bonus,
                COUNT(DISTINCT ip_address) as unique_ips
            ')
            ->groupBy('link_id')
            ->with('link')
            ->get();

        $allowedSorts = ['short_link', 'unique_clicks', 'total_clicks', 'earnings'];
        $sortField = in_array($this->sortBy, $allowedSorts, true) ? $this->sortBy : 'total_clicks';
        $sortDir   = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        $clicksByLinkData = $linkRows->map(function ($r) {
            $link = $r->link;
            if (!$link) {
                return null;
            }
            $linkEarnings = ((float) $r->total_cpm / 1000) + (float) $r->total_bonus;
            return [
                'link_id'       => $link->id,
                'code'          => $link->code,
                'original_url'  => $link->original_url,
                'short_link'    => $link->shortLink(),
                'unique_clicks' => (int) $r->unique_ips,
                'total_clicks'  => (int) $r->total_clicks,
                'earnings'      => round($linkEarnings, 6),
            ];
        })->filter()->values();

        $this->clicksByLink = ($sortDir === 'asc'
            ? $clicksByLinkData->sortBy($sortField)
            : $clicksByLinkData->sortByDesc($sortField)
        )->values()->all();

        // Store as plain array so Livewire 3 hydration never changes type between requests
        $this->uniqueClicksByLink = $linkRows
            ->pluck('unique_ips', 'link_id')
            ->map(fn ($v) => (int) $v)
            ->toArray();

        // ── Referrer ──────────────────────────────────────────────────────────
        $this->clicksByReferrer = (clone $baseQuery)
            ->selectRaw('referrer, COUNT(*) as total')
            ->groupBy('referrer')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['referrer' => $r->referrer, 'total' => (int) $r->total])
            ->values()
            ->toArray();

        // ── Bot status ────────────────────────────────────────────────────────
        $this->clicksByBotStatus = (clone $baseQuery)
            ->selectRaw('is_bot, COUNT(*) as total')
            ->groupBy('is_bot')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['is_bot' => (bool) $r->is_bot, 'total' => (int) $r->total])
            ->values()
            ->toArray();

        // ── Recent click count distribution ───────────────────────────────────
        $this->clicksByRecentClickCount = (clone $baseQuery)
            ->selectRaw('recent_click_count, COUNT(*) as total')
            ->groupBy('recent_click_count')
            ->orderBy('recent_click_count')
            ->get()
            ->map(fn ($r) => ['recent_click_count' => $r->recent_click_count, 'total' => (int) $r->total])
            ->values()
            ->toArray();
    }

    public function sortBy($field)
    {
        $allowed = ['short_link', 'unique_clicks', 'total_clicks', 'earnings'];
        if (!in_array($field, $allowed, true)) {
            return;
        }

        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortDirection = 'desc';
        }

        $this->sortBy = $field;
        $this->generateReport();
    }

    public function render()
    {
        return view('livewire.user.reports-manager', [
            'clicksByCountryChartData' => $this->clicksByCountryChartData,
            'clicksByCountryList' => $this->clicksByCountryList,
            'heatmapData' => $this->heatmapData,
            'clicksOverTime' => collect($this->clicksOverTime),
            'clicksByDeviceType' => $this->clicksByDeviceType,
            'clicksByOs' => $this->clicksByOs,
            'clicksByBrowser' => $this->clicksByBrowser,
            'clicksByLink' => $this->clicksByLink,
            'uniqueClicksByLink' => $this->uniqueClicksByLink,
            'clicksByReferrer' => $this->clicksByReferrer,
            'clicksByBotStatus' => $this->clicksByBotStatus,
            'clicksByRecentClickCount' => $this->clicksByRecentClickCount,
        ]);
    }

    public function exportCsv($reportType)
    {
        $fileName = 'report_' . $reportType . '_' . Carbon::now()->format('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $callback = function () use ($reportType) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $this->getCsvHeaders($reportType));

            foreach ($this->getCsvData($reportType) as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function getCsvHeaders($reportType)
    {
        switch ($reportType) {
            case 'countries':
            case 'countries_table':
                return ['Country', 'ISO Code', 'Click Count'];
            case 'time_trends':
                return ['Date', 'Click Count'];
            case 'device_types':
                return ['Device Type', 'Click Count'];
            case 'operating_systems':
                return ['Operating System', 'Click Count'];
            case 'browsers':
                return ['Browser', 'Click Count'];
            case 'links':
                return ['Original Link', 'Shortened Link', 'Unique Clicks', 'Total Clicks', 'Earnings ($)'];
            case 'referrers':
                return ['Referrer Domain', 'Click Count'];
            case 'bot_status':
                return ['Bot Status', 'Click Count'];
            case 'recent_click_count':
                return ['Click Count in Last 1 Minute', 'Click Count'];
            default:
                return [];
        }
    }

    private function getCsvData($reportType)
    {
        $data = [];
        switch ($reportType) {
            case 'countries':
            case 'countries_table':
                if (!empty($this->clicksByCountryList)) {
                    foreach ($this->clicksByCountryList as $country) {
                        $data[] = [
                            $country['name'] ?? 'Unknown',
                            $country['iso_code'] ?? '-',
                            $country['total'] ?? 0,
                        ];
                    }
                } else {
                    foreach ($this->clicksByCountryChartData['labels'] as $index => $label) {
                        $data[] = [
                            $this->resolveCountryName($label),
                            $label,
                            $this->clicksByCountryChartData['data'][$index] ?? 0,
                        ];
                    }
                }
                break;
            case 'time_trends':
                foreach ($this->clicksOverTime as $item) {
                    $data[] = [$item['click_date'], $item['total']];
                }
                break;
            case 'device_types':
                foreach ($this->clicksByDeviceType as $item) {
                    $data[] = [$item['device_type'] ?? 'Unknown', $item['total']];
                }
                break;
            case 'operating_systems':
                foreach ($this->clicksByOs as $item) {
                    $data[] = [$item['os'] ?? 'Unknown', $item['total']];
                }
                break;
            case 'browsers':
                foreach ($this->clicksByBrowser as $item) {
                    $data[] = [$item['browser'] ?? 'Unknown', $item['total']];
                }
                break;
            case 'links':
                foreach ($this->clicksByLink as $item) {
                    $uniqueClicks = (int) data_get(
                        $this->uniqueClicksByLink,
                        $item['link_id'],
                        $item['unique_clicks'] ?? 0
                    );
                    $data[] = [
                        $item['original_url'],
                        $item['short_link'],
                        $uniqueClicks,
                        $item['total_clicks'],
                        number_format((float) ($item['earnings'] ?? 0), 6, '.', ''),
                    ];
                }
                break;
            case 'referrers':
                foreach ($this->clicksByReferrer as $item) {
                    $data[] = [$item['referrer'] ?? 'Direct / Unknown', $item['total']];
                }
                break;
            case 'bot_status':
                foreach ($this->clicksByBotStatus as $item) {
                    $data[] = [$item['is_bot'] ? 'Bot' : 'Organic', $item['total']];
                }
                break;
            case 'recent_click_count':
                foreach ($this->clicksByRecentClickCount as $item) {
                    $data[] = [$item['recent_click_count'], $item['total']];
                }
                break;
        }
        return $data;
    }
}
