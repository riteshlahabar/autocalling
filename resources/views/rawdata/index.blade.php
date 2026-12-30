@extends('layouts.app')

@section('content')

<div class="container-fluid">

    {{-- Page Title --}}
    <div class="row">
        <div class="col-sm-12">
            <div class="page-title-box d-md-flex justify-content-md-between align-items-center">
                <h4 class="page-title">Raw Data Contacts</h4>
                <div class="page-title-right">
                    <span class="badge bg-primary fs-6">Total: {{ $rawData->total() }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters Section --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('rawdata.index') }}" class="row g-3">
                        
                        {{-- Caller Dropdown with Search --}}
                        <div class="col-md-4">
                            <label for="caller_id" class="form-label">Select Caller</label>
                            <select name="caller_id" id="caller_id" class="form-select no-outline">
                                <option value="">All Callers</option>
                                @foreach($callers as $caller)
                                    <option value="{{ $caller->id }}" 
                                        {{ request('caller_id') == $caller->id ? 'selected' : '' }}>
                                        {{ $caller->name }} - {{ $caller->mobile_number }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Status Filter --}}
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select name="status" id="status" class="form-select">
    <option value="">All Status</option>
    @foreach($statuses as $status)
        <option value="{{ $status->name }}"
            {{ request('status') === $status->name ? 'selected' : '' }}>
            {{ $status->label }}
        </option>
    @endforeach
</select>
                        </div>

                        {{-- Search Input --}}
                        <div class="col-md-3">
                            <label for="search" class="form-label">Search</label>
                            <input type="text" name="search" id="search" class="form-control" 
                                   placeholder="Name, Address, Number" value="{{ request('search') }}">
                        </div>

                        {{-- Filter Buttons --}}
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="iconoir-filter"></i> Filter
                            </button>
                            <a href="{{ route('rawdata.index') }}" class="btn btn-secondary">
                                <i class="iconoir-refresh"></i>
                            </a>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Per Page + Export --}}
    <div class="row mb-3">
        <div class="col-md-6">
            <form method="GET" class="d-inline-flex align-items-center">
                <input type="hidden" name="caller_id" value="{{ request('caller_id') }}">
                <input type="hidden" name="status" value="{{ request('status') }}">
                <input type="hidden" name="search" value="{{ request('search') }}">
                
                <label class="me-2 mb-0">Show</label>
                <select name="per_page" onchange="this.form.submit()" class="form-select form-select-sm w-auto">
                    <option value="10" {{ request('per_page', 10) == '10' ? 'selected' : '' }}>10</option>
                    <option value="25" {{ request('per_page', 10) == '25' ? 'selected' : '' }}>25</option>
                    <option value="50" {{ request('per_page', 10) == '50' ? 'selected' : '' }}>50</option>
                    <option value="100" {{ request('per_page', 10) == '100' ? 'selected' : '' }}>100</option>
                </select>
                <span class="ms-2">entries</span>
            </form>
        </div>
        <div class="col-md-6 text-end">
            @if($rawData->total() > 0)
                <button class="btn btn-success btn-sm" onclick="exportData()">
                    <i class="iconoir-download"></i> Export CSV
                </button>
            @endif
        </div>
    </div>

    {{-- Raw Data Table --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="15%">Spreadsheet</th>
                                    <th width="18%">Name</th>
                                    <th width="20%">Address</th>
                                    <th width="12%">Number</th>
                                    <th width="10%">Status</th>
                                    <th width="8%">Attempts</th>
                                    <th width="12%">Created</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rawData as $data)
                                    <tr>
                                        <td>{{ $rawData->firstItem() + $loop->index }}</td>
                                        <td>
                                            <small class="text-muted" title="{{ $data->spreadsheet_id }}">
                                                {{ $data->tab_title }}
                                            </small>
                                        </td>
                                        <td>
                                            <span class="fw-semibold">{{ $data->name }}</span>
                                        </td>
                                        <td>
                                            <small class="text-muted">{{ $data->address ?: '—' }}</small>
                                        </td>
                                        <td>
                                            <span class="font-monospace">{{ $data->number }}</span>
                                        </td>
                                        <td>
                                            @if($data->status == 'pending')
                                                <span class="badge bg-warning">Pending</span>
                                            @elseif($data->status == 'completed')
                                                <span class="badge bg-success">Completed</span>
                                            @elseif($data->status == 'failed')
                                                <span class="badge bg-danger">Failed</span>
                                            @else
                                                <span class="badge bg-secondary">{{ ucfirst($data->status) }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-info">{{ $data->attempts }}</span>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                {{ $data->created_at->format('d M Y') }}<br>
                                                {{ $data->created_at->format('h:i A') }}
                                            </small>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5">
                                            <i class="iconoir-database-script-warning fs-1 text-muted mb-3 d-block"></i>
                                            <h5 class="text-muted">No raw data found</h5>
                                            <p class="text-muted mb-0">
                                                <a href="{{ route('spreadsheets.index') }}">Load data from spreadsheets</a>
                                            </p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    @if($rawData->hasPages())
                        <div class="mt-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-0 small">
                                        Showing {{ $rawData->firstItem() }} to {{ $rawData->lastItem() }} 
                                        of {{ $rawData->total() }} entries
                                    </p>
                                </div>
                                <div>
                                    {{ $rawData->appends(request()->query())->links('pagination::simple-bootstrap-5') }}

                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>

@include('rawdata.script.rawdata-script')

@endsection
