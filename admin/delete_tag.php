<?php
session_start();
require_once __DIR__ . "/../includes/conexao.php";
require_once __DIR__ . "/../includes/activity_log.php";

// Verifica se o usuário está logado e tem permissão (opcional, mas recomendado)
if (!isset($_SESSION["usuario_id"]) || $_SESSION["nivel_acesso"] != 1) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["tag_id"])) {
    $tag_id = $_POST["tag_id"];

    try {
        // Verificar se a tag tem posts associados
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM posts_tags WHERE tag_id = :tag_id");
        $stmt->execute([':tag_id' => $tag_id]);
        $result = $stmt->fetch();

        if ($result['total'] > 0) {
            $_SESSION["mensagem_erro"] = "Não é possível excluir a tag pois ela possui posts associados.";
        } else {
            // Buscar nome da tag para log
            $stmt = $pdo->prepare("SELECT nome FROM tags WHERE id = :id");
            $stmt->execute([':id' => $tag_id]);
            $tag = $stmt->fetch();
            $tag_nome = $tag ? $tag['nome'] : '';

            // Excluir a tag
            $stmt = $pdo->prepare("DELETE FROM tags WHERE id = :id");
            $stmt->execute([':id' => $tag_id]);

            // Registrar log de exclusão de tag
            log_activity($pdo, $_SESSION['usuario_id'], 'Tag Excluída', "Tag '{$tag_nome}' (ID: {$tag_id}) foi excluída");

            $_SESSION["mensagem_sucesso"] = "Tag excluída com sucesso!";
        }
    } catch (PDOException $e) {
        error_log("Erro ao excluir tag: " . $e->getMessage());
        $_SESSION["mensagem_erro"] = "Ocorreu um erro ao excluir a tag.";
    }
}

header("Location: tags.php");
exit();
?>

