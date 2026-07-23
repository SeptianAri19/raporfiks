<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function loginView()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            $request->session()->regenerate();

            return match ($request->user()->role) {
                'admin' => redirect()->route('admin.students.index'),
                'guru' => redirect()->route('guru.dashboard'),
                'student' => redirect()->route('student.dashboard'),
                default => $this->logoutUnknownRole($request),
            };
        }

        return back()->withErrors(['email' => 'Kredensial tidak valid.']);
    }

    private function logoutUnknownRole(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'email' => 'Role akun tidak dikenali. Silakan hubungi administrator.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
