<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\TourController;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|min:3|max:50|regex:/^[a-zA-Z0-9._]+$/|unique:users',
            'email' => 'nullable|email|unique:users',
            'phone' => 'nullable|string|max:20|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'username.required' => 'Please choose a username.',
            'username.min' => 'Your username must be at least 3 characters.',
            'username.regex' => 'Username can only use letters, numbers, dots and underscores.',
            'username.unique' => 'That username is already taken. Please choose another.',
            'email.email' => 'Please enter a valid email address.',
        ]);

        $validated['role'] = 'member';

        $user = User::create($validated);

        $user->forceFill(['email_verified_at' => now()])->save();

        Wallet::create(['user_id' => $user->id]);

        Auth::login($user);

        return redirect()->route('tour.show', TourController::STEPS[0]['slug'])
            ->with('success', 'Welcome to CashFlow Circle! Here\'s a quick tour to get you started.');
    }
}
