<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title') · Pandoki</title>
<link rel="stylesheet" href="{{ asset('pandoki/pandoki.css') }}?v=1.0.0-beta.27">
@stack('styles')
</head>
<body class="@yield('body_class')">
<header class="topbar">
  <nav class="shell nav" aria-label="Hauptnavigation">
    <a class="brand" href="{{ route('home') }}"><span class="brand-leaf" aria-hidden="true"><i></i></span><span>pandoki<span class="brand-suffix">.de</span></span></a>
    <div class="navlinks">
      <a @if(request()->routeIs('home')) aria-current="page" @endif href="{{ route('home') }}">Startseite</a>
      @auth
        <a @if(request()->routeIs('dashboard','character')) aria-current="page" @endif href="{{ route('dashboard') }}">Mein Panda</a>
        @can('manage-pandoki')<a href="{{ route('admin') }}">Verwaltung</a>@endcan
        @can('moderate-pandoki')<a href="{{ route('pandoki.reports') }}">Teamzentrale</a>@endcan
        <a href="{{ route('pandoki.club') }}">Club</a>
        <a class="button small" href="{{ route('worlds') }}">Spielen</a>
        <form action="{{ route('logout') }}" method="POST">@csrf<button class="nav-button">Abmelden</button></form>
      @else
        <a @if(request()->routeIs('login')) aria-current="page" @endif href="{{ route('login') }}">Einloggen</a>
        @if (Route::has('register') && config('pandoki.registration_open'))<a class="button small" href="{{ route('register') }}">Panda erstellen</a>@endif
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
<footer class="portal-footer"><div class="shell foot"><span><strong>Pandoki</strong> · Ein unabhängiges Spieleprojekt</span><span>Island Life 1.0.0-beta.27</span></div></footer>
@stack('scripts')
</body>
</html>
