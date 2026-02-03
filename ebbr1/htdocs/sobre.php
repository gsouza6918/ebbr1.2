<?php
require 'db.php';
$dados = $pdo->query("SELECT conteudo FROM pagina_sobre WHERE id = 1")->fetch();
$conteudo = $dados ? $dados['conteudo'] : '<p>Conteúdo não encontrado.</p>';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conheça o EBBR</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    
    <?php $path = ""; include 'includes/navbar.php'; ?>

    <div class="container" style="margin-top: 30px;">
        <header>
            <img src="logo.png" alt="EBBR Logo" class="logo">
        </header>

        <div class="ranking-col" style="background: rgba(0,0,0,0.8); padding: 40px; text-align: left;">
            <?= $conteudo ?>
        </div>
    </div>

    <a href="https://chat.whatsapp.com/KYkGchXiwRvCo1iOo4vEA4" class="whatsapp-float" target="_blank">
        <i class="fab fa-whatsapp"></i>
    </a>
</body>
</html>