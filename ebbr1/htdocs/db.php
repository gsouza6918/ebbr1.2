<?php
$host = 'sql111.infinityfree.com';
$dbname = 'if0_41039834_ranking';
$user = 'if0_41039834';
$pass = '9484922Gg12';

// 1. Iniciar Sessão automaticamente em tudo
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 2. Gerar Token de Segurança (CSRF) se não existir
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erro de conexão: " . $e->getMessage());
}
?>