<?php
session_start();
require_once __DIR__ . '/../includes/conexao.php';
require_once __DIR__ . '/../includes/activity_log.php';

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(403);
    exit('Usuário não autenticado');
}

$filename = $_POST['filename'] ?? '';
$tipo = $_POST['tipo'] ?? '';
$post_id = $_POST['post_id'] ?? '';

if ($filename && $tipo && $post_id) {
    $msg = "Usuário visualizou o arquivo '{$filename}' do tipo '{$tipo}' do post ID {$post_id}";
    log_activity($pdo, $_SESSION['usuario_id'], 'Mídia Visualizada', $msg);
    echo 'OK';
} else {
    http_response_code(400);
    echo 'Dados insuficientes';
}
