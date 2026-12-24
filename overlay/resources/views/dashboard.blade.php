@extends('layout')
@section('title','Mein Panda')
@section('content')
<div class="section-head"><div><span class="eyebrow">Dein Spielerprofil</span><h1>Hallo, {{ auth()->user()->name }}!</h1></div><span class="pill">{{ ['founder'=>'Founder','administrator'=>'Administrator','developer'=>'Developer','game_master'=>'Game Master','game_assistant'=>'Game Assistant','helper'=>'Helper','player'=>'Spieler'][auth()->user()->role] ?? 'Spieler' }}</span></div>
<div class="dashboard-grid">
  <section class="panel character-card">
    <div class="panda-portrait illustrated-portrait"><canvas width="220" height="180" data-avatar-style="{{ $profile->avatar_style }}" aria-label="Panda-Charakter"></canvas></div>
    <h2>{{ auth()->user()->name }}</h2><div class="rank-tags profile-tags">@foreach(\App\Support\PandokiRanks::tags(auth()->user()) as $tag)<span class="rank-tag rank-{{ strtolower($tag) }}"><span class="pdki" data-pdk-icon="{{ $tag }}" aria-hidden="true"></span>{{ $tag }}</span>@endforeach</div>
    <p>{{ $profile->avatar_created_at ? config('pandoki.styles.'.$profile->avatar_style.'.label','Panda') : 'Dein Charakter wurde noch nicht erstellt.' }}</p>
    <a class="button full" href="{{ $profile->avatar_created_at ? route('worlds') : route('character') }}">{{ $profile->avatar_created_at ? 'Spielwelt betreten' : 'Panda gestalten' }}</a>
  </section>
  <section>
    <div class="stats">
      <div class="panel stat"><span><span class="pdki" data-pdk-icon="medal" aria-hidden="true"></span>Level</span><strong>{{ $profile->level }}</strong></div>
      <div class="panel stat"><span><span class="pdki" data-pdk-icon="star" aria-hidden="true"></span>Erfahrung</span><strong>{{ $profile->experience }} <small>XP</small></strong></div>
      <div class="panel stat"><span><span class="pdki" data-pdk-icon="coin" aria-hidden="true"></span>Münzen</span><strong class="gold">{{ $profile->coins }}</strong></div>
    </div>
    <div class="panel progress-panel"><h2>Dein Fortschritt</h2><p>Erkunde die Insel, erledige Quests und sammle Erfahrung. In der Spielwelt findest du deine Aufgaben und Erfolge.</p><progress value="{{ $profile->experience % 25 }}" max="25"></progress><small>{{ $profile->experience % 25 }} / 25 XP zum nächsten Level</small></div>
    @if(auth()->user()->is_beta_tester || auth()->user()->is_premium)<div class="panel"><h2>Mitgliedschaften</h2>@if(auth()->user()->is_beta_tester)<span class="rank-tag rank-beta"><span class="pdki" data-pdk-icon="star" aria-hidden="true"></span>BETA TESTER</span>@endif @if(auth()->user()->is_premium)<span class="pill">Premium</span>@endif</div>@endif
  </section>
</div>
@endsection

@push('scripts')<script src="{{ asset('pandoki/world.js') }}?v=1.0.0-beta.3" defer></script>@endpush
