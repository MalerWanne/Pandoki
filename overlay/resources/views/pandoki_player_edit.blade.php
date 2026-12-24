@extends('layout')
@section('title','Spieler bearbeiten')
@section('content')
<div class="section-head"><div><h1>Spieler bearbeiten</h1><p>{{ $player->name }} · Account #{{ $player->id }}</p></div><a class="button small" href="{{ route('pandoki.players.index') }}">Spielerliste</a></div>
@if(session('success'))<p class="notice" role="status">{{ session('success') }}</p>@endif
<div class="admin-editor-grid">
<section class="panel"><h2>Spielerdaten</h2>
<form method="post" action="{{ route('pandoki.players.update',$player) }}" class="admin-edit-form">@csrf
<input type="hidden" name="fingerprint" value="{{ $fingerprint }}">
<label>Spielername<input name="name" value="{{ old('name',$fields['name']) }}" required maxlength="20" minlength="3"></label>
<label>Rang<select name="role" required>@foreach($roles as $key=>$rank)<option value="{{ $key }}" @selected(old('role',$fields['role'])===$key)>{{ $rank['label'] }}</option>@endforeach</select></label>
@if($player->role==='founder')<p class="muted">Der OWNER-Rang ist geschützt. Änderungen der Owner-Rolle sind nur über die private Serverkonsole möglich.</p>@endif
<div class="admin-edit-check"><label><input type="hidden" name="is_beta_tester" value="0"><input type="checkbox" name="is_beta_tester" value="1" @checked(old('is_beta_tester',$fields['is_beta_tester']))> BETA-Tag</label>
<label><input type="hidden" name="is_premium" value="0"><input type="checkbox" name="is_premium" value="1" @checked(old('is_premium',$fields['is_premium']))> PREM-Tag</label></div>
@if($profile)
@if($profile->avatar_created_at)<label>Grundlook<select name="avatar_style"><option value="">Unverändert</option>@foreach(config('pandoki.styles') as $k=>$label)<option value="{{ $k }}" @selected(old('avatar_style',$fields['avatar_style'])===$k)>{{ is_array($label)?($label['label']??$k):$label }}</option>@endforeach</select></label>@endif
<div class="admin-edit-fields"><label>Credits<input type="number" name="coins" min="0" max="1000000" value="{{ old('coins',$fields['coins']) }}" required></label>
<label>XP<input type="number" name="experience" min="0" max="1000000" value="{{ old('experience',$fields['experience']) }}" required></label></div>
<p class="muted">Das Level wird aus den XP berechnet. Aktive Spieler können deine Änderungen zwischenzeitlich überholen; lade im Konfliktfall neu.</p>
@endif
<label>Grund der Änderung<input name="reason" minlength="5" maxlength="160" required placeholder="z. B. Namen korrigiert"></label>
<button class="button" type="submit">Änderungen speichern</button>
</form></section>
<aside class="panel"><h2>Clubmitgliedschaft</h2><p>@if($club['active'])<strong class="club-player-name"><span class="pdki" data-pdk-icon="medal" aria-hidden="true"></span>Aktiv</strong><br>{{ $club['lifetime']?'Lebenslang':$club['expires_at'] }}@else Keine aktive Clubmitgliedschaft @endif</p><p>PREM und CLUB sind unabhängig. Zahlungsfreischaltungen werden hier nicht bearbeitet. Passwörter und E-Mail-Adressen werden nicht angezeigt.</p></aside>
</div>
<section class="panel"><h2>Änderungsprotokoll</h2>
@forelse($history as $entry)
@php($before=json_decode($entry->before,true)??[])
@php($after=json_decode($entry->after,true)??[])
<article class="admin-audit"><strong>{{ $entry->name??'Entfernter Account' }} · {{ $entry->created_at }}</strong><p>{{ $entry->reason }}</p>
<ul>@foreach($after as $key=>$value)@if(($before[$key]??null)!==$value)<li>{{ $key }}: {{ is_bool($before[$key]??null)?(($before[$key]??false)?'Ja':'Nein'):($before[$key]??'—') }} → {{ is_bool($value)?($value?'Ja':'Nein'):($value??'—') }}</li>@endif @endforeach</ul></article>
@empty<p>Keine gespeicherten Änderungen.</p>@endforelse
</section>
@endsection
