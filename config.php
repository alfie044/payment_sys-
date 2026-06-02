<?php
declare(strict_types=1);

session_start();

$host = "127.0.0.1";
$dbname = "student_guidance_system";
$user = "root";
$pass = "";

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

function json_response(bool $success, string $message = "", $data = null): void {
    header("Content-Type: application/json");
    echo json_encode([
        "success" => $success,
        "message" => $message,
        "data" => $data
    ]);
    exit;
}

function current_user(): ?array {
    return $_SESSION["user"] ?? null;
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        json_response(false, "Please login first.");
    }
    return $user;
}

function require_admin(): array {
    $user = require_login();
    if (($user["role"] ?? "") !== "admin") {
        json_response(false, "Admin access required.");
    }
    return $user;
}
