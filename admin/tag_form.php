<?php
session_start();
require_once __DIR__ . "/../includes/conexao.php";

// Verifica se o usuário está logado
if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit();
}

$tag = [
    "id" => null,
    "nome" => ""
];
$mensagem_sucesso = "";
$mensagem_erro = "";

// Se um ID de tag for fornecido, carregar dados para edição
if (isset($_GET["id"]) && is_numeric($_GET["id"])) {
    $tag_id = $_GET["id"];
    try {
        $stmt = $pdo->prepare("SELECT * FROM tags WHERE id = :id");
        $stmt->execute([":id" => $tag_id]);
        $tag_data = $stmt->fetch();
        if ($tag_data) {
            $tag = $tag_data;
        } else {
            $mensagem_erro = "Tag não encontrada.";
        }
    } catch (PDOException $e) {
        error_log("Erro ao carregar tag para edição: " . $e->getMessage());
        $mensagem_erro = "Erro ao carregar tag.";
    }
}

// Processar envio do formulário
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome = trim($_POST["nome"] ?? "");
    $tag_id = $_POST["tag_id"] ?? null;

    if (empty($nome)) {
        $mensagem_erro = "Por favor, preencha o nome da tag.";
    } else {
        try {
            if ($tag_id && is_numeric($tag_id)) {
                // Atualizar tag existente
                $stmt = $pdo->prepare("UPDATE tags SET nome = :nome WHERE id = :id");
                $stmt->execute([
                    ":nome" => $nome,
                    ":id" => $tag_id
                ]);
                $_SESSION["mensagem_sucesso"] = "Tag atualizada com sucesso!";
            } else {
                // Verificar se já existe uma tag com o mesmo nome
                $stmt = $pdo->prepare("SELECT id FROM tags WHERE nome = :nome");
                $stmt->execute([":nome" => $nome]);
                if ($stmt->fetch()) {
                    $mensagem_erro = "Já existe uma tag com este nome.";
                } else {
                    // Inserir nova tag
                    $stmt = $pdo->prepare("INSERT INTO tags (nome) VALUES (:nome)");
                    $stmt->execute([":nome" => $nome]);
                    $_SESSION["mensagem_sucesso"] = "Tag criada com sucesso!";
                }
            }

            if (empty($mensagem_erro)) {
                header("Location: tags.php");
                exit();
            }

        } catch (PDOException $e) {
            error_log("Erro ao salvar tag: " . $e->getMessage());
            $mensagem_erro = "Ocorreu um erro ao salvar a tag. Por favor, tente novamente.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $tag["id"] ? "Editar" : "Nova"; ?> Tag - CMS Interno</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 20px; }
        .container { background-color: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 600px; margin: 0 auto; }
        h2 { color: #333; margin-bottom: 20px; text-align: center; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #555; font-weight: bold; }
        input[type="text"] { width: calc(100% - 22px); padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 16px; }
        .btn-group { display: flex; justify-content: space-between; margin-top: 20px; }
        .btn { background-color: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; font-size: 1em; text-decoration: none; }
        .btn-success { background-color: #28a745; }
        .btn-secondary { background-color: #6c757d; }
        .message-success { color: green; text-align: center; margin-bottom: 15px; padding: 10px; background-color: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px; }
        .message-error { color: red; text-align: center; margin-bottom: 15px; padding: 10px; background-color: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="container">
        <h2><?php echo $tag["id"] ? "Editar" : "Nova"; ?> Tag</h2>

        <?php if ($mensagem_sucesso): ?>
            <p class="message-success"><?php echo htmlspecialchars($mensagem_sucesso); ?></p>
        <?php endif; ?>
        <?php if ($mensagem_erro): ?>
            <p class="message-error"><?php echo htmlspecialchars($mensagem_erro); ?></p>
        <?php endif; ?>

        <form action="tag_form.php<?php echo $tag["id"] ? "?id=" . htmlspecialchars($tag["id"]) : ""; ?>" method="POST">
            <input type="hidden" name="tag_id" value="<?php echo htmlspecialchars($tag['id'] ?? ''); ?>">

            <div class="form-group">
                <label for="nome">Nome da Tag:</label>
                <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($tag['nome'] ?? ''); ?>" required maxlength="100">
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-success">
                    <?php echo $tag["id"] ? "Atualizar" : "Criar"; ?> Tag
                </button>
                <a href="tags.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</body>
</html>

