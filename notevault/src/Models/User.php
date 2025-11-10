<?php
namespace NoteVault\Models;

use NoteVault\Core\BaseModel;
use PDO;

class User extends BaseModel
{
    public function create(array $data): array
    {
        $now = time();
        $stmt = $this->db->prepare('INSERT INTO users (name,email,password,created_at,updated_at) VALUES (:name,:email,:password,:c,:u)');
        $stmt->execute([
            ':name' => $data['name'],
            ':email' => $data['email'],
            ':password' => $data['password'],
            ':c' => $now,
            ':u' => $now,
        ]);
        $id = $this->db->lastInsertId();
        return $this->findById($id);
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ?: null;
    }

    public function findById($id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ?: null;
    }

    public function setResetToken(int $userId, string $token, int $expires)
    {
        $stmt = $this->db->prepare('UPDATE users SET reset_token = :t, reset_expires = :e, updated_at = :u WHERE id = :id');
        $stmt->execute([':t' => $token, ':e' => $expires, ':u' => time(), ':id' => $userId]);
    }

    public function verifyResetToken(string $token): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE reset_token = :t LIMIT 1');
        $stmt->execute([':t' => $token]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$res) return null;
        if (isset($res['reset_expires']) && $res['reset_expires'] < time()) return null;
        return $res;
    }

    public function resetPassword(int $userId, string $hashed)
    {
        $stmt = $this->db->prepare('UPDATE users SET password = :p, reset_token = NULL, reset_expires = NULL, updated_at = :u WHERE id = :id');
        $stmt->execute([':p' => $hashed, ':u' => time(), ':id' => $userId]);
    }
}
