<?php

namespace App\Models;

use PDO;

final class Property
{
    private const SELECT_WITH_DETAILS = '
        SELECT p.*,
            (SELECT i.id FROM property_images i
             WHERE i.property_id=p.id ORDER BY i.sort_order,i.id LIMIT 1) AS cover_id,
            (SELECT COUNT(*) FROM property_images i WHERE i.property_id=p.id) AS photo_count,
            c.name AS category_name, u.name AS author
        FROM properties p
        JOIN categories c ON c.id=p.category_id
        JOIN users u ON u.id=p.user_id';

    public function __construct(private PDO $db)
    {
    }
    /** Busca publicaciones con JOIN y paginación de cinco; limita los editores a sus propias publicaciones en el panel. */
    public function listing(int $page, string $search = '', int $category = 0, ?array $viewer = null): array
    {
        $where = [];
        $params = [];
        if (!$viewer) {
            $where[] = 'p.status = ?';
            $params[] = 'published';
        } elseif ($viewer['role'] !== 'admin') {
            $where[] = 'p.user_id = ?';
            $params[] = $viewer['id'];
        }
        if ($search !== '') {
            $where[] = '(p.title LIKE ? OR p.city LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        if ($category > 0) {
            $where[] = 'p.category_id = ?';
            $params[] = $category;
        }
        $filter = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $count = $this->db->prepare('SELECT COUNT(*) FROM properties p' . $filter);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / 5));
        $page = max(1, min($page, $pages));
        $q = $this->db->prepare(self::SELECT_WITH_DETAILS . $filter . ' ORDER BY p.id DESC LIMIT ? OFFSET ?');
        foreach ($params as $i => $value) {
            $q->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $q->bindValue(count($params) + 1, 5, PDO::PARAM_INT);
        $q->bindValue(count($params) + 2, ($page - 1) * 5, PDO::PARAM_INT);
        $q->execute();
        return ['items' => $q->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }
    /** Obtiene una publicación con categoría y autor, o null si no existe. */
    public function find(int $id): ?array
    {
        $q = $this->db->prepare(self::SELECT_WITH_DETAILS . ' WHERE p.id=?');
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }
    /** Inserta o actualiza una publicación validada; conserva el propietario al editar. */
    public function save(array $data, int $owner, int $id = 0): void
    {
        $values = [$data['category_id'], $data['title'], $data['description'], $data['city'], $data['address'], $data['price'], $data['currency'], $data['bedrooms'], $data['bathrooms'], $data['area'], $data['status']];
        if ($id) {
            $q = $this->db->prepare('UPDATE properties SET category_id=?, title=?, description=?, city=?, address=?, price=?, currency=?, bedrooms=?, bathrooms=?, area=?, status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?');
            $q->execute([...$values, $id]);
        } else {
            $q = $this->db->prepare('INSERT INTO properties (category_id,title,description,city,address,price,currency,bedrooms,bathrooms,area,status,user_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $q->execute([...$values, $owner]);
        }
    }
    /** Borra una publicación con bloqueo del padre y devuelve archivos a limpiar; la FK elimina sus metadatos. */
    public function delete(int $id): array
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT id FROM properties WHERE id=? FOR UPDATE');
            $lock->execute([$id]);
            $q = $this->db->prepare('SELECT filename FROM property_images WHERE property_id=?');
            $q->execute([$id]);
            $files = $q->fetchAll(PDO::FETCH_COLUMN);
            $q = $this->db->prepare('DELETE FROM properties WHERE id=?');
            $q->execute([$id]);
            $this->db->commit();
            return $files;
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
