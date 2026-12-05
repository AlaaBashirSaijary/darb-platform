<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Optional TOTP second factor (any authenticator app) with one-time recovery codes. */
class TwoFactorController extends Controller
{
    // ----- login challenge (guest, after the password was accepted) -----

    public function challenge(Request $request)
    {
        abort_unless($request->session()->has('two_factor.id'), 404);

        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $id = $request->session()->get('two_factor.id');
        $user = $id ? User::find($id) : null;
        if (! $user || ! $user->hasTwoFactor()) {
            return redirect()->route('login');
        }
        $request->validate(['code' => ['required', 'string', 'max:32']]);
        $code = trim((string) $request->input('code'));

        if (! $this->accept($user, $code)) {
            return back()->withErrors(['code' => __('الرمز غير صحيح.')]);
        }

        $remember = (bool) $request->session()->pull('two_factor.remember', false);
        $request->session()->forget('two_factor.id');
        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended($user->isTrainer() ? route('trainer.index') : route('mine'));
    }

    /** Accepts a fresh authenticator code (never the same time step twice) or a single-use recovery code. */
    private function accept(User $user, string $code): bool
    {
        $step = Totp::verify((string) $user->two_factor_secret, $code);
        if ($step !== null && (int) $step > (int) $user->two_factor_last_step) {
            $user->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        }
        $codes = (array) $user->two_factor_recovery_codes;
        foreach ($codes as $i => $c) {
            if (hash_equals((string) $c, Str::lower($code))) {
                unset($codes[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    // ----- management (authenticated) -----

    public function show(Request $request)
    {
        $user = $request->user();
        $pending = $user->two_factor_secret && ! $user->hasTwoFactor();

        return view('security', [
            'user' => $user,
            'secret' => $pending ? $user->two_factor_secret : null,
            'uri' => $pending ? Totp::uri($user->two_factor_secret, $user->email) : null,
            'qr' => $pending ? Totp::qrSvg(Totp::uri($user->two_factor_secret, $user->email)) : null,
            'codes' => session('recovery_codes'),
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->hasTwoFactor(), 409);
        $user->forceFill(['two_factor_secret' => Totp::secret(), 'two_factor_last_step' => null])->save();

        return redirect()->route('security');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        abort_if($user->hasTwoFactor() || ! $user->two_factor_secret, 409);
        $step = Totp::verify($user->two_factor_secret, (string) $request->input('code'));
        if ($step === null) {
            return back()->withErrors(['code' => __('الرمز غير صحيح. تأكد من الوقت على هاتفك وأعد المحاولة.')]);
        }
        $codes = $this->newCodes();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_last_step' => $step, 'two_factor_recovery_codes' => $codes])->save();

        return redirect()->route('security')->with('status', __('تم تفعيل التحقق بخطوتين.'))->with('recovery_codes', $codes);
    }

    public function regenerate(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasTwoFactor(), 409);
        $this->requirePassword($request);
        $codes = $this->newCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return redirect()->route('security')->with('recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->requirePassword($request);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();

        return redirect()->route('security')->with('status', __('تم إيقاف التحقق بخطوتين.'));
    }

    private function requirePassword(Request $request): void
    {
        $request->validate(['password' => ['required', 'string']]);
        if (! Hash::check((string) $request->input('password'), $request->user()->password)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['password' => __('كلمة المرور غير صحيحة.')]);
        }
    }

    private function newCodes(): array
    {
        return collect(range(1, 8))->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))->all();
    }
}
