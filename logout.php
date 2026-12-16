<?php
require_once __DIR__ . "/config/bootstrap.php";

if (isset($_SESSION['usuario_id'])) {
    // Limpa o token no banco de dados
    $pdo->prepare("UPDATE Usuario SET token_sessao = NULL WHERE id = ?")->execute([$_SESSION['usuario_id']]);
}

session_destroy();
header("Location: login.php");
exit;