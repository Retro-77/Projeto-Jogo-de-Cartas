<?php
require_once __DIR__ . "/config/bootstrap.php";

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $senha = trim($_POST['senha'] ?? '');
    
    if ($login && $senha) {
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO Usuario (login, senha) VALUES (?, ?)");
            $stmt->execute([$login, $senhaHash]);
            header("Location: login.php?cadastrado=1");
            exit;
        } catch (PDOException $e) {
            $erro = "Este login já está em uso.";
        }
    } else {
        $erro = "Preencha todos os campos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cadastro - O Jogo de Cartas</title>
    <link rel="stylesheet" href="public/css/estilo.css">
    <style>
        body { display: flex; justify-content: center; align-items: center; height: 100vh; }
        .auth-box { background: #1a1f2f; padding: 40px; border-radius: 15px; border: 2px solid #2a3040; width: 350px; text-align: center; }
        .auth-box h2 { color: gold; margin-bottom: 20px; }
        .auth-box input { width: 100%; padding: 12px; margin: 10px 0; border-radius: 8px; border: none; background: #2a3040; color: white; }
        .auth-box button { width: 100%; background: #00c3ff; color: black; border: none; padding: 15px; border-radius: 8px; font-weight: bold; cursor: pointer; margin-top: 10px; }
        .auth-box button:hover { background: #00d9ff; }
        .auth-box p { margin-top: 15px; font-size: 14px; }
        .auth-box a { color: #00c3ff; text-decoration: none; }
    </style>
</head>
<body>
    <div class="auth-box">
        <h2>Criar Conta</h2>
        <?php if ($erro): ?><p style="color: #ff4444;"><?= $erro ?></p><?php endif; ?>
        <form method="POST">
            <input type="text" name="login" placeholder="Nome de usuário (Login)" required>
            <input type="password" name="senha" placeholder="Senha" required>
            <button type="submit">Cadastrar</button>
        </form>
        <p>Já tem conta? <a href="login.php">Faça Login</a></p>
        <p><a href="index.php">Voltar ao Menu</a></p>
    </div>
</body>
</html>