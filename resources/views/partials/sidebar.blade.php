<!-- leftbar-tab-menu -->
<div class="startbar d-print-none">
    <!-- start startbar-menu -->
    <div class="startbar-menu">
        <div class="startbar-collapse" id="startbarCollapse" data-simplebar>
            <div class="d-flex align-items-start flex-column w-100">
                <!-- Navigation -->
                <ul class="navbar-nav mb-auto w-100">

                    <!-- Dashboard -->
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" 
                           href="{{ route('dashboard') }}">
                            <i class="iconoir-report-columns menu-icon"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>

                    <!-- Callers Management -->
                    <li class="menu-label mt-2"><span>Callers Management</span></li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('callers.*') ? 'active' : '' }}" 
                           href="{{ route('callers.index') }}">
                            <i class="iconoir-user-plus menu-icon"></i>
                            <span>Add Caller</span>
                        </a>
                    </li>

                    <!-- Contact Management -->
                    <li class="menu-label mt-2"><span>Contact Management</span></li>

                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('spreadsheets.*') ? 'active' : '' }}" 
                           href="{{ route('spreadsheets.index') }}">
                            <i class="iconoir-google-docs menu-icon"></i>
                            <span>Load Spreadsheets</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('rawdata.*') ? 'active' : '' }}" 
                           href="{{ route('rawdata.index') }}">
                            <i class="iconoir-database-script menu-icon"></i>
                            <span>Raw Data</span>
                        </a>
                    </li>

                    <!-- Reports -->
                    <li class="menu-label mt-2"><span>Reports & History</span></li>

                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('reports.call-history') ? 'active' : '' }}" 
                           href="{{ route('reports.call-history') }}">
                            <i class="iconoir-phone menu-icon"></i>
                            <span>Call History</span>
                        </a>
                    </li>
                   
                </ul>
            </div>
        </div>
        <!-- end startbar-collapse -->
    </div>
    <!-- end startbar-menu -->
</div>
<!-- end startbar -->

<style>
.startbar .brand {
    display: none !important;
}

.startbar-menu {
    padding-top: 6rem !important;
}

.menu-label {
    margin-top: 0.2rem !important;
    margin-bottom: 0.2rem !important;
    padding: 0.2rem 0.5rem !important;
}

.nav-item {
    margin-bottom: 0 !important;
}

.nav-link {
    padding: 0.5rem 1rem !important;
}
</style>

