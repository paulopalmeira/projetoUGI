<?php
require_once __DIR__ . '/../includes/conexao.php';
require_once __DIR__ . '/../includes/activity_log.php';
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['nivel_acesso'] != 1) {
    header('Location: login.php');
    exit();
}

// CRUD de usuários
$mensagem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $nome = $_POST['nome'] ?? '';
    $email = $_POST['email'] ?? '';
    $nivel_acesso = $_POST['nivel_acesso'] ?? '2';
    $usuario_id = $_POST['usuario_id'] ?? null;
    if ($acao === 'criar') {
        $senha = $_POST['senha'] ?? '';
        if ($nome && $email && $senha) {
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO usuarios (nome, email, senha, nivel_acesso) VALUES (:nome, :email, :senha, :nivel_acesso)');
            $stmt->execute([
                ':nome' => $nome,
                ':email' => $email,
                ':senha' => $senha_hash,
                ':nivel_acesso' => $nivel_acesso
            ]);
            log_activity($pdo, $_SESSION['usuario_id'], 'Usuário Criado', "Usuário '{$nome}' ({$email}) criado");
            $mensagem = 'Usuário criado com sucesso!';
        } else {
            $mensagem = 'Preencha todos os campos.';
        }
    } elseif ($acao === 'editar' && $usuario_id) {
        $senha = $_POST['senha'] ?? '';
        if ($nome && $email) {
            if ($senha) {
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE usuarios SET nome = :nome, email = :email, senha = :senha, nivel_acesso = :nivel_acesso WHERE id = :id');
                $stmt->execute([
                    ':nome' => $nome,
                    ':email' => $email,
                    ':senha' => $senha_hash,
                    ':nivel_acesso' => $nivel_acesso,
                    ':id' => $usuario_id
                ]);
            } else {
                $stmt = $pdo->prepare('UPDATE usuarios SET nome = :nome, email = :email, nivel_acesso = :nivel_acesso WHERE id = :id');
                $stmt->execute([
                    ':nome' => $nome,
                    ':email' => $email,
                    ':nivel_acesso' => $nivel_acesso,
                    ':id' => $usuario_id
                ]);
            }
            log_activity($pdo, $_SESSION['usuario_id'], 'Usuário Editado', "Usuário '{$nome}' ({$email}) editado");
            $mensagem = 'Usuário editado com sucesso!';
        } else {
            $mensagem = 'Preencha todos os campos.';
        }
    } elseif ($acao === 'excluir' && $usuario_id) {
        $stmt = $pdo->prepare('SELECT nome, email FROM usuarios WHERE id = :id');
        $stmt->execute([':id' => $usuario_id]);
        $usuario = $stmt->fetch();
        $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id = :id');
        $stmt->execute([':id' => $usuario_id]);
        log_activity($pdo, $_SESSION['usuario_id'], 'Usuário Excluído', "Usuário '{$usuario['nome']}' ({$usuario['email']}) excluído");
        $mensagem = 'Usuário excluído com sucesso!';
    }
}

// Listar usuários
$stmt = $pdo->query('SELECT id, nome, email, nivel_acesso FROM usuarios ORDER BY nome');
$usuarios = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Usuários/Admins</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 20px;
        }
        .container {
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 900px;
            margin: 0 auto;
        }
        h2 {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }
        .msg {
            background: #e9ffe9;
            color: #2d7a2d;
            border: 1px solid #b2e2b2;
            border-radius: 6px;
            padding: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        form.user-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 30px;
            justify-content: center;
        }
        form.user-form input, form.user-form select {
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #ccc;
            font-size: 1em;
        }
        form.user-form button {
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 8px 16px;
            cursor: pointer;
            font-size: 1em;
            transition: background-color 0.3s;
        }
        form.user-form button:hover {
            background-color: #0056b3;
        }
        .table-container {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.05);
        }
        th, td {
            padding: 12px 8px;
            text-align: left;
        }
        th {
            background-color: #007bff;
            color: #fff;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        td form {
            display: flex;
            gap: 6px;
            align-items: center;
        }
        .action-btn {
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 6px 12px;
            cursor: pointer;
            font-size: 0.95em;
            margin-right: 4px;
            transition: background-color 0.3s;
        }
        .action-btn:hover {
            background-color: #218838;
        }
        .delete-btn {
            background-color: #dc3545;
        }
        .delete-btn:hover {
            background-color: #c82333;
        }
        @media (max-width: 600px) {
            .container {
                padding: 10px;
            }
            th, td {
                padding: 8px 4px;
                font-size: 0.95em;
            }
            form.user-form {
                flex-direction: column;
                gap: 6px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
    <h1 style="color:#333; margin-bottom:38px; font-size:2em; text-align:center;">Sistema Penal de Gestão de Integridade - SPGI</h1>
    <a href="dashboard.php" style="display:inline-block; margin-bottom:25px; background-color:#007bff; color:#fff; padding:10px 22px; border-radius:6px; text-decoration:none; font-size:1em; text-align:center; transition:background-color 0.3s;">Voltar ao Dashboard</a>
        <h2>👤 Gerenciar Usuários/Admins</h2>
        <?php if ($mensagem): ?>
            <div class="msg"><?php echo $mensagem; ?></div>
        <?php endif; ?>
        <form method="POST" class="user-form">
            <input type="hidden" name="acao" value="criar">
            <input type="text" name="nome" placeholder="Nome" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="senha" placeholder="Senha" required>
            <select name="nivel_acesso">
                <option value="1">Administrador</option>
                <option value="2">Usuário</option>
            </select>
            <button type="submit">Criar Usuário</button>
        </form>
        <h3 style="margin-top: 30px; color: #333;">Usuários Existentes</h3>
        <div class="table-container">
            <table>
                <tr><th>ID</th><th>Nome</th><th>Email</th><th>Nível</th><th>Ações</th></tr>
                <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="usuario_id" value="<?php echo $u['id']; ?>">
                            <input type="text" name="nome" value="<?php echo htmlspecialchars($u['nome']); ?>" required>
                    </td>
                    <td>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($u['email']); ?>" required>
                    </td>
                    <td>
                            <select name="nivel_acesso">
                                <option value="1" <?php if ($u['nivel_acesso'] == 1) echo 'selected'; ?>>Administrador</option>
                                <option value="2" <?php if ($u['nivel_acesso'] == 2) echo 'selected'; ?>>Usuário</option>
                            </select>
                    </td>
                    <td>
                            <input type="password" name="senha" placeholder="Nova Senha">
                            <button type="submit" name="acao" value="editar" class="action-btn">Editar</button>
                            <button type="submit" name="acao" value="excluir" class="action-btn delete-btn" onclick="return confirm('Tem certeza que deseja excluir este usuário?')">Excluir</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</body>
</html>
