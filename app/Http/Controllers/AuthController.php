<?php

namespace App\Http\Controllers;

use App\Models\Penugasan;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $loginIdentifier = trim((string) $credentials['username']);

        if (filter_var($loginIdentifier, FILTER_VALIDATE_EMAIL) !== false) {
            return back()->withErrors([
                'username' => 'Login tidak diperbolehkan menggunakan alamat email. Gunakan username atau nama lengkap.',
            ])->onlyInput('username');
        }

        $user = User::where('username', $loginIdentifier)->first()
            ?? User::where('nama_lengkap', $loginIdentifier)->first();

        if ($user !== null && $user->status_aktif && Hash::check((string) $credentials['password'], (string) $user->password)) {
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('login_as', $user->role_label);
        }

        return back()->withErrors([
            'username' => 'Kombinasi username dan kata sandi tidak cocok.',
        ])->onlyInput('username');
    }

    public function logout(Request $request, AuditLogger $auditLogger)
    {
        $user = Auth::user();
        $assignmentId = $request->session()->get(Penugasan::SESSION_KEY);

        if ($user !== null && $assignmentId) {
            $assignment = Penugasan::whereKey($assignmentId)
                ->where('user_id', $user->id_user)
                ->first();

            if ($assignment !== null) {
                $auditLogger->log('mode.exit', $assignment, ['reason' => 'logout'], $user);
            }
        }

        $request->session()->forget(Penugasan::SESSION_KEY);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'Anda telah berhasil keluar dari sistem.');
    }
}
