@extends('layouts.app')
@section('title','Acceder a categorías')
@section('content')
<section class="auth-box"><p class="eyebrow">MÓDULO LARAVEL</p><h1>Administra las categorías.</h1><p>Utiliza la misma cuenta del CMS. Este módulo mantiene su propia sesión.</p>
<form method="post" action="{{ url('/login') }}" class="validated-form" novalidate><input type="hidden" name="_token" value="{{ csrf_token() }}">
<div class="mb-3"><label for="email">Correo</label><input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required maxlength="190"><div class="invalid-feedback">Escribe un correo válido.</div></div>
<div class="mb-4"><label for="password">Contraseña</label><input class="form-control" id="password" type="password" name="password" autocomplete="current-password" required maxlength="72"><div class="invalid-feedback">Escribe tu contraseña.</div></div><button type="submit" class="btn btn-primary w-100">Entrar</button></form></section>
@endsection
