<?php
require '../db.php';

// 1. SEGURANÇA
if (!isset($_SESSION['user_id']) || $_SESSION['cargo'] != 'ADM') { header("Location: dashboard.php"); exit; }

$stmt = $pdo->prepare("SELECT login FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$meu_usuario = $stmt->fetch();
$sou_super_adm = ($meu_usuario && $meu_usuario['login'] === 'DiSouza');

// 2. EXCLUSÃO (Com Verificação de Token)
if (isset($_GET['deletar_user'])) {
    if (!isset($_GET['token']) || $_GET['token'] !== $_SESSION['csrf_token']) { die("Erro de Segurança (Token Inválido)."); }

    $id_alvo = $_GET['deletar_user'];
    $stmt_alvo = $pdo->prepare("SELECT login, cargo FROM usuarios WHERE id = ?");
    $stmt_alvo->execute([$id_alvo]);
    $alvo = $stmt_alvo->fetch();

    if ($alvo) {
        $posso_deletar = false;
        if ($sou_super_adm && $alvo['login'] !== 'DiSouza') { $posso_deletar = true; }
        elseif ($alvo['cargo'] == 'MOD') { $posso_deletar = true; }

        if ($posso_deletar) {
            $pdo->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$id_alvo]);
            $msg = "Usuário <b>{$alvo['login']}</b> removido!";
        } else { $erro = "Sem permissão."; }
    }
}

// 3. CADASTRO (Com Verificação de Token)
if (isset($_POST['novo_usuario'])) {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) { die("Erro de Segurança."); }

    $login = $_POST['login'];
    $senha = password_hash($_POST['senha'], PASSWORD_BCRYPT);
    $cargo = $_POST['cargo'];
    
    $check = $pdo->prepare("SELECT id FROM usuarios WHERE login = ?");
    $check->execute([$login]);
    
    if ($check->rowCount() > 0) { $erro = "O login '$login' já existe!"; }
    else {
        $pdo->prepare("INSERT INTO usuarios (login, senha, cargo) VALUES (?, ?, ?)")->execute([$login, $senha, $cargo]);
        $msg = "Usuário cadastrado!";
    }
}
$usuarios = $pdo->query("SELECT * FROM usuarios ORDER BY cargo ASC, login ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../style.css">
    <title>Gerenciar Equipe</title>
</head>
<body>
<?php $path = "../"; include '../includes/navbar.php'; ?>
    <div class="container">
        <a href="dashboard.php" class="badge">⬅ Voltar ao Painel</a>
        <h2>Gestão de Acesso</h2>
        
        <?php if(isset($msg)) echo "<p style='color:#0f0; background:rgba(0,255,0,0.1); padding:10px;'>$msg</p>"; ?>
        <?php if(isset($erro)) echo "<p style='color:#f00; background:rgba(255,0,0,0.1); padding:10px;'>$erro</p>"; ?>

        <div class="split-screen">
            <div class="ranking-col">
                <h3>+ Novo Usuário</h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="text" name="login" placeholder="Login de Acesso" required style="width:100%; margin-bottom:10px;">
                    <input type="password" name="senha" placeholder="Senha" required style="width:100%; margin-bottom:10px;">
                    <label>Nível de Acesso:</label>
                    <select name="cargo" class="neon-select" style="margin-bottom:10px;">
                        <option value="MOD">Moderador (Apenas edita pontos)</option>
                        <?php if($sou_super_adm): ?><option value="ADM">Administrador</option><?php endif; ?>
                    </select>
                    <button type="submit" name="novo_usuario" class="btn" style="width:100%;">CRIAR USUÁRIO</button>
                </form>
             </div>

             <div class="ranking-col">
                <h3>Equipe Atual</h3>
                <table>
                    <thead><tr><th>Login</th><th>Cargo</th><th>Ação</th></tr></thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td style="font-weight:bold; color:#fff;">
                                <?= htmlspecialchars($u['login']) ?> <?php if($u['login'] === 'DiSouza') echo "👑"; ?>
                            </td>
                            <td><span class="badge" style="background: <?= $u['cargo']=='ADM'?'var(--primary-red)':'#444' ?>"><?= $u['cargo'] ?></span></td>
                            <td style="text-align:center;">
                                <?php 
                                    $pode_excluir = false;
                                    if ($u['login'] !== 'DiSouza') {
                                        if ($sou_super_adm) { $pode_excluir = true; }
                                        elseif ($u['cargo'] == 'MOD') { $pode_excluir = true; }
                                    }
                                    if ($u['id'] == $_SESSION['user_id']) { $pode_excluir = false; }
                                ?>
                                <?php if ($pode_excluir): ?>
                                    <a href="?deletar_user=<?= $u['id'] ?>&token=<?= $_SESSION['csrf_token'] ?>" 
                                       class="btn-delete" onclick="return confirm('Remover <?= $u['login'] ?>?');">🗑️</a>
                                <?php else: ?><span style="color:#444;">🔒</span><?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
             </div>
        </div>
    </div>
</body>
</html>