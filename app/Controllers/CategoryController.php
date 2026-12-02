<?php

namespace App\Controllers;

use App\Models\Category;
use PDOException;

final class CategoryController
{
    public function __construct(private Category $categories)
    {
    }
    /** Administra categorías con validación, CSRF y mensajes de duplicado o FK, conservando el formulario. */
    public function index(): void
    {
        \requireUser(true);
        $error = '';
        $id = \requestId();
        $category = $id ? $this->categories->find($id) : null;
        if ($id && !$category) {
            \abortRequest(404, 'Categoría inexistente.');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            \verifyCsrf();
            $name = \input('name');
            if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
                $error = 'Escribe un nombre de 2 a 80 caracteres.';
            } else {
                try {
                    $this->categories->save($name, $id);
                    \flash('Categoría guardada.');
                    \redirect('categories');
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') {
                        throw $e;
                    } $error = 'Ya existe una categoría con ese nombre.';
                }
            }
            $category = ['id' => $id,'name' => $name];
            http_response_code(422);
        }
        \view('categories', ['title' => 'Categorías','categories' => $this->categories->all(),'category' => $category,'error' => $error]);
    }
    /** Borra categorías sin publicaciones; informa de conflictos garantizados por la FK. */
    public function delete(): void
    {
        \requireUser(true);
        \verifyCsrf();
        try {
            $this->categories->delete(\requestId());
            \flash('Categoría eliminada.');
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            } \flash('La categoría tiene publicaciones o borradores. Reasígnalos antes de borrarla.');
        }
        \redirect('categories');
    }
}
