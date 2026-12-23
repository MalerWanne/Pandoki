@extends('layout')
@section('title','Charakter gestalten')
@section('content')
<div class="section-head"><div><span class="eyebrow">Charaktererstellung</span><h1>Wie sieht dein Panda aus?</h1><p>Wähle deinen ersten Look. Im MVP ist diese Auswahl einmalig.</p></div></div>
<form method="POST" action="{{ route('character.choose') }}">
  @csrf
  <fieldset class="style-grid">
    <legend class="sr-only">Panda-Look auswählen</legend>
    @foreach ($styles as $key=>$style)
    <label class="style-option">
      <input type="radio" name="style" value="{{ $key }}" @checked(old('style','classic') === $key) required>
      <div class="style-card">
        <div class="panda-portrait illustrated-portrait"><canvas width="220" height="180" data-avatar-style="{{ $key }}" aria-label="{{ $style['label'] }}"></canvas></div>
        <strong>{{ $style['label'] }}</strong><span class="select-dot" aria-hidden="true"></span>
      </div>
    </label>
    @endforeach
  </fieldset>
  <div class="actions"><button class="button" type="submit">Panda erstellen &amp; spielen →</button><a class="secondary" href="{{ route('dashboard') }}">Zurück</a></div>
</form>
@endsection

@push('scripts')<script src="{{ asset('pandoki/world.js') }}?v=1.0.0-beta.1" defer></script>@endpush
