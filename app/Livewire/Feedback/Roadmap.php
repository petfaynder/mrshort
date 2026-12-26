<?php

namespace App\Livewire\Feedback;

use App\Models\FeedbackPost;
use Livewire\Component;

class Roadmap extends Component
{
    public function render()
    {
        return view('livewire.feedback.roadmap', [
            'plannedPosts' => FeedbackPost::where('status', 'planned')->orderByDesc('vote_count')->limit(15)->get(),
            'inProgressPosts' => FeedbackPost::where('status', 'in_progress')->orderByDesc('vote_count')->limit(15)->get(),
            'completedPosts' => FeedbackPost::where('status', 'completed')->latest('updated_at')->limit(15)->get(),
        ])->layout('layouts.feedback');
    }
}
