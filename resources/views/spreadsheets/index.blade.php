@extends('layouts.app')

@section('content')
<div class="container-fluid">

    {{-- Page title --}}
    <div class="row">
        <div class="col-sm-12">
            <div class="page-title-box d-md-flex justify-content-md-between align-items-center">
                <h4 class="page-title">Load Contacts</h4>

            </div>
        </div>
    </div>

    {{-- Toast Notifications --}}
    <div class="position-fixed top-0 end-0 p-3" style="z-index: 1055">
        <div id="successToast" class="toast align-items-center text-white bg-success border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="iconoir-check-circle fs-5 me-2"></i>
                    <span id="successMessage"></span>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
        <div id="errorToast" class="toast align-items-center text-white bg-danger border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="iconoir-alert-circle fs-5 me-2"></i>
                    <span id="errorMessage"></span>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if (session('ok'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('ok') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Search + Per page --}}
    <div class="row mb-2">
        <div class="col-md-6">
            <form method="GET" class="d-flex">
                <div class="input-group">
                    <span class="input-group-text"><i class="iconoir-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" 
                           class="form-control" placeholder="Search callers...">
                    <button class="btn btn-primary" type="submit">Search</button>
                </div>
            </form>
        </div>
        <div class="col-md-6 text-end">
            <form method="GET" class="d-inline">
                <input type="hidden" name="q" value="{{ request('q') }}">
                <select name="per_page" onchange="this.form.submit()" class="form-select d-inline w-auto">
                    <option value="10" {{ request('per_page', 10) == '10' ? 'selected' : '' }}>10</option>
                    <option value="25" {{ request('per_page', 10) == '25' ? 'selected' : '' }}>25</option>
                    <option value="50" {{ request('per_page', 10) == '50' ? 'selected' : '' }}>50</option>
                </select>
                <span class="text-muted ms-2">per page</span>
            </form>
        </div>
    </div>

    {{-- Main table --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Caller</th>
                                    <th>Pending</th>
                                    <th>Spreadsheet</th>
                                    <th>Tab</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($callers as $caller)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <div class="avatar-xs">
                                                        <div class="avatar-title bg-primary-subtle text-primary rounded-circle fs-14">
                                                            {{ substr($caller->name, 0, 1) }}
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h6 class="mb-0 fw-semibold">{{ $caller->name }}</h6>
                                                    <small class="text-muted">{{ $caller->mobile_number }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-info fs-6">{{ $caller->pending_contacts ?? 0 }}</span>
                                        </td>
                                        <td>
                                            <select class="form-select spreadsheet-select" data-caller="{{ $caller->id }}">
                                                <option value="">Select Spreadsheet</option>
                                                @foreach($driveFiles as $file)
                                                    <option value="{{ $file['id'] }}">{{ $file['name'] }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <select class="form-select tab-select" data-caller="{{ $caller->id }}" disabled>
                                                <option value="">Select Tab</option>
                                            </select>
                                        </td>
                                        <td class="text-end">
                                            <form method="POST" action="{{ route('spreadsheets.store') }}" 
                                                  class="load-form" data-caller="{{ $caller->id }}">
                                                @csrf
                                                <input type="hidden" name="caller_id" value="{{ $caller->id }}">
                                                <input type="hidden" name="spreadsheet_id" id="spreadsheet_{{ $caller->id }}">
                                                <input type="hidden" name="tab_title" id="tab_{{ $caller->id }}">
                                                
                                                <button type="submit" class="btn btn-success btn-sm load-btn" disabled>
                                                    <i class="iconoir-download me-1"></i>Load Data
                                                </button>
                                                
                                                <div class="mt-2">
                                                    <div class="progress" style="height: 6px; display: none;" id="progress_{{ $caller->id }}">
                                                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" 
                                                             role="progressbar" style="width: 0%" id="progressBar_{{ $caller->id }}"></div>
                                                    </div>
                                                    <small class="text-muted" id="progressText_{{ $caller->id }}" style="display: none;"></small>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">
                                            <i class="iconoir-users fs-1 mb-3 d-block"></i>
                                            No callers found. <a href="{{ route('callers.index') }}">Manage Callers</a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($callers->hasPages())
                    <div class="mt-4">
                        {{ $callers->appends(request()->query())->links() }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@include('spreadsheets.script.spreadsheet-script')
@endsection
