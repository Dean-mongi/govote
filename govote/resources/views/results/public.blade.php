@extends('layouts.app')
@section('title', $election->title . ' — Results')
@section('content')
<div class="wrap" style="padding-top:30px;padding-bottom:50px">
  <div class="page-head">
    <div>
      <div class="eyebrow">{{ $election->school->name }} · Official results</div>
      <h1>{{ $election->title }}</h1>
      <p>{{ $election->description }}</p>
    </div>
    <span class="badge badge-closed" style="padding:7px 12px"><span class="dot"></span> Results published</span>
  </div>

  <div class="grid g3 mb-3">
    <div class="stat"><div class="label">Turnout</div><div class="value">{{ $turnout['percent'] }}%</div><div class="sub">{{ $turnout['voted'] }} of {{ $turnout['eligible'] }} voters</div></div>
    <div class="stat"><div class="label">Positions</div><div class="value">{{ count($results) }}</div></div>
    <div class="stat"><div class="label">Total ballots</div><div class="value">{{ $turnout['voted'] }}</div></div>
  </div>

  @foreach($results as $r)
    <div class="card mb-3">
      <div class="card-head">
        <div><h2>{{ $r['title'] }}</h2><div class="small muted">{{ $r['total_votes'] }} vote{{ $r['total_votes'] === 1 ? '' : 's' }} cast</div></div>
        @if($r['winners'])<span class="badge badge-amber">🏆 {{ $r['is_tie'] ? 'Tie: ' : 'Winner: ' }}{{ implode(', ', $r['winners']) }}</span>@endif
      </div>
      <div class="card-body">
        @foreach($r['candidates'] as $c)
          <div class="res-row">
            <div class="res-name">{{ $c['name'] }} @if($c['is_winner'])<span style="color:var(--amber-500)">★</span>@endif</div>
            <div class="res-bar {{ $c['is_winner'] ? 'win' : '' }}"><span style="width:{{ $c['percent'] }}%"></span></div>
            <div class="res-val">{{ $c['votes'] }} · {{ $c['percent'] }}%</div>
          </div>
        @endforeach
      </div>
    </div>
  @endforeach

  <p class="small muted" style="text-align:center">Published by {{ $election->school->name }} via GoVote · {{ now()->format('F j, Y') }}</p>
</div>
@endsection
