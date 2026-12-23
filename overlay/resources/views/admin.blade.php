@extends('layout')
@section('title','Verwaltung')
@section('content')
<div class="section-head"><div><span class="eyebrow">Geschützter Team-Bereich</span><h1>Pandoki Verwaltung</h1><p>Interne Übersicht. Dazu gehören keine E-Mail-Adressen oder Passwörter.</p></div></div>
<div class="stats admin-stats">
  <div class="panel stat"><span>Accounts</span><strong>{{ $accounts }}</strong></div>
  <div class="panel stat"><span>Pandas erstellt</span><strong>{{ $avatars }}</strong></div>
  <div class="panel stat"><span>Kürzlich aktiv</span><strong>{{ $active }}</strong></div>
</div>
<div class="panel admin-player-banner"><div><h2>Spielerverwaltung</h2><p>Spieler suchen, Ränge, Grundlook, XP und Credits verwalten.</p></div><a class="button" href="{{ route('pandoki.players.index') }}">Spieler bearbeiten →</a></div>
<div class="panel admin-player-banner"><div><h2>Beta & Registrierung</h2><p>Codepflicht und sicherer Einladungs-Code.</p></div><a class="button" href="{{ route('pandoki.settings') }}">Einstellungen →</a></div>
<section class="panel"><h2>Letzte Accounts</h2>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>Spielername</th><th>Rolle</th><th>Erstellt</th></tr></thead><tbody>
@forelse($recent as $user)<tr><td>{{ $user->id }}</td><td>{{ $user->name }}</td><td>{{ $user->role }}</td><td>{{ $user->created_at?->format('d.m.Y') }}</td></tr>
@empty<tr><td colspan="4">Noch keine Accounts.</td></tr>@endforelse
</tbody></table></div>
</section>
@endsection
