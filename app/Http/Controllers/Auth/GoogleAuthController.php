<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\GoogleDemoLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(
        protected GoogleDemoLogin $googleDemoLogin,
    ) {}

    /**
     * Send the visitor to Google's OAuth consent screen.
     */
    public function redirect(): SymfonyRedirectResponse
    {
        abort_unless($this->googleDemoLogin->configured(), 404);

        return Socialite::driver('google')->redirect();
    }

    /**
     * Sign the visitor in to the seeded demo workspace with their Google account.
     */
    public function callback(Request $request): RedirectResponse
    {
        abort_unless($this->googleDemoLogin->configured(), 404);

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('login')
                ->with('status', 'Google sign-in could not be completed. Please try again.');
        }

        $account = $this->googleDemoLogin->resolveAccount();

        if ($account === null) {
            logger()->warning('Google demo sign-in failed: demo workspace is missing.', [
                'slug' => config('services.google.demo_account_slug'),
            ]);

            return redirect()
                ->route('login')
                ->with('status', 'The demo workspace is not available yet.');
        }

        $user = $this->googleDemoLogin->resolveUser($account, $googleUser);

        if ($user === null) {
            return redirect()
                ->route('login')
                ->with('status', 'Google did not share an email address for your account.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->put('account_id', $account->getKey());

        return redirect()->intended(route('inbox'));
    }
}
