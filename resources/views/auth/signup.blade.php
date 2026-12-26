@extends('layouts.auth')
@section('title', 'Create account')
@section('content')
<h1>Create your account</h1>
<p class="sub">For school election officers. Students vote with a code — no account needed.</p>
<form method="POST" action="{{ route('signup') }}">
  @csrf
  <div class="field">
    <label for="name">Full name</label>
    <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus placeholder="Amina Juma">
  </div>
  <div class="field">
    <label for="email">Email address</label>
    <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="officer@school.ac.tz">
  </div>
  <div class="field">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required placeholder="At least 8 characters">
    <div class="hint">Use at least 8 characters with letters and numbers.</div>
  </div>
  <div class="field">
    <label for="password_confirmation">Confirm password</label>
    <input type="password" id="password_confirmation" name="password_confirmation" required>
  </div>
  <button class="btn btn-primary btn-block btn-lg">Create account</button>
</form>
<p class="small muted mt-2" style="text-align:center">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
