<?php
require_once __DIR__ . "/../config/bootstrap.php";
header('Content-Type: application/json');

// Se não estiver logado, bloqueia
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(["ok" => false, "erro" => "Você precisa estar logado."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$nome = trim($data["nome"] ?? '');
$cartas = $data["cartas"] ?? [];
$idJogador = $_SESSION['usuario_id']; // <-- AQUI ESTÁ A CORREÇÃO

if (empty($nome)) {
    echo json_encode(["ok" => false, "erro" => "Dê um nome ao seu deck."]);
    exit;
}

if (count($cartas) != 30) {
    echo json_encode(["ok" => false, "erro" => "Deck deve ter exatamente 30 cartas."]);
    exit;
}

$contagem = [];
foreach ($cartas as $carta) {
    $id = $carta["id"];
    if (!isset($contagem[$id])) $contagem[$id] = 0;
    $contagem[$id]++;
    if ($contagem[$id] > 3) {
        echo json_encode(["ok" => false, "erro" => "A carta ID $id está repetida mais de 3 vezes."]);
        exit;
    }
}

try {
    $pdo->beginTransaction();
    
    // Verifica se o deck já existe para este jogador
    $stmt = $pdo->prepare("SELECT id FROM Deck_Usuario WHERE id_jogador = ? AND nome_deck = ?");
    $stmt->execute([$idJogador, $nome]);
    $idDeck = $stmt->fetchColumn();
    
    if ($idDeck) {
        // Se existe, apaga as cartas antigas
        $pdo->prepare("DELETE FROM Deck_Composicao WHERE id_deck = ?")->execute([$idDeck]);
    } else {
        // Se não existe, cria o deck
        $stmt = $pdo->prepare("INSERT INTO Deck_Usuario (id_jogador, nome_deck) VALUES (?, ?)");
        $stmt->execute([$idJogador, $nome]);
        $idDeck = $pdo->lastInsertId();
    }
    
    // Insere as cartas novas
    $stmt = $pdo->prepare("INSERT INTO Deck_Composicao (id_deck, id_monstro, quantidade) VALUES (?, ?, ?)");
    foreach ($contagem as $idMonstro => $qtd) {
        $stmt->execute([$idDeck, $idMonstro, $qtd]);
    }
    
    $pdo->commit();
    echo json_encode(["ok" => true, "mensagem" => "Deck salvo com sucesso!"]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(["ok" => false, "erro" => "Erro ao salvar: " . $e->getMessage()]);
}