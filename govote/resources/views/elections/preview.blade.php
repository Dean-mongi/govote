@extends('layouts.app')
@section('title', 'Ballot preview')
@section('content')
<div class="wrap-narrow" style="padding-top:30px;padding-bottom:40px">
  <div class="alert alert-info">👁 <strong>Preview mode.</strong> This is how students will see the ballot. No votes are recorded here.</div>
  <div class="page-head" style="margin-top:0">
    <div>
      <div class="eyebrow">{{ $election->school->name }}</div>
      <h1>{{ $election->title }}</h1>
      <p>{{ $election->description }}</p>
    </div>
    <a href="{{ route('elections.show', $election) }}" class="btn btn-ghost">← Back to election</a>
  </div>
  @forelse($election->positions as $position)
    <div class="ballot-pos">
      <h2>{{ $position->title }}</h2>
      @if($position->description)<div class="desc">{{ $position->description }}</div>@endif
      @forelse($position->candidates as $c)
        <div class="opt" style="cursor:default">
          <div class="opt-photo">@if($c->photoUrl())<img src="{{ $c->photoUrl() }}" alt="">@else{{ $c->initials() }}@endif</div>
          <div class="opt-info">
            <div class="name">{{ $c->name }}</div>
            <div class="meta">{{ $c->class_name ?: '—' }}</div>
            @if($c->slogan)<div class="slogan">“{{ $c->slogan }}”</div>@endif
            @if($c->manifesto)<div class="meta mt-1">{{ $c->manifesto }}</div>@endif
          </div>
          <div class="opt-check"></div>
        </div>
      @empty
        <p class="muted small">No candidates for this position yet.</p>
      @endforelse
    </div>
  @empty
    <div class="card"><div class="empty"><div class="icon">📋</div><h3>No positions yet</h3><p>Add positions and candidates to preview the ballot.</p></div></div>
  @endforelse
</div>
@endsection
