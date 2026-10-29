<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'Satu Data Sulteng — Portal Satu Data Provinsi Sulawesi Tengah')</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<meta name="csrf-token" content="{{ csrf_token() }}">
@yield('styles')
</head>
<body class="page-fade">
<div id="content">
	@yield('content')
</div>
@unless (request()->routeIs('dataset.show'))
	@include('loading_screen.loading_screen')
@endunless
@yield('scripts')

</body>
</html>
