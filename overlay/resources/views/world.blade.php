@extends('layout')
@section('title','Pandoki-Insel')
@section('body_class','game-page immersion-page')
@section('content')
<div class="island-session world-v2 world-v3" id="game-window" aria-label="Pandoki-Spiel">
 <div class="game-surface" id="adventure-stage">
  <canvas id="pandoki-adventure" width="960" height="600" tabindex="0" aria-label="Spielwelt. Klicke, tippe oder nutze Pfeiltasten zur Bewegung."
   data-user-id="{{ auth()->id() }}" data-name="{{ auth()->user()->name }}" data-style="{{ $profile->avatar_style }}"
   data-state="{{ route('world.state') }}" data-move="{{ route('world.move') }}" data-emote="{{ route('world.emote') }}" data-claim="{{ route('world.claim') }}" data-action="{{ route('world.action') }}"
   data-chat="{{ route('world.chat') }}" data-chat-report="{{ route('world.chat.report') }}"></canvas>

  <header class="in-world-hud">
   <div class="hud-location"><span class="pdki" data-pdk-icon="map" aria-hidden="true"></span><div><h1 id="world-name">Bambuslichtung</h1><p id="region-desc">Willkommen auf der Insel</p></div><b id="region-title" class="visually-hidden">Bambuslichtung</b></div>
   <div class="hud-wallet">
    <div class="hud-player"><span id="my-name">{{ auth()->user()->name }}</span><div class="rank-tags" id="my-ranks">@foreach(\App\Support\PandokiRanks::tags(auth()->user()) as $tag)<span class="rank-tag rank-{{ strtolower($tag) }}"> <span class="pdki" data-pdk-icon="{{ $tag }}" aria-hidden="true"></span>{{ $tag }}</span>@endforeach</div></div>
    <div class="hud-pill hud-level"><span>LV</span><strong id="level">{{ $profile->level }}</strong></div>
    <div class="hud-pill hud-money"><span class="pdki" data-pdk-icon="coin" aria-hidden="true">✦</span><strong id="coins">{{ $profile->coins }}</strong></div>
    <button class="hud-mini" id="discover-toggle" type="button" aria-controls="discover-panel" aria-expanded="false" title="Aktivitäten hier"><span class="pdki" data-pdk-icon="compass" aria-hidden="true">✦</span><small>Entdecken</small></button>
    <button class="hud-mini square-control" id="settings-toggle" type="button" aria-controls="settings-panel" aria-expanded="false" aria-label="Spiel-Einstellungen" title="Einstellungen"><span class="pdki" data-pdk-icon="gear" aria-hidden="true">⚙</span></button>
   </div>
  </header>

  <aside class="story-tracker" id="story-tracker" hidden aria-label="Aktueller Auftrag">
   <div><button id="story-book" class="quest-tracker-title" type="button" title="Questbuch öffnen"><span class="pdki" data-pdk-icon="questmark" aria-hidden="true">✦</span> <strong id="tracked-title"></strong></button><p id="tracked-text"></p><small id="tracked-location"></small></div>
   <button id="story-guide" type="button" title="Zum nächsten Questziel" aria-label="Zum nächsten Questziel"><span class="pdki" data-pdk-icon="arrow" aria-hidden="true">➜</span></button>
  </aside>
  <button class="horizon-event" id="horizon-event" hidden type="button" title="Aktuelles Team-Event"></button>
  <aside id="field-station-hud" class="field-game station-hud" hidden aria-live="polite"></aside>
  <div id="field-game" class="field-game" hidden aria-live="polite"></div>
  <div class="world-tooltip" id="world-tooltip" hidden></div>
  <div class="area-shortcuts" id="region-actions"></div>
  <div class="settings-popover inworld-popover" id="settings-panel" hidden aria-label="Einstellungen">
   <h2>Spieleinstellungen</h2>
   <p><span class="connection-dot"></span> <span id="online-count">Verbinde …</span></p>
   <button type="button" class="area-button" id="sound-toggle" aria-pressed="false">Musik aktivieren</button>
   <button type="button" class="area-button" id="fullscreen-toggle">Vollbild / Fenster</button>
   <button type="button" class="area-button" id="help-button">Spielhilfe</button>
   @can('moderate-pandoki')<button id="team-toggle" class="area-button team-control" type="button" data-team-url="{{ route('pandoki.reports') }}">Teamzentrale</button>@endcan
   <a class="exit-world" href="{{ route('worlds') }}">Welt verlassen</a>
  </div>
  <section class="inworld-popover discover-popover" id="discover-panel" hidden aria-labelledby="discover-title">
   <div class="pop-heading"><div><h2 id="discover-title">In der Nähe</h2><p>Klicke auf ein Ziel, um hinzugehen.</p></div><button id="discover-close" type="button" aria-label="Schließen"><span class="pdki" data-pdk-icon="close" aria-hidden="true">×</span></button></div>
   <div id="world-interaction-list" class="world-interaction-list"></div>
  </section>
  <section class="room-chat inworld-popover chat-history" id="room-chat" hidden aria-labelledby="chat-title">
   <header class="pop-heading"><div><h2 id="chat-title">Raumchat</h2><p id="chat-room">Bambuslichtung</p></div><button id="chat-close" type="button" aria-label="Chatverlauf schließen"><span class="pdki" data-pdk-icon="close" aria-hidden="true">×</span></button></header>
   <div id="chat-notice" class="chat-notice">Nachrichten sind nur in deinem Raum sichtbar. Das Team kann Meldungen und Chatverläufe prüfen.</div>
   <div id="chat-log" class="chat-log" role="log" aria-live="polite" aria-label="Chatnachrichten"><div class="chat-empty">Noch keine Nachrichten. Sag Hallo!</div></div>
  </section>
  <div id="chat-picker" class="chat-picker inworld-popover" hidden></div>
  <section id="world-bubble" class="world-bubble" role="region" aria-labelledby="world-bubble-title" hidden>
    <header class="wb-heading"><strong id="world-bubble-title"></strong><button id="world-bubble-close" type="button" aria-label="Gespräch schließen"><span class="pdki" data-pdk-icon="close" aria-hidden="true">×</span></button></header>
    <div id="world-bubble-body" class="wb-body"></div>
  </section>
  <div id="game-dialogue" class="guide adventure-guide" hidden role="region" aria-label="Dialog">
    <div class="guide-medallion" aria-hidden="true"></div><div class="guide-content"><strong id="dialogue-name">Miko</strong><p id="dialogue-text"></p><div class="guide-actions"><button type="button" class="quiet-action" id="dialogue-close">Schließen</button><button type="button" class="mini-action" id="dialogue-next">Weiter ▶</button></div></div>
  </div>
  <div id="room-loading" class="room-loading"><span>Die Insel erwacht …</span></div>

  <div class="panel-shade" id="panel-shade" hidden></div>
  <dialog id="adventure-dialog" class="game-dialog adventure-dialog inworld-dialog" aria-labelledby="panel-title">
   <header class="dialog-heading"><div><small id="panel-subtitle">Pandoki</small><h2 id="panel-title">Inselkarte</h2></div><button type="button" class="close-dialog" id="panel-close" aria-label="Menü schließen"><span class="pdki" data-pdk-icon="close" aria-hidden="true">×</span></button></header>
   <div class="panel-flash" id="panel-message" role="status" hidden></div>
   <div id="panel-content" class="adventure-content"></div>
  </dialog>
  <dialog id="chat-report-dialog" class="game-dialog chat-report-dialog inworld-dialog" aria-labelledby="chat-report-title">
   <header class="dialog-heading"><h2 id="chat-report-title">Nachricht melden</h2><button class="close-dialog" id="report-close" type="button" aria-label="Schließen"><span class="pdki" data-pdk-icon="close" aria-hidden="true">×</span></button></header>
   <form id="chat-report-form" class="chat-report-form"><p>Wähle einen Meldegrund. Das Team prüft die Nachricht.</p><select id="chat-report-reason" aria-label="Meldegrund"><option value="harassment">Belästigung oder Beleidigung</option><option value="personal">Persönliche Daten / Kontaktversuch</option><option value="spam">Spam</option><option value="other">Sonstiges</option></select><button class="menu-btn" type="submit">Meldung senden</button><p id="chat-report-feedback" role="status"></p></form>
  </dialog>
 </div>
 <section id="first-steps" class="first-steps" hidden aria-labelledby="first-steps-title">
  <div class="academy-intro"><span class="academy-guide-label">Lumo · Inselbegleiter</span><strong id="first-steps-title">Willkommen in der Laternenakademie</strong><p id="first-steps-text">Wir lernen gemeinsam die Insel kennen.</p><div class="academy-progress"><progress id="first-steps-progress" max="6" value="0" aria-label="Tutorial-Fortschritt"></progress><span id="first-steps-count">0 / 6</span></div></div>
  <div class="academy-actions"><button type="button" class="menu-btn gold-button" id="first-steps-action">Zum Ziel gehen</button><small id="first-steps-feedback" role="status">25 Credits + 10 XP zum Abschluss.</small></div>
 </section>
 <div class="next-world-strip"><span id="next-hud">Inselzeit</span><button type="button" class="area-button" data-panel="islandlife" disabled>Inselaktivitäten</button><button type="button" id="spectate-exit" hidden>Beobachtung beenden</button><span id="next-notice" hidden role="status"></span></div>
 <div class="touch-controls" aria-label="Touch-Steuerung"><div class="touch-direction"><button type="button" data-step="-90,0" aria-label="Links"><span class="pdki" data-pdk-icon="arrow" aria-hidden="true">←</span></button><button type="button" data-step="0,-75" aria-label="Hoch"><span class="pdki" data-pdk-icon="arrow" aria-hidden="true">↑</span></button><button type="button" data-step="0,75" aria-label="Runter"><span class="pdki" data-pdk-icon="arrow" aria-hidden="true">↓</span></button><button type="button" data-step="90,0" aria-label="Rechts"><span class="pdki" data-pdk-icon="arrow" aria-hidden="true">→</span></button></div><div class="touch-extra"><button type="button" id="touch-jump">Sprung</button><button type="button" id="touch-rotate">Drehen</button><button type="button" id="touch-cancel">Abbruch</button></div></div>
 <nav class="game-command-bar" aria-label="Spielmenü">
  <div class="command-chat">
   <button class="dock-icon chat-history-button" id="chat-toggle" type="button" title="Chatverlauf" aria-label="Chatverlauf" aria-controls="room-chat" aria-expanded="false"><span class="pdki" data-pdk-icon="chat" aria-hidden="true">Chat</span><span class="dock-text">Chat</span></button>
   <button type="button" id="chat-emoji" class="dock-icon" title="Emoji auswählen" aria-label="Emoji auswählen" aria-expanded="false"><span class="pdki" data-pdk-icon="smile" aria-hidden="true">☺</span><span class="dock-text">Emoji</span></button>
   <button type="button" id="chat-presets" class="dock-icon" title="Schnellnachrichten" aria-label="Schnellnachrichten" aria-expanded="false"><span class="pdki" data-pdk-icon="quick" aria-hidden="true">❝</span><span class="dock-text">Schnell</span></button>
   <form id="chat-form" class="dock-compose" autocomplete="off">
    <input id="chat-input" type="text" maxlength="140" placeholder="Schreib etwas …" aria-label="Chatnachricht" disabled><button type="submit" id="chat-send" aria-label="Nachricht senden" title="Senden" disabled><span class="pdki" data-pdk-icon="send" aria-hidden="true">➤</span></button>
   </form>
  </div>
  <div class="command-tools">
   @foreach(['wardrobe'=>'Panda','social'=>'Freunde','emotes'=>'Emotes','quest'=>'Quests','shop'=>'Shop','home'=>'Haus','pet'=>'Dokis','games'=>'Spiele','life'=>'Insel','map'=>'Karte'] as $key=>$name)
    <button class="dock-icon @if($key==='map') dock-map @endif" data-panel="{{ $key }}" type="button" disabled title="{{ $name }}" aria-label="{{ $name }}"><span class="pdki" data-pdk-icon="{{ $key }}" aria-hidden="true"></span><span class="dock-text">{{ $name }}</span></button>
   @endforeach
  </div>
 </nav>
 <div class="game-bottom-line"><span id="game-status" role="status">Verbindung wird aufgebaut …</span><span id="chat-feedback" role="status">Lade den Raumchat …</span></div>
</div>
<script type="application/json" id="adventure-catalog">@json($catalog)</script>
<script type="application/json" id="field-catalog">@json(config('pandoki_field'))</script>
<script type="application/json" id="horizon-catalog">@json(config('pandoki_horizon'))</script>
<script type="application/json" id="next-catalog">@json(config('pandoki_next'))</script>
<script type="application/json" id="chat-catalog">@json(['presets'=>config('pandoki_chat.presets'),'emoji'=>config('pandoki_chat.emoji')])</script>
@endsection
@push('scripts')
<script src="{{ asset('pandoki/inventory-icons.js') }}?v=1.0.0-beta.26.5" defer></script>
<script src="{{ asset('pandoki/wardrobe.js') }}?v=1.0.0-beta.26.5" defer></script>
<script src="{{ asset('pandoki/adventure.js') }}?v=1.0.0-beta.26.5" defer></script>
@endpush
