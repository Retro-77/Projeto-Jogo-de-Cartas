<?php require_once __DIR__ . "/config/bootstrap.php"; ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>O Jogo de Cartas</title>
    <link rel="stylesheet" href="public/css/estilo.css">
</head>
<body>
    <header>
        <h1>⚔️ O Jogo de Cartas ⚔️</h1>
        <div class="user-menu">
            <span>👤 <?= htmlspecialchars($_SESSION['usuario_login']) ?></span>
            <a href="logout.php" class="btn-sair">Sair</a>
        </div>
    </header>

    <div class="container">
        <div class="botoes">
            <a class="botaoMenu botao" id="botaoJogar" href="views/jogar.php">Jogar Agora</a>
            <a class="botaoMenu botao" id="botaoDeck" href="views/deck.php">Meu Deck</a>
            <a class="botaoMenu botao" id="botaoCartas" href="views/cartas.php">Cartas</a>
            <a class="botaoMenu botao" id="botaoRegras" href="views/tutorial.php">Regras</a>
            <button class="botaoMenu botao" id="botaoFeedback" onclick="mostrarToastFeedback()">Feedback</button>
        </div>
    </div>

    <script>
        function mostrarToastFeedback() {
            if (document.getElementById('toastFeedback')) return;
            const toast = document.createElement('div');
            toast.id = 'toastFeedback';
            toast.style.cssText = 'position:fixed;top:20px;right:20px;background:#1a1f2f;border-left:5px solid #00c3ff;padding:20px;border-radius:8px;box-shadow:0 10px 30px rgba(0,0,0,0.6);z-index:999999;color:white;font-family:Arial,sans-serif;max-width:350px;';
            toast.innerHTML = `
                <h3 style="margin: 0 0 10px 0; color: gold; font-size: 18px;">📝 Feedback</h3>
                <p style="margin: 0 0 15px 0; font-size: 14px;">Deseja abrir o formulário?</p>
                <div style="display: flex; gap: 10px;">
                    <button onclick="window.open('https://forms.gle/vXZ5wz2E24Nvuh6M7','_blank'); this.parentElement.parentElement.remove();" style="flex: 1; background: #00c3ff; color: black; border: none; padding: 10px; border-radius: 5px; font-weight: bold; cursor: pointer;">Sim</button>
                    <button onclick="this.parentElement.parentElement.remove();" style="flex: 1; background: #444; color: white; border: none; padding: 10px; border-radius: 5px; cursor: pointer;">Não</button>
                </div>
            `;
            document.body.appendChild(toast);
            setTimeout(() => { if(document.getElementById('toastFeedback')) document.getElementById('toastFeedback').remove(); }, 10000);
        }
    </script>
</body>
</html>