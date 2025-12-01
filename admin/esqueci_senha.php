<?php
require_once __DIR__ . '/../includes/conexao.php';
require_once __DIR__ . '/../PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/SMTP.php';
require_once __DIR__ . '/../PHPMailer/Exception.php';

$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    if (empty($email)) {
        $mensagem = 'Informe seu e-mail.';
    } else {
        // Verifica se o e-mail existe
        $stmt = $pdo->prepare('SELECT id, nome FROM usuarios WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();
        if ($usuario) {
            // Gerar token
            $token = bin2hex(random_bytes(32));
            $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));
            // Salvar token no banco
            $stmt = $pdo->prepare('UPDATE usuarios SET reset_token = :token, reset_token_expira = :expira WHERE id = :id');
            $stmt->execute([':token' => $token, ':expira' => $expira, ':id' => $usuario['id']]);
            // Enviar e-mail
            $link = 'http://' . $_SERVER['HTTP_HOST'] . '/../admin/redefinir_senha.php?token=' . $token;
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            try {
                $mail->setFrom('no-reply@seudominio.com', 'Portal SPGI');
                $mail->addAddress($email, $usuario['nome']);
                $mail->Subject = 'Redefinição de senha';
                $mail->isHTML(true);
                $mail->Body = 'Olá, clique <a href="' . $link . '">aqui</a> para redefinir sua senha.';
                $mail->send();
                $mensagem = 'Um e-mail foi enviado com instruções para redefinir sua senha.';
            } catch (Exception $e) {
                $mensagem = 'Erro ao enviar e-mail. Tente novamente.';
            }
        } else {
            $mensagem = 'E-mail não encontrado.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Esqueci a Senha</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .container { background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); width: 350px; text-align: center; }
        input[type="email"] { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #007bff; color: #fff; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; width: 100%; }
        button:hover { background: #0056b3; }
        .msg { margin-bottom: 15px; color: #2563eb; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Recuperar Senha</h2>
        <?php if ($mensagem): ?>
            <div class="msg"><?php echo $mensagem; ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="email" name="email" placeholder="Seu e-mail" required>
            <button type="submit">Enviar</button>
        </form>
        <a href="login.php" style="display:block;margin-top:15px;color:#007bff;">Voltar ao login</a>
    </div>
</body>
</html>
