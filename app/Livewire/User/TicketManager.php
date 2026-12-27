<?php

namespace App\Livewire\User;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class TicketManager extends Component
{
    protected $layout = 'components.user-dashboard-layout';

    public $tickets;
    public $selectedTicket = null;
    public $userReply = '';
    public $search = '';
    public $statusFilter = 'all';
    public $priorityFilter = 'all';
    public $newTicketSubject = '';
    public $newTicketMessage = '';
    public $newTicketCategory = '';
    public $newTicketPriority = '';

    protected $rules = [
        'newTicketSubject'  => 'required|string|max:255',
        'newTicketMessage'  => 'required|string|max:2000',
        'newTicketCategory' => 'required|string|max:255',
        'newTicketPriority' => 'required|string|max:255',
    ];

    public function mount()
    {
        if (request()->filled('open_ticket')) {
            $this->selectTicket((int) request()->query('open_ticket'));
        }
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->priorityFilter = 'all';
    }

    public function selectTicket($ticketId)
    {
        $this->selectedTicket = Auth::user()->tickets()->with(['user', 'replies.user'])->find($ticketId);
        if ($this->selectedTicket) {
            $this->dispatch('open-ticket-modal');
        }
    }

    public function deselectTicket()
    {
        $this->selectedTicket = null;
    }

    public function sendUserReply()
    {
        if (!$this->selectedTicket || $this->selectedTicket->user_id !== Auth::id()) {
            return;
        }

        if ($this->selectedTicket->status === 'closed') {
            $msg = 'This ticket is closed. Reopen it first to send a new reply.';
            session()->flash('error', $msg);
            $this->dispatch('notify', message: $msg, type: 'error');
            return;
        }

        $this->validate([
            'userReply' => 'required|string|max:2000',
        ]);

        $this->selectedTicket->replies()->create([
            'user_id' => Auth::id(),
            'message' => $this->userReply,
        ]);

        if ($this->selectedTicket->status === 'resolved') {
            $this->selectedTicket->update(['status' => 'open']);
        }

        cache()->forget('admin_nav_open_tickets');
        cache()->forget('admin_exec_stats_v2');

        $this->userReply = '';
        $this->selectedTicket->load(['user', 'replies.user']);

        $msg = 'Your reply has been sent.';
        session()->flash('message', $msg);
        $this->dispatch('notify', message: $msg, type: 'success');
    }

    public function createTicket()
    {
        $this->validate();

        try {
            $user = Auth::user();
            $user->tickets()->create([
                'subject'  => $this->newTicketSubject,
                'message'  => $this->newTicketMessage,
                'category' => $this->newTicketCategory,
                'priority' => $this->newTicketPriority,
                'status'   => 'open',
            ]);
            cache()->forget('admin_nav_open_tickets');
            cache()->forget('admin_exec_stats_v2');

            try {
                app(\App\Services\GamificationService::class)->updateGoalProgress($user, 'support_ticket', 1);
            } catch (\Throwable $e) {}

            try {
                \App\Services\EmailService::sendAdminNotification('ticket', [
                    'user_name'  => $user->name,
                    'user_email' => $user->email,
                    'subject'    => $this->newTicketSubject,
                    'category'   => $this->newTicketCategory,
                    'priority'   => $this->newTicketPriority,
                    'message'    => $this->newTicketMessage,
                ]);
            } catch (\Throwable $e) {}

            $msg = 'Support ticket created successfully.';
            session()->flash('message', $msg);
            $this->dispatch('notify', message: $msg, type: 'success');
        } catch (\Exception $e) {
            Log::error('Error creating ticket: ' . $e->getMessage());
            $msg = 'An error occurred while creating your support ticket. Please try again.';
            session()->flash('error', $msg);
            $this->dispatch('notify', message: $msg, type: 'error');
            return;
        }

        $this->reset(['newTicketSubject', 'newTicketMessage', 'newTicketCategory', 'newTicketPriority']);
        $this->dispatch('ticket-created');
    }

    public function closeTicket()
    {
        if ($this->selectedTicket && $this->selectedTicket->user_id === Auth::id()) {
            $this->selectedTicket->update(['status' => 'closed']);
            $this->selectedTicket->refresh();
            cache()->forget('admin_nav_open_tickets');
            cache()->forget('admin_exec_stats_v2');

            $msg = 'Support ticket closed.';
            session()->flash('message', $msg);
            $this->dispatch('notify', message: $msg, type: 'info');
        }
    }

    public function reopenTicket()
    {
        if ($this->selectedTicket && $this->selectedTicket->user_id === Auth::id()) {
            $this->selectedTicket->update(['status' => 'open']);
            $this->selectedTicket->refresh();
            cache()->forget('admin_nav_open_tickets');
            cache()->forget('admin_exec_stats_v2');

            $msg = 'Support ticket reopened.';
            session()->flash('message', $msg);
            $this->dispatch('notify', message: $msg, type: 'success');
        }
    }

    public function render()
    {
        $query = Auth::user()->tickets();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('subject', 'like', '%' . $this->search . '%')
                    ->orWhere('message', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->priorityFilter !== 'all') {
            $query->where('priority', $this->priorityFilter);
        }

        $this->tickets = $query->latest()->get();

        return view('livewire.user.ticket-manager');
    }
}
