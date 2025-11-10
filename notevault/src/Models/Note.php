<?php
namespace NoteVault\Models;

use NoteVault\Core\BaseModel;
use PDO;

class Note extends BaseModel
{
    public function findAllByUser(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM notes WHERE user_id = :uid ORDER BY updated_at DESC');
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM notes WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ?: null;
    }

    public function create(int $userId, string $title, string $content): array
    {
        $now = time();
        $stmt = $this->db->prepare('INSERT INTO notes (user_id,title,content,is_archived,created_at,updated_at) VALUES (:uid,:t,:c,0,:c1,:u)');
        $stmt->execute([':uid' => $userId, ':t' => $title, ':c' => $content, ':c1' => $now, ':u' => $now]);
        $id = $this->db->lastInsertId();
        return $this->findById($id);
    }

    public function update(int $id, array $fields)
    {
        $allowed = ['title', 'content'];
        $set = [];
        $params = [':id' => $id, ':u' => time()];
        foreach ($allowed as $f) {
            if (isset($fields[$f])) {
                $set[] = "$f = :$f";
                $params[":$f"] = $fields[$f];
            }
        }
        if (empty($set)) return;
        $sql = 'UPDATE notes SET ' . implode(', ', $set) . ', updated_at = :u WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    public function setArchive(int $id, bool $archived)
    {
        $stmt = $this->db->prepare('UPDATE notes SET is_archived = :a, updated_at = :u WHERE id = :id');
        $stmt->execute([':a' => $archived ? 1 : 0, ':u' => time(), ':id' => $id]);
    }

    public function delete(int $id)
    {
        $stmt = $this->db->prepare('DELETE FROM notes WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
