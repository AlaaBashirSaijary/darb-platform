<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! \Illuminate\Support\Facades\Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors(['email' => __('بيانات الدخول غير صحيحة.')])->onlyInput('email');
        }
        if ($user->hasTwoFactor()) {
            // Password is right, but nobody is logged in until the second factor is proven.
            $request->session()->regenerate();
            $request->session()->put(['two_factor.id' => $user->id, 'two_factor.remember' => $request->boolean('remember')]);

            return redirect()->route('two-factor.challenge');
        }
        Auth::login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        return redirect()->intended($request->user()->isTrainer() ? route('trainer.index') : route('mine'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => ['required', Rule::in(['trainee', 'trainer'])],
            'accept_terms' => ['accepted'],
        ], ['accept_terms.accepted' => __('يجب الموافقة على الشروط وسياسة الخصوصية للتسجيل.')]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_public' => $request->boolean('is_public'),
        ]);
        // role is intentionally not mass-assignable
        $user->forceFill(['role' => $data['role'], 'terms_accepted_at' => now()])->save();

        rescue(fn () => \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\VerifyEmail($user)));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect($user->isTrainer() ? route('trainer.index') : route('home'));
    }

    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = $request->user();
        abort_unless((int) $user->id === $id && hash_equals(sha1((string) $user->email), $hash), 403);
        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return redirect()->route('profile.edit')->with('status', __('تم تأكيد بريدك الإلكتروني.'));
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->email_verified_at) {
            rescue(fn () => \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\VerifyEmail($user)));
        }

        return back()->with('status', __('أرسلنا رابط التأكيد إلى بريدك.'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
