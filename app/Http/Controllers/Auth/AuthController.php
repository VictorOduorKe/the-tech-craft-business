<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\SecurityMonitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        protected SecurityMonitor $securityMonitor
    ) {}
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectForRole(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $normalizedEmail = Str::lower(trim($credentials['email']));
        $throttleKey = Str::transliterate($normalizedEmail . '|' . $request->ip());
        $ipThrottleKey = 'login_ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || RateLimiter::tooManyAttempts($ipThrottleKey, 20)) {
            $seconds = max(RateLimiter::availableIn($throttleKey), RateLimiter::availableIn($ipThrottleKey));

            $this->securityMonitor->recordEvent(
                'login_locked_out',
                'medium',
                $normalizedEmail,
                $request->ip(),
                $request->userAgent(),
                ['seconds_remaining' => $seconds]
            );

            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        $user = User::where('email', $normalizedEmail)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            // Decay period: 15 minutes (900 seconds)
            $attempts = RateLimiter::hit($throttleKey, 900);
            $ipAttempts = RateLimiter::hit($ipThrottleKey, 900);

            ActivityLog::log('auth.failed', $user, [
                'email' => $normalizedEmail,
                'ip' => $request->ip(),
            ], userId: null);

            // Record security event and trigger admin alert on 5th failed attempt
            if ($attempts >= 5) {
                $secEvent = $this->securityMonitor->recordEvent(
                    'login_threshold_exceeded',
                    'high',
                    $normalizedEmail,
                    $request->ip(),
                    $request->userAgent(),
                    [
                        'failed_attempts' => $attempts,
                        'window_seconds' => 900,
                    ]
                );

                $this->securityMonitor->checkAndSendAdminAlert($secEvent);
            } elseif ($ipAttempts >= 10) {
                $secEvent = $this->securityMonitor->recordEvent(
                    'suspicious_ip_activity',
                    'critical',
                    $normalizedEmail,
                    $request->ip(),
                    $request->userAgent(),
                    [
                        'ip_attempts' => $ipAttempts,
                        'window_seconds' => 900,
                    ]
                );

                $this->securityMonitor->checkAndSendAdminAlert($secEvent);
            } else {
                $this->securityMonitor->recordEvent(
                    'login_failed',
                    'low',
                    $normalizedEmail,
                    $request->ip(),
                    $request->userAgent(),
                    [
                        'failed_attempts' => $attempts,
                    ]
                );
            }

            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        if ($user->status === UserStatus::SUSPENDED) {
            $this->securityMonitor->recordEvent(
                'suspended_account_access_attempt',
                'medium',
                $normalizedEmail,
                $request->ip(),
                $request->userAgent()
            );

            return back()->withErrors([
                'email' => 'Your account has been suspended. Please contact platform administration.',
            ])->onlyInput('email');
        }

        if ($user->status === UserStatus::PENDING_INVITATION) {
            return back()->withErrors([
                'email' => 'Your account is pending invitation acceptance. Please check your invitation email.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);
        RateLimiter::clear($ipThrottleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        ActivityLog::log('auth.login', $user);

        return $this->redirectForRole($user);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            ActivityLog::log('auth.logout', $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'You have been successfully logged out.');
    }

    public function showInvitation(string $token): View|RedirectResponse
    {
        $user = User::where('invitation_token', $token)
            ->where('status', UserStatus::PENDING_INVITATION)
            ->where('invitation_expires_at', '>', now())
            ->first();

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'This invitation link is invalid or has expired. Please request a new invitation.',
            ]);
        }

        return view('auth.invitation', [
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function acceptInvitation(Request $request, string $token): RedirectResponse
    {
        $throttleKey = 'invitation:' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'password' => "Too many invitation attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $user = User::where('invitation_token', $token)
            ->where('status', UserStatus::PENDING_INVITATION)
            ->where('invitation_expires_at', '>', now())
            ->first();

        if (! $user) {
            RateLimiter::hit($throttleKey, 900);

            return redirect()->route('login')->withErrors([
                'email' => 'This invitation link is invalid or has expired.',
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        RateLimiter::clear($throttleKey);

        $user->update([
            'password' => Hash::make($validated['password']),
            'status' => UserStatus::ACTIVE,
            'invitation_token' => null,
            'invitation_expires_at' => null,
            'email_verified_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        ActivityLog::log('invitation.accepted', $user);

        $targetUrl = match ($user->role) {
            UserRole::SUPER_ADMIN, UserRole::ADMIN => route('admin.dashboard'),
            UserRole::COLLABORATOR => route('collaborator.dashboard'),
            UserRole::PARTNER => route('partner.dashboard'),
        };

        return redirect()->to($targetUrl)->with('status', 'Your account has been activated successfully!');
    }

    protected function redirectForRole(User $user): RedirectResponse
    {
        return match ($user->role) {
            UserRole::SUPER_ADMIN, UserRole::ADMIN => redirect()->intended(route('admin.dashboard')),
            UserRole::COLLABORATOR => redirect()->intended(route('collaborator.dashboard')),
            UserRole::PARTNER => redirect()->intended(route('partner.dashboard')),
        };
    }
}
