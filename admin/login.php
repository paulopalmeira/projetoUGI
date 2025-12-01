<?php
require_once __DIR__ . '/../includes/conexao.php';
require_once __DIR__ . '/../includes/activity_log.php';
require_once __DIR__ . '/../includes/csrf.php';

// Configurações de Rate Limiting
const MAX_LOGIN_ATTEMPTS = 5; // Número máximo de tentativas de login falhas
const LOCKOUT_TIME_SECONDS = 300; // Tempo de bloqueio em segundos (5 minutos)
const LOG_FILE = __DIR__ . '/login_attempts.json';

$mensagem_erro = '';

// Função para ler/escrever o log de tentativas de login
function get_login_attempts($ip) {
    $attempts = [];
    if (file_exists(LOG_FILE)) {
        $content = file_get_contents(LOG_FILE);
        $attempts = json_decode($content, true) ?: [];
    }
    return $attempts[$ip] ?? ['count' => 0, 'last_attempt' => 0];
}

function set_login_attempts($ip, $data) {
    $attempts = [];
    if (file_exists(LOG_FILE)) {
        $content = file_get_contents(LOG_FILE);
        $attempts = json_decode($content, true) ?: [];
    }
    $attempts[$ip] = $data;
    file_put_contents(LOG_FILE, json_encode($attempts, JSON_PRETTY_PRINT));
}

$user_ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
$login_data = get_login_attempts($user_ip);

// Verifica se o IP está bloqueado
if ($login_data['count'] >= MAX_LOGIN_ATTEMPTS && (time() - $login_data['last_attempt']) < LOCKOUT_TIME_SECONDS) {
    $remaining_time = LOCKOUT_TIME_SECONDS - (time() - $login_data['last_attempt']);
    $mensagem_erro = 'Muitas tentativas de login. Tente novamente em ' . $remaining_time . ' segundos.';
} else {
    // Reseta o contador se o tempo de bloqueio expirou
    if ($login_data['count'] >= MAX_LOGIN_ATTEMPTS && (time() - $login_data['last_attempt']) >= LOCKOUT_TIME_SECONDS) {
        $login_data = ['count' => 0, 'last_attempt' => 0];
        set_login_attempts($user_ip, $login_data);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
            $mensagem_erro = 'Erro de segurança: Token CSRF inválido.';
        } else {
            $email = $_POST['email'] ?? '';
            $senha = $_POST['senha'] ?? '';

            if (empty($email) || empty($senha)) {
                $mensagem_erro = 'Por favor, preencha todos os campos.';
            } else {
                try {
                    $stmt = $pdo->prepare('SELECT id, nome, senha, nivel_acesso FROM usuarios WHERE email = :email');
                    $stmt->execute([':email' => $email]);
                    $usuario = $stmt->fetch();

                    if ($usuario && password_verify($senha, $usuario['senha'])) {
                            // Login bem-sucedido: resetar tentativas
                            set_login_attempts($user_ip, ['count' => 0, 'last_attempt' => 0]);

                            session_start();
                            $_SESSION['usuario_id'] = $usuario['id'];
                            $_SESSION['usuario_nome'] = $usuario['nome'];
                            $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];

                            // Registrar log de login
                            log_login($pdo, $usuario['id'], $usuario['nome']);

                            header('Location: dashboard.php');
                            exit();
                    } else {
                            // Login falhou: incrementar tentativas
                            $login_data['count']++;
                            $login_data['last_attempt'] = time();
                            set_login_attempts($user_ip, $login_data);

                            // Registrar tentativa de login falhada
                            log_activity($pdo, null, 'Login Falhado', "Tentativa de login falhada para o email: {$email}");

                            $mensagem_erro = 'Email ou senha inválidos.';
                            if ($login_data['count'] >= MAX_LOGIN_ATTEMPTS) {
                                $mensagem_erro .= ' Você será bloqueado por ' . LOCKOUT_TIME_SECONDS . ' segundos.';
                        }
                    }
                } catch (PDOException $e) {
                    error_log("Erro de login: " . $e->getMessage());
                    $mensagem_erro = 'Ocorreu um erro ao tentar fazer login. Por favor, tente novamente mais tarde.';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Módulo Eagle - Painel do Administrador</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .login-container {
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            width: 350px;
            text-align: center;
        }
        h2 {
            color: #333;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
            text-align: left;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
        }
        input[type="email"],
        input[type="password"] {
            width: calc(100% - 22px);
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        button {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
            transition: background-color 0.3s ease;
        }
        button:hover {
            background-color: #0056b3;
        }
        .error-message {
            color: red;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Login da Administração</h2>
        <?php if ($mensagem_erro): ?>
            <p class="error-message"><?php echo $mensagem_erro; ?></p>
        <?php endif; ?>
        <form action="login.php" method="POST">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="senha">Senha:</label>
                <input type="password" id="senha" name="senha" required>
            </div>
            <button type="submit">Entrar</button>
        </form>
    </div>
</body>
</html>

