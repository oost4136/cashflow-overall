<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class BvnVerificationController extends Controller
{
    public function verify(Request $request)
    {
        $request->validate([
            'bvn' => ['required', 'string', 'size:11', 'regex:/^[0-9]+$/'],
        ], [
            'bvn.size' => 'The BVN must be exactly 11 digits.',
            'bvn.regex' => 'The BVN must only contain numbers.',
        ]);

        $user = $request->user();

        if ($user->hasVerifiedBvn()) {
            return redirect()->route('profile.show')->with('error', 'Your BVN is already verified.');
        }

        if (! app()->environment(['local', 'testing']) && ! config('services.bvn.allow_mock')) {
            return redirect()->route('profile.show')
                ->with('error', 'BVN verification is not available yet. Please try again later.');
        }

        $user->bvn_hash = Hash::make($request->bvn);
        $user->save();

        return redirect()->route('profile.show')->with('success', 'BVN successfully verified.');
    }
}
