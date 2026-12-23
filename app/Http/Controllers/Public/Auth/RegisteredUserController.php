<?php

namespace App\Http\Controllers\Public\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('public.auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $name = $request->input('name');
        $email = $request->input('email');

        $request->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'email' => is_string($email) ? Str::lower(trim($email)) : $email,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => trans('public-auth.validation.name_required'),
            'name.string' => trans('public-auth.validation.name_string'),
            'name.max' => trans('public-auth.validation.name_max'),
            'email.required' => trans('public-auth.validation.email_required'),
            'email.string' => trans('public-auth.validation.email_string'),
            'email.email' => trans('public-auth.validation.email_invalid'),
            'email.max' => trans('public-auth.validation.email_max'),
            'email.unique' => trans('public-auth.validation.email_unique'),
            'password.required' => trans('public-auth.validation.password_required'),
            'password.string' => trans('public-auth.validation.password_string'),
            'password.min' => trans('public-auth.validation.password_min'),
            'password.confirmed' => trans('public-auth.validation.password_confirmed'),
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('public.account'));
    }
}
