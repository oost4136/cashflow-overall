@extends('layouts.app')

@section('title', 'Import Members - Admin')

@section('content')
<h4 class="mb-4"><i class="fas fa-file-csv"></i> Import Members to {{ $circle->name }}</h4>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <div class="alert alert-info">
                    <h6><i class="fas fa-info-circle"></i> CSV Format</h6>
                    <p class="mb-1">Upload a CSV file with the following columns:</p>
                    <code>user_id, slots_count</code>
                    <p class="mt-2 mb-0"><strong>Example:</strong></p>
                    <pre class="mb-0">1, 1
2, 2
3, 1</pre>
                    <small class="text-muted">user_id must exist in the system. slots_count defaults to 1 if empty.</small>
                </div>

                @if(session('import_results'))
                    @php $results = session('import_results'); @endphp
                    <div class="alert {{ count($results['failed']) > 0 ? 'alert-warning' : 'alert-success' }}">
                        <strong>{{ count($results['success']) }} member(s) imported successfully.</strong>
                        @if(count($results['failed']) > 0)
                            <br><strong>{{ count($results['failed']) }} failed:</strong>
                            <ul class="mb-0 mt-1">
                                @foreach($results['failed'] as $fail)
                                    <li>Row {{ $fail['row'] }}: {{ $fail['error'] }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.circles.import', $circle) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">CSV File</label>
                        <input type="file" name="csv_file" class="form-control @error('csv_file') is-invalid @enderror"
                               accept=".csv" required>
                        @error('csv_file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Import Members
                        </button>
                        <a href="{{ route('admin.circles.show', $circle) }}" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
