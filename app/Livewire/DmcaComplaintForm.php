<?php

namespace App\Livewire;

use App\Models\DmcaComplaint;
use App\Models\Link;
use App\Services\CaptchaService;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class DmcaComplaintForm extends Component
{
    public string $linkCode = '';
    public bool $linkFound = false;
    public string $lookupInput = '';

    public string $complaintType = '';
    public string $reporterName = '';
    public string $reporterEmail = '';
    public string $description = '';
    public string $captchaToken = '';

    public bool $submitted = false;
    public string $errorMessage = '';

    protected $rules = [
        'complaintType' => 'required|in:copyright,malware,illegal,phishing,sexual_content,other',
        'reporterName' => 'required|string|min:2|max:255',
        'reporterEmail' => 'required|email|max:255',
        'description' => 'required|string|min:20|max:5000',
    ];

    protected $messages = [
        'complaintType.required' => 'Please select a complaint type.',
        'complaintType.in' => 'Invalid complaint type.',
        'reporterName.required' => 'Please enter your name.',
        'reporterName.min' => 'Name must be at least 2 characters.',
        'reporterEmail.required' => 'Please enter your email address.',
        'reporterEmail.email' => 'Please enter a valid email address.',
        'description.required' => 'Please enter a description.',
        'description.min' => 'Description must be at least 20 characters.',
    ];

    public function mount(?string $linkCode = null): void
    {
        $this->errorMessage = '';

        if ($linkCode !== null && trim($linkCode) !== '') {
            $code = $this->extractCode($linkCode);
            $this->lookupInput = $code;
            $this->verifyCodeExists($code);
        }
    }

    public function extractCode(string $input): string
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return '';
        }

        if (str_contains($trimmed, '/') || str_contains($trimmed, '://')) {
            $normalized = str_contains($trimmed, '://') ? $trimmed : 'https://' . ltrim($trimmed, '/');
            $path = (string) parse_url($normalized, PHP_URL_PATH);
            $segments = array_values(array_filter(explode('/', trim($path, '/')), fn ($s) => $s !== ''));
            if (!empty($segments)) {
                $candidate = end($segments);
                return trim((string) preg_replace('/[^A-Za-z0-9_-]/', '', (string) $candidate));
            }
        }

        $clean = explode('?', explode('#', $trimmed)[0])[0];

        return trim((string) preg_replace('/[^A-Za-z0-9_-]/', '', $clean));
    }

    public function lookupLink(): void
    {
        $this->resetValidation();
        $this->errorMessage = '';

        $code = $this->extractCode($this->lookupInput);
        if ($code === '') {
            $this->linkCode = '';
            $this->linkFound = false;
            $this->errorMessage = 'Please paste a valid short link URL or short code.';
            return;
        }

        $this->verifyCodeExists($code);
    }

    public function resetLookup(): void
    {
        $this->linkCode = '';
        $this->linkFound = false;
        $this->lookupInput = '';
        $this->errorMessage = '';
        $this->resetValidation();
    }

    protected function verifyCodeExists(string $code): void
    {
        $found = Link::query()
            ->where('code', $code)
            ->select(['id', 'code'])
            ->first();

        if ($found) {
            $this->linkCode = (string) $found->code;
            $this->linkFound = true;
            $this->errorMessage = '';
        } else {
            $this->linkCode = $code;
            $this->linkFound = false;
            $this->errorMessage = 'The specified link was not found. Please verify the short URL or code.';
        }
    }

    public function submit(?string $incomingCaptchaToken = null): void
    {
        $this->errorMessage = '';

        if ($this->linkCode === '' || !$this->linkFound) {
            $this->linkFound = false;
            $this->errorMessage = 'Please look up a valid short link before submitting a complaint.';
            return;
        }

        $link = Link::query()->where('code', $this->linkCode)->first();
        if (!$link) {
            $this->linkFound = false;
            $this->errorMessage = 'Unable to submit complaint: the specified link was not found.';
            return;
        }

        $captchaService = app(CaptchaService::class);
        if ($captchaService->shouldShow('contact')) {
            $tokenField = $captchaService->getTokenFieldName();
            $token = $incomingCaptchaToken ?: ($this->captchaToken ?: request()->input($tokenField));

            if (!$captchaService->verify($token, request()->ip())) {
                $this->addError('captcha', 'Captcha verification failed. Please try again.');
                $this->errorMessage = 'Captcha verification failed. Please complete the security check and try again.';
                return;
            }
        }

        $this->validate();

        try {
            DmcaComplaint::create([
                'link_id' => $link->id,
                'link_code' => $link->code,
                'original_url' => $link->original_url,
                'complaint_type' => $this->complaintType,
                'reporter_name' => $this->reporterName,
                'reporter_email' => $this->reporterEmail,
                'reporter_ip' => request()->ip(),
                'description' => $this->description,
                'status' => 'pending',
            ]);

            cache()->forget('admin_nav_pending_dmca');

            try {
                \App\Services\EmailService::sendAdminNotification('dmca', [
                    'link_code' => $link->code,
                    'complaint_type' => $this->complaintType,
                    'reporter_name' => $this->reporterName,
                    'reporter_email' => $this->reporterEmail,
                    'description' => $this->description,
                ]);
            } catch (\Throwable $e) {
                // Non-blocking
            }

            $this->submitted = true;
        } catch (\Exception $e) {
            Log::error('DMCA complaint submission failed', ['error' => $e->getMessage()]);
            $this->errorMessage = 'An error occurred while submitting your complaint. Please try again.';
        }
    }

    public function render()
    {
        return view('livewire.dmca-complaint-form', [
            'complaintTypes' => DmcaComplaint::complaintTypeLabels(),
        ])->layout('layouts.dmca');
    }
}
