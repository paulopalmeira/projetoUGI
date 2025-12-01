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

$posts = [];
try {
    $stmt = $pdo->query("SELECT p.id, p.titulo, p.status, p.data_criacao, c.nome as categoria_nome FROM posts p JOIN categorias c ON p.categoria_id = c.id ORDER BY p.data_criacao DESC");
    $posts = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao carregar posts: " . $e->getMessage());
    // Em um ambiente de produção, você pode exibir uma mensagem mais amigável ao usuário
    $mensagem_erro = "Ocorreu um erro ao carregar as postagens.";
}

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Postagens - CMS Interno</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow-x: hidden;
        }
        .container {
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            height: 100%;
            margin: 0;
            box-sizing: border-box;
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
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .status-rascunho {
            color: orange;
            font-weight: bold;
        }
        .status-publicado {
            color: green;
            font-weight: bold;
        }
        .actions a {
            margin-right: 5px;
        }
        .error-message {
            color: red;
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Gerenciar Postagens</h2>
        <?php if (isset($mensagem_erro)): ?>
            <p class="error-message"><?php echo $mensagem_erro; ?></p>
        <?php endif; ?>
        <div class="header-actions">
            <a href="post_form.php" class="btn btn-success">+ Nova Postagem</a>
            <a href="dashboard.php" class="btn">Voltar ao Dashboard</a>
        </div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Título</th>
                    <th>Categoria</th>
                    <th>Status</th>
                    <th>Data Criação</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($posts)): ?>
                    <tr>
                        <td colspan="6">Nenhuma postagem encontrada.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($posts as $post): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($post["id"]); ?></td>
                            <td><?php echo htmlspecialchars($post["titulo"]); ?></td>
                            <td><?php echo htmlspecialchars($post["categoria_nome"]); ?></td>
                            <td>
                                <?php if ($post["status"] == 0): ?>
                                    <span class="status-rascunho">Rascunho</span>
                                <?php else: ?>
                                    <span class="status-publicado">Publicado</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($post["data_criacao"]))); ?></td>
                            <td class="actions">
                                <a href="post_form.php?id=<?php echo $post["id"]; ?>" class="btn">Editar</a>
                                <a href="media_manager.php?post_id=<?php echo $post["id"]; ?>" class="btn" style="background-color: #17a2b8;">Mídias</a>
                                <a href="#" class="btn btn-danger" onclick="confirmDelete(<?php echo $post["id"]; ?>)">Excluir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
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
    </script>
</body>
</html>


