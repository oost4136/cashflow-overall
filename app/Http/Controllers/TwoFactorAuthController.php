<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Session;

class TwoFactorAuthController extends Controller
{
    public function showSetup(Request $request)
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled() && $user->hasTwoFactorConfirmed()) {
            return redirect()->route('profile.show')->with('error', 'Two-Factor Authentication is already enabled.');
        }

        $google2fa = new Google2FA();

        // Generate a new secret if we don't have one
        if (!$user->two_factor_secret) {
            $user->two_factor_secret = $google2fa->generateSecretKey();
            $user->save();
        }

        // Generate QR Code
        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $user->two_factor_secret
        );

        $renderer = new ImageRenderer(
            new RendererStyle(250),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $qrCodeSvg = $writer->writeString($qrCodeUrl);

        return view('auth.2fa-setup', [
            'qrCodeSvg' => $qrCodeSvg,
            'secret' => $user->two_factor_secret,
        ]);
    }

    public function confirmSetup(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();
        $google2fa = new Google2FA();

        $valid = $google2fa->verifyKey($user->two_factor_secret, $request->code);

        if ($valid) {
            $user->two_factor_confirmed_at = now();
            $user->save();

            $recoveryCodes = $user->generateRecoveryCodes();

            Session::put('2fa:recovery-codes', $recoveryCodes);

            return redirect()->route('profile.2fa.recovery-codes')
                ->with('success', 'Two-Factor Authentication has been enabled. Please save your recovery codes!');
        }

        return back()->withErrors(['code' => 'The provided code is invalid. Please try again.']);
    }

    public function disable(Request $request)
    {
        $user = $request->user();
        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->save();

        return redirect()->route('profile.show')->with('success', 'Two-Factor Authentication has been disabled.');
    }

    public function showChallenge(Request $request)
    {
        if (!Session::has('2fa:user:id')) {
            return redirect()->route('login');
        }

        return view('auth.2fa-challenge');
    }

    public function verifyChallenge(Request $request)
    {
        $request->validate([
            'code' => ['nullable', 'string'],
            'recovery_code' => ['nullable', 'string'],
        ]);

        if (!$request->code && !$request->recovery_code) {
            return back()->withErrors(['code' => 'Please provide an authentication code or recovery code.']);
        }

        $userId = Session::get('2fa:user:id');
        $user = \App\Models\User::find($userId);

        if (!$user) {
            return redirect()->route('login');
        }

        if ($request->code) {
            $google2fa = new Google2FA();
            $valid = $google2fa->verifyKey($user->two_factor_secret, $request->code);

            if ($valid) {
                Session::forget('2fa:user:id');
                \Illuminate\Support\Facades\Auth::login($user, Session::get('2fa:remember', false));
                return redirect()->intended(route('dashboard'));
            }
        } elseif ($request->recovery_code && $user->consumeRecoveryCode($request->recovery_code)) {
            Session::forget('2fa:user:id');
            \Illuminate\Support\Facades\Auth::login($user, Session::get('2fa:remember', false));
            return redirect()->intended(route('dashboard'))->with('warning', 'You used a recovery code. Please generate new ones if you are running out.');
        }

        return back()->withErrors(['code' => 'The provided code was invalid.']);
    }

    public function recoveryCodes(Request $request)
    {
        $user = $request->user();
        if (!$user->hasTwoFactorConfirmed()) {
            abort(404);
        }

        return view('auth.2fa-recovery-codes', [
            'codes' => Session::pull('2fa:recovery-codes', []),
        ]);
    }

    public function regenerateRecoveryCodes(Request $request)
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => 'The password you entered is not correct.',
        ]);

        $user = $request->user();

        if (!$user->hasTwoFactorConfirmed()) {
            abort(404);
        }

        Session::put('2fa:recovery-codes', $user->generateRecoveryCodes());

        return redirect()->route('profile.2fa.recovery-codes')
            ->with('success', 'New recovery codes generated. Your old codes no longer work.');
    }
}
