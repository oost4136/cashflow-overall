<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'login' => 'required|string',
            'password' => 'required',
        ]);

        $login = $validated['login'];

        $user = User::where('username', $login)
            ->orWhere('email', $login)
            ->orWhere('phone', $login)
            ->first();

        if (! $user) {
            return back()->withErrors([
                'login' => 'We could not find an account with that username, email or phone.',
            ])->onlyInput('login');
        }

        $field = $user->username === $login ? 'username'
            : ($user->email === $login ? 'email' : 'phone');

        $credentials = [
            $field => $login,
            'password' => $validated['password'],
        ];

        if (Auth::validate($credentials)) {
            if ($user->hasTwoFactorEnabled() && $user->hasTwoFactorConfirmed()) {
                $request->session()->put('2fa:user:id', $user->id);
                $request->session()->put('2fa:remember', $request->boolean('remember'));
                return redirect()->route('2fa.challenge');
            }

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'login' => 'The password you entered is not correct.',
        ])->onlyInput('login');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
