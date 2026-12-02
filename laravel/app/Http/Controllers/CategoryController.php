<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /** Lista categorías con conteos de publicaciones y paginación Eloquent. */
    public function index()
    {
        $categories = Category::withCount(['properties as public_count' => fn ($q) => $q->where('status', 'published')])->orderBy('name')->paginate(5);
        return view('categories.index', compact('categories'));
    }
    /** Devuelve el formulario Blade para crear una categoría. */
    public function create()
    {
        return view('categories.form', ['category' => new Category()]);
    }
    /** Valida entrada y crea una categoría; un índice UNIQUE cubre carreras concurrentes. */
    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required','string','min:2','max:80','unique:categories,name']]);
        try {
            Category::create($data);
        } catch (QueryException $error) {
            if ($error->getCode() !== '23000') {
                throw $error;
            } return back()->withErrors(['name' => 'Ya existe una categoría con ese nombre.'])->withInput();
        }
        return redirect()->route('categories.index')->with('status', 'Categoría creada.');
    }
    /** Carga el formulario de edición usando route model binding. */
    public function edit(Category $category)
    {
        return view('categories.form', compact('category'));
    }
    /** Valida unicidad excluyendo el registro actual y actualiza mediante Eloquent. */
    public function update(Request $request, Category $category)
    {
        $data = $request->validate(['name' => ['required','string','min:2','max:80',Rule::unique('categories', 'name')->ignore($category->id)]]);
        try {
            $category->update($data);
        } catch (QueryException $error) {
            if ($error->getCode() !== '23000') {
                throw $error;
            } return back()->withErrors(['name' => 'Ya existe una categoría con ese nombre.'])->withInput();
        }
        return redirect()->route('categories.index')->with('status', 'Categoría actualizada.');
    }
    /** Borra solo categorías vacías y maneja también una FK que cambie durante la operación. */
    public function destroy(Category $category)
    {
        if ($category->properties()->exists()) {
            return back()->with('status', 'Reasigna las publicaciones y borradores antes de eliminar esta categoría.');
        }
        try {
            $category->delete();
        } catch (QueryException $error) {
            if ($error->getCode() !== '23000') {
                throw $error;
            } return back()->with('status', 'La categoría está en uso y no se pudo eliminar.');
        }
        return redirect()->route('categories.index')->with('status', 'Categoría eliminada.');
    }
}
