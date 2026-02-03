<?php
session_start();
require '../db.php';

// Verificação de segurança
if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../style.css">
    <title>Painel Admin - EBBR</title>
</head>
<body>
<?php $path = "../"; include '../includes/navbar.php'; ?>
    <div class="container">
        <header>
            <h2>Painel de Controle</h2>
            <p>Logado como: <strong style="color:var(--primary-red);"><?= $_SESSION['cargo'] ?></strong></p>
        </header>
        
        <div class="split-screen">
            <div class="ranking-col" style="text-align: center;">
                <h3>🏆 Ranking & Listas</h3>
                <p>Crie listas, cadastre jogadores e lance os pontos.</p>
                <a href="gerenciar_listas.php" class="btn">ACESSAR SISTEMA</a>
            </div>
            
            <?php if ($_SESSION['cargo'] == 'ADM'): ?>
            <div class="ranking-col" style="text-align: center;">
                <h3>📖 Página "Conheça"</h3>
                <p>Edite o texto, imagens e história do clã.</p>
                <a href="editar_sobre.php" class="btn">EDITAR TEXTO</a>
            </div>
            <?php endif; ?>

            <?php if ($_SESSION['cargo'] == 'ADM'): ?>
            <div class="ranking-col" style="text-align: center;">
                <h3>👮 Equipe & Permissões</h3>
                <p>Gerencie quem pode acessar este painel.</p>
                <a href="usuarios.php" class="btn">GERENCIAR ADM/MOD</a>
            </div>
            <?php endif; ?>
        </div>

        <br><br>
        <center>
            <a href="../index.php" class="btn" style="background:#004400; width:auto; display:inline-block; margin-bottom:10px;">VER SITE</a>
            <br>
            <a href="../logout.php" class="btn" style="background:#333; width:auto; display:inline-block;">SAIR DO SISTEMA</a>
        </center>
    </div>
</body>
</html>