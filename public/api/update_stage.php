<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

header('Content-Type: application/json');

$user = Auth::user();
if ($user === null) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'method_not_allowed']);
    exit;
}

$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
if (!Csrf::verify(is_string($token) ? $token : null)) {
    http_response_code(419);
    echo json_encode(['error' => 'invalid_csrf']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode((string) $raw, true);

if (!is_array($data) || !isset($data['phone_number'])) {
    http_response_code(422);
    echo json_encode(['error' => 'invalid_payload']);
    exit;
}

$phoneNumber = (string) $data['phone_number'];
$stage = isset($data['stage']) ? (string) $data['stage'] : '';

if (!CustomerRepository::find($phoneNumber)) {
    http_response_code(404);
    echo json_encode(['error' => 'customer_not_found']);
    exit;
}

CustomerRepository::updateStage($phoneNumber, $stage, (string) $user['id']);

echo json_encode(['ok' => true]);
