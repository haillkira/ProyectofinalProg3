@extends('layouts.app')
@section('title','Categorías')
@section('content')
<div class="catalog-heading"><div><p class="eyebrow">PANEL ADMINISTRATIVO</p><h1>Categorías.</h1></div><a class="btn btn-primary" href="{{ route('categories.create') }}">Crear categoría</a></div>
<div class="table-responsive"><table class="table align-middle"><caption>Categorías gestionadas con Eloquent</caption><thead><tr><th scope="col">Nombre</th><th scope="col">Publicaciones visibles</th><th scope="col">Acciones</th></tr></thead><tbody>
@forelse($categories as $category)<tr><td>{{ $category->name }}</td><td>{{ $category->public_count }}</td><td><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('categories.edit',$category) }}">Editar</a><form class="delete-form" data-title="{{ $category->name }}" method="post" action="{{ route('categories.destroy',$category) }}"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button class="btn btn-sm btn-outline-danger" type="submit">Borrar</button></form></div></td></tr>@empty<tr><td colspan="3">No hay categorías.</td></tr>@endforelse
</tbody></table></div>{{ $categories->links() }}
@endsection
