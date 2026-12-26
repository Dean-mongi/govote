@extends('layouts.auth')
@section('title', 'Sign in')
@section('content')
<h1>Welcome back</h1>
<p class="sub">Sign in to manage your school's elections.</p>
<form method="POST" action="{{ route('login') }}">
  @csrf
  <div class="field">
    <label for="email">Email address</label>
    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus placeholder="officer@school.ac.tz">
  </div>
  <div class="field">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required placeholder="••••••••">
  </div>
  <div class="field"><label class="check"><input type="checkbox" name="remember" value="1"> Remember me</label></div>
  <button class="btn btn-primary btn-block btn-lg">Sign in</button>
</form>
<p class="small muted mt-2" style="text-align:center">New to GoVote? <a href="{{ route('signup') }}">Create an account</a></p>
<p class="small muted" style="text-align:center"><a href="{{ route('vote.entry') }}">I have a voting code →</a></p>
@endsection
