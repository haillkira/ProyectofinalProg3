<?php

namespace App\Services;

use DomainException;
use RuntimeException;

final class ImageStorage
{
    public const MAX_FILES = 8;
    public const MAX_BYTES = 5 * 1024 * 1024;
    public function __construct(private string $directory)
    {
    }

    /** Valida un lote HTTP y devuelve nombres JPEG generados. Un lote inválido no conserva archivos. */
    public function storeUploads(array $files): array
    {
        if (!extension_loaded('gd')) {
            throw new DomainException('Activa la extensión GD de PHP para cargar fotografías.');
        }
        $errors = $files['error'] ?? [];
        if (!is_array($errors) || count($errors) > self::MAX_FILES) {
            throw new DomainException('Selecciona como máximo ocho fotografías por lote.');
        }
        if (!$errors || $errors === [UPLOAD_ERR_NO_FILE]) {
            throw new DomainException('Selecciona al menos una fotografía.');
        }
        $saved = [];
        try {
            foreach ($errors as $index => $error) {
                if (!is_int($error) || $error !== UPLOAD_ERR_OK) {
                    throw new DomainException('No se pudo recibir una foto. Revisa el tamaño y los límites de php.ini.');
                }
                $temp = $files['tmp_name'][$index] ?? null;
                if (!is_string($temp) || !is_uploaded_file($temp)) {
                    throw new DomainException('Carga de archivo inválida.');
                }
                $size = filesize($temp);
                if ($size === false || $size < 1 || $size > self::MAX_BYTES) {
                    throw new DomainException('Cada fotografía debe ocupar como máximo 5 MB.');
                }
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temp);
                $decoders = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'];
                if (!isset($decoders[$mime])) {
                    throw new DomainException('Solo se permiten fotografías JPEG, PNG o WebP.');
                }
                $dimensions = @getimagesize($temp);
                if (!$dimensions || $dimensions[0] < 1 || $dimensions[1] < 1 || $dimensions[0] * $dimensions[1] > 12000000) {
                    throw new DomainException('La imagen debe tener como máximo 12 megapíxeles.');
                }
                $decode = $decoders[$mime];
                if (!function_exists($decode)) {
                    throw new DomainException('Tu instalación de GD no admite este formato. Prueba JPEG.');
                }
                $source = @$decode($temp);
                if (!$source) {
                    throw new DomainException('La fotografía está dañada o su contenido no es válido.');
                }
                $target = null;
                try {
                    $source = $this->orient($source, $temp, $mime);
                    $width = imagesx($source);
                    $height = imagesy($source);
                    $scale = min(1, 1600 / max($width, $height));
                    $newWidth = max(1, (int) round($width * $scale));
                    $newHeight = max(1, (int) round($height * $scale));
                    $target = imagecreatetruecolor($newWidth, $newHeight);
                    imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
                    imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                    if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
                        throw new RuntimeException('No se pudo crear el directorio de fotografías.');
                    }
                    $name = bin2hex(random_bytes(16)) . '.jpg';
                    $saved[] = $name;
                    if (!imagejpeg($target, $this->path($name), 85)) {
                        throw new RuntimeException('No se pudo guardar la fotografía.');
                    }
                } finally {
                    imagedestroy($source);
                    if ($target) {
                        imagedestroy($target);
                    }
                }
            }
            return $saved;
        } catch (\Throwable $error) {
            $this->remove($saved);
            throw $error;
        }
    }

    /** Corrige orientación EXIF JPEG cuando la extensión está disponible; la nueva copia no conserva metadatos. */
    private function orient(\GdImage $image, string $path, string $mime): \GdImage
    {
        if ($mime !== 'image/jpeg' || !function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }
        $angle = match ($orientation) {
            3, 4 => 180, 6, 7 => -90, 5, 8 => 90, default => 0
        };
        if ($angle === 0) {
            return $image;
        }
        $rotated = imagerotate($image, $angle, 0);
        if ($rotated === false) {
            return $image;
        }
        imagedestroy($image);
        return $rotated;
    }

    /** Resuelve únicamente nombres generados por el servidor, siempre dentro del almacenamiento privado. */
    public function path(string $name): string
    {
        if (!preg_match('/\A[a-f0-9]{32}\.jpg\z/', $name)) {
            throw new RuntimeException('Nombre de imagen inválido.');
        }
        return rtrim($this->directory, '/\\') . DIRECTORY_SEPARATOR . $name;
    }

    /** Limpia archivos de un lote revertido o de registros borrados. Registra fallos de disco para revisión. */
    public function remove(array $names): void
    {
        foreach ($names as $name) {
            $path = $this->path($name);
            if (is_file($path) && !@unlink($path)) {
                error_log('No se pudo eliminar la imagen privada: ' . $name);
            }
        }
    }
}
