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
@else
	@include('loading_screen.loading_screen', ['deferLoader' => true])
@endunless
<script nonce="{{ $cspNonce }}">
  document.addEventListener('click', (event) => {
    document.querySelectorAll('details.statistics-more[open], details.admin-statistics-more[open]').forEach((menu) => {
      if (!menu.contains(event.target)) {
        menu.open = false;
      }
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      document.querySelectorAll('details.statistics-more[open], details.admin-statistics-more[open]').forEach((menu) => {
        menu.open = false;
      });
    }
  });
</script>
@yield('scripts')

</body>
</html>
