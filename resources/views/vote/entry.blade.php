@extends('layouts.app')
@section('title', 'Cast your vote')
@section('content')
<div class="wrap-narrow" style="padding-top:40px;padding-bottom:40px">
  <div class="card card-pad" style="max-width:520px;margin:0 auto">
    <div style="text-align:center;margin-bottom:22px">
      <div style="width:56px;height:56px;border-radius:14px;background:var(--indigo-50);display:grid;place-items:center;font-size:26px;margin:0 auto 12px">🗳️</div>
      <h1 style="font-size:26px">Cast your vote</h1>
      <p class="muted">Enter the one-time voting code given to you by your school election officer.</p>
    </div>
    <form method="POST" action="{{ route('vote.verify') }}">
      @csrf
      <div class="field">
        <label for="code">Voting code</label>
        <input type="text" id="code" name="code" value="{{ old('code') }}" required autofocus autocomplete="off" placeholder="XXXX-XXXX-XXXX" style="font-size:20px;letter-spacing:.12em;text-align:center;text-transform:uppercase;font-family:'SF Mono',ui-monospace,monospace;padding:14px">
        <div class="hint" style="text-align:center">Each code can be used once. Your vote is anonymous.</div>
      </div>
      <button class="btn btn-primary btn-block btn-lg">Verify code &amp; continue</button>
    </form>
    <div class="divider"></div>
    <p class="small muted" style="text-align:center;margin:0">Your code is checked for validity and single use. Your identity is never linked to your choices.</p>
  </div>
</div>
@endsection
