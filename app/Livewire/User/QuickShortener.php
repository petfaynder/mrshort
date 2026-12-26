<?php

namespace App\Livewire\User;

use App\Models\CampaignTemplate;
use App\Models\Domain;
use App\Models\Link;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class QuickShortener extends Component
{
    public $original_url = '';
    public $shortenedLink = '';
    public $shortenedCode = '';

    // Advanced Link Options
    public $custom_alias = '';
    public $password = '';
    public $expires_at = '';
    public $domain_id = '';
    public $campaign_template_id = '';

    public function shortenLink()
    {
        $this->original_url = trim((string) $this->original_url);

        if ($this->original_url !== '' && !preg_match('#^https?://#i', $this->original_url)) {
            $this->original_url = 'https://' . $this->original_url;
        }

        $minAlias = max(3, (int) setting('alias_min_length', 4));
        $maxAlias = max($minAlias, (int) setting('alias_max_length', 20));
        $aliasInput = trim((string) $this->custom_alias);
        $this->custom_alias = $aliasInput;

        $rules = [
            'original_url' => ['required', 'url', 'max:2048'],
            'custom_alias' => $aliasInput !== ''
                ? ['string', 'alpha_dash', "min:{$minAlias}", "max:{$maxAlias}", Rule::unique('links', 'code')]
                : ['nullable'],
            'password' => ['nullable', 'string', 'min:3', 'max:64'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'domain_id' => ['nullable', Rule::exists('domains', 'id')->where('is_active', true)],
            'campaign_template_id' => ['nullable', Rule::exists('campaign_templates', 'id')->where('is_active', true)],
        ];

        $this->validate($rules);

        if ($aliasInput !== '' && Link::isReservedCode($aliasInput)) {
            $this->addError('custom_alias', 'This custom alias is reserved and cannot be used.');
            return;
        }

        $validator = app(\App\Services\LinkValidationService::class);
        $errors = $validator->validate($this->original_url);

        if (!empty($errors)) {
            $this->addError('original_url', $errors[0]);
            return;
        }

        $safetyErrors = $validator->checkUrlSafety($this->original_url);
        if (!empty($safetyErrors)) {
            $this->addError('original_url', $safetyErrors[0]);
            return;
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

        $attributes = [
            'user_id'              => Auth::id(),
            'original_url'         => $this->original_url,
            'code'                 => $code,
            'password'             => $this->password !== '' ? Hash::make($this->password) : null,
            'expires_at'           => $this->expires_at ?: null,
            'domain_id'            => $this->domain_id ?: null,
            'campaign_template_id' => $this->campaign_template_id ?: null,
        ];

        $link = new Link();
        $link->forceFill($attributes);
        $link->save();
        $link->refresh();

        $this->reset(['original_url', 'custom_alias', 'password', 'expires_at']);
        $this->shortenedLink = $link->shortLink();
        $this->shortenedCode = $link->code;

        $this->dispatch('linkShortened');
        $this->dispatch('notify', message: 'Short link created successfully!', type: 'success');
    }

    public function render()
    {
        $domains = collect();
        $campaignTemplates = collect();

        try {
            $domains = Domain::where('is_active', true)->get();
        } catch (\Throwable $e) {}

        try {
            $campaignTemplates = CampaignTemplate::where('is_active', true)->get();
        } catch (\Throwable $e) {}

        return view('livewire.user.quick-shortener', [
            'domains' => $domains,
            'campaignTemplates' => $campaignTemplates,
        ]);
    }
}
