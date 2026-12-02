@extends('layouts.app')

@section('title', 'API Settings - Admin')

@section('content')
<h4 class="mb-4"><i class="fas fa-plug"></i> Kuda API Settings</h4>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <div class="alert alert-info mb-4">
                    <i class="fas fa-info-circle me-2"></i>
                    Enter your Kuda API credentials below. Get them from
                    <a href="https://business.kuda.com" target="_blank">business.kuda.com</a> developer dashboard.
                </div>

                <form method="POST" action="{{ route('admin.settings.update') }}">
                    @csrf @method('PUT')

                    <div class="mb-3">
                        <label class="form-label">API Base URL</label>
                        <input type="url" name="kuda_api_url" class="form-control @error('kuda_api_url') is-invalid @enderror"
                               value="{{ old('kuda_api_url', $settings['kuda_api_url']) }}" required>
                        @error('kuda_api_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">API Email</label>
                            <input type="email" name="kuda_email" class="form-control @error('kuda_email') is-invalid @enderror"
                                   value="{{ old('kuda_email', $settings['kuda_email']) }}" required placeholder="your@email.com">
                            @error('kuda_email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">API Key</label>
                            <input type="password" name="kuda_api_key" class="form-control @error('kuda_api_key') is-invalid @enderror"
                                   value="{{ old('kuda_api_key', $settings['kuda_api_key']) }}" required placeholder="Your Kuda API key">
                            @error('kuda_api_key')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <hr class="my-4">
                    <h6 class="mb-3 text-muted">Withdrawal Settings</h6>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Withdrawal Fee (%)</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" max="100" name="withdrawal_fee_percent"
                                       class="form-control @error('withdrawal_fee_percent') is-invalid @enderror"
                                       value="{{ old('withdrawal_fee_percent', $settings['withdrawal_fee_percent']) }}" placeholder="0">
                                <span class="input-group-text">%</span>
                            </div>
                            @error('withdrawal_fee_percent')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Fee deducted from withdrawal amount. Set 0 for free withdrawals.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><i class="fab fa-whatsapp text-success me-1"></i> Support WhatsApp Number</label>
                            <input type="text" name="support_whatsapp_number" class="form-control @error('support_whatsapp_number') is-invalid @enderror"
                                   value="{{ old('support_whatsapp_number', $settings['support_whatsapp_number'] ?? '') }}" placeholder="e.g. 2348012345678">
                            @error('support_whatsapp_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Include country code without '+' (e.g., 2348012345678). Used for 1-click member WhatsApp support.</div>
                        </div>
                    </div>

                    <hr class="my-4">
                    <h6 class="mb-3 text-muted">Webhook Configuration</h6>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Webhook Username</label>
                            <input type="text" name="kuda_webhook_username" class="form-control @error('kuda_webhook_username') is-invalid @enderror"
                                   value="{{ old('kuda_webhook_username', $settings['kuda_webhook_username']) }}" required>
                            @error('kuda_webhook_username')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Webhook Password</label>
                            <input type="password" name="kuda_webhook_password" class="form-control @error('kuda_webhook_password') is-invalid @enderror"
                                   value="{{ old('kuda_webhook_password', $settings['kuda_webhook_password']) }}" required>
                            @error('kuda_webhook_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Webhook Secret (HMAC)</label>
                            <input type="password" name="kuda_webhook_secret" class="form-control @error('kuda_webhook_secret') is-invalid @enderror"
                                   value="{{ old('kuda_webhook_secret', $settings['kuda_webhook_secret']) }}" required>
                            @error('kuda_webhook_secret')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Settings
                        </button>
                        <button type="button" id="testBtn" class="btn btn-outline-success" onclick="testConnection()">
                            <i class="fas fa-plug"></i> Test Connection
                        </button>
                    </div>
                </form>

                <hr class="my-4">

                <h6 class="mb-3"><i class="fas fa-envelope-open-text me-2"></i>Send Test Email</h6>
                <div class="row g-2 align-items-center">
                    <div class="col-sm-6 col-md-5">
                        <input type="email" id="testEmailInput" class="form-control" placeholder="recipient@example.com" value="{{ auth()->user()->email }}">
                    </div>
                    <div class="col-auto">
                        <button type="button" id="testEmailBtn" class="btn btn-outline-primary" onclick="sendTestEmail()">
                            <i class="fas fa-paper-plane"></i> Send Test Email
                        </button>
                    </div>
                </div>

                <div id="testResult" class="mt-3" style="display: none;"></div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function testConnection() {
    var btn = document.getElementById('testBtn');
    var result = document.getElementById('testResult');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Testing...';
    result.style.display = 'none';

    fetch('{{ route("admin.settings.test") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        },
    })
    .then(function(response) { return response.json(); })
    .then(function(data) {
        result.style.display = 'block';
        result.className = 'alert ' + (data.success ? 'alert-success' : 'alert-danger');
        result.innerHTML = '<i class="fas fa-' + (data.success ? 'check-circle' : 'exclamation-circle') + ' me-2"></i>' + data.message;
    })
    .catch(function(err) {
        result.style.display = 'block';
        result.className = 'alert alert-danger';
        result.innerHTML = '<i class="fas fa-exclamation-circle me-2"></i>Request failed: ' + err.message;
    })
    .finally(function() {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-plug"></i> Test Connection';
    });
}

function sendTestEmail() {
    var btn = document.getElementById('testEmailBtn');
    var result = document.getElementById('testResult');
    var input = document.getElementById('testEmailInput');
    var email = (input.value || '').trim();

    if (!email) {
        result.style.display = 'block';
        result.className = 'alert alert-warning';
        result.innerHTML = '<i class="fas fa-exclamation-circle me-2"></i>Enter a recipient email address.';
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    result.style.display = 'none';

    fetch('{{ route("admin.settings.testEmail") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        },
        body: JSON.stringify({ email: email }),
    })
    .then(function(response) { return response.json(); })
    .then(function(data) {
        result.style.display = 'block';
        result.className = 'alert ' + (data.success ? 'alert-success' : 'alert-danger');
        result.innerHTML = '<i class="fas fa-' + (data.success ? 'check-circle' : 'exclamation-circle') + ' me-2"></i>' + data.message;
    })
    .catch(function(err) {
        result.style.display = 'block';
        result.className = 'alert alert-danger';
        result.innerHTML = '<i class="fas fa-exclamation-circle me-2"></i>Request failed: ' + err.message;
    })
    .finally(function() {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Test Email';
    });
}
</script>
@endpush
@endsection
