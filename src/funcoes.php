<?php
// src/funcoes.php

function carregarDeck($pdo, $idDeck)
{
    $sql = "SELECT m.id, m.nome, m.imagem, m.vida_base as hp, m.ataque_base as atk,
                   m.magia_base as magia, m.pontos_por_derrota as pontos,
                   COALESCE(m.id_origem_evolucao, 0) as evolucao, dc.quantidade,
                   e1.nome as elemento1, e2.nome as elemento2,
                   (SELECT GROUP_CONCAT(s.nome SEPARATOR ', ') FROM Monstro_Simbolo ms JOIN Simbolo s ON s.id = ms.id_simbolo WHERE ms.id_monstro = m.id) as simbolos
            FROM Deck_Composicao dc
            JOIN Monstro m ON m.id = dc.id_monstro
            LEFT JOIN Elemento e1 ON e1.id = m.id_elemento1
            LEFT JOIN Elemento e2 ON e2.id = m.id_elemento2
            WHERE dc.id_deck = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idDeck]);
    $cartas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $deck = [];
    foreach ($cartas as $c) {
        for ($i = 0; $i < $c['quantidade']; $i++) {
            $deck[] = [
                'id' => $c['id'],
                'nome' => $c['nome'],
                'imagem' => $c['imagem'],
                'atk' => (int) $c['atk'],
                'hp' => (int) $c['hp'],
                'hp_max' => (int) $c['hp'],
                'magia' => (int) $c['magia'],
                'pontos' => (int) $c['pontos'],
                'evolucao' => (int) $c['evolucao'],
                'elemento1' => $c['elemento1'] ?? 'Normal',
                'elemento2' => $c['elemento2'] ?? '',
                'simbolos' => $c['simbolos'] ?? 'Nenhum',
                'turnosNoCampo' => 0
            ];
        }
    }
    shuffle($deck);
    return $deck;
}

function criarPartida($deckJogador1, $idUsuario1 = null)
{
    $id = bin2hex(random_bytes(8));
    $estado = [
        'turno' => 0,
        'jogadorAtual' => 0,
        'pontos' => [0, 0],
        'campo' => [
            0 => ['ativo' => null, 'banco' => [null, null, null]],
            1 => ['ativo' => null, 'banco' => [null, null, null]]
        ],
        'mao' => [
            0 => array_slice($deckJogador1, 0, 5),
            1 => []
        ],
        'deck' => [
            0 => array_slice($deckJogador1, 5),
            1 => []
        ],
        'cemiterio' => [[], []],
        'setup' => [false, false],
        'comprou' => false,
        'usouAtaque' => false,
        'equipou_turno' => false,
        'aguardando_troca' => null,
        'usuarios' => [$idUsuario1, null],
        'historico' => [],
        'jogador1_conectado' => true,
        'jogador2_conectado' => false
    ];

    Partida::criar($id, $estado);
    return $id;
}

function adicionarHistorico(&$partida, $jogador, $texto)
{
    if (!isset($partida['historico'])) $partida['historico'] = [];
    $partida['historico'][] = [
        'turno' => $partida['turno'] ?? 0,
        'jogador' => $jogador,
        'texto' => $texto
    ];
    if (count($partida['historico']) > 100) {
        $partida['historico'] = array_slice($partida['historico'], -100);
    }
}

function podeComprar($partida, $jogador)
{
    if (!empty($partida['comprou'])) {
        return ['ok' => false, 'erro' => 'Já comprou neste turno'];
    }
    $qtdMao = isset($partida['mao'][$jogador]) ? count($partida['mao'][$jogador]) : 0;
    if ($qtdMao >= 7) {
        return ['ok' => false, 'erro' => 'Sua mão está cheia (máx 7)'];
    }
    return ['ok' => true];
}

function carregarPartida($id) { return Partida::carregar($id); }
function salvarPartida($id, $partida) { return Partida::salvar($id, $partida); }

function podeInvocar($partida, $jogador, $carta, $tipoDestino, $slotAtual)
{
    if ($carta['evolucao'] > 0) {
        if ($tipoDestino == 'banco') {
            return ['ok' => false, 'erro' => 'Evoluções só podem ser jogadas no campo Ativo'];
        }
        if ($slotAtual === null) {
            return ['ok' => false, 'erro' => 'Você precisa de um monstro básico no campo para evoluir'];
        }
        if ($carta['evolucao'] != $slotAtual['id']) {
            return ['ok' => false, 'erro' => 'Este monstro não é a evolução do monstro no campo'];
        }
        if (($slotAtual['turnosNoCampo'] ?? 0) < 1) {
            return ['ok' => false, 'erro' => 'Este monstro precisa estar em campo por pelo menos 1 turno para evoluir'];
        }
        return ['ok' => true, 'tipo' => 'evolucao'];
    } 
    if ($slotAtual !== null) {
        return ['ok' => false, 'erro' => 'Slot ocupado'];
    }
    return ['ok' => true, 'tipo' => 'normal'];
}

function podeEquiparAtaque($partida, $jogador, $monstro, $ataque, $pdo)
{
    if ($monstro['magia'] < $ataque['mag_min']) {
        return ['ok' => false, 'erro' => "Magia insuficiente (precisa {$ataque['mag_min']})"];
    }
    if ($monstro['atk'] < $ataque['atk_min']) {
        return ['ok' => false, 'erro' => "Ataque mínimo do monstro é {$ataque['atk_min']}"];
    }
    $stmt = $pdo->prepare("SELECT id_simbolo FROM Ataque_Simbolo WHERE id_ataque = ?");
    $stmt->execute([$ataque['id']]);
    $simbolosNecessarios = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($simbolosNecessarios)) {
        $stmt2 = $pdo->prepare("SELECT id_simbolo FROM Monstro_Simbolo WHERE id_monstro = ?");
        $stmt2->execute([$monstro['id']]);
        $simbolosMonstro = $stmt2->fetchAll(PDO::FETCH_COLUMN);

        $tem = false;
        foreach ($simbolosNecessarios as $s) {
            if (in_array($s, $simbolosMonstro)) { $tem = true; break; }
        }
        if (!$tem) return ['ok' => false, 'erro' => 'Monstro não possui os símbolos necessários'];
    }
    return ['ok' => true];
}

// ============================================================
// VANTAGEM DE ELEMENTOS
// ============================================================
function calcularBonusElemento($atacante, $defensor)
{
    $elemAtk = [$atacante['elemento1'] ?? 'Normal'];
    if (!empty($atacante['elemento2'])) $elemAtk[] = $atacante['elemento2'];

    $elemDef = [$defensor['elemento1'] ?? 'Normal'];
    if (!empty($defensor['elemento2'])) $elemDef[] = $defensor['elemento2'];

    if (in_array('Normal', $elemDef)) return 0;

    $matriz = [
        'Normal' => ['Normal'=>0,'Fogo'=>0,'Água'=>0,'Planta'=>0,'Luz'=>0,'Trevas'=>0],
        'Fogo'   => ['Normal'=>0,'Fogo'=>0,'Água'=>0,'Planta'=>30,'Luz'=>0,'Trevas'=>0],
        'Água'   => ['Normal'=>0,'Fogo'=>30,'Água'=>0,'Planta'=>0,'Luz'=>0,'Trevas'=>0],
        'Planta' => ['Normal'=>0,'Fogo'=>0,'Água'=>30,'Planta'=>0,'Luz'=>0,'Trevas'=>0],
        'Luz'    => ['Normal'=>0,'Fogo'=>0,'Água'=>0,'Planta'=>0,'Luz'=>0,'Trevas'=>30],
        'Trevas' => ['Normal'=>0,'Fogo'=>0,'Água'=>0,'Planta'=>0,'Luz'=>30,'Trevas'=>0],
    ];

    $bonus = 0;
    foreach ($elemAtk as $ea) {
        if ($ea === 'Normal') continue;
        foreach ($elemDef as $ed) {
            $bonus += $matriz[$ea][$ed] ?? 0;
        }
    }
    return $bonus;
}

// ============================================================
// EXECUTAR ATAQUE
// ============================================================
function executarAtaque(&$partida, $jogador, $indiceAtacante, $indiceAtaque, $tipoAlvoInput, $indiceAlvoInput)
{
    $atacante = &$partida['campo'][$jogador][$indiceAtacante];
    if (!$atacante || empty($atacante['ataques_equipados'][$indiceAtaque])) {
        return ['ok' => false, 'erro' => 'Ataque inválido'];
    }

    $ataque = $atacante['ataques_equipados'][$indiceAtaque];
    $alvoTipo = $ataque['alvo'] ?? 'Ativo';
    $danoBase = (int)$ataque['dano'];
    $oponente = 1 - $jogador;
    $ganhouPontos = 0;
    $detalhes = [];

    $aplicarDano = function(&$alvo, $danoBase) use ($atacante) {
        if (!$alvo) return 0;
        $bonus = calcularBonusElemento($atacante, $alvo);
        $danoFinal = $danoBase + $bonus;
        if ($danoFinal < 0) $danoFinal = 0;
        $alvo['hp'] -= $danoFinal;
        return $danoFinal;
    };

    if ($alvoTipo == 'TodosOponente') {
        if ($partida['campo'][$oponente]['ativo']) {
            $d = $aplicarDano($partida['campo'][$oponente]['ativo'], $danoBase);
            $detalhes[] = "Ativo inimigo sofreu $d de dano";
        }
        foreach ($partida['campo'][$oponente]['banco'] as $i => &$m) {
            if ($m) {
                $d = $aplicarDano($m, $danoBase);
                $detalhes[] = "Banco inimigo ($i) sofreu $d de dano";
            }
        }
        unset($m);
    }
    else if ($alvoTipo == 'ProprioBanco') {
        foreach ($partida['campo'][$jogador]['banco'] as &$m) {
            if ($m) {
                $m['hp'] += $danoBase;
                if ($m['hp'] > $m['hp_max']) $m['hp'] = $m['hp_max'];
            }
        }
        unset($m);
        adicionarHistorico($partida, $jogador, "Usou {$ataque['nome']} e curou o próprio banco");
        return ['ok' => true, 'dano' => 0, 'morreu' => false, 'pontos' => 0, 'fim_jogo' => false, 'vencedor' => null, 'ataque' => $ataque, 'detalhes' => $detalhes];
    }
    else {
        if ($tipoAlvoInput == 'ativo') {
            if ($partida['campo'][$oponente]['ativo']) {
                $d = $aplicarDano($partida['campo'][$oponente]['ativo'], $danoBase);
                $detalhes[] = "Ativo inimigo sofreu $d de dano";
            }
        } else if ($tipoAlvoInput == 'banco') {
            if (!empty($partida['campo'][$oponente]['banco'][$indiceAlvoInput])) {
                $d = $aplicarDano($partida['campo'][$oponente]['banco'][$indiceAlvoInput], $danoBase);
                $detalhes[] = "Banco inimigo ($indiceAlvoInput) sofreu $d de dano";
            } else {
                return ['ok' => false, 'erro' => 'Não há monstro neste slot do banco!'];
            }
        }
    }

    $ativoMorto = false;
    if ($partida['campo'][$oponente]['ativo'] && $partida['campo'][$oponente]['ativo']['hp'] <= 0) {
        $alvoMorto = $partida['campo'][$oponente]['ativo'];
        $ganhouPontos += (int)($alvoMorto['pontos'] ?? 1);
        $partida['cemiterio'][$oponente][] = $alvoMorto;
        $partida['campo'][$oponente]['ativo'] = null;
        $ativoMorto = true;
        adicionarHistorico($partida, $jogador, "Derrotou {$alvoMorto['nome']} (Ativo inimigo)");
    }

    foreach ($partida['campo'][$oponente]['banco'] as $i => $m) {
        if ($m && $m['hp'] <= 0) {
            $ganhouPontos += (int)($m['pontos'] ?? 1);
            $partida['cemiterio'][$oponente][] = $m;
            $partida['campo'][$oponente]['banco'][$i] = null;
            adicionarHistorico($partida, $jogador, "Derrotou {$m['nome']} (Banco inimigo)");
        }
    }

    $partida['pontos'][$jogador] += $ganhouPontos;

    $temAtivo = !empty($partida['campo'][$oponente]['ativo']);
    $temBanco = false;
    foreach ($partida['campo'][$oponente]['banco'] as $m) {
        if ($m) { $temBanco = true; break; }
    }

    $fim_jogo = false;
    $vencedor = null;

    if ($ativoMorto) {
        if ($temBanco) {
            $partida['aguardando_troca'] = $oponente;
        } else {
            $fim_jogo = true;
            $vencedor = $jogador;
        }
    }

    if (($partida['pontos'][$jogador] ?? 0) >= 10) {
        $fim_jogo = true;
        $vencedor = $jogador;
    }

    if ($fim_jogo) {
        $partida['fim_jogo'] = true;
        $partida['vencedor'] = $vencedor;
        adicionarHistorico($partida, $jogador, "Fim de jogo! Vencedor: " . ($vencedor == $jogador ? 'Você' : 'Oponente'));
    }

    adicionarHistorico($partida, $jogador, "Usou {$ataque['nome']} ({$ataque['descricao']})");

    return ['ok' => true, 'dano' => $danoBase, 'morreu' => $ganhouPontos > 0, 'pontos' => $ganhouPontos, 'fim_jogo' => $fim_jogo, 'vencedor' => $vencedor, 'ataque' => $ataque, 'detalhes' => $detalhes];
}

function resetarEquiparTurno(&$partida, $jogador) {
    foreach ($partida['campo'][$jogador]['banco'] as &$m) { if ($m) $m['equipou_turno'] = false; }
    if ($partida['campo'][$jogador]['ativo']) $partida['campo'][$jogador]['ativo']['equipou_turno'] = false;
}

function podePassarTurno($partida, $jogador)
{
    if ($jogador != $partida['jogadorAtual']) return ['ok' => false, 'erro' => 'Não é seu turno'];
    if (!$partida['comprou']) return ['ok' => false, 'erro' => 'Você precisa comprar pelo menos uma carta'];
    return ['ok' => true];
}

function atualizarTurnosCampo(&$partida)
{
    for ($j = 0; $j < 2; $j++) {
        if ($partida['campo'][$j]['ativo']) {
            $partida['campo'][$j]['ativo']['turnosNoCampo']++;
        }
        for ($i = 0; $i < 3; $i++) {
            if ($partida['campo'][$j]['banco'][$i]) {
                $partida['campo'][$j]['banco'][$i]['turnosNoCampo']++;
            }
        }
    }
}
?>