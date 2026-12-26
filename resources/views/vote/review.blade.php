@extends('layouts.app')
@section('title', 'Review your ballot')
@section('content')
<div class="wrap-narrow" style="padding-top:30px;padding-bottom:40px">
  <div class="page-head" style="margin-top:0">
    <div>
      <div class="eyebrow">{{ $election->school->name }}</div>
      <h1>Review your ballot</h1>
      <p>Check your choices carefully. Once submitted, your ballot cannot be changed.</p>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-body">
      @foreach($election->positions as $position)
        @php $cid = $validated[$position->id] ?? null; $cand = $cid ? $position->candidates->firstWhere('id', $cid) : null; @endphp
        <div class="list-row">
          <div class="grow">
            <div class="sub">{{ $position->title }}</div>
            <div class="title">{{ $cand ? $cand->name : 'Abstain' }}</div>
            @if($cand && $cand->class_name)<div class="sub">{{ $cand->class_name }}</div>@endif
          </div>
          @if($cand && $cand->photoUrl())<img src="{{ $cand->photoUrl() }}" alt="" style="width:44px;height:44px;border-radius:9px;object-fit:cover">@endif
        </div>
      @endforeach
    </div>
  </div>

  <div class="alert alert-info">Your ballot is anonymous. Submitting will mark your voting code as used and record your choices without linking them to you.</div>

  <form method="POST" action="{{ route('vote.submit') }}">
    @csrf
    <button class="btn btn-primary btn-block btn-lg">Submit my vote</button>
  </form>
  <p class="small muted mt-2" style="text-align:center"><a href="{{ route('vote.ballot') }}">← Go back and change my choices</a></p>
</div>
@endsection
