<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot-password');
    }

    /** Always answers the same way so the form cannot be used to discover which emails are registered. */
    public function email(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:150']]);
        rescue(fn () => Password::sendResetLink(['email' => $data['email']]));

        return back()->with('status', __('إن كان البريد مسجّلاً لدينا فقد أرسلنا إليه رابط إعادة التعيين.'));
    }

    public function form(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            // A reset proves control of the mailbox; it also invalidates every existing "remember me" cookie.
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            if (! $user->email_verified_at) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __('تم تغيير كلمة المرور. سجّل دخولك بها.'))
            : back()->withInput($request->only('email'))->withErrors(['email' => __('الرابط غير صالح أو انتهت صلاحيته. اطلب رابطاً جديداً.')]);
    }
}
