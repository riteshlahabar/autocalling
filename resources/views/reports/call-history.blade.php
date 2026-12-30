@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="row">
        <div class="col-sm-12">
            <div class="page-title-box d-md-flex justify-content-md-between align-items-center">
                <h4 class="page-title">Call History</h4>
                <div class="page-title-right">
                    <span class="badge bg-primary fs-6">Total: {{ $calls->total() }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-2">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label" for="from_date">From date</label>
                            <input
                                type="date"
                                id="from_date"
                                name="from_date"
                                value="{{ request('from_date') }}"
                                class="form-control no-outline"
                            >
                        </div>

                        <div class="col-md-3">
                            <label class="form-label" for="to_date">To date</label>
                            <input
                                type="date"
                                id="to_date"
                                name="to_date"
                                value="{{ request('to_date') }}"
                                class="form-control no-outline"
                            >
                        </div>

                        <div class="col-md-2">
                            <label class="form-label" for="caller_id">Caller</label>
                            <select id="caller_id" name="caller_id" class="form-select no-outline">
                                <option value="">All Callers</option>
                                @foreach($callers as $caller)
                                    <option value="{{ $caller->id }}" {{ request('caller_id') == $caller->id ? 'selected' : '' }}>
                                        {{ $caller->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label" for="status">Status</label>
                            <select id="status" name="status" class="form-select no-outline">
                                <option value="">All Status</option>
                                @foreach($statuses as $status)
                                    <option value="{{ $status->name }}" {{ request('status') === $status->name ? 'selected' : '' }}>
                                        {{ $status->label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="iconoir-filter"></i> Filter
                            </button>
                            <a href="{{ route('reports.call-history') }}" class="btn btn-secondary">
                                <i class="iconoir-refresh"></i>
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-2">
        <div class="col-md-6">
            <form method="GET" class="d-inline-flex align-items-center">
                <input type="hidden" name="from_date" value="{{ request('from_date') }}">
                <input type="hidden" name="to_date" value="{{ request('to_date') }}">
                <input type="hidden" name="caller_id" value="{{ request('caller_id') }}">
                <input type="hidden" name="status" value="{{ request('status') }}">

                <label class="me-2 mb-0">Show</label>
                <select name="per_page" onchange="this.form.submit()" class="form-select form-select-sm w-auto no-outline">
                    <option value="10" {{ request('per_page', 10) == '10' ? 'selected' : '' }}>10</option>
                    <option value="25" {{ request('per_page', 10) == '25' ? 'selected' : '' }}>25</option>
                    <option value="50" {{ request('per_page', 10) == '50' ? 'selected' : '' }}>50</option>
                    <option value="100" {{ request('per_page', 10) == '100' ? 'selected' : '' }}>100</option>
                    <option value="500" {{ request('per_page', 10) == '500' ? 'selected' : '' }}>500</option>
                </select>
                <span class="ms-2">entries</span>
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="15%">Name</th>
                                    <th width="12%">Number</th>
                                    <th width="18%">Address</th>
                                    <th width="10%">Status</th>
                                    <th width="15%">Notes</th>
                                    <th width="10%">Call Duration</th>
                                    <th width="12%">Caller/Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($calls as $index => $call)
                                    <tr>
                                        <td>{{ $calls->firstItem() + $index }}</td>
                                        <td><span class="fw-semibold">{{ $call->name }}</span></td>
                                        <td><span class="font-monospace">{{ $call->number }}</span></td>
                                        <td><small class="text-muted">{{ Str::limit($call->address) }}</small></td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                {{ ucfirst(str_replace('_', ' ', $call->status ?? 'Unknown')) }}
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted">{{ Str::limit($call->notes ?: 'NA', 80) }}</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">
                                                {{ gmdate('H:i:s', (int) ($call->last_duration_sec ?? 0)) }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">
                                                {{ $call->caller->name ?? '-' }}
                                            </div>
                                            <small class="text-muted">
                                                {{ $call->updated_at->format('d M Y') }}<br>
                                                {{ $call->updated_at->format('h:i A') }}
                                            </small>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5">
                                            <i class="iconoir-phone-xmark fs-1 text-muted mb-3 d-block"></i>
                                            <h5 class="text-muted">No call records found</h5>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($calls->hasPages() || $calls->total() > 0)
                        <div class="mt-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-0 small">
                                        Showing {{ $calls->firstItem() }} to {{ $calls->lastItem() }}
                                        of {{ $calls->total() }} entries
                                    </p>
                                </div>
                                <div>
                                    {{ $calls->appends(request()->query())->links('pagination::simple-bootstrap-5') }}
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>

<style>
.no-outline:focus,
.no-outline:focus-visible {
    outline: none !important;
    box-shadow: none !important;
    border-color: #ced4da !important;
}

.row.mb-2 {
    margin-bottom: 0.5rem !important;
}

.card {
    margin-bottom: 0.5rem !important;
}

.card-body {
    padding: 1rem !important;
}

.table-responsive {
    margin-bottom: 0;
}
</style>
@endsection
