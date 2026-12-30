<!-- Top Bar Start -->
<div class="topbar d-print-none">
    <div class="container-fluid">
        <nav class="topbar-custom d-flex justify-content-between" id="topbar-custom">
            <!-- Left side: menu toggle + welcome -->
            <ul class="topbar-item list-unstyled d-inline-flex align-items-center mb-0">
                <li>
                    <button class="nav-link mobile-menu-btn nav-icon" id="togglemenu">
                        <i class="iconoir-menu"></i>
                    </button>
                </li>
                <li class="mx-2 d-flex align-items-center">
    <img src="{{ asset('assets/images/logo.png') }}"
         alt="Logo"
         height="32"
         class="me-2">
    <h5 class="mb-0 fw-semibold text-truncate">Turnkey Dialer</h5>
</li>
            </ul>

            <!-- theme -->
            <ul class="topbar-item list-unstyled d-inline-flex align-items-center mb-0">
                <!-- Theme Toggle -->
                <li class="topbar-item">
                    <a class="nav-link nav-icon" href="javascript:void(0);" id="light-dark-mode" >
                        <i class="iconoir-half-moon dark-mode"></i>
                        <i class="iconoir-sun-light light-mode"></i>
                    </a>
                </li>
               <li class="topbar-item ms-2">
    <form method="POST" action="{{ route('logout') }}" class="d-inline">
        @csrf
        <button type="submit"
        class="btn btn-link p-0 fw-semibold text-decoration-none align-middle"
        >
    Sign out
</button>
    </form>
</li>


               
            </ul>
            <!-- end topbar-nav -->
        </nav>
        <!-- end navbar-->
    </div>
</div>
<!-- Top Bar End -->
<script>
(function () {
    const themeToggle = document.getElementById('light-dark-mode');
    const html = document.documentElement;

    // Load saved theme
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        html.setAttribute('data-bs-theme', savedTheme);
    }

    // Toggle theme
    themeToggle?.addEventListener('click', function () {
        const currentTheme = html.getAttribute('data-bs-theme') || 'light';
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

        html.setAttribute('data-bs-theme', newTheme);
        localStorage.setItem('theme', newTheme);
    });
})();
</script>
