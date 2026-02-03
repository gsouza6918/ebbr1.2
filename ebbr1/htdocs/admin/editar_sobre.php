<?php
session_start();
require '../db.php';

// 1. SEGURANÇA: Só ADM pode entrar
if (!isset($_SESSION['user_id']) || $_SESSION['cargo'] != 'ADM') { 
    header("Location: dashboard.php"); exit; 
}

// 2. SALVAR ALTERAÇÕES
if (isset($_POST['salvar_conteudo'])) {
    $conteudo = $_POST['conteudo_html'];
    
    // Atualiza o ID 1 (padrão)
    $stmt = $pdo->prepare("UPDATE pagina_sobre SET conteudo = ? WHERE id = 1"); 
    $stmt->execute([$conteudo]);
    
    // Se não atualizou nada (porque não existia), cria
    if ($stmt->rowCount() == 0) {
        // Verifica se realmente não existe
        $check = $pdo->query("SELECT id FROM pagina_sobre WHERE id = 1")->fetch();
        if (!$check) {
            $pdo->prepare("INSERT INTO pagina_sobre (id, conteudo) VALUES (1, ?)")->execute([$conteudo]);
        }
    }
    
    $msg = "✅ Página atualizada com sucesso!";
}

// 3. BUSCAR CONTEÚDO ATUAL
$dados = $pdo->query("SELECT conteudo FROM pagina_sobre WHERE id = 1")->fetch();
$texto_atual = $dados ? $dados['conteudo'] : '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Editar: Conheça o EBBR</title>
    <link rel="stylesheet" href="../style.css">
    
    <script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
    <style>
        /* Ajuste para o editor ficar bonito no fundo escuro */
        .cke_chrome {
            border: 1px solid var(--primary-red) !important;
            box-shadow: 0 0 10px rgba(217, 4, 41, 0.2);
        }
    </style>
</head>
<body>
<?php $path = "../"; include '../includes/navbar.php'; ?>
    <div class="container">
        <header>
            <h2>✏️ Editar Página "Conheça o EBBR"</h2>
            <a href="dashboard.php" class="btn" style="width: auto; display: inline-block; padding: 10px 20px; background: #333;">⬅ Voltar ao Painel</a>
        </header>
        
        <?php if(isset($msg)) echo "<div style='background:rgba(0,255,0,0.1); color:#0f0; padding:15px; border:1px solid #0f0; margin-bottom:20px; text-align:center;'>$msg</div>"; ?>

        <form method="POST">
            <textarea name="conteudo_html" id="editor1" rows="10" cols="80">
                <?= htmlspecialchars($texto_atual) ?>
            </textarea>
            
            <br>
            <button type="submit" name="salvar_conteudo" class="btn" style="padding: 20px; font-size: 1.2rem;">💾 SALVAR ALTERAÇÕES</button>
        </form>
    </div>

    <script>
        // Inicializa o CKEditor no textarea com id="editor1"
        CKEDITOR.replace('editor1', {
            height: 500, // Altura do editor
            language: 'pt-br', // Idioma Português
            uiColor: '#eeeeee' // Cor da barra de ferramentas
        });
    </script>
</body>
</html>