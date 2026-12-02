<?php

namespace App\Controllers;

use App\Models\Property;
use App\Models\PropertyImage;
use App\Services\ImageStorage;
use DomainException;

final class PhotoController
{
    public function __construct(private Property $properties, private PropertyImage $images, private ImageStorage $storage)
    {
    }

    /** Exige administrador o autor y devuelve la propiedad. Las imágenes de otros editores quedan protegidas. */
    private function editable(int $id): array
    {
        $viewer = \requireUser();
        $item = $this->properties->find($id);
        if (!$item) {
            \abortRequest(404, 'La propiedad no existe.');
        }
        if ($viewer['role'] !== 'admin' && (int) $item['user_id'] !== (int) $viewer['id']) {
            \abortRequest(403, 'Solo puedes administrar fotografías de tus propias publicaciones.');
        }
        return $item;
    }

    /** Presenta el gestor y recibe un lote multipart con CSRF, validación real y rollback del lote si falla. */
    public function manage(): void
    {
        $item = $this->editable(\requestId());
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                \abortRequest(413, 'El lote supera post_max_size de PHP. Selecciona menos fotos o ajusta php.ini.');
            }
            \verifyCsrf();
            try {
                $names = $this->storage->storeUploads($_FILES['photos'] ?? []);
                try {
                    $this->images->add((int) $item['id'], $names, \user());
                } catch (\Throwable $failure) {
                    $this->storage->remove($names);
                    throw $failure;
                }
                \flash('Fotografías guardadas. Puedes elegir cuál se muestra como portada.');
                \redirect('photos', ['id' => $item['id']]);
            } catch (DomainException $failure) {
                http_response_code(422);
                $error = $failure->getMessage();
            }
        }
        \view('photos', ['title' => 'Fotografías de la propiedad', 'item' => $item, 'photos' => $this->images->forProperty((int) $item['id']), 'error' => $error]);
    }

    /** Cambia o elimina una foto tras comprobar sesión, propiedad y CSRF. */
    public function change(bool $delete): void
    {
        \requireUser();
        \verifyCsrf();
        $item = $this->editable(\requestId());
        try {
            $name = $this->images->change((int) $item['id'], \requestId('photo_id'), \user(), $delete);
            if ($name !== null) {
                $this->storage->remove([$name]);
            }
            \flash($delete ? 'Fotografía eliminada.' : 'Portada actualizada.');
        } catch (DomainException $failure) {
            \flash($failure->getMessage());
        }
        \redirect('photos', ['id' => $item['id']]);
    }

    /** Sirve JPEG privados fuera de public, permitiendo acceso anónimo solo a propiedades publicadas. */
    public function show(): void
    {
        $photo = $this->images->find(\requestId());
        if (!$photo) {
            \abortRequest(404, 'La fotografía no está disponible.');
        }
        if ($photo['status'] !== 'published') {
            $viewer = \user();
            if (!$viewer || ($viewer['role'] !== 'admin' && (int) $viewer['id'] !== (int) $photo['user_id'])) {
                \abortRequest(404, 'La fotografía no está disponible.');
            }
        }
        $stream = @fopen($this->storage->path($photo['filename']), 'rb');
        if (!$stream) {
            \abortRequest(404, 'La fotografía no está disponible.');
        }
        $size = fstat($stream);
        header('Content-Type: image/jpeg');
        header('Content-Disposition: inline; filename="propiedad.jpg"');
        header('Content-Length: ' . $size['size']);
        fpassthru($stream);
        fclose($stream);
    }
}
