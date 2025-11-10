<?php
// Simple front controller / router
// Use Composer autoload (PSR-4). Run `composer dump-autoload` if vendor/autoload.php is missing.
// Composer autoload
// Suppress deprecation notices from third-party libraries (PHP 8.1+)
// They should be fixed in upstream packages; this silences the warning in dev runs.
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
ini_set('display_errors', '1');
require_once __DIR__ . '/../vendor/autoload.php';

// Load environment variables (if phpdotenv is installed)
if (class_exists('\Dotenv\Dotenv')) {
    try {
        $dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
        $dotenv->safeLoad();
    } catch (Throwable $e) {
        // ignore dotenv errors, env vars are optional
    }
}

use NoteVault\Controllers\AuthController;
use NoteVault\Controllers\NoteController;
use NoteVault\Services\AuthService;

// Helpers
function getBearerToken()
{
    $h = null;
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $h = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (isset($headers['Authorization'])) $h = $headers['Authorization'];
    }
    if (!$h) return null;
    if (preg_match('/Bearer\s+(.*)$/i', $h, $m)) return $m[1];
    return null;
}

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if ($base && strpos($uri, $base) === 0) $uri = substr($uri, strlen($base));
$uri = '/' . trim($uri, '/');

$authController = new AuthController();
$noteController = new NoteController();
$authService = new AuthService();

// Serve SPA and static assets when present
// If request is GET and matches an existing file in this public directory, serve it directly.
if ($method === 'GET') {
    $filePath = __DIR__ . $uri;
    // serve root SPA
    if ($uri === '/' || $uri === '/index.html') {
        header('Content-Type: text/html; charset=utf-8');
        readfile(__DIR__ . '/index.html');
        exit;
    }
    // serve other static files (css, js, images) if they exist
    if ($uri !== '/' && file_exists($filePath) && is_file($filePath) && basename($filePath) !== basename(__FILE__)) {
        $mime = function_exists('mime_content_type') ? mime_content_type($filePath) : 'application/octet-stream';
        header('Content-Type: ' . $mime);
        readfile($filePath);
        exit;
    }

    // If URI points to a directory (e.g. /app or /app/), try to serve its index.html
    if ($uri !== '/' && file_exists($filePath) && is_dir($filePath)) {
        $indexFile = rtrim($filePath, '/') . '/index.html';
        if (file_exists($indexFile)) {
            header('Content-Type: text/html; charset=utf-8');
            readfile($indexFile);
            exit;
        }
    }

    // SPA fallback: if this is a GET for a path that isn't an API route, serve index.html so client-side routing works
    $apiPrefixes = ['/login', '/register', '/password', '/notes'];
    $isApi = false;
    foreach ($apiPrefixes as $p) {
        if (strpos($uri, $p) === 0) { $isApi = true; break; }
    }
    if (!$isApi) {
        header('Content-Type: text/html; charset=utf-8');
        readfile(__DIR__ . '/index.html');
        exit;
    }
}

// route matching
// Authentication
if ($uri === '/register' && $method === 'POST') {
    $authController->register();
}
if ($uri === '/login' && $method === 'POST') {
    $authController->login();
}
if ($uri === '/password/forgot' && $method === 'POST') {
    $authController->forgot();
}
if ($uri === '/password/reset' && $method === 'POST') {
    $authController->reset();
}

// Notes endpoints (require auth)
if (preg_match('#^/notes(?:/([0-9]+))?(?:/archive)?$#', $uri, $matches)) {
    // verify token
    $token = getBearerToken();
    if (!$token) {
        http_response_code(401);
        echo json_encode(['error' => 'Authorization required']);
        exit;
    }
    $payload = $authService->verifyToken($token);
    if (!$payload) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid or expired token']);
        exit;
    }

    $id = isset($matches[1]) && $matches[1] !== '' ? $matches[1] : null;

    // archive path detection
    $isArchivePath = substr($uri, -8) === '/archive' || strpos($uri, '/archive') !== false;

    switch ($method) {
        case 'GET':
            if ($id) $noteController->show($payload, $id);
            $noteController->index($payload);
            break;
        case 'POST':
            if ($id) { http_response_code(400); echo json_encode(['error' => 'Bad request']); exit; }
            $noteController->create($payload);
            break;
        case 'PUT':
            if (!$id) { http_response_code(400); echo json_encode(['error' => 'id required']); exit; }
            $noteController->update($payload, $id);
            break;
        case 'PATCH':
            if (!$id) { http_response_code(400); echo json_encode(['error' => 'id required']); exit; }
            // route: /notes/{id}/archive
            $noteController->archive($payload, $id);
            break;
        case 'DELETE':
            if (!$id) { http_response_code(400); echo json_encode(['error' => 'id required']); exit; }
            $noteController->delete($payload, $id);
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
    exit;
}

// default route
http_response_code(404);
header('Content-Type: application/json');
echo json_encode(['error' => 'Not found']);
