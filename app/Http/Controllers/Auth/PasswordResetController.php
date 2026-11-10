<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\AdminPasswordResetMail;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', Str::lower(trim($request->input('email'))))->first();

        if ($user && ! $user->isBlocked()) {
            $token = Password::broker()->createToken($user);

            try {
                Mail::to($user->email)->send(new AdminPasswordResetMail($user, $token, config('auth.passwords.users.expire', 60)));
            } catch (\Throwable $e) {
                // Log delivery failure gracefully
            }

            ActivityLog::record([
                'user_id' => $user->id,
                'event_type' => ActivityLog::EVENT_PASSWORD_RESET,
                'module' => ActivityLog::MODULE_AUTH,
                'description' => "Password reset link requested for {$user->email}",
                'status' => 'success',
            ]);
        }

        // Return same generic message to prevent email enumeration
        return back()->with('status', 'If your account is registered, a password reset link has been sent to your email.');
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                ActivityLog::record([
                    'user_id' => $user->id,
                    'event_type' => ActivityLog::EVENT_PASSWORD_RESET,
                    'module' => ActivityLog::MODULE_AUTH,
                    'description' => "Password successfully reset for {$user->email}",
                    'status' => 'success',
                ]);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', __($status));
        }

        return back()->withErrors(['email' => __($status)]);
    }
}
