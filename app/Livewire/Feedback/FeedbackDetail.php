<?php

namespace App\Livewire\Feedback;

use App\Models\FeedbackPost;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class FeedbackDetail extends Component
{
    public $slug;
    public $post;
    public $body = '';

    protected $rules = [
        'body' => 'required|string|min:3|max:1000',
    ];

    public function mount($slug = null)
    {
        $routeSlug = request()->route('slug');
        $this->slug = (string) ($routeSlug ?: $slug);
        $this->loadPost();
    }

    protected function loadPost(): void
    {
        $this->post = FeedbackPost::where('slug', $this->slug)
            ->with(['user', 'comments.user', 'votes'])
            ->withCount(['votes', 'comments'])
            ->firstOrFail();
    }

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

        $this->loadPost();
    }

    public function saveComment()
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $this->validate();

        DB::transaction(function () {
            $lockedPost = FeedbackPost::whereKey($this->post->id)->lockForUpdate()->firstOrFail();

            $lockedPost->comments()->create([
                'user_id' => auth()->id(),
                'body' => trim($this->body),
                'is_official_response' => false,
            ]);

            $lockedPost->increment('comment_count');
        });

        $this->body = '';
        $this->loadPost();

        session()->flash('message', \Illuminate\Support\Facades\Lang::has('seo.feedback_ui.comment_posted_flash')
            ? __('seo.feedback_ui.comment_posted_flash')
            : 'Comment posted!');
    }

    public function render()
    {
        return view('livewire.feedback.feedback-detail')->layout('layouts.feedback');
    }
}
