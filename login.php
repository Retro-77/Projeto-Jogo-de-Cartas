<?php
require_once __DIR__ . "/config/bootstrap.php";

if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$erro = '';
$sucesso = isset($_GET['cadastrado']) ? 'Conta criada! Faça login.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $senha = trim($_POST['senha'] ?? '');
    
    $stmt = $pdo->prepare("SELECT * FROM Usuario WHERE login = ?");
    $stmt->execute([$login]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($senha, $user['senha'])) {
        // NOVA REGRA: Se a conta já tiver um token ativo, bloqueia o login
        if (!empty($user['token_sessao'])) {
            $erro = "Esta conta já está em uso em outro dispositivo. Saia de lá primeiro.";
        } else {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare("UPDATE Usuario SET token_sessao = ? WHERE id = ?")->execute([$token, $user['id']]);
            
            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['usuario_login'] = $user['login'];
            $_SESSION['token_sessao'] = $token;
            
            header("Location: index.php");
            exit;
        }
    } else {
        $erro = "Login ou senha incorretos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Login - O Jogo de Cartas</title>
    <!-- Quebra-cache adicionado -->
    <link rel="stylesheet" href="public/css/estilo.css?v=<?= time() ?>">
</head>
<body style="display:flex; justify-content:center; align-items:center; height:100vh; margin:0; background:#1e1e1e;">
    <div style="background:#1a1f2f; padding:40px; border-radius:15px; border:2px solid #2a3040; width:350px; text-align:center;">
        <h2 style="color:gold; margin-bottom:20px;">Entrar no Jogo</h2>
        <?php if ($erro): ?><p style="color:#ff4444;"><?= $erro ?></p><?php endif; ?>
        <?php if ($sucesso): ?><p style="color:#28a745;"><?= $sucesso ?></p><?php endif; ?>
        
        <form method="POST">
            <input type="text" name="login" placeholder="Login" required style="width:100%; padding:12px; margin:10px 0; border-radius:8px; border:none; background:#2a3040; color:white;">
            <input type="password" name="senha" placeholder="Senha" required style="width:100%; padding:12px; margin:10px 0; border-radius:8px; border:none; background:#2a3040; color:white;">
            <button type="submit" style="width:100%; background:#00c3ff; color:black; border:none; padding:15px; border-radius:8px; font-weight:bold; cursor:pointer; margin-top:10px;">Entrar</button>
        </form>
        
        <p style="margin-top:20px; font-size:14px; color:#aaa;">Não tem conta? <a href="cadastro.php" style="color:gold; text-decoration:none;">Cadastre-se</a></p>
    </div>
</body>
</html>