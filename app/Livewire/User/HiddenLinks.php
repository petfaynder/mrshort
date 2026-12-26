<?php

namespace App\Livewire\User;

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

class HiddenLinks extends Component
{
    use WithPagination;

    protected $layout = 'components.user-dashboard-layout';

    public $search = '';
    public $sortStr = 'newest';
    public $selectedLinks = [];
    public $selectAll = false;

    public function updatedSearch() { $this->resetPage(); }
    public function updatedSortStr() { $this->resetPage(); }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedLinks = $this->getHiddenLinksQuery()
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
        return view('livewire.user.hidden-links', [
            'hiddenLinks' => $this->getHiddenLinksQuery()->paginate(10),
        ]);
    }

    protected function getHiddenLinksQuery()
    {
        $query = Auth::user()->links()->where('is_hidden', true);

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('original_url', 'like', '%' . $this->search . '%')
                    ->orWhere('code', 'like', '%' . $this->search . '%')
                    ->orWhere('title', 'like', '%' . $this->search . '%');
            });
        }

        switch ($this->sortStr) {
            case 'oldest':
                $query->oldest();
                break;
            case 'newest':
            default:
                $query->latest();
                break;
        }

        return $query;
    }

    public function unhideLink($linkId)
    {
        $link = Auth::user()->links()->find($linkId);

        if ($link) {
            $link->is_hidden = false;
            $link->save();
            $this->dispatch('notify', message: 'Link restored to active list.', type: 'success');
        }
    }

    public function unhideSelected()
    {
        if (empty($this->selectedLinks)) {
            return;
        }

        Auth::user()->links()->whereIn('id', $this->selectedLinks)->update(['is_hidden' => false]);

        $this->selectedLinks = [];
        $this->selectAll = false;

        $this->dispatch('notify', message: 'Selected links restored to active list.', type: 'success');
    }

    public function deleteLink($linkId)
    {
        $link = Auth::user()->links()->find($linkId);

        if ($link) {
            $link->delete();
            $this->selectedLinks = array_values(array_diff($this->selectedLinks, [(string) $linkId]));
            $this->dispatch('notify', message: 'Hidden link permanently deleted.', type: 'success');
        }
    }

    public function deleteSelected()
    {
        if (empty($this->selectedLinks)) {
            return;
        }

        Auth::user()->links()->whereIn('id', $this->selectedLinks)->delete();

        $this->selectedLinks = [];
        $this->selectAll = false;

        $this->dispatch('notify', message: 'Selected hidden links permanently deleted.', type: 'success');
    }
}
