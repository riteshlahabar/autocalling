@extends('layouts.app')

@section('content')
<div class="container-fluid">
    {{-- Page Header with more top margin --}}
    <div class="row mb-3 mt-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-1 fw-bold">Caller Management</h4>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCallerModal">
                    <i class="mdi mdi-plus-circle me-1"></i>Add Caller
                </button>
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="mdi mdi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="mdi mdi-alert-circle me-2"></i>{{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Search Bar and Total Count --}}
    <div class="row mb-3 align-items-center">
        <div class="col-md-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white border-end-0">
                    <i class="mdi mdi-magnify text-muted"></i>
                </span>
                <input type="text" id="searchCaller" value="{{ $q ?? '' }}"
                       class="form-control border-start-0 ps-0"
                       placeholder="Search callers...">
            </div>
        </div>
        <div class="col-md-8 text-end">
            <span class="badge bg-primary-subtle text-primary px-3 py-2">
                <i class="mdi mdi-account-group me-1"></i>Total Callers: {{ $callers->total() }}
            </span>
        </div>
    </div>

    {{-- Callers List --}}
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4" style="padding-left: 4rem !important;">Caller</th>
                                    <th>Mobile Number</th>
                                    <th>Joined Date</th>
                                    <th class="text-center pe-4" style="width: 120px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="callersTableBody">
                                @forelse($callers as $caller)
                                    <tr class="caller-row">
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm me-3">
                                                    <span class="avatar-title rounded-circle bg-primary-subtle text-primary fw-bold">
                                                        {{ strtoupper(substr($caller->name, 0, 2)) }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0 fw-semibold caller-name">{{ $caller->name }}</h6>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="text-muted caller-mobile">
                                                <i class="mdi mdi-phone me-1"></i>{{ $caller->mobile_number }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="text-muted">
                                                <i class="mdi mdi-calendar me-1"></i>
                                                {{ $caller->created_at->format('d M Y') }}
                                            </span>
                                        </td>
                                        <td class="text-center pe-4">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-outline-primary" 
        onclick="editCaller({{ $caller->id }}, '{{ $caller->name }}', '{{ $caller->email }}', '{{ $caller->mobile_number }}')"
        title="Edit Caller">
    <i class="mdi mdi-pencil"></i> Edit
</button>
                                                <button type="button" class="btn btn-outline-danger" 
                                                        onclick="deleteCaller({{ $caller->id }})"
                                                        title="Delete Caller">
                                                    <i class="mdi mdi-delete"></i> Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-5">
                                            <div class="text-center">
                                                <i class="mdi mdi-account-off-outline display-4 text-muted"></i>
                                                <h5 class="mt-3 fw-semibold">No Callers Found</h5>
                                                <p class="text-muted">Get started by adding your first caller</p>
                                                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCallerModal">
                                                    <i class="mdi mdi-plus me-1"></i>Add Caller
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($callers->hasPages())
                    <div class="card-footer bg-white border-top">
                        {{ $callers->appends(request()->query())->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Add Caller Modal --}}
<div class="modal fade" id="addCallerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="mdi mdi-account-plus me-2"></i>Add New Caller
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('callers.store') }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            <i class="mdi mdi-account me-1 text-muted"></i>Full Name
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}"
                               class="form-control" placeholder="Enter full name" required>
                    </div>
                    <!-- ADD THIS EMAIL FIELD HERE -->
<div class="mb-3">
    <label class="form-label fw-semibold">
        <i class="mdi mdi-email me-1 text-muted"></i>Email Address
    </label>
    <input type="email" name="email" value="{{ old('email') }}"
           class="form-control" placeholder="example@email.com">
    
</div>
<!-- END EMAIL FIELD -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            <i class="mdi mdi-phone me-1 text-muted"></i>Mobile Number
                        </label>
                        <input type="tel" name="mobile_number" value="{{ old('mobile_number') }}"
                               class="form-control" placeholder="+91 XXXXX XXXXX" required>
                        
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            <i class="mdi mdi-lock me-1 text-muted"></i>Password
                        </label>
                        <input type="password" name="password"
                               class="form-control" placeholder="Minimum 6 characters" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="mdi mdi-check me-1"></i>Create Caller
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Caller Modal --}}
<div class="modal fade" id="editCallerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="mdi mdi-pencil me-2"></i>Edit Caller
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editCallerForm">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_caller_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            <i class="mdi mdi-account me-1 text-muted"></i>Full Name
                        </label>
                        <input type="text" name="name" id="edit_name"
                               class="form-control" required>
                    </div>
                    <div class="mb-3">
    <label class="form-label fw-semibold">
        <i class="mdi mdi-email me-1 text-muted"></i>Email Address
    </label>
    <input type="email" name="email" id="edit_email"
           class="form-control" placeholder="example@email.com">
    
</div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            <i class="mdi mdi-phone me-1 text-muted"></i>Mobile Number
                        </label>
                        <input type="tel" name="mobile_number" id="edit_mobile"
                               class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            <i class="mdi mdi-lock me-1 text-muted"></i>New Password
                        </label>
                        <input type="password" name="password"
                               class="form-control" placeholder="Leave blank to keep current">
                        <small class="text-muted">Only fill if you want to change password</small>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="mdi mdi-content-save me-1"></i>Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Delete Form (Hidden) --}}
<form method="POST" id="deleteCallerForm" style="display:none;">
    @csrf
    @method('DELETE')
</form>

@endsection

@push('scripts')
<script>
// Real-time search functionality
document.getElementById('searchCaller')?.addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const rows = document.querySelectorAll('.caller-row');
    
    rows.forEach(row => {
        const name = row.querySelector('.caller-name')?.textContent.toLowerCase() || '';
        const mobile = row.querySelector('.caller-mobile')?.textContent.toLowerCase() || '';
        
        if (name.includes(searchTerm) || mobile.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

function editCaller(id, name, email, mobile) {
    document.getElementById('edit_caller_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_email').value = email || ''; // Add email
    document.getElementById('edit_mobile').value = mobile;
    document.getElementById('editCallerForm').action = `/callers/${id}`;
    new bootstrap.Modal(document.getElementById('editCallerModal')).show();
}

function deleteCaller(id) {
    if (confirm('Are you sure you want to delete this caller? This action cannot be undone.')) {
        const form = document.getElementById('deleteCallerForm');
        form.action = `/callers/${id}`;
        form.submit();
    }
}
</script>
@endpush

@push('styles')
<style>
/* Card styling */
.card {
    border-radius: 8px;
}

.card-header {
    border-radius: 8px 8px 0 0;
}

/* Avatar styling */
.avatar-sm {
    width: 36px;
    height: 36px;
}

.avatar-title {
    width: 36px;
    height: 36px;
    line-height: 36px;
    font-size: 13px;
}

/* Normalize table font sizes */
.table thead th {
    font-size: 13px !important;
    font-weight: 600 !important;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6c757d;
    padding: 12px 8px !important;
}

.table tbody td {
    font-size: 13px !important;
    padding: 12px 8px !important;
}

.table tbody td h6 {
    font-size: 14px !important;
    color: #2c3e50;
    font-weight: 500 !important;
}

.table tbody td .text-muted {
    font-size: 13px !important;
}

/* Action buttons - Better visibility */
.btn-group-sm > .btn {
    font-size: 12px !important;
    padding: 4px 10px !important;
    font-weight: 500 !important;
}

.btn-outline-primary {
    color: #0d6efd !important;
    border-color: #0d6efd !important;
}

.btn-outline-primary:hover {
    background-color: #0d6efd !important;
    color: #fff !important;
}

.btn-outline-danger {
    color: #dc3545 !important;
    border-color: #dc3545 !important;
}

.btn-outline-danger:hover {
    background-color: #dc3545 !important;
    color: #fff !important;
}

.btn-outline-primary i,
.btn-outline-danger i {
    font-size: 14px !important;
}

/* Modal styling */
.modal-content {
    border-radius: 12px;
}

.modal-header {
    border-radius: 12px 12px 0 0;
}

/* Input group styling */
.input-group-text {
    background-color: transparent;
}

/* Badge styling */
.badge {
    font-size: 13px !important;
    font-weight: 500;
    padding: 8px 14px;
}

/* Search input small size */
.input-group-sm .form-control {
    font-size: 13px;
}
</style>
@endpush
