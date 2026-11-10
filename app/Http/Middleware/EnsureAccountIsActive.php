<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($user->status !== UserStatus::ACTIVE || $user->isBlocked())) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = match ($user->status) {
                UserStatus::BLOCKED => 'Your account has been blocked by system administration.' . ($user->blocked_reason ? ' Reason: ' . $user->blocked_reason : ' Please contact support.'),
                UserStatus::SUSPENDED => 'Your account has been suspended. Please contact system administration.',
                UserStatus::PENDING_INVITATION => 'Your account is pending activation. Please check your invitation email.',
                default => 'Your account is currently inactive.',
            };

            return redirect()->route('login')->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}
