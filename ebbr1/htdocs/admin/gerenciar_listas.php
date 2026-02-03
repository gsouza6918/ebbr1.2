<?php
require '../db.php'; // Sessão já inicia aqui

// Verificação de segurança
if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }

// --- FUNÇÃO PARA VERIFICAR TOKEN CSRF ---
function checkCSRF() {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Erro de Segurança: Token inválido ou expirado. Tente recarregar a página.");
    }
}

// 1. LÓGICA DE GERENCIAMENTO
if (isset($_POST['add_membro'])) {
    checkCSRF();
    $nome = $_POST['nome_membro'];
    $psn = $_POST['psn_membro'];
    if(!empty($nome) && !empty($psn)) {
        $pdo->prepare("INSERT INTO membros (nome, psn) VALUES (?, ?)")->execute([$nome, $psn]);
        header("Location: gerenciar_listas.php?lista_id=" . ($_GET['lista_id'] ?? '')); exit;
    }
}

if (isset($_GET['excluir_membro'])) {
    // Para exclusão via GET, verificamos o token na URL (simples)
    if (!isset($_GET['token']) || $_GET['token'] !== $_SESSION['csrf_token']) { die("Erro de segurança ao excluir."); }
    
    $id_del = $_GET['excluir_membro'];
    $pdo->prepare("DELETE FROM membros WHERE id = ?")->execute([$id_del]);
    
    $redirect = "gerenciar_listas.php";
    if(isset($_GET['lista_id'])) $redirect .= "?lista_id=" . $_GET['lista_id'];
    header("Location: $redirect"); exit;
}

if (isset($_POST['add_lista'])) {
    checkCSRF();
    $pdo->prepare("INSERT INTO listas (nome_lista) VALUES (?)")->execute([$_POST['nome_lista']]);
    header("Location: gerenciar_listas.php?lista_id=" . $pdo->lastInsertId()); exit;
}

if (isset($_POST['renomear_lista'])) {
    checkCSRF();
    $pdo->prepare("UPDATE listas SET nome_lista = ? WHERE id = ?")->execute([$_POST['novo_nome_lista'], $_POST['lista_atual_id']]);
    header("Location: gerenciar_listas.php?lista_id=" . $_POST['lista_atual_id']); exit;
}

if (isset($_POST['deletar_lista'])) {
    checkCSRF();
    $id_lista = $_POST['lista_atual_id'];
    $pdo->prepare("DELETE FROM pontuacoes WHERE lista_id = ?")->execute([$id_lista]);
    $pdo->prepare("DELETE FROM listas WHERE id = ?")->execute([$id_lista]);
    header("Location: gerenciar_listas.php"); exit;
}

if (isset($_POST['salvar_pontos'])) {
    checkCSRF();
    $lista_id = $_POST['lista_selecionada'];
    $pontos = $_POST['pontos']; 
    $presencas = $_POST['presenca']; 

    $stmt = $pdo->prepare("INSERT INTO pontuacoes (membro_id, lista_id, pontos, presenca) 
                           VALUES (:mid, :lid, :pts, :prs)
                           ON DUPLICATE KEY UPDATE pontos = :pts, presenca = :prs");
    
    foreach ($pontos as $membro_id => $ponto_val) {
        $stmt->execute([
            'mid' => $membro_id, 'lid' => $lista_id,
            'pts' => $ponto_val, 'prs' => $presencas[$membro_id]
        ]);
    }
    $msg = "✅ Dados salvos com sucesso!";
}

// 2. BUSCA DE DADOS
$membros = $pdo->query("SELECT * FROM membros ORDER BY nome")->fetchAll();
$listas = $pdo->query("SELECT * FROM listas ORDER BY id DESC")->fetchAll();
$lista_ativa_id = isset($_GET['lista_id']) && !empty($_GET['lista_id']) ? $_GET['lista_id'] : null;
$dados_existentes = [];
$nome_lista_ativa = "";

if ($lista_ativa_id) {
    $res = $pdo->prepare("SELECT nome_lista FROM listas WHERE id = ?");
    $res->execute([$lista_ativa_id]);
    $l = $res->fetch();
    if($l) $nome_lista_ativa = $l['nome_lista'];

    $stmt = $pdo->prepare("SELECT * FROM pontuacoes WHERE lista_id = ?");
    $stmt->execute([$lista_ativa_id]);
    while ($row = $stmt->fetch()) { $dados_existentes[$row['membro_id']] = $row; }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../style.css">
    <title>Gerenciar Ranking</title>
    <style>
        .admin-bar { background: #111; padding: 15px; border: 1px solid #333; margin-bottom: 20px; border-radius: 5px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .btn-danger { background-color: #500; color: #fff; border: 1px solid #a00; }
        .btn-update { background-color: #004085; color: #fff; border: 1px solid #005cbf; }
    </style>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var scrollPos = localStorage.getItem('scrollPos');
            if (scrollPos) {
                window.scrollTo(0, scrollPos);
                localStorage.removeItem('scrollPos');
            }
        });
        function saveScroll() { localStorage.setItem('scrollPos', window.scrollY); }
    </script>
</head>
<body>
 <?php $path = "../"; include '../includes/navbar.php'; ?>
    <div class="container">
        <a href="dashboard.php" class="badge">⬅ Voltar ao Painel</a>
        
        <div class="split-screen" style="margin-top: 20px;">
            <div class="ranking-col">
                <h3>+ Novo Jogador</h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <div style="display:flex; flex-direction: column; gap: 10px;">
                        <input type="text" name="nome_membro" placeholder="Nome Real" required>
                        <input type="text" name="psn_membro" placeholder="PSN ID (Online ID)" required>
                    </div>
                    <button type="submit" name="add_membro" class="btn" style="width:100%; margin-top:15px;">CADASTRAR JOGADOR</button>
                </form>
            </div>
            
            <div class="ranking-col">
                <h3>+ Nova Lista/Evento</h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="text" name="nome_lista" placeholder="Ex: GvG Janeiro" required style="width:100%; margin-bottom:10px;">
                    <button type="submit" name="add_lista" class="btn" style="width:100%;">CRIAR LISTA</button>
                </form>
            </div>
        </div>

        <hr style="border-color:#333; margin: 30px 0;">

        <h3>Gerenciar Pontos</h3>
        <p>Selecione abaixo qual lista deseja editar ou excluir:</p>
        
        <form method="GET" action="gerenciar_listas.php">
            <select name="lista_id" onchange="this.form.submit()" class="neon-select" style="font-size: 1.2rem; padding: 15px;">
                <option value="">-- Selecione uma Lista --</option>
                <?php foreach ($listas as $l): ?>
                    <option value="<?= $l['id'] ?>" <?= $lista_ativa_id == $l['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($l['nome_lista']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>

        <?php if ($lista_ativa_id): ?>
            <div class="admin-bar">
                <form method="POST" style="display:flex; gap:10px; width:100%; align-items:center;">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="lista_atual_id" value="<?= $lista_ativa_id ?>">
                    
                    <strong style="color:#888;">Opções:</strong>
                    <input type="text" name="novo_nome_lista" value="<?= htmlspecialchars($nome_lista_ativa) ?>" style="flex:1;">
                    <button type="submit" name="renomear_lista" class="btn btn-update">Renomear</button>
                    <button type="submit" name="deletar_lista" class="btn btn-danger" onclick="return confirm('ATENÇÃO: Apagar a lista \'<?= htmlspecialchars($nome_lista_ativa) ?>\'? Pontos serão perdidos.')">Excluir</button>
                </form>
             </div>

            <?php if(isset($msg)) echo "<p style='color:#0f0; font-size:1.2rem; text-align:center;'>$msg</p>"; ?>
            
            <form method="POST" action="gerenciar_listas.php?lista_id=<?= $lista_ativa_id ?>" onsubmit="saveScroll()">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="lista_selecionada" value="<?= $lista_ativa_id ?>">
                
                <div class="table-responsive">
    <table style="width: 100%;">
        <thead>
            <tr>
                <th style="text-align: left;">Membro / PSN</th>
                <th width="120">Pontos</th>
                <th width="120">Presença</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($membros as $m): 
                $pts = isset($dados_existentes[$m['id']]) ? $dados_existentes[$m['id']]['pontos'] : 0;
                $prs = isset($dados_existentes[$m['id']]) ? $dados_existentes[$m['id']]['presenca'] : 0;
            ?>
            <tr style="border-radius: 8px;">
                <td>
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <a href="?excluir_membro=<?= $m['id'] ?>&token=<?= $_SESSION['csrf_token'] ?><?= $lista_ativa_id ? '&lista_id='.$lista_ativa_id : '' ?>" 
                           class="btn-delete" style="background: #300; padding: 5px 10px; border-radius: 5px;" 
                           onclick="return confirm('Apagar membro?')">🗑️</a>
                        <div>
                            <strong style="color: #fff; font-size: 1.1rem;"><?= htmlspecialchars($m['nome']) ?></strong><br>
                            <small style="color: var(--primary-red); font-family: monospace;"><?= htmlspecialchars($m['psn']) ?></small>
                        </div>
                    </div>
                </td>
                <td>
                    <input type="number" name="pontos[<?= $m['id'] ?>]" value="<?= $pts ?>" style="width: 80px; font-weight: bold; text-align: center;">
                </td>
                <td>
                    <select name="presenca[<?= $m['id'] ?>]" style="width: 80px;">
                        <option value="0" <?= $prs == 0 ? 'selected' : '' ?>>❌</option>
                        <option value="1" <?= $prs == 1 ? 'selected' : '' ?>>✅</option>
                    </select>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
                <br>
                <button type="submit" name="salvar_pontos" class="btn" style="width:100%; font-size:1.5rem; padding: 20px;">💾 SALVAR ALTERAÇÕES</button>
            </form>
        <?php else: ?>
            <div style="text-align:center; padding:50px; color:#666;">Selecione uma lista acima.</div>
        <?php endif; ?>
    </div>
</body>
</html>