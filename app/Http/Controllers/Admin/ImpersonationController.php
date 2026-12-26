<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    /**
     * Start impersonating a non-admin user from an active admin session.
     */
    public function loginAs(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();

        if (!$admin || !$admin->is_admin || ($admin->status ?? 'active') !== 'active') {
            abort(403, 'Bu işlem yalnızca aktif sistem yöneticileri tarafından yapılabilir.');
        }

        if ($request->session()->has('impersonating_from_admin_id')) {
            return redirect()->route('dashboard')->with('error', 'Zaten aktif bir kullanıcı taklit oturumundasınız.');
        }

        if ((int) $admin->id === (int) $user->id || $user->is_admin) {
            Notification::make()
                ->title('İşlem Engellendi')
                ->body('Başka bir yönetici veya kendi hesabınız taklit edilemez.')
                ->danger()
                ->send();

            return back()->with('error', 'Başka bir yönetici veya kendi hesabınız taklit edilemez.');
        }

        $adminId = (int) $admin->id;

        try {
            AuditService::logImpersonation($adminId, $user->id, $user->email);
        } catch (\Throwable) {
            try {
                AuditLog::log('admin_impersonate', "Yönetici #{$adminId} ({$admin->email}), {$user->email} (#{$user->id}) oturumuna geçiş yaptı.");
            } catch (\Throwable) {
                AuditLog::create([
                    'user_id' => $adminId,
                    'action' => 'admin_impersonate',
                    'description' => "Yönetici #{$adminId} ({$admin->email}), {$user->email} (#{$user->id}) oturumuna geçiş yaptı.",
                    'ip_address' => $request->ip(),
                    'method' => $request->method(),
                ]);
            }
        }

        Auth::guard('web')->login($user);

        $request->session()->put('impersonating_from_admin_id', $adminId);
        if (!empty($user->getAuthPassword())) {
            $request->session()->put('password_hash_web', $user->getAuthPassword());
        } else {
            $request->session()->forget('password_hash_web');
        }
        $request->session()->regenerateToken();

        return redirect()->route('dashboard');
    }

    /**
     * Stop impersonating and restore the original active admin session.
     */
    public function stop(Request $request): RedirectResponse
    {
        $adminId = $request->session()->pull('impersonating_from_admin_id');

        if (!$adminId) {
            return redirect()->route('dashboard');
        }

        $impersonatedUser = $request->user();
        $admin = User::find($adminId);

        if (!$admin || !$admin->is_admin || ($admin->status ?? 'active') !== 'active') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Yönetici oturumu doğrulanamadı.');
        }

        Auth::guard('web')->login($admin);

        if (!empty($admin->getAuthPassword())) {
            $request->session()->put('password_hash_web', $admin->getAuthPassword());
        } else {
            $request->session()->forget('password_hash_web');
        }
        $request->session()->regenerateToken();

        $desc = "Yönetici #{$admin->id} ({$admin->email}), " . ($impersonatedUser?->email ?? 'kullanıcı') . ' taklit oturumunu sonlandırdı.';
        try {
            AuditLog::log('admin_impersonate', $desc);
        } catch (\Throwable) {
            AuditLog::create([
                'user_id' => $admin->id,
                'action' => 'admin_impersonate',
                'description' => $desc,
                'ip_address' => $request->ip(),
                'method' => $request->method(),
            ]);
        }

        return redirect('/admin');
    }
}
