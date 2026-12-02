@extends('layouts.app')

@section('title', 'Content Management - Admin')

@section('content')
<h4 class="mb-4"><i class="fas fa-edit"></i> Content Management</h4>

<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.content.update') }}">
                    @csrf @method('PUT')

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Rules & Terms</label>
                        <p class="text-muted small">This content appears on the <a href="{{ route('rules') }}" target="_blank">Rules page</a>. Use plain text with basic HTML tags (&lt;h5&gt;, &lt;ul&gt;, &lt;li&gt;, &lt;p&gt;) for formatting.</p>
                        <textarea name="rules_content" class="form-control" rows="15" style="font-family: monospace; font-size: 0.9rem;">{{ old('rules_content', $settings['rules_content'] ?? '') }}</textarea>
                    </div>

                    <hr class="my-4">

                    <div class="mb-4">
                        <label class="form-label fw-semibold">FAQ Items</label>
                        <p class="text-muted small">One FAQ item per line. Format: <code>Question|Answer</code>. This appears on the <a href="{{ route('support') }}" target="_blank">Support page</a>.</p>
                        <textarea name="faq_items" class="form-control" rows="10" style="font-family: monospace; font-size: 0.9rem;" placeholder="How do I fund my wallet?|Go to Wallet > Fund Wallet...&#10;What happens if I miss a payment?|A penalty fee is charged...">{{ old('faq_items', $settings['faq_items'] ?? '') }}</textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Content
                        </button>
                        <a href="{{ route('rules') }}" target="_blank" class="btn btn-outline-secondary">
                            <i class="fas fa-eye"></i> View Rules Page
                        </a>
                        <a href="{{ route('support') }}" target="_blank" class="btn btn-outline-secondary">
                            <i class="fas fa-eye"></i> View Support Page
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
