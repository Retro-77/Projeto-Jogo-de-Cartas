<?php
// config/config.php
$host = 'localhost';
$dbname = 'jogo_cartas';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erro ao conectar: " . $e->getMessage());
}

define('DIR_PARTIDAS', __DIR__ . '/../data/partidas/');
if (!is_dir(DIR_PARTIDAS)) mkdir(DIR_PARTIDAS, 0777, true);
?>