<?php

/**
 * Função para registrar atividades dos usuários
 * 
 * @param PDO $pdo Conexão com o banco de dados
 * @param int $usuario_id ID do usuário (opcional)
 * @param string $acao Descrição da ação realizada
 * @param string $detalhes Detalhes adicionais da ação (opcional)
 */
function log_activity($pdo, $usuario_id = null, $acao = '', $detalhes = '') {
    try {
        // Se não há sessão ativa, tentar obter o ID do usuário da sessão
        if ($usuario_id === null && isset($_SESSION['usuario_id'])) {
            $usuario_id = $_SESSION['usuario_id'];
        }
        
        // Obter informações do cliente
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';
        
        // Limitar tamanho dos campos
        $acao = substr($acao, 0, 255);
        $detalhes = substr($detalhes, 0, 1000);
        $user_agent = substr($user_agent, 0, 500);
        
        // Inserir log na tabela
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (usuario_id, acao, detalhes, ip_address, user_agent, data_hora) 
            VALUES (:usuario_id, :acao, :detalhes, :ip_address, :user_agent, NOW())
        ");
        
        $stmt->execute([
            ':usuario_id' => $usuario_id,
            ':acao' => $acao,
            ':detalhes' => $detalhes,
            ':ip_address' => $ip_address,
            ':user_agent' => $user_agent
        ]);
        
    } catch (PDOException $e) {
        // Log do erro sem interromper a execução
        error_log("Erro ao registrar atividade: " . $e->getMessage());
    }
}

/**
 * Função para registrar login
 */
function log_login($pdo, $usuario_id, $usuario_nome) {
    log_activity($pdo, $usuario_id, 'Login', "Usuário '{$usuario_nome}' fez login no sistema");
}

/**
 * Função para registrar logout
 */
function log_logout($pdo, $usuario_id, $usuario_nome) {
    log_activity($pdo, $usuario_id, 'Logout', "Usuário '{$usuario_nome}' fez logout do sistema");
}

/**
 * Função para registrar criação de post
 */
function log_post_created($pdo, $usuario_id, $post_id, $post_titulo) {
    log_activity($pdo, $usuario_id, 'Post Criado', "Post '{$post_titulo}' (ID: {$post_id}) foi criado");
}

/**
 * Função para registrar edição de post
 */
function log_post_updated($pdo, $usuario_id, $post_id, $post_titulo) {
    log_activity($pdo, $usuario_id, 'Post Editado', "Post '{$post_titulo}' (ID: {$post_id}) foi editado");
}

/**
 * Função para registrar exclusão de post
 */
function log_post_deleted($pdo, $usuario_id, $post_id, $post_titulo) {
    log_activity($pdo, $usuario_id, 'Post Excluído', "Post '{$post_titulo}' (ID: {$post_id}) foi excluído");
}

/**
 * Função para registrar criação de categoria
 */
function log_category_created($pdo, $usuario_id, $categoria_id, $categoria_nome) {
    log_activity($pdo, $usuario_id, 'Categoria Criada', "Categoria '{$categoria_nome}' (ID: {$categoria_id}) foi criada");
}

/**
 * Função para registrar edição de categoria
 */
function log_category_updated($pdo, $usuario_id, $categoria_id, $categoria_nome) {
    log_activity($pdo, $usuario_id, 'Categoria Editada', "Categoria '{$categoria_nome}' (ID: {$categoria_id}) foi editada");
}

/**
 * Função para registrar exclusão de categoria
 */
function log_category_deleted($pdo, $usuario_id, $categoria_id, $categoria_nome) {
    log_activity($pdo, $usuario_id, 'Categoria Excluída', "Categoria '{$categoria_nome}' (ID: {$categoria_id}) foi excluída");
}

/**
 * Função para registrar criação de tag
 */
function log_tag_created($pdo, $usuario_id, $tag_id, $tag_nome) {
    log_activity($pdo, $usuario_id, 'Tag Criada', "Tag '{$tag_nome}' (ID: {$tag_id}) foi criada");
}

/**
 * Função para registrar edição de tag
 */
function log_tag_updated($pdo, $usuario_id, $tag_id, $tag_nome) {
    log_activity($pdo, $usuario_id, 'Tag Editada', "Tag '{$tag_nome}' (ID: {$tag_id}) foi editada");
}

/**
 * Função para registrar exclusão de tag
 */
function log_tag_deleted($pdo, $usuario_id, $tag_id, $tag_nome) {
    log_activity($pdo, $usuario_id, 'Tag Excluída', "Tag '{$tag_nome}' (ID: {$tag_id}) foi excluída");
}

/**
 * Função para registrar upload de mídia
 */
function log_media_uploaded($pdo, $usuario_id, $filename, $tipo) {
    log_activity($pdo, $usuario_id, 'Mídia Enviada', "Arquivo '{$filename}' do tipo '{$tipo}' foi enviado");
}

/**
 * Função para registrar exclusão de mídia
 */
function log_media_deleted($pdo, $usuario_id, $filename, $tipo) {
    log_activity($pdo, $usuario_id, 'Mídia Excluída', "Arquivo '{$filename}' do tipo '{$tipo}' foi excluído");
}

/**
 * Função para registrar backup
 */
function log_backup_created($pdo, $usuario_id, $backup_filename) {
    log_activity($pdo, $usuario_id, 'Backup Criado', "Backup '{$backup_filename}' foi gerado");
}

/**
 * Função para registrar tentativa de login falhada
 */
function log_failed_login($pdo, $email) {
    log_activity($pdo, null, 'Login Falhado', "Tentativa de login falhada para o email: {$email}");
}

?>

