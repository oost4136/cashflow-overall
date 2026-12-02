<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use PragmaRX\Google2FA\Google2FA;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const TOKEN_ABILITY = 'member';

    private const TOKEN_TTL_DAYS = 60;

    private const CHALLENGE_ABILITY = '2fa-challenge';

    private const CHALLENGE_TTL_MINUTES = 5;

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9._]+$/', 'unique:users'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users', 'required_without:phone'],
            'phone' => ['nullable', 'string', 'max:20', 'unique:users', 'required_without:email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'username.regex' => 'Username can only use letters, numbers, dots and underscores.',
            'username.unique' => 'That username is already taken. Please choose another.',
            'email.required_without' => 'Enter an email address or a phone number.',
            'phone.required_without' => 'Enter an email address or a phone number.',
        ]);

        $deviceName = $validated['device_name'] ?? 'mobile';
        unset($validated['device_name']);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create($validated);

            if (! $user->email) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            Wallet::create(['user_id' => $user->id]);

            return $user;
        });

        $user->load('wallet');

        return response()->json([
            'message' => 'Welcome to CashFlow Circle!',
            'user' => new UserResource($user),
            ...$this->issueToken($user, $deviceName),
        ], 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $login = trim($validated['login']);

        $user = User::where('username', $login)
            ->orWhere('email', $login)
            ->orWhere('phone', $login)
            ->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'login' => 'We could not find an account with that username, email or phone.',
            ]);
        }

        if (! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'The password you entered is not correct.',
            ]);
        }

        $deviceName = $validated['device_name'] ?? 'mobile';

        if ($user->hasTwoFactorEnabled() && $user->hasTwoFactorConfirmed()) {
            $expiresAt = now()->addMinutes(self::CHALLENGE_TTL_MINUTES);
            $challenge = $user->createToken('2fa-challenge', [self::CHALLENGE_ABILITY], $expiresAt);

            return response()->json([
                'two_factor_required' => true,
                'challenge_token' => $challenge->plainTextToken,
                'expires_at' => $expiresAt->toIso8601String(),
                'message' => 'Enter the 6-digit code from your authenticator app.',
            ]);
        }

        $user->load('wallet');

        return response()->json([
            'message' => 'Signed in successfully.',
            'user' => new UserResource($user),
            ...$this->issueToken($user, $deviceName),
        ]);
    }

    public function verifyTwoFactor(Request $request)
    {
        $user = $request->user();
        $accessToken = $user->currentAccessToken();

        if (! $accessToken instanceof PersonalAccessToken || ! $accessToken->can(self::CHALLENGE_ABILITY)) {
            return response()->json([
                'message' => 'This token cannot verify two-factor authentication.',
            ], 403);
        }

        $validated = $request->validate([
            'code' => ['nullable', 'string'],
            'recovery_code' => ['nullable', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $code = isset($validated['code']) ? trim((string) $validated['code']) : null;
        $recoveryCode = isset($validated['recovery_code']) ? trim((string) $validated['recovery_code']) : null;

        if (! $code && ! $recoveryCode) {
            throw ValidationException::withMessages([
                'code' => 'Please provide an authentication code or recovery code.',
            ]);
        }

        if (! $user->two_factor_secret) {
            throw ValidationException::withMessages([
                'code' => 'Two-factor authentication is not configured for this account.',
            ]);
        }

        $message = 'Signed in successfully.';

        if ($code) {
            $google2fa = new Google2FA;

            if (! $google2fa->verifyKey($user->two_factor_secret, $code)) {
                throw ValidationException::withMessages([
                    'code' => 'The provided code was invalid.',
                ]);
            }
        } else {
            if (! $user->consumeRecoveryCode((string) $recoveryCode)) {
                throw ValidationException::withMessages([
                    'recovery_code' => 'The provided recovery code was invalid.',
                ]);
            }

            $message = 'Signed in with a recovery code. Please generate new recovery codes soon.';
        }

        $accessToken->delete();

        $user->load('wallet');

        return response()->json([
            'message' => $message,
            'user' => new UserResource($user),
            ...$this->issueToken($user, $validated['device_name'] ?? 'mobile'),
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user()->load('wallet');

        return new UserResource($user);
    }

    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Signed out successfully.']);
    }

    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'Signed out from all devices.']);
    }

    public function forgotPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink($validated);

        if ($status === Password::RESET_THROTTLED) {
            return response()->json([
                'message' => 'Please wait a moment before requesting another reset link.',
            ], 429);
        }

        return response()->json([
            'message' => 'If an account exists for that email, a password reset link has been sent.',
        ]);
    }

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset($validated, function (User $user, string $password) {
            $user->forceFill([
                'password' => Hash::make($password),
            ])->setRememberToken(Str::random(60));

            $user->save();

            $user->tokens()->delete();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'This password reset link is invalid or has expired.',
            ]);
        }

        return response()->json([
            'message' => 'Your password has been reset. Please sign in with your new password.',
        ]);
    }

    private function issueToken(User $user, string $deviceName): array
    {
        $expiresAt = now()->addDays(self::TOKEN_TTL_DAYS);
        $token = $user->createToken($deviceName, [self::TOKEN_ABILITY], $expiresAt);

        return [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'abilities' => [self::TOKEN_ABILITY],
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }
}
