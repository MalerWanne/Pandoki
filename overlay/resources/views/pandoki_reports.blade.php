@extends('layout')
@section('title','Teamzentrale')
@section('body_class','moderation-page')
@section('content')
@php
$tabs=['overview'=>'Übersicht','chat'=>'Chatverlauf','players'=>'Spieler','credits'=>'Credits','audit'=>'Aktionsprotokoll'];
$reasonLabels=['harassment'=>'Belästigung','personal'=>'Persönliche Daten','spam'=>'Spam','other'=>'Sonstiges','name'=>'Unpassender Name','event'=>'Event','support'=>'Support','contest'=>'Wettbewerb','compensation'=>'Entschädigung'];
@endphp
<div class="mod-shell">
<header class="mod-hero"><div><span class="mod-kicker">PANDOKI · TEAM</span><h1>Teamzentrale</h1><p>Spieler unterstützen, Meldungen bearbeiten und die Insel freundlich halten.</p></div><div class="mod-identity"><strong>{{ $actor->name }}</strong><div class="rank-tags">@foreach(\App\Support\PandokiRanks::tags($actor) as $tag)<span class="rank-tag rank-{{ strtolower($tag) }}"><span class="pdki" data-pdk-icon="{{ $tag }}" aria-hidden="true"></span>{{ $tag }}</span>@endforeach</div></div></header>
@if(session('moderation_status'))<p class="mod-success" role="status">{{ session('moderation_status') }}</p>@endif
<div class="mod-metrics"><article><small>Offene Chatmeldungen</small><strong>{{ $openChats }}</strong><span>Chat</span></article><article><small>Offene Spielermeldungen</small><strong>{{ $openPlayers }}</strong><span>Spieler</span></article><article><small>Aktive Chat-Sperren</small><strong>{{ $activeMutes }}</strong><span>Kommunikation</span></article><article><small>Pandas online</small><strong>{{ $online }}</strong><span>Aktuell aktiv</span></article></div>
<a class="button small" href="{{ route('pandoki.team.live') }}">Live-Events, Support & Spieleraktionen →</a>
<nav class="mod-tabs" aria-label="Moderationsbereiche">@foreach($tabs as $key=>$name)<a href="{{ route('pandoki.reports',['tab'=>$key]) }}" @if($tab===$key) aria-current="page" @endif>{{ $name }}</a>@endforeach</nav>
@if($tab==='overview')
<section class="mod-card"><header><h2>Offene Chatmeldungen</h2><p>Älteste Meldungen zuerst. Verborgene Nachrichten verschwinden aus dem Spielchat.</p></header>
@forelse($chatReports as $r)
<article class="mod-report"><div class="mod-report-info"><strong>{{ $r->sender_name }}</strong><span class="mod-chip">{{ $reasonLabels[$r->reason]??$r->reason }}</span><small>Gemeldet von {{ $r->reporter_name }} · {{ config('adventure.regions.'.$r->region.'.name',$r->region) }} · {{ $r->created_at }}</small><blockquote>{{ $r->body }}</blockquote></div>
@if(\App\Support\PandokiRanks::canActOn($actor,(object)['id'=>$r->sender_id,'role'=>$r->sender_role]))
<form class="mod-actions" method="POST" action="{{ route('pandoki.chat.reports.resolve',$r->id) }}">@csrf<select name="decision" aria-label="Entscheidung"><option value="dismiss">Meldung verwerfen</option><option value="hide">Nachricht verbergen</option><option value="mute15">Verbergen + 15 Min. stumm</option><option value="mute60">Verbergen + 1 Std. stumm</option><option value="mute1440">Verbergen + 24 Std. stumm</option></select><button class="mod-primary">Ausführen</button></form>
@else <span class="mod-chip">Höhere Berechtigung erforderlich</span>@endif
</article>
@empty <p class="mod-empty">Keine offenen Chatmeldungen.</p>@endforelse
</section>
<section class="mod-card"><header><h2>Spielermeldungen</h2><p>Gemeldete Spielerprofile und Verhaltensverstöße.</p></header>
@forelse($reports as $r)
<article class="mod-report"><div class="mod-report-info"><strong>{{ $r->target_name }}</strong><span class="mod-chip">{{ $reasonLabels[$r->reason]??$r->reason }}</span><small>Gemeldet von {{ $r->reporter_name }} · {{ $r->created_at }}</small></div>
@if(\App\Support\PandokiRanks::canActOn($actor,(object)['id'=>$r->target_id,'role'=>$r->target_role]))
<form class="mod-actions" method="POST" action="{{ route('pandoki.reports.resolve',$r->id) }}">@csrf<select name="decision" aria-label="Entscheidung"><option value="dismiss">Verwerfen</option><option value="mute">24 Stunden Chat-Sperre</option></select><button class="mod-primary">Ausführen</button></form>
@else <span class="mod-chip">Höhere Berechtigung erforderlich</span>@endif</article>
@empty <p class="mod-empty">Keine offenen Spielermeldungen.</p>@endforelse
</section>
@elseif($tab==='chat'||$tab==='players')
<section class="mod-card"><header><h2>{{ $tabs[$tab] }}</h2><p>{{ $tab==='chat'?'Letzte 60 Nachrichten der vergangenen 24 Stunden, einschließlich verborgener Nachrichten.':'Online-Spieler und aktive Chat-Sperren. Suche auch nach Spielern, die offline sind.' }}</p></header>
<form class="mod-search" method="GET" action="{{ route('pandoki.reports') }}"><input type="hidden" name="tab" value="{{ $tab }}"><input name="player" maxlength="20" value="{{ $search }}" placeholder="Exakter Spielername" aria-label="Spielername"><button class="mod-primary">Suchen</button><a href="{{ route('pandoki.reports',['tab'=>$tab]) }}">Zurücksetzen</a></form>
@if($tab==='chat')
@forelse($messages as $m)
<article class="mod-report"><div class="mod-report-info"><strong>{{ $m->name }}</strong><span class="rank-tags">@foreach(\App\Support\PandokiRanks::tags($m) as $tag)<span class="rank-tag rank-{{ strtolower($tag) }}"><span class="pdki" data-pdk-icon="{{ $tag }}" aria-hidden="true"></span>{{ $tag }}</span>@endforeach</span><small>{{ $m->created_at }} · {{ config('adventure.regions.'.$m->region.'.name',$m->region) }}</small><blockquote>{{ $m->body }}</blockquote></div>
@if($m->hidden_at)<span class="mod-chip">Verborgen</span>@elseif(\App\Support\PandokiRanks::canActOn($actor,(object)['id'=>$m->sender_id,'role'=>$m->role]))<form method="POST" action="{{ route('pandoki.chat.hide',$m->id) }}">@csrf<button class="mod-secondary">Verbergen</button></form>@endif</article>
@empty <p class="mod-empty">Keine Nachrichten gefunden.</p>@endforelse
@else
@forelse($players as $p)
<article class="mod-report"><div class="mod-report-info"><strong>{{ $p->name }}</strong><span class="rank-tags">@foreach(\App\Support\PandokiRanks::tags($p) as $tag)<span class="rank-tag rank-{{ strtolower($tag) }}"><span class="pdki" data-pdk-icon="{{ $tag }}" aria-hidden="true"></span>{{ $tag }}</span>@endforeach</span><small>Level {{ $p->level }} · {{ $p->coins }} Credits · {{ $p->region??'Offline' }}</small>@if($p->muted_until && \Carbon\Carbon::parse($p->muted_until)->isFuture())<span class="mod-chip">Stumm bis {{ $p->muted_until }}</span>@endif</div>
@if(\App\Support\PandokiRanks::canActOn($actor,$p))
<form class="mod-actions" method="POST" action="{{ route('pandoki.players.moderate',$p->id) }}">@csrf<select name="decision" aria-label="Chat-Sperre"><option value="mute15">15 Min. stumm</option><option value="mute60">1 Std. stumm</option><option value="mute1440">24 Std. stumm</option><option value="unmute">Sperre aufheben</option></select><select name="reason" aria-label="Grund"><option value="spam">Spam</option><option value="harassment">Belästigung</option><option value="personal">Persönliche Daten</option><option value="other">Sonstiges</option></select><button class="mod-primary">Anwenden</button></form>
@endif</article>
@empty <p class="mod-empty">Keine passenden Spieler.</p>@endforelse
@endif</section>
@elseif($tab==='credits')
<div class="mod-credit-grid"><section class="mod-card"><header><h2>Credits vergeben</h2><p>Gutschriften werden protokolliert und landen direkt im Spielerkonto.</p></header>
<form class="mod-credit-form" method="POST" action="{{ route('pandoki.credits') }}">@csrf
<input type="hidden" name="request_key" value="{{ \Illuminate\Support\Str::uuid() }}">
<label>Spielername<input name="player" minlength="3" maxlength="20" required value="{{ old('player') }}" placeholder="Exakter Panda-Name"></label>
<label>Credits<input name="amount" type="number" min="1" max="{{ min($limits['per_grant'],max(1,$limits['per_day']-$spent)) }}" required value="{{ old('amount') }}" placeholder="Zum Beispiel 50"></label>
<label>Grund<select name="reason" required><option value="event">Event-Belohnung</option><option value="support">Support</option><option value="contest">Wettbewerb</option><option value="compensation">Entschädigung</option></select></label>
<button class="mod-primary" @disabled($spent >= $limits['per_day'])>Credits gutschreiben</button>
</form></section><aside class="mod-card mod-budget"><h2>Dein Tagesbudget</h2><strong>{{ max(0,$limits['per_day']-$spent) }} <small>Credits übrig</small></strong><progress value="{{ min($spent,$limits['per_day']) }}" max="{{ $limits['per_day'] }}"></progress><p>{{ $spent }} / {{ $limits['per_day'] }} heute vergeben</p><p>Maximal {{ $limits['per_grant'] }} pro Gutschrift. Keine Gutschriften an dich selbst oder gleich-/höhergestellte Teammitglieder. Das Budget erneuert sich um Mitternacht deutscher Zeit.</p></aside></div>
@elseif($tab==='audit')
<section class="mod-card"><header><h2>Aktionsprotokoll</h2><p>Letzte 60 Moderationsaktionen und Credits-Gutschriften.</p></header>
<div class="table-wrap"><table class="mod-table"><thead><tr><th>Zeit</th><th>Teammitglied</th><th>Spieler</th><th>Aktion</th><th>Grund</th><th>Credits</th></tr></thead><tbody>
@forelse($audit as $a)<tr><td>{{ $a->created_at }}</td><td>{{ $a->actor_name }}</td><td>{{ $a->subject_name }}</td><td>{{ $a->kind }}</td><td>{{ $reasonLabels[$a->reason]??$a->reason }}</td><td>{{ $a->amount??'–' }}</td></tr>@empty<tr><td colspan="6">Noch keine Aktionen.</td></tr>@endforelse
</tbody></table></div></section>
@endif
</div>
@endsection
@push('scripts')
<script src="{{ asset('pandoki/team-embed.js') }}?v=1.0.0-beta.3" defer></script>
@endpush
