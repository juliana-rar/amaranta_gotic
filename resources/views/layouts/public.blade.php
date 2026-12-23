<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Amaranta Gótico · Brasería en el Barrio Gótico')</title>
    <meta name="description" content="Brasería mediterránea en el Barrio Gótico de Barcelona. Carnes a la brasa, arroces para compartir y copas entre piedras y brasas.">
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,400&family=Inter:wght@400;500;600;700&family=Pinyon+Script&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
    @if(view()->yieldContent('page', 'home') === 'menu' && filled(site_content()->menu_pdf_path))
        <link rel="stylesheet" href="/css/menu-book.css?v={{ filemtime(public_path('css/menu-book.css')) }}">
    @endif
    @if(view()->yieldContent('page', 'home') === 'home')
        <link rel="stylesheet" href="/css/legacy-base.css">
        <link rel="stylesheet" href="/css/legacy-site.css">
        <link rel="stylesheet" href="/css/legacy-home.css?v={{ filemtime(public_path('css/legacy-home.css')) }}">
    @endif
    @if(in_array(view()->yieldContent('page', 'home'), ['home', 'ubicacion'], true))
        <link rel="stylesheet" href="/vendor/leaflet/leaflet.css?v={{ filemtime(public_path('vendor/leaflet/leaflet.css')) }}">
    @endif
</head>
<body data-page="@yield('page', 'home')">
@include('partials.header')

<main>
    @yield('content')
</main>

@include('partials.footer')

<button type="button" class="to-top" aria-label="Volver arriba">↑</button>
@if(in_array(view()->yieldContent('page', 'home'), ['home', 'ubicacion'], true))
    <script src="/vendor/leaflet/leaflet.js?v={{ filemtime(public_path('vendor/leaflet/leaflet.js')) }}" defer></script>
    <script src="/js/home-map.js?v={{ filemtime(public_path('js/home-map.js')) }}" defer></script>
@endif
@if(view()->yieldContent('page', 'home') === 'menu' && filled(site_content()->menu_pdf_path))
    <script src="/vendor/pdfjs/pdf.min.js?v={{ filemtime(public_path('vendor/pdfjs/pdf.min.js')) }}" defer></script>
    <script src="/js/menu-book.js?v={{ filemtime(public_path('js/menu-book.js')) }}" defer></script>
@endif
<script src="/js/app.js?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</body>
</html>
