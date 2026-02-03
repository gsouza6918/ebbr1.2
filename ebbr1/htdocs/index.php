<?php
require 'db.php'; // Já inicia a sessão e conecta

$stmt = $pdo->query("SELECT * FROM listas ORDER BY id DESC");
$listas = $stmt->fetchAll();
$filtro_lista = isset($_GET['lista']) && $_GET['lista'] != 'geral' ? $_GET['lista'] : 'geral';

// --- CONFIGURAÇÃO DAS CONSULTAS ---
// Se for GERAL, soma tudo. Se for ESPECÍFICO, filtra pelo ID da lista.

if ($filtro_lista == 'geral') {
    // Query para PONTOS (Geral)
    $sql_pontos = "SELECT m.nome, m.psn, SUM(p.pontos) as total_pontos 
                   FROM membros m LEFT JOIN pontuacoes p ON m.id = p.membro_id 
                   GROUP BY m.id ORDER BY total_pontos DESC, m.psn ASC";
    
    // Query para PRESENÇA (Geral)
    $sql_presenca = "SELECT m.nome, m.psn, SUM(p.presenca) as total_presenca 
                     FROM membros m LEFT JOIN pontuacoes p ON m.id = p.membro_id 
                     GROUP BY m.id ORDER BY total_presenca DESC, m.psn ASC";
                     
    $stmt_pontos = $pdo->query($sql_pontos);
    $stmt_presenca = $pdo->query($sql_presenca);

} else {
    // Query para PONTOS (Específico)
    $sql_pontos = "SELECT m.nome, m.psn, COALESCE(p.pontos, 0) as total_pontos 
                   FROM membros m LEFT JOIN pontuacoes p ON m.id = p.membro_id AND p.lista_id = :lista 
                   ORDER BY total_pontos DESC, m.psn ASC";

    // Query para PRESENÇA (Específico) - CORREÇÃO APLICADA AQUI
    $sql_presenca = "SELECT m.nome, m.psn, COALESCE(p.presenca, 0) as total_presenca 
                     FROM membros m LEFT JOIN pontuacoes p ON m.id = p.membro_id AND p.lista_id = :lista 
                     ORDER BY total_presenca DESC, m.psn ASC";

    $stmt_pontos = $pdo->prepare($sql_pontos);
    $stmt_pontos->execute(['lista' => $filtro_lista]);

    $stmt_presenca = $pdo->prepare($sql_presenca);
    $stmt_presenca->execute(['lista' => $filtro_lista]);
}

$ranking_pontos = $stmt_pontos->fetchAll();
$ranking_presenca = $stmt_presenca->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EBBR - Ranking Oficial</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        function filtrarLista(val) { window.location.href = "index.php?lista=" + val; }
    </script>
</head>
<body>

    <?php $path = ""; include 'includes/navbar.php'; ?>

    <div class="container">
        <header>
            <div class="header-wrapper">
                <img src="logo.png" alt="EBBR Logo" class="logo">
            </div>
        </header>

        <div class="filter-container">
            <label class="filter-label" style="display:block; margin-bottom:5px;">Filtrar Evento:</label>
            <select class="filter-select" onchange="filtrarLista(this.value)">
                <option value="geral" <?= $filtro_lista == 'geral' ? 'selected' : '' ?>>🔴 GERAL (TODOS)</option>
                <?php foreach ($listas as $lista): ?>
                <option value="<?= $lista['id'] ?>" <?= $filtro_lista == $lista['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($lista['nome_lista']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="split-screen">
            <div class="ranking-col">
                <h2>⚡ Ranking de Pontos</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th width="10%">#</th>
                                <th>Nome</th>
                                <th>PSN ID</th>
                                <th>Pts</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ranking_pontos as $i => $row): 
                                $rankClass = ($i < 3) ? 'rank-' . ($i + 1) : '';
                                // Ícones do Top 3
                                $medalha = '';
                                if ($i == 0) $medalha = '🥇 ';
                                if ($i == 1) $medalha = '🥈 ';
                                if ($i == 2) $medalha = '🥉 ';
                            ?>
                            <tr class="<?= $rankClass ?>">
                                <td><?= $i + 1 ?>º</td>
                                <td style="font-weight:bold;"><?= $medalha . htmlspecialchars($row['nome']) ?></td>
                                <td style="color: #bbb; font-family: monospace;"><?= htmlspecialchars($row['psn']) ?></td>
                                <td><?= $row['total_pontos'] ? $row['total_pontos'] : 0 ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="ranking-col">
                <h2>🏆 Ranking de Presença</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th width="10%">#</th>
                                <th>Nome</th>
                                <th>PSN ID</th>
                                <th>Qtd</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ranking_presenca as $i => $row): 
                                $rankClass = ($i < 3) ? 'rank-' . ($i + 1) : '';
                                $medalha = '';
                                if ($i == 0) $medalha = '🥇 ';
                                if ($i == 1) $medalha = '🥈 ';
                                if ($i == 2) $medalha = '🥉 ';
                            ?>
                            <tr class="<?= $rankClass ?>">
                                <td><?= $i + 1 ?>º</td>
                                <td style="font-weight:bold;"><?= $medalha . htmlspecialchars($row['nome']) ?></td>
                                <td style="color: #bbb; font-family: monospace;"><?= htmlspecialchars($row['psn']) ?></td>
                                <td><?= $row['total_presenca'] ? $row['total_presenca'] : 0 ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 20px; padding-bottom: 20px;">
            <a href="login.php" style="color: #666; text-decoration: none; font-size: 1rem;">Painel Administrativo</a>
        </div>
    </div>

    <a href="https://chat.whatsapp.com/KYkGchXiwRvCo1iOo4vEA4" class="whatsapp-float" target="_blank">
        <i class="fab fa-whatsapp"></i>
    </a>

    <div id="guilhermePoll" class="modal-overlay">
        <div class="modal-box">
            <h2 style="color: var(--primary-red); text-transform: uppercase;">📊 Pesquisa EBBR</h2>
            <br><p style="font-size: 1.1rem;">Você acha que o <strong>GUILHERME</strong> é o melhor membro do grupo?</p><br>
            <div id="voteButtons">
                <button class="poll-btn btn-yes" onclick="computarVoto('SIM')">SIM</button>
                <button class="poll-btn btn-no" onclick="computarVoto('NAO')">NÃO</button>
            </div>
            <div id="fakeResult" style="display: none;">
                <h3 style="color: #28a745;">✅ Computado!</h3>
                <p>Sua escolha: <strong style="font-size: 1.2rem; color: #28a745;">SIM</strong></p>
                <table class="fake-table">
                    <tr><th colspan="2">PARCIAIS</th></tr>
                    <tr><td width="20%">SIM</td><td><div class="bar-container"><div class="bar-fill" style="width: 100%; background: #28a745;">100%</div></div></td></tr>
                    <tr><td>NÃO</td><td><div class="bar-container"><div class="bar-fill" style="width: 0%; background: #dc3545;">0%</div></div></td></tr>
                </table>
                <br><button class="btn" onclick="fecharModal()">Entrar no Site</button>
            </div>
        </div>
    </div>
    <script>
        window.addEventListener('load', function() {
            if (!localStorage.getItem('voto_guilherme_feito')) { document.getElementById('guilhermePoll').style.display = 'flex'; }
        });
        function computarVoto(voto) {
            if(voto === 'NAO') { alert("Obrigado por votar SIM"); }
            document.getElementById('voteButtons').style.display = 'none';
            document.getElementById('fakeResult').style.display = 'block';
            localStorage.setItem('voto_guilherme_feito', 'true');
        }
        function fecharModal() { document.getElementById('guilhermePoll').style.display = 'none'; }
    </script>
</body>
</html>