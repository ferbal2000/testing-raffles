<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('public.account', [
            'user' => $request->user('web'),
        ]);
    }
}
