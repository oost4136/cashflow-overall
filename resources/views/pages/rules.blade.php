@extends('layouts.app')

@section('title', 'Rules - CashFlow Circle')

@section('content')
<h4 class="mb-4">Circle Rules</h4>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                @if($rulesContent)
                    {!! $rulesContent !!}
                @else
                    <p class="text-muted">No rules content has been set yet.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
