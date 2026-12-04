<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit', ['user' => request()->user()->load('person')]);
    }

    public function security(): View
    {
        return view('profile.security', [
            'user' => request()->user(),
            'sessions' => DB::table('sessions')->where('user_id', request()->user()->id)->orderByDesc('last_activity')->get(),
            'currentSessionId' => request()->session()->getId(),
        ]);
    }

    public function revokeSession(string $session): RedirectResponse
    {
        if (hash_equals(request()->session()->getId(), $session)) {
            throw ValidationException::withMessages(['session' => 'Gunakan tombol Keluar untuk menutup sesi perangkat ini.']);
        }
        DB::table('sessions')->where('id', $session)->where('user_id', request()->user()->id)->delete();

        return back()->with('status', 'Sesi perangkat dicabut.');
    }
}
