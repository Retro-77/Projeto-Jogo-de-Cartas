<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
 
$DB_HOST = 'localhost';
$DB_NAME = 'jogo_cartas';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER, $DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die(json_encode(['ok' => false, 'erro' => 'BD: ' . $e->getMessage()]));
}

$arquivoAtual = basename($_SERVER['PHP_SELF']);
$arquivosLivres = ['login.php', 'cadastro.php', 'logout.php'];

if (!isset($_SESSION['usuario_id']) && !in_array($arquivoAtual, $arquivosLivres)) {
    $path = (strpos($_SERVER['PHP_SELF'], '/views/') !== false || strpos($_SERVER['PHP_SELF'], '/api/') !== false) ? '../login.php' : 'login.php';
    header("Location: $path");
    exit;
}

define('PARTIDAS_DIR', dirname(__DIR__) . '/data/partidas/');
if (!is_dir(PARTIDAS_DIR)) @mkdir(PARTIDAS_DIR, 0777, true);

require_once __DIR__ . '/Partida.php';
require_once dirname(__DIR__) . '/src/funcoes.php';