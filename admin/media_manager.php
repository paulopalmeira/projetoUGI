<?php
session_start();
require_once __DIR__ . "/../includes/conexao.php";
require_once __DIR__ . "/../includes/activity_log.php";
require_once __DIR__ . "/../includes/activity_log.php";

// Verifica se o usuário está logado
if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit();
}

$post_id = $_GET["post_id"] ?? null;
$mensagem_sucesso = "";
$mensagem_erro = "";

if (!$post_id || !is_numeric($post_id)) {
    header("Location: posts.php");
    exit();
}

// Carregar informações da postagem
$post = null;
try {
    $stmt = $pdo->prepare("SELECT p.*, c.nome as categoria_nome FROM posts p JOIN categorias c ON p.categoria_id = c.id WHERE p.id = :id");
    $stmt->execute([":id" => $post_id]);
    $post = $stmt->fetch();
    if (!$post) {
        header("Location: posts.php");
        exit();
    }
    // Registrar log de visualização de mídia
    log_activity($pdo, $_SESSION['usuario_id'], 'Mídia Visualizada', "Usuário visualizou as mídias do post '{$post['titulo']}' (ID: {$post_id})");
} catch (PDOException $e) {
    error_log("Erro ao carregar postagem: " . $e->getMessage());
    $mensagem_erro = "Erro ao carregar postagem.";
}

// Carregar mídias da postagem
$midias = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM midias WHERE post_id = :post_id ORDER BY tipo, id");
    $stmt->execute([":post_id" => $post_id]);
    $midias = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao carregar mídias: " . $e->getMessage());
    $mensagem_erro = "Erro ao carregar mídias.";
}

// Processar exclusão de mídia
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_media"])) {
    $media_id = $_POST["media_id"];
    
    try {
        // Buscar informações da mídia antes de excluir
        $stmt = $pdo->prepare("SELECT * FROM midias WHERE id = :id AND post_id = :post_id");
        $stmt->execute([":id" => $media_id, ":post_id" => $post_id]);
        $media = $stmt->fetch();
        
        if ($media) {
            // Determinar caminho do arquivo
            $file_path = __DIR__ . "/../uploads/";
            switch ($media["tipo"]) {
                case "imagem_extra":
                    $file_path .= "imagens/" . $media["arquivo"];
                    break;
                case "pdf":
                    $file_path .= "pdfs/" . $media["arquivo"];
                    break;
                case "video":
                    $file_path .= "videos/" . $media["arquivo"];
                    break;
            }
            
            // Excluir do banco de dados
            $stmt = $pdo->prepare("DELETE FROM midias WHERE id = :id");
            $stmt->execute([":id" => $media_id]);
            
            // Excluir arquivo físico
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            
            // Registrar log de exclusão de mídia
            log_activity($pdo, $_SESSION['usuario_id'], 'Mídia Excluída', "Arquivo '{$media['arquivo']}' do tipo '{$media['tipo']}' foi excluído");
            $mensagem_sucesso = "Mídia excluída com sucesso!";
            
            // Recarregar mídias
            $stmt = $pdo->prepare("SELECT * FROM midias WHERE post_id = :post_id ORDER BY tipo, id");
            $stmt->execute([":post_id" => $post_id]);
            $midias = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        error_log("Erro ao excluir mídia: " . $e->getMessage());
        $mensagem_erro = "Erro ao excluir mídia.";
    }
}

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Mídias - <?php echo htmlspecialchars($post["titulo"]); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 20px;
        }
        .container {
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            max-width: 1000px;
            margin: 0 auto;
        }
        h2 {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }
        .post-info {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .media-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .media-item {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            background-color: #fff;
            text-align: center;
        }
        .media-item img {
            max-width: 100%;
            max-height: 150px;
            border-radius: 4px;
        }
        .media-item .file-icon {
            font-size: 48px;
            color: #6c757d;
            margin-bottom: 10px;
        }
        .media-info {
            margin: 10px 0;
            font-size: 0.9em;
            color: #666;
        }
        .btn {
            background-color: #007bff;
            color: white;
            padding: 8px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9em;
            text-decoration: none;
            margin: 2px;
        }
        .btn-danger {
            background-color: #dc3545;
        }
        .btn-secondary {
            background-color: #6c757d;
        }
        .message-success {
            color: green;
            text-align: center;
            margin-bottom: 15px;
        }
        .message-error {
            color: red;
            text-align: center;
            margin-bottom: 15px;
        }
        .no-media {
            text-align: center;
            color: #666;
            font-style: italic;
            padding: 40px;
        }
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Gerenciar Mídias</h2>

        <?php if ($mensagem_sucesso): ?>
            <p class="message-success"><?php echo $mensagem_sucesso; ?></p>
        <?php endif; ?>
        <?php if ($mensagem_erro): ?>
            <p class="message-error"><?php echo $mensagem_erro; ?></p>
        <?php endif; ?>

        <div class="post-info">
            <h3><?php echo htmlspecialchars($post["titulo"]); ?></h3>
            <p><strong>Categoria:</strong> <?php echo htmlspecialchars($post["categoria_nome"]); ?></p>
            <p><strong>Status:</strong> <?php echo $post["status"] ? "Publicado" : "Rascunho"; ?></p>
        </div>

        <div class="header-actions">
            <a href="post_form.php?id=<?php echo $post_id; ?>" class="btn">Editar Postagem</a>
            <a href="posts.php" class="btn btn-secondary">Voltar para Posts</a>
        </div>

        <?php if (empty($midias)): ?>
            <div class="no-media">
                <p>Nenhuma mídia encontrada para esta postagem.</p>
                <a href="post_form.php?id=<?php echo $post_id; ?>" class="btn">Adicionar Mídias</a>
            </div>
        <?php else: ?>
            <div class="media-grid">
                <?php foreach ($midias as $media): ?>
                    <div class="media-item">
                        <?php if ($media["tipo"] === "imagem_extra"): ?>
                            <img src="../uploads/imagens/<?php echo htmlspecialchars($media["arquivo"]); ?>" alt="Imagem">
                        <?php elseif ($media["tipo"] === "pdf"): ?>
                            <div class="file-icon">📄</div>
                        <?php elseif ($media["tipo"] === "video"): ?>
                            <div class="file-icon">🎥</div>
                        <?php endif; ?>
                        
                        <div class="media-info">
                            <strong>Tipo:</strong> <?php echo ucfirst(str_replace("_", " ", $media["tipo"])); ?><br>
                            <strong>Arquivo:</strong> <?php echo htmlspecialchars($media["arquivo"]); ?>
                        </div>
                        
                        <div>
                            <?php if ($media["tipo"] === "pdf"): ?>
                                <a href="../uploads/pdfs/<?php echo htmlspecialchars($media["arquivo"]); ?>" target="_blank" class="btn" onclick="logMediaView('<?php echo addslashes($media["arquivo"]); ?>', 'pdf', <?php echo $post_id; ?>)">Visualizar</a>
                            <?php elseif ($media["tipo"] === "video"): ?>
                                <a href="../uploads/videos/<?php echo htmlspecialchars($media["arquivo"]); ?>" target="_blank" class="btn" onclick="logMediaView('<?php echo addslashes($media["arquivo"]); ?>', 'video', <?php echo $post_id; ?>)">Visualizar</a>
                            <?php endif; ?>
                            
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Tem certeza que deseja excluir esta mídia?')">
                                <input type="hidden" name="media_id" value="<?php echo $media["id"]; ?>">
                                <button type="submit" name="delete_media" class="btn btn-danger">Excluir</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <script>
        function confirmDelete(postId) {
            if (confirm("Tem certeza que deseja excluir esta postagem?")) {
                var form = document.createElement("form");
                form.setAttribute("method", "post");
                form.setAttribute("action", "delete_post.php");
                var input = document.createElement("input");
                input.setAttribute("type", "hidden");
                input.setAttribute("name", "post_id");
                input.setAttribute("value", postId);
                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Função para registrar log de visualização de PDF ou vídeo
        function logMediaView(filename, tipo, postId) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'media_log.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.send('filename=' + encodeURIComponent(filename) + '&tipo=' + encodeURIComponent(tipo) + '&post_id=' + encodeURIComponent(postId));
        }
    </script>
</body>
</html>

