@extends('layout')
@section('title','Willkommen in Pandoki')
@section('content')
<section class="portal-hero" aria-labelledby="welcome">
  <img class="portal-landscape" src="{{ asset('pandoki/art/portal.png') }}" alt="Drei Panda-Freunde entdecken ein Bambusdorf">
  <div class="welcome-board">
    <div>
      <h1 id="welcome">Willkommen in Pandoki!</h1>
      <p>Hinter den Bambusbäumen wartet dein nächstes Abenteuer.</p>
    </div>
    <div class="welcome-actions">
      @auth <a class="button play-button" href="{{ route('worlds') }}">Losspielen <span aria-hidden="true">▶</span></a>
      @else
        @if (Route::has('register') && config('pandoki.registration_open'))<a class="button play-button" href="{{ route('register') }}">Panda erstellen <span aria-hidden="true">▶</span></a>
        @else <span class="closed-note">Geschlossene Testphase</span>@endif
        <a class="button pale-button" href="{{ route('login') }}">Einloggen</a>
      @endauth
    </div>
  </div>
</section>
<div class="portal-columns">
  <section class="portal-card">
    <h2 class="card-heading"><span class="heading-icon">✿</span> Dein Abenteuer</h2>
    <div class="card-body">
      <div class="feature-list">
        <div><span class="leaf-bullet"></span><p><strong>Dein eigener Panda</strong><small>Wähle deinen Look und gestalte deine Identität.</small></p></div>
        <div><span class="leaf-bullet"></span><p><strong>Eine Welt zum Entdecken</strong><small>Erkunde die ganze Insel, finde Schätze und sammle Münzen.</small></p></div>
        <div><span class="leaf-bullet"></span><p><strong>Gemeinsam unterwegs</strong><small>Triff andere Pandas und begrüße sie mit Emotes.</small></p></div>
      </div>
    </div>
  </section>
  <section class="portal-card news-card">
    <h2 class="card-heading"><span class="heading-icon">◈</span> Neues aus der Lichtung</h2>
    <div class="card-body news-content">
      <img src="{{ asset('pandoki/art/island.png') }}" alt="Bambuslichtung">
      <div><small>ADVENTURE BETA · 1.0.0</small><h3>Die Insel öffnet ihre Tore!</h3><p>Acht Außengebiete, dein eigenes Baumhaus, kleine Dokis, Freundschaften und Minispiele warten auf dich.</p><a class="secondary" href="{{ auth()->check() ? route('worlds') : route('login') }}">Zur Spielwelt</a></div>
    </div>
  </section>
</div>
@endsection
