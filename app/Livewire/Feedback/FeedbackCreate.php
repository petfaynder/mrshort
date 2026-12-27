<?php

namespace App\Livewire\Feedback;

use App\Models\FeedbackPost;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Component;

class FeedbackCreate extends Component
{
    public $title = '';
    public $description = '';

    protected $rules = [
        'title' => 'required|string|min:5|max:100',
        'description' => 'required|string|min:10|max:5000',
    ];

    public function save()
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $this->validate();

        $baseSlug = Str::slug($this->title);
        if ($baseSlug === '') {
            $baseSlug = 'idea-' . Str::lower(Str::random(6));
        }

        $reservedSlugs = ['roadmap', 'create', 'new', 'edit', 'delete', 'admin', 'index'];
        if (in_array(strtolower($baseSlug), $reservedSlugs, true)) {
            $baseSlug .= '-request';
        }

        $post = DB::transaction(function () use ($baseSlug) {
            $slug = $baseSlug;
            $count = 1;
            while (FeedbackPost::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $count++;
            }

            $created = FeedbackPost::create([
                'user_id' => auth()->id(),
                'title' => trim($this->title),
                'slug' => $slug,
                'description' => trim($this->description),
                'status' => 'review',
                'vote_count' => 1,
            ]);

            $created->votes()->create(['user_id' => auth()->id()]);

            return $created;
        });

        session()->flash('message', \Illuminate\Support\Facades\Lang::has('seo.feedback_ui.submitted_flash')
            ? __('seo.feedback_ui.submitted_flash')
            : 'Feedback submitted successfully!');

        return redirect()->to(app(\App\Services\Seo\SeoLocaleService::class)->localizedUrl('feedback.show', ['slug' => $post->slug]));
    }

    public function render()
    {
        return view('livewire.feedback.feedback-create');
    }
}
