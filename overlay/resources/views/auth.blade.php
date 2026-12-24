@extends('layout')
@section('title', $mode === 'register' ? 'Panda erstellen' : 'Anmelden')
@section('content')
<div class="account-grid">
  <div class="account-intro"><span class="eyebrow">Pandoki</span><h1>{{ $mode === 'register' ? 'Dein Abenteuer beginnt.' : 'Schön, dass du da bist.' }}</h1><p>Deine Lichtung wartet auf dich. Dein Spielername ist sichtbar, deine E-Mail-Adresse bleibt privat.</p></div>
  <section class="panel form-panel">
    @if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
    <h2>{{ $mode === 'register' ? 'Account erstellen' : 'Anmelden' }}</h2>
    <form method="POST" action="{{ $mode === 'register' ? route('register') : route('login') }}">
      @csrf
      @if ($mode === 'register')
      <label for="name">Spielername</label>
      <input id="name" name="name" required minlength="3" maxlength="20" pattern="[A-Za-z0-9_]+" autocomplete="nickname" value="{{ old('name') }}">
      <small>3–20 Zeichen: Buchstaben, Zahlen und Unterstriche.</small>
      @if (\App\Support\PandokiBeta::required())
      <div class="beta-access"><strong><span class="pdki" data-pdk-icon="star" aria-hidden="true"></span>Geschlossene Beta</strong><p>Du benötigst einen Einladungscode vom Pandoki-Team. Nach erfolgreicher Registrierung erhältst du das Beta-Tester-Abzeichen.</p>
      <label for="beta_code">BETA-CODE</label>
      <input id="beta_code" type="password" name="beta_code" required minlength="8" maxlength="64" autocomplete="off" spellcheck="false">
      </div>
      @endif
      @endif
      @if ($mode === 'register')
      <label for="email">E-Mail-Adresse</label>
      <input type="email" name="email" id="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255">
      @else
      <label for="email">Spielername oder E-Mail-Adresse</label>
      <input type="text" name="email" id="email" value="{{ old('email') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required maxlength="255">
      @endif
      <label for="password">Passwort</label>
      <div class="password-field"><input type="password" id="password" name="password" required autocomplete="{{ $mode === 'register' ? 'new-password' : 'current-password' }}" @if($mode === 'register') minlength="8" maxlength="72" @endif><button type="button" class="password-toggle" data-password-toggle="password" aria-label="Passwort anzeigen" aria-pressed="false">Anzeigen</button></div>
      @if ($mode === 'register')
      <small>Mindestens 8 Zeichen. Verwende ein eigenes, starkes Passwort.</small>
      <label for="password_confirmation">Passwort wiederholen</label>
      <div class="password-field"><input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" minlength="8" maxlength="72"><button type="button" class="password-toggle" data-password-toggle="password_confirmation" aria-label="Passwort anzeigen" aria-pressed="false">Anzeigen</button></div>
      @else
      <label class="checkbox"><input type="checkbox" name="remember"> Angemeldet bleiben</label>
      @if(config('pandoki_auth.password_reset_enabled'))<a class="forgot-password" href="{{ route('password.request') }}">Passwort vergessen?</a>@endif
      @endif
      <button class="button full" type="submit">{{ $mode === 'register' ? 'Account erstellen' : 'Anmelden' }}</button>
    </form>
    @if ($mode === 'register') <p class="form-link">Schon dabei? <a href="{{ route('login') }}">Anmelden</a></p>
    @elseif(Route::has('register')) <p class="form-link">Noch keinen Account? <a href="{{ route('register') }}">Registrieren</a></p>@endif
  </section>
</div>
@endsection

@push('scripts')
<script src="{{ asset('pandoki/auth-password.js') }}?v=26.2" defer></script>
@endpush
