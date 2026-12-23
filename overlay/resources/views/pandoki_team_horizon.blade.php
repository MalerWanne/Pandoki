@extends('layout')
@section('title','Live-Teamzentrale')
@section('body_class','moderation-page')
@section('content')
<div class="mod-shell">
<header class="mod-hero"><div><h1>Live-Teamzentrale</h1><p>Events, betreute Spieleraktionen und private Supporttickets.</p></div><a class="button small" href="{{ route('pandoki.team.tools') }}">Insel-Leitstelle</a><a class="button small" href="{{ route('pandoki.reports') }}">Moderation</a></header>
@if(session('moderation_status'))<p class="mod-success">{{ session('moderation_status') }}</p>@endif
<div class="admin-editor-grid"><section class="mod-card"><h2>Insel-Event starten</h2><p>Die Durchsage erscheint automatisch in der Spielwelt. Pro Spieler eine kleine Tagesbelohnung.</p>
<form class="admin-edit-form" method="post" action="{{ route('pandoki.team.event') }}">@csrf
<label>Event<select name="kind">@foreach($config['events'] as $k=>$e)<option value="{{ $k }}">{{ $e['name'] }}</option>@endforeach</select></label>
<label>Gebiet<select name="region">@foreach($config['event_regions'] as $k)<option value="{{ $k }}">{{ config('adventure.regions.'.$k.'.name') }}</option>@endforeach</select></label>
<label>Dauer<select name="duration"><option value="10">10 Minuten</option><option value="15">15 Minuten</option><option value="30">30 Minuten</option></select></label><button class="mod-primary">Starten</button></form>
</section><section class="mod-card"><h2>Event-Protokoll</h2>
@forelse($events as $e)<article class="admin-audit"><strong>{{ $config['events'][$e->kind]['name'] }}</strong><p>{{ config('adventure.regions.'.$e->region.'.name') }} · bis {{ $e->ends_at }}</p>
@if(!$e->cancelled_at && \Carbon\Carbon::parse($e->ends_at)->isFuture())
@if($e->actor_id==$actor->id || in_array($actor->role,['founder','administrator']))<form method="post" action="{{ route('pandoki.team.stop',$e->id) }}">@csrf<button class="button small">Beenden</button></form>@endif
@else <small>Beendet</small>@endif
</article>@empty<p>Noch keine Events.</p>@endforelse</section></div>
<section class="mod-card"><h2>Spieler inspizieren</h2>
<form method="get" class="friend-search"><input name="q" value="{{ $q }}" placeholder="Spielername suchen" aria-label="Spielername"><button class="button small">Suchen</button></form>
@foreach($players as $p)<article class="mod-report"><div class="mod-report-info"><strong>{{ $p->name }} · {{ $p->role }}</strong><p>Level {{ $p->level }} · {{ $p->experience }} XP · {{ $p->coins }} Credits · {{ config('adventure.regions.'.$p->region.'.name','Offline / unbekannt') }}</p></div>
@if(\App\Support\PandokiRanks::canActOn($actor,$p))
<form class="admin-edit-form" method="post" action="{{ route('pandoki.team.player',$p->id) }}">@csrf<label>Aktion<select name="kind"><option value="relocate">Zur Lichtung teleportieren</option><option value="gift">Normalen Gegenstand verschenken</option></select></label>
<label>Gegenstand (nur für Geschenk)<select name="item"><option value="">Auswählen</option>@foreach($items as $k=>$item)<option value="{{ $k }}">{{ $item['name'] }}</option>@endforeach</select></label><label>Grund<input name="reason" minlength="5" maxlength="32" required></label><button class="mod-primary">Ausführen</button></form>
@endif</article>@endforeach
<div class="admin-page-nav">@if($players->previousPageUrl())<a href="{{ $players->previousPageUrl() }}">Zurück</a>@endif Seite {{ $players->currentPage() }} @if($players->nextPageUrl())<a href="{{ $players->nextPageUrl() }}">Weiter</a>@endif</div></section>
<section class="mod-card"><h2>Offene Supporttickets</h2>
@forelse($tickets as $t)<article class="mod-report"><div class="mod-report-info"><strong>{{ $t->name }} · {{ $config['ticket_categories'][$t->category] }}</strong><p>{{ $t->body }}</p></div>
<form method="post" class="admin-edit-form" action="{{ route('pandoki.team.ticket',$t->id) }}">@csrf<label>Private Antwort<textarea name="reply" required minlength="5" maxlength="500"></textarea></label><button class="mod-primary">Antworten und schließen</button></form></article>
@empty<p>Keine offenen Tickets für deinen Rang.</p>@endforelse</section></div>
@endsection
