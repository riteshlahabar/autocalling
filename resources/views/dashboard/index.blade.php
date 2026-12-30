@extends('layouts.app')

@section('content')
    {{-- Page title --}}
    <div class="row">
        <div class="col-sm-12">
            <div class="page-title-box d-md-flex justify-content-md-between align-items-center">
                <div>
                    <h4 class="page-title mb-1">Dashboard</h4>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <input type="date"
                           id="dateFilter"
                           value="{{ request('date', date('Y-m-d')) }}"
                           class="form-control form-control-sm"
                           style="max-width: 170px;">
                    <button type="button"
                            onclick="refreshDashboard()"
                            class="btn btn-primary btn-sm">
                        <i class="mdi mdi-refresh me-1"></i>Refresh
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Top stat cards --}}
    <div class="row mb-2">
        {{-- Total Dialed --}}
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body text-white">
                    <div class="d-flex align-items-center mb-3">
                        <div class="flex-shrink-0 bg-white bg-opacity-25 thumb-md rounded-circle d-flex align-items-center justify-content-center">
                            <i class="mdi mdi-phone fs-4"></i>
                        </div>
                        <div class="flex-grow-1 ms-2 text-truncate">
                            <p class="mb-0 fw-semibold fs-14">Total Dialed Calls</p>
                            <p class="mb-0 opacity-75 fs-12">All callers combined</p>
                        </div>
                    </div>
                    <h3 class="mt-2 mb-0 fw-bold">
                        {{ number_format($stats['total_dialed'] ?? 0) }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- Total Connected --}}
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <div class="card-body text-white">
                    <div class="d-flex align-items-center mb-3">
                        <div class="flex-shrink-0 bg-white bg-opacity-25 thumb-md rounded-circle d-flex align-items-center justify-content-center">
                            <i class="mdi mdi-phone-in-talk fs-4"></i>
                        </div>
                        <div class="flex-grow-1 ms-2 text-truncate">
                            <p class="mb-0 fw-semibold fs-14">Total Connected Calls</p>
                            <p class="mb-0 opacity-75 fs-12">Successfully connected</p>
                        </div>
                    </div>
                    <h3 class="mt-2 mb-0 fw-bold">
                        {{ number_format($stats['total_connected'] ?? 0) }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- Total Leads --}}
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <div class="card-body text-white">
                    <div class="d-flex align-items-center mb-3">
                        <div class="flex-shrink-0 bg-white bg-opacity-25 thumb-md rounded-circle d-flex align-items-center justify-content-center">
                            <i class="mdi mdi-account-plus fs-4"></i>
                        </div>
                        <div class="flex-grow-1 ms-2 text-truncate">
                            <p class="mb-0 fw-semibold fs-14">Total Leads</p>
                            <p class="mb-0 opacity-75 fs-12">Generated leads</p>
                        </div>
                    </div>
                    <h3 class="mt-2 mb-0 fw-bold">
                        {{ number_format($stats['total_leads'] ?? 0) }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- Total Closers --}}
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                <div class="card-body text-white">
                    <div class="d-flex align-items-center mb-3">
                        <div class="flex-shrink-0 bg-white bg-opacity-25 thumb-md rounded-circle d-flex align-items-center justify-content-center">
                            <i class="mdi mdi-check-all fs-4"></i>
                        </div>
                        <div class="flex-grow-1 ms-2 text-truncate">
                            <p class="mb-0 fw-semibold fs-14">Total Closers</p>
                            <p class="mb-0 opacity-75 fs-12">Today's closures</p>
                        </div>
                    </div>
                    <h3 class="mt-2 mb-0 fw-bold">
                        {{ number_format($stats['total_closers'] ?? 0) }}
                    </h3>
                </div>
            </div>
        </div>
    </div>

    {{-- Caller performance table --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Caller Performance</h4>
                    <div class="input-group input-group-sm" style="max-width:260px;">
                        <span class="input-group-text bg-light border-end-0">
                            <i class="mdi mdi-magnify"></i>
                        </span>
                        <input type="text"
                               id="searchCaller"
                               class="form-control border-start-0 ps-0"
                               placeholder="Search caller...">
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Caller Name</th>
                                    <th class="text-center">Dialed Calls</th>
                                    <th class="text-center">Connected</th>
                                    <th class="text-center">Leads</th>
                                    <th class="text-center">Closers</th>
                                    <th class="text-center">Total Call Time</th>
                                    <th class="text-center">Avg. Duration</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody id="callersTableBody">
                                @forelse($callers as $caller)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm me-2">
                                                    <span class="avatar-title rounded-circle bg-primary-subtle text-primary fw-bold">
                                                        {{ strtoupper(substr($caller->name, 0, 1)) }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0 fw-semibold caller-name">{{ $caller->name }}</h6>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center fw-semibold">{{ $caller->dialed_calls }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-success-subtle text-success fw-semibold">
                                                {{ $caller->connected_calls }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge" style="background:#f3e5f5;color:#7b1fa2;">
                                                {{ $caller->leads }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-warning-subtle text-warning fw-semibold">
                                                {{ $caller->closers }}
                                            </span>
                                        </td>
                                        <td class="text-center fw-semibold">{{ $caller->total_call_time }}</td>
                                        <td class="text-center text-muted">{{ $caller->avg_duration }}</td>
                                        <td class="text-center">
                                            @if($caller->is_active)
                                                <span class="badge bg-success-subtle text-success">
                                                    <i class="mdi mdi-circle-small"></i>Active
                                                </span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary">
                                                    <i class="mdi mdi-circle-small"></i>Inactive
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5">
                                            <i class="mdi mdi-phone-off-outline h1 text-muted d-block mb-2"></i>
                                            <h5 class="fw-semibold mb-1">No caller data available</h5>
                                            <p class="text-muted mb-0">Start making calls to see statistics.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Search caller
    document.getElementById('searchCaller')?.addEventListener('input', function (e) {
        const term = e.target.value.toLowerCase();
        document.querySelectorAll('#callersTableBody tr').forEach(row => {
            const name = row.querySelector('h6')?.textContent.toLowerCase() || '';
            row.style.display = name.includes(term) ? '' : 'none';
        });
    });

    // Date filter
    document.getElementById('dateFilter')?.addEventListener('change', function (e) {
        window.location.href = "{{ route('dashboard') }}?date=" + e.target.value;
    });

    function refreshDashboard() {
        const d = document.getElementById('dateFilter')?.value || '';
        window.location.href = "{{ route('dashboard') }}?date=" + d;
    }

    // Auto refresh every 60s
    setInterval(refreshDashboard, 60000);
</script>
@endpush

<style>
/* Reduce spacing */
.row.mb-2 {
    margin-bottom: 0.5rem !important;
}

.page-title-box {
    margin-bottom: 0.75rem !important;
}

/* Card shadow */
.card {
    box-shadow: 0 2px 4px rgba(0,0,0,0.08);
}

/* Normalize table font sizes */
.table thead th {
    font-size: 13px !important;
    font-weight: 600 !important;
    padding: 12px 8px !important;
}

.table tbody td {
    font-size: 13px !important;
    padding: 10px 8px !important;
}

.table tbody td .caller-name {
    font-size: 14px !important;
    font-weight: 500 !important;
}

.table tbody td .badge {
    font-size: 11px !important;
    padding: 4px 8px !important;
}

/* Avatar size normalization */
.avatar-sm {
    width: 32px !important;
    height: 32px !important;
}

.avatar-title {
    font-size: 13px !important;
    width: 32px !important;
    height: 32px !important;
    line-height: 32px !important;
}
</style>
