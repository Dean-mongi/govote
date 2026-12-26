@extends('layouts.app')
@section('title', 'Vote recorded')
@section('content')
<div class="wrap-narrow" style="padding-top:50px;padding-bottom:50px">
  <div class="card card-pad" style="max-width:520px;margin:0 auto;text-align:center">
    <div style="width:64px;height:64px;border-radius:50%;background:var(--green-bg);color:var(--green);display:grid;place-items:center;font-size:30px;margin:0 auto 16px">✓</div>
    <h1 style="font-size:26px">Your vote has been recorded</h1>
    <p class="muted">Thank you for voting in <strong>{{ $receipt['election'] }}</strong> at {{ $receipt['school'] }}.</p>
    <div class="card card-pad mt-2" style="background:var(--indigo-50);box-shadow:none;text-align:left">
      <div class="kv"><span class="k">Ballot reference</span><span class="v mono small">{{ $receipt['ballot_id'] }}</span></div>
      <div class="kv"><span class="k">Recorded at</span><span class="v">{{ $receipt['time'] }}</span></div>
      <div class="kv"><span class="k">Status</span><span class="v" style="color:var(--green)">Recorded</span></div>
    </div>
    <p class="small muted mt-2">Your voting code has been marked as used and cannot be used again. This reference is for your records only — it does not reveal your choices.</p>
    <a href="{{ route('home') }}" class="btn btn-ghost btn-block mt-2">Done</a>
  </div>
</div>
@endsection
