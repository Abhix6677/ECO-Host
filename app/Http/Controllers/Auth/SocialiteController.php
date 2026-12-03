<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialiteController extends Controller
{
    /**
     * Redirect the user to Google for sign-in.
     * If Google OAuth is not configured (no client id/secret), redirect
     * back to the login page with an honest message instead of failing
     * or pretending the sign-in worked.
     */
    public function redirectToGoogle()
    {
        if (!config('services.google.client_id') || !config('services.google.client_secret')) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in is not configured yet. Please sign in with your email and password.',
            ]);
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle the callback from Google.
     *
     * Accounts are matched by the Google-verified email address (there
     * is no google_id column on the users table). A first-time Google
     * user gets an account created with a random password they never
     * need — they can set a password later via the reset flow — and
     * their email is marked verified, since Google already verified it.
     * Nothing is faked: without a valid Google response there is no login.
     */
    public function handleGoogleCallback()
    {
        if (!config('services.google.client_id') || !config('services.google.client_secret')) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in is not configured yet. Please sign in with your email and password.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in failed. Please try again or sign in with your email and password.',
            ]);
        }

        if (empty($googleUser->getEmail())) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google did not share an email address, so we could not sign you in. Please use email and password instead.',
            ]);
        }

        $user = User::where('email', $googleUser->getEmail())->first();

        if (!$user) {
            $user = User::create([
                'name' => $googleUser->getName() ?: Str::before($googleUser->getEmail(), '@'),
                'email' => $googleUser->getEmail(),
                // Random password the user never needs; Google is the
                // sign-in path for this account unless they reset it.
                'password' => Hash::make(Str::random(40)),
            ]);

            // Google verified this email address, so mark it verified.
            // (email_verified_at is not in $fillable; set it directly.)
            $user->email_verified_at = now();
            $user->save();
        }

        Auth::login($user, true);

        return redirect()->intended(route('dashboard'))->with('success', 'Signed in with Google.');
    }
}
