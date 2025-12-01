<?php
session_start();
require_once __DIR__ . "/../includes/conexao.php";

// Verifica se o usuário está logado
if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit();
}

$usuario_nome = $_SESSION["usuario_nome"];
$nivel_acesso = $_SESSION["nivel_acesso"];

$tags = [];
$mensagem_sucesso = "";
$mensagem_erro = "";

// Verificar se há mensagens de sessão
if (isset($_SESSION["mensagem_sucesso"])) {
    $mensagem_sucesso = $_SESSION["mensagem_sucesso"];
    unset($_SESSION["mensagem_sucesso"]);
}
if (isset($_SESSION["mensagem_erro"])) {
    $mensagem_erro = $_SESSION["mensagem_erro"];
    unset($_SESSION["mensagem_erro"]);
}

try {
    // Carregar tags com contagem de posts
    $stmt = $pdo->query("
        SELECT t.id, t.nome, COUNT(pt.post_id) as total_posts 
        FROM tags t 
        LEFT JOIN posts_tags pt ON t.id = pt.tag_id 
        GROUP BY t.id, t.nome 
        ORDER BY t.nome
    ");
    $tags = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao carregar tags: " . $e->getMessage());
    $mensagem_erro = "Ocorreu um erro ao carregar as tags.";
}

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Tags - CMS Interno</title>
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
            max-width: 800px;
            margin: 0 auto;
        }
        h2 {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .btn {
            background-color: #007bff;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1em;
            text-decoration: none;
        }
        .btn-success {
            background-color: #28a745;
        }
        .btn-danger {
            background-color: #dc3545;
        }
        .btn-secondary {
            background-color: #6c757d;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .actions a {
            margin-right: 5px;
        }
        .message-success {
            color: green;
            text-align: center;
            margin-bottom: 15px;
            padding: 10px;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 4px;
        }
        .message-error {
            color: red;
            text-align: center;
            margin-bottom: 15px;
            padding: 10px;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 4px;
        }
        .post-count {
            background-color: #e9ecef;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.9em;
            color: #495057;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Gerenciar Tags</h2>
        
        <?php if ($mensagem_sucesso): ?>
            <p class="message-success"><?php echo $mensagem_sucesso; ?></p>
        <?php endif; ?>
        <?php if ($mensagem_erro): ?>
            <p class="message-error"><?php echo $mensagem_erro; ?></p>
        <?php endif; ?>

        <div class="header-actions">
            <a href="tag_form.php" class="btn btn-success">+ Nova Tag</a>
            <a href="dashboard.php" class="btn btn-secondary">Voltar ao Dashboard</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>Total de Posts</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tags)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #666; font-style: italic;">
                            Nenhuma tag encontrada.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tags as $tag): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($tag["id"]); ?></td>
                            <td><?php echo htmlspecialchars($tag["nome"]); ?></td>
                            <td>
                                <span class="post-count"><?php echo $tag["total_posts"]; ?> posts</span>
                            </td>
                            <td class="actions">
                                <a href="tag_form.php?id=<?php echo $tag["id"]; ?>" class="btn">Editar</a>
                                <?php if ($tag["total_posts"] == 0): ?>
                                    <a href="#" class="btn btn-danger" onclick="confirmDelete(<?php echo $tag["id"]; ?>, '<?php echo htmlspecialchars($tag["nome"]); ?>')">Excluir</a>
                                <?php else: ?>
                                    <span style="color: #6c757d; font-size: 0.9em;">Não é possível excluir (possui posts)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        function confirmDelete(tagId, tagName) {
            if (confirm("Tem certeza que deseja excluir a tag '" + tagName + "'?")) {
                var form = document.createElement("form");
                form.setAttribute("method", "post");
                form.setAttribute("action", "delete_tag.php");

                var input = document.createElement("input");
                input.setAttribute("type", "hidden");
                input.setAttribute("name", "tag_id");
                input.setAttribute("value", tagId);

                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>

