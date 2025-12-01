<?php
session_start();
require_once __DIR__ . "/../includes/conexao.php";
require_once __DIR__ . "/../includes/activity_log.php";

// Verifica se o usuário está logado e tem permissão (opcional, mas recomendado)
if (!isset($_SESSION["usuario_id"]) || $_SESSION["nivel_acesso"] != 1) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["category_id"])) {
    $category_id = $_POST["category_id"];

    try {
        // Verificar se a categoria tem posts associados
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM posts WHERE categoria_id = :categoria_id");
        $stmt->execute([':categoria_id' => $category_id]);
        $result = $stmt->fetch();

        if ($result['total'] > 0) {
            $_SESSION["mensagem_erro"] = "Não é possível excluir a categoria pois ela possui posts associados.";
        } else {
            // Buscar nome da categoria para log
            $stmt = $pdo->prepare("SELECT nome FROM categorias WHERE id = :id");
            $stmt->execute([':id' => $category_id]);
            $categoria = $stmt->fetch();
            $categoria_nome = $categoria ? $categoria['nome'] : '';

            // Excluir a categoria
            $stmt = $pdo->prepare("DELETE FROM categorias WHERE id = :id");
            $stmt->execute([':id' => $category_id]);

            // Registrar log de exclusão de categoria
            log_activity($pdo, $_SESSION['usuario_id'], 'Categoria Excluída', "Categoria '{$categoria_nome}' (ID: {$category_id}) foi excluída");

            $_SESSION["mensagem_sucesso"] = "Categoria excluída com sucesso!";
        }
    } catch (PDOException $e) {
        error_log("Erro ao excluir categoria: " . $e->getMessage());
        $_SESSION["mensagem_erro"] = "Ocorreu um erro ao excluir a categoria.";
    }
}

header("Location: categories.php");
exit();
?>

