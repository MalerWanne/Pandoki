@extends('layout')
@section('title','Welt auswählen')
@section('content')
<section class="world-destination portal-card">
 <div class="destination-intro"><h1>Dein Inselabenteuer wartet</h1><p>Eine zusammenhängende Welt mit acht Außengebieten und eigenen Baumhäusern.</p></div>
 <div class="destination-card">
   <img src="{{ asset('pandoki/art/island.png') }}" alt="Die gesamte Pandoki-Insel">
   <div class="destination-content"><small class="world-available"><span class="dot"></span> Entwicklungswelt</small><h2>Pandoki-Insel</h2><p>Zwischen Bergen, einem kleinen Hafen und duftenden Bambuswäldern wohnen die Pandas und ihre Dokis.</p><div class="destination-bottom"><span>{{ $active }} kürzlich {{ $active === 1 ? 'aktiver Panda' : 'aktive Pandas' }}</span><a href="{{ route('world') }}" class="button play-button">Insel betreten ▶</a></div></div>
 </div>
 <a class="secondary" href="{{ route('dashboard') }}">Mein Spielerprofil</a>
</section>
@endsection
