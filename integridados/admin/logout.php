<?php
session_start();

// Verificar se está logado
if (!isset($_SESSION['admin_user'])) {
    header('Location: login.php');
    exit;
}

// Limpar a sessão
session_destroy();

// Redirecionar para a página de login
header('Location: login.php');
exit;
?>
