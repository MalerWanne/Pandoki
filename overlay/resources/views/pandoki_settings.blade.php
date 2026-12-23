@extends('layout')
@section('title','Beta-Einstellungen')
@section('content')
<div class="section-head"><div><h1>Beta-Einstellungen</h1><p>Steuere den Zugang für neue Accounts.</p></div><a class="button small" href="{{ route('admin') }}">Verwaltung</a></div>
@if(session('settings_status'))<p class="notice">{{ session('settings_status') }}</p>@endif
<div class="admin-editor-grid"><section class="panel beta-settings"><h2>Registrierung</h2><p class="beta-access"><strong>{{ $required?'✦ Geschlossene Beta aktiv':'Offene Registrierung (sofern in .env aktiviert)' }}</strong></p>
<form method="post" class="admin-edit-form" action="{{ route('pandoki.settings.update') }}">@csrf
<label>Beta-Code bei Registrierung erforderlich<select name="beta_required"><option value="0" @selected(!$required)>Nein</option><option value="1" @selected($required)>Ja</option></select></label>
<label>Neuen BETA-CODE festlegen<input name="new_code" type="password" minlength="8" maxlength="64" autocomplete="new-password" placeholder="{{ $hasCode?'Code bereits hinterlegt – leer lassen, um ihn zu behalten':'Mindestens 8 Zeichen' }}"></label>
<p>Der Code wird nicht im Klartext gespeichert oder erneut angezeigt. Wenn du ihn änderst, gilt der neue Code ab sofort. Bereits registrierte Tester behalten ihr Abzeichen.</p>
<button class="button">Einstellungen speichern</button>
</form></section><aside class="panel"><h2><span class="pdki" data-pdk-icon="star" aria-hidden="true"></span>BETA TESTER</h2><p>Wer sich während der geschlossenen Beta mit richtigem Code registriert, erhält automatisch den Beta-Tester-Status. Vorhandene Accounts lassen sich in der Spielerverwaltung kennzeichnen.</p><p>Nur OWNER und ADMIN dürfen den Code ändern. Die globale Registrierungsfreigabe in der .env bleibt unabhängig davon.</p></aside></div>
<section class="panel"><h2>Änderungsprotokoll</h2>
@forelse($history as $a)<p>{{ $a->created_at }} · {{ $a->name??'Entfernter Account' }} · {{ $a->beta_required?'Codepflicht an':'Codepflicht aus' }}{{ $a->code_rotated?' · Code neu gesetzt':'' }}</p>@empty<p>Keine Änderungen.</p>@endforelse
</section>
@endsection
