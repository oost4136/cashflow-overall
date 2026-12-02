@extends('layouts.app')

@section('title', 'My Profile - CashFlow Circle')

@section('content')
<h4 class="mb-4">My Profile</h4>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    @if($user->getAvatarUrl())
                        <img src="{{ $user->getAvatarUrl() }}" alt="Profile" class="rounded-circle mb-2" style="width: 100px; height: 100px; object-fit: cover;">
                    @else
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 100px; height: 100px; background: var(--primary); color: white; font-size: 2.5rem; font-weight: bold;">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                    @endif
                    <h5 class="mb-0">{{ $user->name }}</h5>
                    <small class="text-muted">{{ $user->username }}</small>
                </div>

                <h5 class="mb-3">Edit Profile</h5>
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" value="{{ old('username', $user->username) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}">
                        <small class="text-muted">Only needed if you want alerts sent to your email.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Profile Picture</label>
                        <input type="file" name="avatar" class="form-control" accept="image/*">
                        <small class="text-muted">JPG, PNG. Max 2MB.</small>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Change Password</h5>
                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="password" class="form-control" minlength="8" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-warning w-100">Change Password</button>
                </form>
            </div>
        </div>
        <div class="card border-0 shadow-sm mt-4" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">BVN Verification</h5>
                @if($user->hasVerifiedBvn())
                    <div class="alert alert-success d-flex align-items-center mb-0" role="alert">
                        <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                        <div>
                            <strong>Verified</strong><br>
                            Your identity is verified.
                        </div>
                    </div>
                @else
                    <div class="alert alert-warning mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Please verify your BVN to access all features.
                    </div>
                    <form method="POST" action="{{ route('profile.bvn.verify') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">11-Digit BVN</label>
                            <input type="text" name="bvn" class="form-control" minlength="11" maxlength="11" pattern="\d{11}" required placeholder="e.g. 22222222222">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Verify Now</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-4" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Two-Factor Authentication</h5>
                <p class="text-muted small">
                    Add additional security to your account using two-factor authentication.
                </p>

                @if($user->hasTwoFactorConfirmed())
                    <div class="alert alert-success d-flex align-items-center mb-3">
                        <i class="bi bi-shield-check me-2 fs-5"></i>
                        <div>
                            <strong>2FA is Enabled</strong><br>
                            Your account is secure.
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <form method="POST" action="{{ route('profile.2fa.recovery-codes.regenerate') }}" class="w-50">
                            @csrf
                            <input type="password" name="password" placeholder="Confirm password" class="form-control form-control-sm mb-2" required>
                            <button type="submit" class="btn btn-outline-secondary w-100" onclick="return confirm('This will invalidate your old recovery codes. Continue?')">Regenerate Codes</button>
                        </form>
                        <form method="POST" action="{{ route('profile.2fa.disable') }}" class="w-50">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger w-100" onclick="return confirm('Are you sure you want to disable Two-Factor Authentication?')">Disable 2FA</button>
                        </form>
                    </div>
                @else
                    <div class="alert alert-secondary d-flex align-items-center mb-3">
                        <i class="bi bi-shield-exclamation me-2 fs-5"></i>
                        <div>
                            <strong>2FA is Not Enabled</strong>
                        </div>
                    </div>
                    <a href="{{ route('profile.2fa.setup') }}" class="btn btn-dark w-100">Enable Two-Factor Authentication</a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
