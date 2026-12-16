<?php
require_once __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    if (DEBUG) {
        http_response_code(500);
        die(json_encode(['ok' => false, 'erro' => 'Erro na conexão: ' . $e->getMessage()]));
    }
    http_response_code(500);
    die(json_encode(['ok' => false, 'erro' => 'Erro interno de servidor.']));
}
