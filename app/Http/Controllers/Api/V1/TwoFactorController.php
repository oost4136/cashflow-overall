<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    public function setup(Request $request)
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled() && $user->hasTwoFactorConfirmed()) {
            return response()->json([
                'message' => 'Two-factor authentication is already enabled.',
            ], 409);
        }

        $google2fa = new Google2FA;

        if (! $user->two_factor_secret) {
            $user->forceFill([
                'two_factor_secret' => $google2fa->generateSecretKey(),
            ])->save();
        }

        $otpauthUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email ?: $user->username,
            $user->two_factor_secret
        );

        return response()->json([
            'secret' => $user->two_factor_secret,
            'otpauth_url' => $otpauthUrl,
            'issuer' => config('app.name'),
            'account' => $user->email ?: $user->username,
            'message' => 'Scan the QR code with your authenticator app, then confirm with a 6-digit code.',
        ]);
    }

    public function confirm(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();

        if (! $user->two_factor_secret) {
            throw ValidationException::withMessages([
                'code' => 'Start two-factor setup before confirming.',
            ]);
        }

        $google2fa = new Google2FA;

        if (! $google2fa->verifyKey($user->two_factor_secret, $validated['code'])) {
            throw ValidationException::withMessages([
                'code' => 'The provided code is invalid. Please try again.',
            ]);
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        $recoveryCodes = $user->generateRecoveryCodes();

        return response()->json([
            'message' => 'Two-factor authentication has been enabled. Save these recovery codes somewhere safe; they will not be shown again.',
            'recovery_codes' => $recoveryCodes,
        ]);
    }

    public function disable(Request $request)
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => 'The password you entered is not correct.',
        ]);

        $user = $request->user();

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return response()->json(['message' => 'Two-factor authentication has been disabled.']);
    }

    public function recoveryCodes(Request $request)
    {
        $user = $request->user();

        if (! $user->hasTwoFactorConfirmed()) {
            return response()->json([
                'message' => 'Two-factor authentication is not enabled.',
            ], 404);
        }

        return response()->json([
            'recovery_codes_count' => count(json_decode((string) $user->two_factor_recovery_codes, true) ?? []),
        ]);
    }
}
