<?php
session_start();
require_once __DIR__ . "/../includes/conexao.php";
require_once __DIR__ . "/../includes/activity_log.php";

// Verifica se o usuário está logado e tem permissão (opcional, mas recomendado)
// Por exemplo, apenas administradores podem excluir posts
if (!isset($_SESSION["usuario_id"]) || $_SESSION["nivel_acesso"] != 1) {
    header("Location: login.php");
    exit();
}


if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["post_id"])) {
    $post_id = $_POST["post_id"];

    try {
        $pdo->beginTransaction();

        // Buscar anexos associados à postagem
        $stmt_midias = $pdo->prepare("SELECT tipo, arquivo FROM midias WHERE post_id = :post_id");
        $stmt_midias->execute([':post_id' => $post_id]);
        $midias = $stmt_midias->fetchAll(PDO::FETCH_ASSOC);

        // Excluir arquivos físicos dos anexos
        foreach ($midias as $media) {
            $tipo = $media['tipo'];
            $arquivo = $media['arquivo'];
            if ($tipo === 'pdf') {
                $file_path = __DIR__ . '/../uploads/pdfs/' . $arquivo;
            } elseif ($tipo === 'video') {
                $file_path = __DIR__ . '/../uploads/videos/' . $arquivo;
            } elseif ($tipo === 'imagem' || $tipo === 'image') {
                $file_path = __DIR__ . '/../uploads/imagens/' . $arquivo;
            } else {
                // Outros tipos podem ser tratados aqui
                $file_path = null;
            }
            if ($file_path && file_exists($file_path)) {
                @unlink($file_path);
            }
        }

        // Excluir registros de mídias associados ao post
        $stmt_midias_del = $pdo->prepare("DELETE FROM midias WHERE post_id = :post_id");
        $stmt_midias_del->execute([':post_id' => $post_id]);

        // Excluir entradas na tabela posts_tags
        $stmt_posts_tags = $pdo->prepare("DELETE FROM posts_tags WHERE post_id = :post_id");
        $stmt_posts_tags->execute([':post_id' => $post_id]);

        // Buscar título do post para log
        $stmt = $pdo->prepare("SELECT titulo FROM posts WHERE id = :id");
        $stmt->execute([':id' => $post_id]);
        $post = $stmt->fetch();
        $post_titulo = $post ? $post['titulo'] : '';

        // Excluir o post
        $stmt = $pdo->prepare("DELETE FROM posts WHERE id = :id");
        $stmt->execute([':id' => $post_id]);

        // Registrar log de exclusão de postagem
        log_activity($pdo, $_SESSION['usuario_id'], 'Post Excluído', "Post '{$post_titulo}' (ID: {$post_id}) foi excluído");

        $pdo->commit();
        $_SESSION["mensagem_sucesso"] = "Postagem excluída com sucesso!";
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Erro ao excluir postagem: " . $e->getMessage());
        $_SESSION["mensagem_erro"] = "Ocorreu um erro ao excluir a postagem.";
    }
}

header("Location: posts.php");
exit();
?>

