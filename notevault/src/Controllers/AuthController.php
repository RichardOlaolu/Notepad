<?php
namespace NoteVault\Controllers;

use NoteVault\Services\AuthService;

class AuthController
{
    private $service;

    public function __construct()
    {
        $this->service = new AuthService();
    }

    private function json($data, $status = 200)
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public function register()
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        try {
            $user = $this->service->register($body);
            $this->json(['user' => $user], 201);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], $e->getCode() ?: 400);
        }
    }

    public function login()
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        try {
            if (empty($body['email']) || empty($body['password'])) {
                throw new \Exception('email and password required', 400);
            }
            $res = $this->service->login($body['email'], $body['password']);
            $this->json($res, 200);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], $e->getCode() ?: 400);
        }
    }

    public function forgot()
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (empty($body['email'])) {
            $this->json(['error' => 'email required'], 400);
        }
        $res = $this->service->forgotPassword($body['email']);
        if (!$res) $this->json(['message' => 'If the email exists, a reset token was generated'], 200);
        $this->json($res, 200);
    }

    public function reset()
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (empty($body['token']) || empty($body['password'])) {
            $this->json(['error' => 'token and new password required'], 400);
        }
        try {
            $this->service->resetPassword($body['token'], $body['password']);
            $this->json(['message' => 'Password reset successful'], 200);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], $e->getCode() ?: 400);
        }
    }
}
