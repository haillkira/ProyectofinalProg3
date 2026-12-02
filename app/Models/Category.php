<?php

namespace App\Models;

use PDO;

final class Category
{
    public function __construct(private PDO $db)
    {
    }
    /** Devuelve las categorías y COUNT de publicaciones públicas usando GROUP BY. */
    public function all(): array
    {
        $q = $this->db->prepare("SELECT c.id,c.name,COUNT(p.id) AS total FROM categories c LEFT JOIN properties p ON p.category_id=c.id AND p.status='published' GROUP BY c.id,c.name ORDER BY c.name");
        $q->execute();
        return $q->fetchAll();
    }
    /** Devuelve una categoría por su ID. */
    public function find(int $id): ?array
    {
        $q = $this->db->prepare('SELECT * FROM categories WHERE id=?');
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }
    /** Crea o renombra una categoría sin interpolar valores en SQL. */
    public function save(string $name, int $id): void
    {
        $q = $this->db->prepare($id ? 'UPDATE categories SET name=? WHERE id=?' : 'INSERT INTO categories (name) VALUES (?)');
        $q->execute($id ? [$name,$id] : [$name]);
    }
    /** Borra una categoría vacía; la FK RESTRICT impide borrar categorías en uso de forma concurrente. */
    public function delete(int $id): void
    {
        $q = $this->db->prepare('DELETE FROM categories WHERE id=?');
        $q->execute([$id]);
    }
}
