@extends('layout')
@section('title','Pandoki Club')
@section('content')
<section class="club-hero">
 <div class="club-mark"><span class="pdki" data-pdk-icon="medal" aria-hidden="true"></span></div><h1>Pandoki Club</h1>
 <p>Goldene Namen, eigene Club-Abenteuer und besondere Einrichtung – die normale Abenteuerwelt bleibt kostenlos.</p>
 @if($club['active'])<p><strong>Aktiv:</strong> {{ $club['lifetime']?'Lebenslang':$club['expires_at'] }} · {{ $club['source']==='preview'?'Vorschau':'Testmitgliedschaft' }}</p>@endif
 <a class="button small" href="{{ route('worlds') }}">Zur Spielwelt</a>
</section>
@if(session('club_notice'))<p class="notice">{{ session('club_notice') }}</p>@endif
@if(request('return')==='checkout')<p class="notice">Die Freischaltung erfolgt ausschließlich nach bestätigtem Test-Webhook. Diese Rückkehrseite allein aktiviert nichts.</p>@endif
@if(request('return')==='cancelled')<p class="notice">Checkout verlassen. Es wurde dadurch keine Mitgliedschaft freigeschaltet.</p>@endif
<section class="panel-intro"><h2>Club-Vorteile</h2><p>Goldener Name mit Krone, CLUB-Tag, Club-Lodge, Sternengarten, zwei Club-Quests, Goldgreif-Doki, exklusive Albumfunde, Postkartenrahmen, Kleidung und Möbel. Die Hauptgeschichte bleibt für alle kostenlos.</p></section>
<p class="notice"><strong>Beta · keine echten Zahlungen.</strong> Tarife sind geplante Preise. Die Zahlungsintegration funktioniert ausschließlich im ausdrücklich konfigurierten Stripe-Testmodus.</p>
<div class="adventure-grid">
@foreach($club['plans'] as $key=>$plan)
<article class="adventure-card">
 <h3>{{ $plan['name'] }}</h3><strong class="club-price">{{ number_format($plan['amount']/100,2,',','.') }} €</strong>
 <p>{{ $plan['months']?'Automatische Verlängerung alle '.$plan['months'].' Monat(e) zum angegebenen Gesamtpreis.':'Einmalig, keine automatische Verlängerung.' }}</p>
 @if($club['checkout_enabled']&&!$club['active'])
 <form method="post" action="{{ route('pandoki.club.checkout') }}">@csrf<input type="hidden" name="plan" value="{{ $key }}"><label><input type="checkbox" name="adult_test" value="1" required> Ich bin volljährig und teste ohne echtes Geld.</label><button class="button small" type="submit">Test-Checkout starten</button></form>
 @else <span class="item-badge">{{ $club['active']?'Mitgliedschaft aktiv':'Test-Checkout deaktiviert' }}</span>@endif
</article>
@endforeach
</div>
@if($club['checkout_enabled']&&$club['source']==='stripe_test')
<form method="post" action="{{ route('pandoki.club.portal') }}">@csrf<button class="button">Test-Mitgliedschaft verwalten</button></form>
@endif
@endsection
