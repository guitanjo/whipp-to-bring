<?php

namespace App\Http\Controllers;

use App\Mail\LoginOtpMail;
use App\Models\User;
use App\Services\EmailOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EmailOtpController extends Controller
{
    public function create(): View
    {
        return view('pages::auth.login');
    }

    public function sendCode(Request $request, EmailOtpService $otp): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:254'],
        ]);
        $email = Str::lower(trim($validated['email']));
        $code = $otp->issue($email);

        Mail::to($email)->send(new LoginOtpMail($code));

        return redirect()
            ->route('login.verify', ['email' => $email])
            ->with('status', 'A sign-in code has been sent to your email address.');
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $email = $request->query('email');

        if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return redirect()->route('login')->withErrors([
                'email' => 'Enter your email address to receive a sign-in code.',
            ]);
        }

        return view('pages::auth.verify-otp', ['email' => Str::lower(trim($email))]);
    }

    public function verify(Request $request, EmailOtpService $otp): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'code' => ['required', 'digits:6'],
        ]);
        $email = Str::lower(trim($validated['email']));

        if (! $otp->consume($email, $validated['code'])) {
            return redirect()
                ->route('login.verify', ['email' => $email])
                ->withInput(['email' => $email])
                ->withErrors(['code' => 'The sign-in code is invalid or has expired.']);
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => Str::before($email, '@'),
                'password' => Str::random(64),
            ],
        );

        if (! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
