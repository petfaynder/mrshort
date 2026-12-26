<?php

namespace App\Livewire\Feedback;

use App\Models\FeedbackPost;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class FeedbackItem extends Component
{
    public FeedbackPost $post;

    public function vote()
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        DB::transaction(function () use ($user) {
            $lockedPost = FeedbackPost::whereKey($this->post->id)->lockForUpdate()->first();
            if (!$lockedPost) {
                return;
            }

            $existingVote = $lockedPost->votes()->where('user_id', $user->id)->first();
            if ($existingVote) {
                $existingVote->delete();
                if ($lockedPost->vote_count > 0) {
                    $lockedPost->decrement('vote_count');
                }
            } else {
                $lockedPost->votes()->create(['user_id' => $user->id]);
                $lockedPost->increment('vote_count');
            }
        });

        $this->post->refresh();
    }

    public function render()
    {
        return view('livewire.feedback.feedback-item');
    }
}
