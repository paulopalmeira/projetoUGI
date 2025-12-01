<?php
session_start();
require_once __DIR__ . "/../includes/conexao.php";

// Evitar avisos de depreciação em produção
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_DEPRECATED);

// Verifica se o usuário está logado
if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit();
}

$categoria = [
    "id" => null,
    "nome" => ""
];
$mensagem_sucesso = "";
$mensagem_erro = "";

// Se um ID de categoria for fornecido, carregar dados para edição
if (isset($_GET["id"]) && is_numeric($_GET["id"])) {
    $categoria_id = $_GET["id"];
    try {
        $stmt = $pdo->prepare("SELECT * FROM categorias WHERE id = :id");
        $stmt->execute([":id" => $categoria_id]);
        $categoria_data = $stmt->fetch();
        if ($categoria_data) {
            $categoria = $categoria_data;
        } else {
            $mensagem_erro = "Categoria não encontrada.";
        }
    } catch (PDOException $e) {
        error_log("Erro ao carregar categoria para edição: " . $e->getMessage());
        $mensagem_erro = "Erro ao carregar categoria.";
    }
}

// Processar envio do formulário
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome = trim($_POST["nome"] ?? "");
    $categoria_id = $_POST["categoria_id"] ?? null;

    if (empty($nome)) {
        $mensagem_erro = "Por favor, preencha o nome da categoria.";
    } else {
        try {
            if ($categoria_id) {
                // Atualizar categoria existente
                $stmt = $pdo->prepare("UPDATE categorias SET nome = :nome WHERE id = :id");
                $stmt->execute([
                    ":nome" => $nome,
                    ":id" => $categoria_id
                ]);
                $_SESSION["mensagem_sucesso"] = "Categoria atualizada com sucesso!";
            } else {
                // Verificar se já existe uma categoria com o mesmo nome
                $stmt = $pdo->prepare("SELECT id FROM categorias WHERE nome = :nome");
                $stmt->execute([":nome" => $nome]);
                if ($stmt->fetch()) {
                    $mensagem_erro = "Já existe uma categoria com este nome.";
                } else {
                    // Inserir nova categoria
                    $stmt = $pdo->prepare("INSERT INTO categorias (nome) VALUES (:nome)");
                    $stmt->execute([":nome" => $nome]);
                    $_SESSION["mensagem_sucesso"] = "Categoria criada com sucesso!";
                }
            }
            
            if (empty($mensagem_erro)) {
                header("Location: categories.php");
                exit();
            }

        } catch (PDOException $e) {
            error_log("Erro ao salvar categoria: " . $e->getMessage());
            $mensagem_erro = "Ocorreu um erro ao salvar a categoria. Por favor, tente novamente.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $categoria["id"] ? "Editar" : "Nova"; ?> Categoria - CMS Interno</title>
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
        <h2><?php echo $categoria["id"] ? "Editar" : "Nova"; ?> Categoria</h2>

        <?php if ($mensagem_sucesso): ?>
            <p class="message-success"><?php echo $mensagem_sucesso; ?></p>
        <?php endif; ?>
        <?php if ($mensagem_erro): ?>
            <p class="message-error"><?php echo $mensagem_erro; ?></p>
        <?php endif; ?>

        <form action="category_form.php<?php echo $categoria["id"] ? "?id=" . $categoria["id"] : ""; ?>" method="POST">
            <input type="hidden" name="categoria_id" value="<?php echo htmlspecialchars($categoria["id"] ?? ''); ?>">

            <div class="form-group">
                <label for="nome">Nome da Categoria:</label>
                <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($categoria["nome"] ?? ''); ?>" required maxlength="100">
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-success">
                    <?php echo $categoria["id"] ? "Atualizar" : "Criar"; ?> Categoria
                </button>
                <a href="categories.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</body>
</html>
