<!DOCTYPE html>
<html>
<head>
    <title>Shopify-System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
	 <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
	<link rel="icon" type="image/x-icon" href="{{ asset('store.png') }}">
	
</head>
<body>
	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    <nav class="navbar navbar-expand-lg navbar-premium py-3 sticky-top">
        <div class="container">
            <a class="navbar-brand navbar-brand-premium fs-4" href="{{ route('dashboard') }}">
                <i class="fa-solid fa-store text-primary me-2"></i>Shopify<span class="text-primary">Sync</span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#topMenu">
                <i class="fa-solid fa-bars text-secondary"></i>
            </button>
            <div class="collapse navbar-collapse" id="topMenu">
                <div class="navbar-nav ms-auto gap-2 mt-2 mt-lg-0">
                    <a class="nav-link nav-link-premium {{ Request::is('dashboard*') || Request::is('/') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                        <i class="fa-solid fa-chart-pie me-2"></i>Dashboard
                    </a>
                    <a class="nav-link nav-link-premium {{ Request::is('product-upload*') ? 'active' : '' }}" href="/product-upload">
                        <i class="fa-solid fa-cloud-arrow-up me-2"></i>Upload CSV
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main>
        @yield('content')
    </main>

</body>
</html>



