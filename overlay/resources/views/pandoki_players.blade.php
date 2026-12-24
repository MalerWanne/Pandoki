@extends('layout')
@section('title','Spielerverwaltung')
@section('content')
<div class="section-head"><div><h1>Spielerverwaltung</h1><p>{{ $viewer->role==='founder'?'Als Owner kannst du alle Spieler einschließlich deines eigenen Accounts bearbeiten.':'Bearbeite Spieler, deren Rang unter deinem liegt.' }}</p></div><a class="button small" href="{{ route('admin') }}">Verwaltung</a></div>
<section class="panel">
<form method="get" action="{{ route('pandoki.players.index') }}" class="friend-search">
 <input name="q" value="{{ $q }}" maxlength="20" placeholder="Spielername suchen" aria-label="Spielername">
 <button class="button" type="submit"><span class="pdki" data-pdk-icon="search" aria-hidden="true"></span>Suchen</button><a class="button small" href="{{ route('pandoki.players.index') }}">Zurücksetzen</a>
</form>
<div class="table-wrap"><table><thead><tr><th>Spieler</th><th>Rang</th><th>Tags</th><th>Aktion</th></tr></thead><tbody>
@forelse($players as $p)
@php($club = in_array($p->id,$clubIds))
<tr><td><strong class="{{ $club?'club-player-name':($p->is_beta_tester?'beta-player-name':'') }}">@if($club)<span class="pdki" data-pdk-icon="medal" aria-hidden="true"></span>@endif @if($p->is_beta_tester)<span class="pdki" data-pdk-icon="star" aria-hidden="true"></span>@endif {{ $p->name }}</strong><small> #{{ $p->id }}</small></td><td>{{ \App\Support\PandokiRanks::RANKS[$p->role]['label']??$p->role }}</td><td>@if($p->is_beta_tester)<span class="rank-tag rank-beta"><span class="pdki" data-pdk-icon="BETA" aria-hidden="true"></span>BETA</span> @endif @if($p->is_premium)<span class="rank-tag rank-prem"><span class="pdki" data-pdk-icon="PREM" aria-hidden="true"></span>PREM</span> @endif @if($club)<span class="rank-tag rank-club"><span class="pdki" data-pdk-icon="CLUB" aria-hidden="true"></span>CLUB</span>@endif</td>
<td>@if($viewer->role==='founder'||\App\Support\PandokiRanks::canActOn($viewer,$p))<a class="button small" href="{{ route('pandoki.players.edit',$p) }}">{{ $p->id===$viewer->id?'Mein Account':'Bearbeiten' }}</a>@else Geschützt @endif</td></tr>
@empty<tr><td colspan="4">Keine Spieler gefunden.</td></tr>@endforelse
</tbody></table></div>
<div class="admin-page-nav">@if($players->previousPageUrl())<a class="button small" href="{{ $players->previousPageUrl() }}">Zurück</a>@endif <span>Seite {{ $players->currentPage() }} von {{ $players->lastPage() }}</span> @if($players->nextPageUrl())<a class="button small" href="{{ $players->nextPageUrl() }}">Weiter</a>@endif</div>
</section>
@endsection
