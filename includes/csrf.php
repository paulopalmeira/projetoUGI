<?php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Gera um token CSRF e o armazena na sessão.
 * @return string O token CSRF gerado.
 */
function generate_csrf_token() {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

/**
 * Valida um token CSRF enviado em uma requisição POST.
 * @param string $token O token a ser validado.
 * @return bool True se o token for válido, false caso contrário.
 */
function validate_csrf_token($token) {
    if (empty($token) || empty($_SESSION["csrf_token"]) || !hash_equals($_SESSION["csrf_token"], $token)) {
        return false;
    }
    return true;
}

/**
 * Gera um campo de input oculto com o token CSRF.
 * @return string O HTML do campo de input oculto.
 */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . generate_csrf_token() . '">';
}

?>

