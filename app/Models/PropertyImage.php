<?php

namespace App\Models;

use DomainException;
use PDO;
use App\Services\ImageStorage;

final class PropertyImage
{
    public function __construct(private PDO $db)
    {
    }

    /** Lista las fotos de una propiedad, con la portada primero y orden estable por ID. */
    public function forProperty(int $propertyId): array
    {
        $q = $this->db->prepare('SELECT id, filename, sort_order FROM property_images WHERE property_id=? ORDER BY sort_order, id');
        $q->execute([$propertyId]);
        return $q->fetchAll();
    }

    /** Obtiene una imagen y los permisos vigentes de su publicación para servirla por HTTP. */
    public function find(int $id): ?array
    {
        $q = $this->db->prepare('SELECT i.*, p.status, p.user_id FROM property_images i JOIN properties p ON p.id=i.property_id WHERE i.id=?');
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }

    /** Bloquea la propiedad durante una modificación y comprueba nuevamente al autor. Requiere transacción. */
    private function lockProperty(int $id, array $viewer): void
    {
        $q = $this->db->prepare('SELECT id, user_id FROM properties WHERE id=? FOR UPDATE');
        $q->execute([$id]);
        $item = $q->fetch();
        if (!$item || ($viewer['role'] !== 'admin' && (int) $item['user_id'] !== (int) $viewer['id'])) {
            throw new DomainException('La propiedad no está disponible para esta cuenta.');
        }
    }

    /** Adjunta un lote completo; el bloqueo del padre garantiza el máximo de ocho incluso con cargas concurrentes. */
    public function add(int $propertyId, array $names, array $viewer): void
    {
        $this->db->beginTransaction();
        try {
            $this->lockProperty($propertyId, $viewer);
            $q = $this->db->prepare('SELECT COUNT(*) FROM property_images WHERE property_id=?');
            $q->execute([$propertyId]);
            if ((int) $q->fetchColumn() + count($names) > ImageStorage::MAX_FILES) {
                throw new DomainException('La propiedad admite un máximo de ocho fotografías. El lote no se guardó.');
            }
            $q = $this->db->prepare('INSERT INTO property_images(property_id,filename) VALUES (?,?)');
            foreach ($names as $name) {
                $q->execute([$propertyId, $name]);
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    /** Cambia portada o elimina una foto en una transacción. Devuelve el archivo borrado para limpiar el disco. */
    public function change(int $propertyId, int $photoId, array $viewer, bool $delete): ?string
    {
        $this->db->beginTransaction();
        try {
            $this->lockProperty($propertyId, $viewer);
            $q = $this->db->prepare('SELECT filename FROM property_images WHERE id=? AND property_id=?');
            $q->execute([$photoId, $propertyId]);
            $filename = $q->fetchColumn();
            if (!$filename) {
                throw new DomainException('La fotografía ya no existe en esta propiedad.');
            }
            if ($delete) {
                $q = $this->db->prepare('DELETE FROM property_images WHERE id=? AND property_id=?');
                $q->execute([$photoId, $propertyId]);
            } else {
                $q = $this->db->prepare('UPDATE property_images SET sort_order=CASE WHEN id=? THEN 0 ELSE 1 END WHERE property_id=?');
                $q->execute([$photoId, $propertyId]);
            }
            $this->db->commit();
            return $delete ? $filename : null;
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
