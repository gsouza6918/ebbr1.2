<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login = $_POST['login'];
    $senha = $_POST['senha'];

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE login = :login");
    $stmt->execute(['login' => $login]);
    $user = $stmt->fetch();

    if ($user && password_verify($senha, $user['senha'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['cargo'] = $user['cargo'];
        header("Location: admin/dashboard.php");
        exit;
    } else {
        $erro = "Acesso Negado.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="style.css">
    <title>Login EBBR</title>
</head>
<body>
    <div class="container">
        <div class="login-box">
            <img src="logo.png" style="max-height: 80px; margin-bottom: 20px;">
            <h2>Acesso Restrito</h2>
            <?php if(isset($erro)) echo "<p style='color:red'>$erro</p>"; ?>
            <form method="POST">
                <input type="text" name="login" placeholder="Usuário" required>
                <input type="password" name="senha" placeholder="Senha" required>
                <button type="submit" class="btn">ENTRAR</button>
            </form>
            <br>
            <a href="index.php" style="color: #666;">Voltar ao Site</a>
        </div>
    </div>
</body>
</html>