<?php
namespace NoteVault\Services;

use NoteVault\Models\User;
use NoteVault\Core\JWTHandler;

class AuthService
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    public function register(array $data)
    {
        // validation
        if (empty($data['email']) || empty($data['password']) || empty($data['name'])) {
            throw new \Exception('name, email and password are required', 400);
        }
        if ($this->userModel->findByEmail($data['email'])) {
            throw new \Exception('Email already registered', 409);
        }

        $hashed = password_hash($data['password'], PASSWORD_DEFAULT);
        $user = $this->userModel->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $hashed,
        ]);

        return $user;
    }

    public function login(string $email, string $password)
    {
        $user = $this->userModel->findByEmail($email);
        if (!$user) throw new \Exception('Invalid credentials', 401);
        if (!password_verify($password, $user['password'])) throw new \Exception('Invalid credentials', 401);

        $token = JWTHandler::generate(['sub' => $user['id'], 'email' => $user['email']]);
        return ['token' => $token, 'user' => $user];
    }

    public function verifyToken(string $jwt)
    {
        return JWTHandler::verify($jwt);
    }

    public function forgotPassword(string $email)
    {
        $user = $this->userModel->findByEmail($email);
        if (!$user) return null;
        $token = bin2hex(random_bytes(16));
        $expires = time() + 3600; // 1 hour
        $this->userModel->setResetToken($user['id'], $token, $expires);
        // In a real app we'd email this link. Here we return the token so it can be shown/tested.
        return ['reset_token' => $token, 'expires' => $expires];
    }

    public function resetPassword(string $token, string $newPassword)
    {
        $user = $this->userModel->verifyResetToken($token);
        if (!$user) throw new \Exception('Invalid or expired token', 400);
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->userModel->resetPassword((int)$user['id'], $hashed);
        return true;
    }
}
