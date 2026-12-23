<?php

namespace App\Http\Controllers\Public\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('public.auth.login');
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email:rfc'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => trans('public-auth.validation.email_required'),
            'email.string' => trans('public-auth.validation.email_string'),
            'email.email' => trans('public-auth.validation.email_invalid'),
            'password.required' => trans('public-auth.validation.password_required'),
            'password.string' => trans('public-auth.validation.password_string'),
        ]);

        if (! Auth::guard('web')->attempt($credentials, false)) {
            throw ValidationException::withMessages([
                'email' => trans('public-auth.login.invalid_credentials'),
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('public.account'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.login');
    }
}
