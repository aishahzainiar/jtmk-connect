<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $request->validate(['locale' => ['required', Rule::in((array) config('jtmk.locales'))]]);

        return back()->withCookie(cookie()->forever('locale', $request->string('locale')->toString()));
    }
}
