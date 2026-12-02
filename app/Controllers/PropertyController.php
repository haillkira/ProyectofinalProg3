<?php

namespace App\Controllers;

use App\Models\Property;
use App\Models\Category;

final class PropertyController
{
    public function __construct(private Property $properties, private Category $categories, private \App\Models\PropertyImage $images, private \App\Services\ImageStorage $storage)
    {
    }
    /** Muestra catálogo público o listado privado; los filtros se limitan y parametrizan. */
    public function index(bool $admin = false, bool $json = false): void
    {
        $viewer = $admin ? \requireUser() : null;
        $search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
        $category = \requestId('category');
        $result = $this->properties->listing(max(1, \requestId('page')), $search, $category, $viewer);
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return;
        }
        \view($admin ? 'admin' : 'catalog', $result + ['title' => $admin ? 'Tus publicaciones' : 'Encuentra tu espacio', 'categories' => $this->categories->all(), 'search' => $search, 'category' => $category]);
    }
    /** Presenta solo publicaciones públicas o borradores autorizados. */
    public function detail(): void
    {
        $item = $this->properties->find(\requestId());
        if (!$item) {
            \abortRequest(404, 'La publicación no existe.');
        }
        if ($item['status'] !== 'published') {
            $this->authorize($item);
        }
        \view('detail', ['title' => $item['title'],'item' => $item, 'photos' => $this->images->forProperty((int) $item['id'])]);
    }
    /** Valida datos de un formulario, guarda cambios autorizados y devuelve errores sin perder los campos. */
    public function edit(): void
    {
        $viewer = \requireUser();
        $id = \requestId();
        $item = $id ? $this->properties->find($id) : null;
        if ($id && !$item) {
            \abortRequest(404, 'La publicación no existe.');
        }
        if ($item) {
            $this->authorize($item);
        }
        $errors = [];
        $data = $item ?: ['title' => '','description' => '','category_id' => '','city' => '','address' => '','price' => '','currency' => 'DOP','bedrooms' => 1,'bathrooms' => 1,'area' => '','status' => 'draft'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            \verifyCsrf();
            foreach (array_keys($data) as $key) {
                if (in_array($key, ['title','description','category_id','city','address','price','currency','bedrooms','bathrooms','area','status'], true)) {
                    $data[$key] = \input($key);
                }
            }
            foreach (['title' => [5,180], 'description' => [30,5000], 'city' => [2,100], 'address' => [5,220]] as $field => $range) {
                $length = mb_strlen($data[$field]);
                if ($length < $range[0] || $length > $range[1]) {
                    $errors[] = 'Revisa el campo ' . ['title' => 'título','description' => 'descripción','city' => 'ciudad','address' => 'dirección'][$field] . '.';
                }
            }
            if (!$this->categories->find((int)$data['category_id'])) {
                $errors[] = 'Selecciona una categoría válida.';
            }
            foreach (['price' => [1,999999999.99], 'area' => [1,9999999.99]] as $field => $range) {
                if (!is_numeric($data[$field]) || (float)$data[$field] < $range[0] || (float)$data[$field] > $range[1]) {
                    $errors[] = 'El precio y el área deben ser positivos y estar dentro del rango permitido.';
                }
            }
            foreach (['bedrooms','bathrooms'] as $field) {
                if (filter_var($data[$field], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0,'max_range' => 30]]) === false) {
                    $errors[] = 'Habitaciones y baños deben ser enteros entre 0 y 30.';
                }
            }
            if (!in_array($data['currency'], ['DOP','USD'], true)) {
                $errors[] = 'Moneda inválida.';
            }
            if (!in_array($data['status'], ['draft','published'], true)) {
                $errors[] = 'Estado inválido.';
            }
            if ($viewer['role'] !== 'admin') {
                $data['status'] = 'draft';
            }
            if (!$errors) {
                $this->properties->save($data, (int)$viewer['id'], $id);
                \flash($viewer['role'] === 'admin' ? 'Publicación guardada.' : 'Borrador guardado. Un administrador puede publicarlo.');
                \redirect('admin');
            }
            http_response_code(422);
        }
        \view('edit', ['title' => $id ? 'Editar propiedad' : 'Publicar propiedad','data' => $data,'errors' => $errors,'id' => $id,'categories' => $this->categories->all()]);
    }
    /** Exige POST, CSRF y permiso sobre la propiedad antes de borrarla. */
    public function delete(): void
    {
        \requireUser();
        \verifyCsrf();
        $item = $this->properties->find(\requestId());
        if (!$item) {
            \abortRequest(404, 'La publicación ya no existe.');
        }
        $this->authorize($item);
        $files = $this->properties->delete((int)$item['id']);
        $this->storage->remove($files);
        \flash('Publicación eliminada.');
        \redirect('admin');
    }
    /** Recibe publicación y exige administrador o autor; impide acceso por ID de otro editor. */
    private function authorize(array $item): void
    {
        $viewer = \requireUser();
        if ($viewer['role'] !== 'admin' && (int)$item['user_id'] !== (int)$viewer['id']) {
            \abortRequest(403, 'Solo puedes administrar tus propias publicaciones.');
        }
    }
}
