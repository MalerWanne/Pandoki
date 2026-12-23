@extends('layout')
@section('title',$mode==='request'?'Passwort vergessen':'Neues Passwort')
@section('content')
<div class="account-grid auth-help-grid">
  <div class="account-intro"><h1>{{ $mode==='request'?'Passwort vergessen?':'Neues Passwort' }}</h1><p>@if($mode==='request') Wir senden dir einen Link an die E-Mail-Adresse deines Pandoki-Accounts. @else Wähle ein neues Passwort für deinen Account. @endif</p></div>
  <section class="panel form-panel">
    @if(session('password_status'))<p class="notice" role="status">{{ session('password_status') }}</p>@endif
    @if($mode==='request')
      <h2>Passwort zurücksetzen</h2>
      <form method="post" action="{{ route('password.email') }}">@csrf
        <label for="identifier">Spielername oder E-Mail-Adresse</label>
        <input id="identifier" name="identifier" required maxlength="255" autocomplete="username" value="{{ old('identifier') }}">
        <button type="submit" class="button full">Reset-Link anfordern</button>
      </form>
    @else
      <h2>Neues Passwort festlegen</h2>
      <form method="post" action="{{ route('password.update') }}">@csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">E-Mail-Adresse</label><input id="email" name="email" type="email" autocomplete="email" maxlength="255" value="{{ old('email',$email) }}" required>
        <label for="password">Neues Passwort</label><div class="password-field"><input type="password" id="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required><button type="button" class="password-toggle" data-password-toggle="password" aria-label="Passwort anzeigen" aria-pressed="false">Anzeigen</button></div>
        <small>Mindestens 8 Zeichen. Verwende ein langes, einzigartiges Passwort.</small>
        <label for="password_confirmation">Passwort wiederholen</label><div class="password-field"><input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="8" maxlength="72" required><button type="button" class="password-toggle" data-password-toggle="password_confirmation" aria-label="Passwort anzeigen" aria-pressed="false">Anzeigen</button></div>
        <button class="button full" type="submit">Passwort speichern</button>
      </form>
      <p class="form-link"><a href="{{ route('password.request') }}">Neuen Link anfordern</a></p>
    @endif
    <p class="form-link"><a href="{{ route('login') }}">Zurück zur Anmeldung</a></p>
  </section>
</div>
@endsection
@push('scripts')
<script src="{{ asset('pandoki/auth-password.js') }}?v=26.2" defer></script>
@endpush
