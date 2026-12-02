<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9._]+$/', Rule::unique('users')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users')->ignore($user->id)],
            'avatar' => ['nullable', 'image', 'max:2048', 'mimes:jpg,png,jpeg'],
        ], [
            'username.regex' => 'Username can only use letters, numbers, dots and underscores.',
            'username.unique' => 'That username is already taken. Please choose another.',
        ]);

        if ($request->hasFile('avatar')) {
            $this->deleteAvatar($user);
            $validated['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($validated);

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => new UserResource($user->refresh()->load('wallet')),
        ]);
    }

    public function updateAvatar(Request $request)
    {
        $validated = $request->validate([
            'avatar' => ['required', 'image', 'max:2048', 'mimes:jpg,png,jpeg'],
        ]);

        $user = $request->user();
        $this->deleteAvatar($user);

        $user->update([
            'avatar' => $request->file('avatar')->store('avatars', 'public'),
        ]);

        return response()->json([
            'message' => 'Profile photo updated.',
            'user' => new UserResource($user->refresh()->load('wallet')),
        ]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json(['message' => 'Password changed successfully.']);
    }

    public function verifyBvn(Request $request)
    {
        $validated = $request->validate([
            'bvn' => ['required', 'string', 'size:11', 'regex:/^[0-9]+$/'],
        ], [
            'bvn.size' => 'The BVN must be exactly 11 digits.',
            'bvn.regex' => 'The BVN must only contain numbers.',
        ]);

        $user = $request->user();

        if ($user->hasVerifiedBvn()) {
            throw ValidationException::withMessages([
                'bvn' => 'Your BVN is already verified.',
            ]);
        }

        $user->forceFill(['bvn_hash' => Hash::make($validated['bvn'])])->save();

        return response()->json(['message' => 'BVN successfully verified.']);
    }

    private function deleteAvatar($user): void
    {
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }
    }
}
