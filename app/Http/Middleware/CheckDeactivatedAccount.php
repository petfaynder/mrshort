<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckDeactivatedAccount
{
    /**
     * Routes that deactivated users CAN access
     */
    protected array $allowedRoutes = [
        'user.contact',
        'user.contact.send',
        'user.contact.submit',
        'contact',
        'contact.send',
        'logout',
        'dashboard',
        'admin.stop-impersonation',
        'admin.impersonate.stop',
    ];

    /**
     * Livewire component names allowed for deactivated users (appeal / support / contact only).
     */
    protected array $allowedLivewireFragments = [
        'contact',
        'support',
        'ticket',
        'appeal',
        'deactivated-account',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        // Allow active admin impersonation sessions to inspect deactivated/banned accounts safely
        if (
            ($request->hasSession() && $request->session()->has('impersonating_from_admin_id'))
            || session()->has('impersonating_from_admin_id')
        ) {
            return $next($request);
        }

        // Permanently banned accounts: block API/Livewire mutations and redirect regular logins to /login with error
        if ($user->status === 'banned') {
            $reason = $user->deactivation_reason
                ? "Your account has been permanently banned ({$user->deactivation_reason})."
                : 'Your account has been permanently banned.';

            if ($request->hasSession()) {
                auth()->guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() || $request->is('api/*') || $request->is('livewire/*')) {
                return response()->json(['message' => $reason], 403);
            }

            return redirect()->route('login')->with('error', $reason);
        }

        // Deactivated accounts: block API and unauthorized Livewire mutations
        if ($user->status === 'deactivated') {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Your account is deactivated. API access is disabled.',
                ], 403);
            }

            $currentRoute = $request->route()?->getName();

            if ($request->is('livewire/*') || in_array($currentRoute, ['livewire.update', 'livewire.upload-file', 'livewire.preview-file'], true)) {
                if ($this->isAllowedDeactivatedLivewireRequest($request)) {
                    return $next($request);
                }

                return response()->json([
                    'message' => 'Your account is deactivated. Only support/contact actions are permitted.',
                ], 403);
            }

            if ($currentRoute && in_array($currentRoute, $this->allowedRoutes, true)) {
                return $next($request);
            }

            if ($request->is('admin/stop-impersonation') || $request->is('logout')) {
                return $next($request);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your account is deactivated.',
                ], 403);
            }

            return redirect()->route('dashboard');
        }

        return $next($request);
    }

    protected function isAllowedDeactivatedLivewireRequest(Request $request): bool
    {
        $components = $request->input('components');

        if (!is_array($components) || empty($components)) {
            return false;
        }

        foreach ($components as $component) {
            $snapshotRaw = $component['snapshot'] ?? null;
            if (!is_string($snapshotRaw) || $snapshotRaw === '') {
                return false;
            }

            $snapshot = json_decode($snapshotRaw, true);
            $componentName = strtolower((string) ($snapshot['memo']['name'] ?? ''));
            if ($componentName === '') {
                return false;
            }

            $matched = false;
            foreach ($this->allowedLivewireFragments as $fragment) {
                if (str_contains($componentName, $fragment)) {
                    $matched = true;
                    break;
                }
            }

            if (!$matched) {
                return false;
            }
        }

        return true;
    }
}
