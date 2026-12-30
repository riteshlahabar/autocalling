{{-- resources/views/rawdata/script/rawdata-script.blade.php --}}

{{-- Select2 CSS --}}
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

{{-- Custom CSS --}}
<style>
/* Remove outlines from form controls */
.no-outline:focus,
.no-outline:focus-visible,
.select2-container--bootstrap-5 .select2-selection:focus {
    outline: none !important;
    box-shadow: none !important;
    border-color: #ced4da !important;
}

/* Normalize Select2 dropdown font size */
.select2-container--bootstrap-5 .select2-selection,
.select2-container--bootstrap-5 .select2-dropdown,
.select2-results__option {
    font-size: 0.875rem !important;
}

.select2-container--bootstrap-5 .select2-selection--single {
    height: calc(2.25rem + 2px) !important;
}

.select2-container--bootstrap-5 .select2-selection__rendered {
    line-height: 2.25rem !important;
    font-size: 0.875rem !important;
}

/* Reduce spacing between filter card and table */
.mb-3 {
    margin-bottom: 0.75rem !important;
}

.mb-2 {
    margin-bottom: 0.5rem !important;
}

/* Pagination styling */
.pagination {
    margin-bottom: 0;
}

.pagination .page-link {
    padding: 0.375rem 0.75rem;
    font-size: 0.875rem;
}

/* Table spacing */
.table-responsive {
    margin-bottom: 0;
}

.card-body {
    padding: 1rem;
}

/* Fix footer */
footer, .footer {
    display: none !important;
}
</style>

{{-- jQuery --}}
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

{{-- Select2 JS --}}
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
(function() {
    'use strict';

    $(document).ready(function() {
        // Initialize Select2 on caller dropdown
        $('.select2-caller').select2({
            theme: 'bootstrap-5',
            allowClear: true,
            width: '100%'
        });
    });

    // Export function
    window.exportData = function() {
        const params = new URLSearchParams(window.location.search);
        params.set('export', 'csv');
        window.location.href = "{{ route('rawdata.index') }}?" + params.toString();
    };

    console.log('✅ Raw data script loaded');

})();
</script>
