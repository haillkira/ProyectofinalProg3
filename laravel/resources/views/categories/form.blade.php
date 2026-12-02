@extends('layouts.app')
@section('title', $category->exists ? 'Editar categoría' : 'Crear categoría')
@section('content')
<a href="{{ route('categories.index') }}">← Volver a categorías</a><h1 class="mt-4">{{ $category->exists ? 'Editar categoría' : 'Crear categoría' }}</h1>
<form class="validated-form editor-form" method="post" action="{{ $category->exists ? route('categories.update',$category) : route('categories.store') }}" novalidate><input type="hidden" name="_token" value="{{ csrf_token() }}">
<div class="mb-4"><label for="name">Nombre</label><input class="form-control" id="name" name="name" value="{{ old('name',$category->name) }}" required minlength="2" maxlength="80"><div class="invalid-feedback">Escribe de 2 a 80 caracteres.</div></div><button class="btn btn-primary" type="submit">Guardar categoría</button></form>
@endsection
