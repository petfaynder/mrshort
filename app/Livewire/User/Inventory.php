<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\GamificationSetting;
use App\Models\User;
use App\Models\UserInventory;
use App\Models\GamificationReward;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class Inventory extends Component
{
    protected $layout = 'components.user-dashboard-layout';

    public $inventoryItems;
    public $filterType = 'all'; // 'all', 'active', 'inactive', 'expired'
    public $pointsToConvert = null;
    public $conversionRate = 0.0001;

    public $search = '';
    public $sortBy = 'name_asc';

    public $selectedItem = null;
    public $showItemModal = false;
    public $showConvertModal = false;

    protected $queryString = ['filterType', 'search', 'sortBy'];

    public function mount()
    {
        $this->loadInventory();
        $this->loadConversionRate();
    }

    public function updatedFilterType()
    {
        $this->loadInventory();
    }

    public function updatedSearch()
    {
        $this->loadInventory();
    }

    public function updatedSortBy()
    {
        $this->loadInventory();
    }

    public function loadConversionRate()
    {
        $value = GamificationSetting::where('setting_key', 'points_to_currency_rate')->value('setting_value');
        if ($value !== null && $value !== '') {
            $rate = (float) $value;
            if ($rate > 0) {
                $this->conversionRate = $rate;
            }
        }
    }

    public function convertPoints()
    {
        $this->loadConversionRate();

        $this->validate([
            'pointsToConvert' => 'required|numeric|min:100|max:' . (int) Auth::user()->gamification_points,
        ]);

        $this->showConvertModal = true;
    }

    public function cancelConversion()
    {
        $this->showConvertModal = false;
        $this->pointsToConvert = null;
    }

    public function confirmConversion()
    {
        $this->loadConversionRate();

        $user = Auth::user();
        $points = (int) $this->pointsToConvert;

        if ($points < 100 || $user->gamification_points < $points) {
            $msg = 'Invalid or insufficient points amount (minimum 100 points).';
            session()->flash('error', $msg);
            $this->dispatch('notify', message: $msg, type: 'error');
            $this->cancelConversion();
            return;
        }

        $convertedAmount = round($points * $this->conversionRate, 4);

        $converted = DB::transaction(function () use ($user, $points, $convertedAmount) {
            $locked = User::where('id', $user->id)->lockForUpdate()->first();
            if (!$locked || $locked->gamification_points < $points) {
                return false;
            }
            $locked->decrement('gamification_points', $points);
            $locked->increment('link_earnings', $convertedAmount);
            return true;
        });

        if (!$converted) {
            $msg = 'Insufficient points available.';
            session()->flash('error', $msg);
            $this->dispatch('notify', message: $msg, type: 'error');
            $this->cancelConversion();
            return;
        }

        Auth::user()?->refresh();
        $msg = number_format($points) . ' points converted to $' . number_format($convertedAmount, 2) . ' USD ($)!';
        session()->flash('success', $msg);
        $this->dispatch('notify', message: $msg, type: 'success');

        $this->cancelConversion();
        $this->dispatch('refresh-user-dashboard');
    }

    public function loadInventory()
    {
        $query = Auth::user()->inventory()->with('reward');

        if ($this->search) {
            $query->whereHas('reward', function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('description', 'like', '%' . $this->search . '%');
            });
        }

        switch ($this->filterType) {
            case 'active':
                $query->where('user_inventory.is_active', true)->where(function ($q) {
                    $q->whereNull('user_inventory.expires_at')->orWhere('user_inventory.expires_at', '>', now());
                });
                break;
            case 'inactive':
                $query->where('user_inventory.is_active', false)->where(function ($q) {
                    $q->whereNull('user_inventory.expires_at')->orWhere('user_inventory.expires_at', '>', now());
                });
                break;
            case 'expired':
                $query->whereNotNull('user_inventory.expires_at')->where('user_inventory.expires_at', '<=', now());
                break;
        }

        if (in_array($this->sortBy, ['name_asc', 'name_desc', 'rarity'])) {
            $query->join('gamification_rewards', 'user_inventory.reward_id', '=', 'gamification_rewards.id')
                  ->select('user_inventory.*', 'gamification_rewards.name as reward_name', 'gamification_rewards.rarity as reward_rarity');

            if ($this->sortBy === 'name_asc') {
                $query->orderBy('reward_name', 'asc');
            } elseif ($this->sortBy === 'name_desc') {
                $query->orderBy('reward_name', 'desc');
            } elseif ($this->sortBy === 'rarity') {
                $query->orderBy('reward_rarity', 'desc');
            }
        } else {
            if ($this->sortBy === 'date_acquired') {
                $query->orderBy('user_inventory.created_at', 'desc');
            } elseif ($this->sortBy === 'time_remaining') {
                $query->orderByRaw('user_inventory.expires_at IS NULL, user_inventory.expires_at ASC');
            }
        }

        $this->inventoryItems = $query->get();
    }

    public function selectItem($itemId)
    {
        $this->selectedItem = Auth::user()->inventory()->with('reward')->find($itemId);
        if (!$this->selectedItem) {
            return;
        }
        $this->showItemModal = true;
    }

    public function closeModal()
    {
        $this->selectedItem = null;
        $this->showItemModal = false;
    }

    public function useReward($itemId)
    {
        $inventoryItem = Auth::user()->inventory()->with('reward')->find($itemId);

        if (!$inventoryItem) {
            $msg = 'Item not found.';
            session()->flash('error', $msg);
            $this->dispatch('notify', message: $msg, type: 'error');
            return;
        }

        if ($inventoryItem->is_active) {
            $msg = 'This item is already active.';
            session()->flash('error', $msg);
            $this->dispatch('notify', message: $msg, type: 'error');
            return;
        }

        if ($inventoryItem->expires_at && $inventoryItem->expires_at <= now()) {
            $msg = 'This item has expired.';
            session()->flash('error', $msg);
            $this->dispatch('notify', message: $msg, type: 'error');
            return;
        }

        $inventoryItem->is_active = true;
        if (isset($inventoryItem->reward->reward_config['duration_days'])) {
            $inventoryItem->expires_at = now()->addDays((int) $inventoryItem->reward->reward_config['duration_days']);
        } elseif (isset($inventoryItem->reward->reward_config['duration_hours'])) {
            $inventoryItem->expires_at = now()->addHours((int) $inventoryItem->reward->reward_config['duration_hours']);
        } elseif (in_array($inventoryItem->reward?->type, ['xp_booster', 'cpm_booster'], true)) {
            $inventoryItem->expires_at = now()->addHours(24);
        }
        $inventoryItem->save();

        $msg = '"' . ($inventoryItem->reward->name ?? 'Reward') . '" successfully activated!';
        session()->flash('success', $msg);
        $this->dispatch('notify', message: $msg, type: 'success');

        $this->loadInventory();
        $this->closeModal();
    }

    public function render()
    {
        return view('livewire.user.inventory');
    }
}
