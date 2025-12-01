<?php
require_once '../PHPMailer/src/Exception.php';
require_once '../PHPMailer/src/PHPMailer.php';
require_once '../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = strip_tags($_POST['nome'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $mensagem = strip_tags($_POST['mensagem'] ?? '');

    if ($nome && $email && $mensagem) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'outlook.office365.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'ugiXYZ@sp.gov.br'; //AQUI VAI O E-MAIL DA SUA SECRETARIA
            $mail->Password = 'senhadoemailXYZ'; //AQUI VAI A SENHA DO E-MAIL DA SUA SECRETARIA
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->setFrom('ugiXYZ@sp.gov.br', 'Fale Conosco');
            $mail->addAddress('ugiXYZ@sp.gov.br');
            $mail->CharSet = 'UTF-8';
            $mail->isHTML(true);
            $mail->Subject = 'Mensagem do Fale Conosco';
            $mail->Body = "<strong>Nome:</strong> {$nome}<br><strong>E-mail:</strong> {$email}<br><strong>Mensagem:</strong><br>{$mensagem}";
            $mail->send();
            header('Location: /index.php?fale_enviado=1');
            exit;
        } catch (Exception $e) {
            header('Location: /index.php?fale_enviado=0');
            exit;
        }
    } else {
    header('Location: /index.php?fale_enviado=0');
        exit;
    }
} else {
    header('Location: /index.php');
    exit;
}
