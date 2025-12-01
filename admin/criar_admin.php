<?php
require_once __DIR__ . '/../includes/conexao.php';

try {
    $nome = 'Administrador';
    $email = 'coloque_seu_email_de_administrador_aqui'; // Substitua pelo email desejado
    $senha = 'coloque_sua_senha_aqui'; // Substitua pela senha desejada
    $nivel_acesso = '1'; // ou 1, se no seu sistema o admin for numérico

    // Criptografa a senha
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

    // Prepara e insere no banco
    $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, nivel_acesso) VALUES (:nome, :email, :senha, :nivel_acesso)");
    $stmt->execute([
        ':nome' => $nome,
        ':email' => $email,
        ':senha' => $senha_hash,
        ':nivel_acesso' => $nivel_acesso
    ]);

    echo "Usuário administrador criado com sucesso!";
} catch (PDOException $e) {
    echo "Erro ao criar usuário: " . $e->getMessage();
}
