@extends('layouts.app')
@section('title', 'Secure online voting for schools')
@section('content')
<section class="hero">
  <div class="wrap">
    <span class="eyebrow">● Trusted by schools for student elections</span>
    <h1>Secure online voting for every school.</h1>
    <p>GoVote helps schools run clean, organised elections from one simple platform. Each school manages its own elections, students vote with secure one-time codes, and results stay protected from duplicate voting.</p>
    <div class="hero-actions">
      <a href="{{ route('signup') }}" class="btn btn-amber btn-lg">Get started free</a>
      <a href="{{ route('vote.entry') }}" class="btn btn-lg" style="background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.2)">I have a voting code</a>
    </div>
    <div class="hero-stats">
      <div><div class="n">1</div><div class="l">code per student</div></div>
      <div><div class="n">0</div><div class="l">duplicate votes</div></div>
      <div><div class="n">100%</div><div class="l">anonymous ballots</div></div>
      <div><div class="n">∞</div><div class="l">schools supported</div></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head">
      <h2>Everything needed to run a school election</h2>
      <p>From setting up positions to managing voters and viewing results, GoVote gives election officers the core tools for an organised digital election.</p>
    </div>
    <div class="grid g3">
      <div class="feat"><div class="ic">🏫</div><h3>Built for schools</h3><p>Each school gets its own clean election space, keeping students, candidates and voting activities separate.</p></div>
      <div class="feat"><div class="ic">🎛️</div><h3>Officer control</h3><p>Create elections, add positions, register candidates and prepare voting codes from one friendly dashboard.</p></div>
      <div class="feat"><div class="ic">🧑‍🎓</div><h3>Clear candidate lists</h3><p>Positions like Head Prefect, Sports Captain or Academic Leader show candidate names, classes, photos and manifestos.</p></div>
      <div class="feat"><div class="ic">🔑</div><h3>Simple student voting</h3><p>Students do not need accounts. They enter a unique voting code, choose their candidates and submit.</p></div>
      <div class="feat"><div class="ic">🛡️</div><h3>Fair voting results</h3><p>Each code is checked so the same student cannot vote twice, and ballots are stored anonymously.</p></div>
      <div class="feat"><div class="ic">🔒</div><h3>Secure data handling</h3><p>School data, voter codes and votes are kept protected and separated so only the right officers can manage them.</p></div>
    </div>
  </div>
</section>

<section class="section" style="background:#fff;border-top:1px solid var(--line);border-bottom:1px solid var(--line)">
  <div class="wrap">
    <div class="grid g2" style="align-items:center;gap:48px">
      <div>
        <div class="eyebrow" style="color:var(--indigo-600);font-weight:700;font-size:12px;letter-spacing:.08em;text-transform:uppercase">How it works</div>
        <h2 style="font-size:32px;font-weight:800;letter-spacing:-.03em;margin-top:8px">From setup to results in four steps</h2>
        <p class="muted mt-1">No paper forms, no manual counting, no confusion.</p>
        <div class="steps mt-2">
          <div class="step"><div class="num">1</div><div><h3>Prepare the election</h3><p>Create the election, add positions and register candidates with photos and manifestos.</p></div></div>
          <div class="step"><div class="num">2</div><div><h3>Add voters &amp; generate codes</h3><p>Import your voter roll and generate one-time codes. Print slips or download them for distribution.</p></div></div>
          <div class="step"><div class="num">3</div><div><h3>Students vote</h3><p>Students enter their code, pick one candidate per position, review and submit. Each code works once.</p></div></div>
          <div class="step"><div class="num">4</div><div><h3>Close &amp; publish results</h3><p>Close the election, review turnout and winners, then publish a public results page or download a PDF report.</p></div></div>
        </div>
      </div>
      <div class="card card-pad" style="background:linear-gradient(160deg,var(--indigo-50),#fff)">
        <div class="flex-between mb-2"><h3>Live turnout</h3><span class="badge badge-open"><span class="dot"></span> Open</span></div>
        <div class="stat" style="box-shadow:none;margin-bottom:14px"><div class="label">Ballots cast</div><div class="value">312 <span class="muted" style="font-size:16px;font-weight:600">/ 480</span></div><div class="bar mt-1"><span style="width:65%"></span></div><div class="sub mt-1">65% turnout</div></div>
        <div class="card card-pad" style="box-shadow:none">
          <div class="small muted mb-1">Head Prefect — leading</div>
          <div class="res-row"><div class="res-name">Amina Juma</div><div class="res-bar win"><span style="width:72%"></span></div><div class="res-val">72%</div></div>
          <div class="res-row"><div class="res-name">Baraka Mwita</div><div class="res-bar"><span style="width:28%"></span></div><div class="res-val">28%</div></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="cta-band">
      <h2>Ready to run a fairer school election?</h2>
      <p>Create your school's election space in under a minute.</p>
      <a href="{{ route('signup') }}" class="btn btn-amber btn-lg">Get started free</a>
    </div>
  </div>
</section>
@endsection
