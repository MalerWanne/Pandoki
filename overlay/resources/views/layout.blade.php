<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title') · Pandoki</title>
<link rel="stylesheet" href="{{ asset('pandoki/pandoki.css') }}?v=1.0.0-beta.26.4">
<link rel="stylesheet" href="{{ asset('pandoki/icons.css') }}?v=1.0.0-beta.26.4">
</head>
<body class="@yield('body_class')">
<header class="topbar">
  <nav class="shell nav" aria-label="Hauptnavigation">
    <a class="brand" href="{{ route('home') }}"><span class="brand-leaf" aria-hidden="true"><i></i></span><span>pandoki<span class="brand-suffix">.de</span></span></a>
    <div class="navlinks">
      <a @if(request()->routeIs('home')) aria-current="page" @endif href="{{ route('home') }}"><span class="pdki" data-pdk-icon="home" aria-hidden="true"></span>Startseite</a>
      @auth
        <a @if(request()->routeIs('dashboard','character')) aria-current="page" @endif href="{{ route('dashboard') }}"><span class="pdki" data-pdk-icon="wardrobe" aria-hidden="true"></span>Mein Panda</a>
        @can('manage-pandoki')<a href="{{ route('admin') }}"><span class="pdki" data-pdk-icon="gear" aria-hidden="true"></span>Verwaltung</a>@endcan
        @can('moderate-pandoki')<a href="{{ route('pandoki.reports') }}"><span class="pdki" data-pdk-icon="shield" aria-hidden="true"></span>Teamzentrale</a>@endcan
        <a href="{{ route('pandoki.club') }}"><span class="pdki" data-pdk-icon="medal" aria-hidden="true"></span>Club</a>
        <a class="button small" href="{{ route('worlds') }}"><span class="pdki" data-pdk-icon="games" aria-hidden="true"></span>Spielen</a>
        <form action="{{ route('logout') }}" method="POST">@csrf<button class="nav-button"><span class="pdki" data-pdk-icon="door" aria-hidden="true"></span>Abmelden</button></form>
      @else
        <a @if(request()->routeIs('login')) aria-current="page" @endif href="{{ route('login') }}"><span class="pdki" data-pdk-icon="key" aria-hidden="true"></span>Einloggen</a>
        @if (Route::has('register') && config('pandoki.registration_open'))<a class="button small" href="{{ route('register') }}"><span class="pdki" data-pdk-icon="paw" aria-hidden="true"></span>Panda erstellen</a>@endif
      @endauth
    </div>
  </nav>
</header>
<main class="shell main">
  @if ($errors->any())
    <div class="notice error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
  @endif
  @yield('content')
</main>
<footer class="portal-footer"><div class="shell foot"><span><strong>Pandoki</strong> · Ein unabhängiges Spieleprojekt</span><span>Island Life 1.0.0-beta.26.4</span></div></footer>
<script src="{{ asset('pandoki/icons.js') }}?v=1.0.0-beta.26.4" defer></script>
@stack('scripts')
</body>
</html>
