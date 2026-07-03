<?php
/**
 * DigiBoard API — front controller.
 * All requests to /api/* are routed here (see .htaccess / router.php),
 * matched against the routes table below, then dispatched to a handler.
 */

require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/jwt.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function json_body(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function respond($data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function current_admin(): ?array {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/Bearer\s+(\S+)/', $header, $m)) {
        return null;
    }
    return jwt_decode($m[1], JWT_SECRET);
}

function require_auth(): array {
    $admin = current_admin();
    if (!$admin) {
        respond(['error' => 'Authentication required'], 401);
    }
    return $admin;
}

// ---- figure out the route ----
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = preg_replace('#^.*/api#', '', $uri);   // strip everything up to and including /api
$path = rtrim($path, '/');
if ($path === '') $path = '/';
$method = $_SERVER['REQUEST_METHOD'];

// ---- routes ----

// POST /auth/login
if ($method === 'POST' && $path === '/auth/login') {
    $body = json_body();
    $email = trim($body['email'] ?? '');
    $password = $body['password'] ?? '';

    if (!$email || !$password) {
        respond(['error' => 'Email and password are required'], 400);
    }

    $db = db_read();
    if (strtolower($email) !== strtolower($db['admin']['email'])) {
        respond(['error' => 'Invalid email or password'], 401);
    }
    if (!password_verify($password, $db['admin']['passwordHash'])) {
        respond(['error' => 'Invalid email or password'], 401);
    }

    $token = jwt_encode(['email' => $db['admin']['email']], JWT_SECRET, JWT_TTL_SECONDS);
    respond(['token' => $token, 'email' => $db['admin']['email']]);
}

// GET /auth/me
if ($method === 'GET' && $path === '/auth/me') {
    $admin = require_auth();
    respond(['email' => $admin['email']]);
}

// GET /notices  (supports ?active=true)
if ($method === 'GET' && $path === '/notices') {
    $db = db_read();
    $notices = $db['notices'];

    if (($_GET['active'] ?? '') === 'true') {
        $now = time();
        $notices = array_values(array_filter($notices, function ($n) use ($now) {
            if (!$n['active']) return false;
            if ($n['expiresAt'] && strtotime($n['expiresAt']) <= $now) return false;
            return true;
        }));
    }

    usort($notices, fn($a, $b) => strtotime($b['createdAt']) <=> strtotime($a['createdAt']));
    respond($notices);
}

// GET /notices/{id}
if ($method === 'GET' && preg_match('#^/notices/([a-zA-Z0-9]+)$#', $path, $m)) {
    $db = db_read();
    $notice = array_values(array_filter($db['notices'], fn($n) => $n['id'] === $m[1]));
    if (!$notice) respond(['error' => 'Notice not found'], 404);
    respond($notice[0]);
}

// POST /notices
if ($method === 'POST' && $path === '/notices') {
    require_auth();
    $body = json_body();
    $title = trim($body['title'] ?? '');
    $content = trim($body['content'] ?? '');

    if (!$title || !$content) {
        respond(['error' => 'Title and content are required'], 400);
    }

    $notice = [
        'id' => generate_id(),
        'title' => $title,
        'content' => $content,
        'category' => $body['category'] ?? 'general',
        'priority' => $body['priority'] ?? 'normal',
        'active' => isset($body['active']) ? (bool)$body['active'] : true,
        'createdAt' => iso_now(),
        'expiresAt' => $body['expiresAt'] ?? null,
    ];

    $db = db_read();
    $db['notices'][] = $notice;
    db_write($db);
    respond($notice, 201);
}

// PUT /notices/{id}
if ($method === 'PUT' && preg_match('#^/notices/([a-zA-Z0-9]+)$#', $path, $m)) {
    require_auth();
    $db = db_read();
    $idx = null;
    foreach ($db['notices'] as $i => $n) {
        if ($n['id'] === $m[1]) { $idx = $i; break; }
    }
    if ($idx === null) respond(['error' => 'Notice not found'], 404);

    $body = json_body();
    $existing = $db['notices'][$idx];

    $db['notices'][$idx] = [
        'id' => $existing['id'],
        'title' => isset($body['title']) ? trim($body['title']) : $existing['title'],
        'content' => isset($body['content']) ? trim($body['content']) : $existing['content'],
        'category' => $body['category'] ?? $existing['category'],
        'priority' => $body['priority'] ?? $existing['priority'],
        'active' => isset($body['active']) ? (bool)$body['active'] : $existing['active'],
        'createdAt' => $existing['createdAt'],
        'expiresAt' => array_key_exists('expiresAt', $body) ? $body['expiresAt'] : $existing['expiresAt'],
        'updatedAt' => iso_now(),
    ];

    db_write($db);
    respond($db['notices'][$idx]);
}

// PATCH /notices/{id}/toggle
if ($method === 'PATCH' && preg_match('#^/notices/([a-zA-Z0-9]+)/toggle$#', $path, $m)) {
    require_auth();
    $db = db_read();
    $idx = null;
    foreach ($db['notices'] as $i => $n) {
        if ($n['id'] === $m[1]) { $idx = $i; break; }
    }
    if ($idx === null) respond(['error' => 'Notice not found'], 404);

    $db['notices'][$idx]['active'] = !$db['notices'][$idx]['active'];
    db_write($db);
    respond($db['notices'][$idx]);
}

// DELETE /notices/{id}
if ($method === 'DELETE' && preg_match('#^/notices/([a-zA-Z0-9]+)$#', $path, $m)) {
    require_auth();
    $db = db_read();
    $idx = null;
    foreach ($db['notices'] as $i => $n) {
        if ($n['id'] === $m[1]) { $idx = $i; break; }
    }
    if ($idx === null) respond(['error' => 'Notice not found'], 404);

    $removed = array_splice($db['notices'], $idx, 1)[0];
    db_write($db);
    respond(['deleted' => $removed['id']]);
}

// GET /health
if ($method === 'GET' && $path === '/health') {
    respond(['status' => 'ok', 'time' => iso_now()]);
}

respond(['error' => 'Not found'], 404);
