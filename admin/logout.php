<?php
session_start();
require_once __DIR__ . '/../includes/conexao.php';
require_once __DIR__ . '/../includes/activity_log.php';

// Registrar log de logout antes de destruir a sessão
if (isset($_SESSION['usuario_id']) && isset($_SESSION['usuario_nome'])) {
    log_logout($pdo, $_SESSION['usuario_id'], $_SESSION['usuario_nome']);
}

// Destrói todas as variáveis de sessão
$_SESSION = array();

// Se é desejado destruir a sessão completamente, apague também o cookie de sessão.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), "", time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finalmente, destrói a sessão
session_destroy();

// Redireciona para a página de login
header("Location: login.php");
exit();
?>

