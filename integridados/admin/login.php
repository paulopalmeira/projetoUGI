<?php
session_start();

// Configuração do banco de dados
function initDatabase() {
    // Caminho absoluto do banco
    $dbPath = dirname(__DIR__) . '/db/admin.db';
    
    // Verificar se o diretório existe
    $dbDir = dirname($dbPath);
    if (!is_dir($dbDir)) {
        mkdir($dbDir, 0755, true);
    }
    
    $db = new SQLite3($dbPath);
    
    // Criar tabela de usuários se não existir
    $db->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        usuario TEXT UNIQUE NOT NULL,
        senha TEXT NOT NULL,
        tipo TEXT DEFAULT 'admin',
        criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Verificar se o usuário admin existe
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM usuarios WHERE usuario = ?");
    $stmt->bindValue(1, 'admin', SQLITE3_TEXT);
    $result = $stmt->execute();
    $row = $result->fetchArray();
    
    if ($row['count'] == 0) {
        // Criar usuário admin
        $senha = password_hash('admin2025ok', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO usuarios (usuario, senha, tipo) VALUES (?, ?, ?)");
        $stmt->bindValue(1, 'admin', SQLITE3_TEXT);
        $stmt->bindValue(2, $senha, SQLITE3_TEXT);
        $stmt->bindValue(3, 'super_admin', SQLITE3_TEXT);
        $stmt->execute();
    }
    
    return $db;
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = $_POST['usuario'] ?? '';
    $senha = $_POST['senha'] ?? '';
    
    if ($usuario && $senha) {
        $db = initDatabase();
        
        $stmt = $db->prepare("SELECT * FROM usuarios WHERE usuario = ?");
        $stmt->bindValue(1, $usuario, SQLITE3_TEXT);
        $result = $stmt->execute();
        $user = $result->fetchArray();
        
        if ($user && password_verify($senha, $user['senha'])) {
            $_SESSION['admin_user'] = $user['usuario'];
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_tipo'] = $user['tipo'];
            
            header('Location: dashboard.php');
            exit;
        } else {
            $message = 'Usuário ou senha inválidos.';
            $messageType = 'error';
        }
    } else {
        $message = 'Por favor, preencha todos os campos.';
        $messageType = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema de Legislação</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1>Sistema de Legislação</h1>
                <p>Painel Administrativo</p>
            </div>
            
            <?php if ($message): ?>
                <div class="message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="usuario">Usuário:</label>
                    <input type="text" id="usuario" name="usuario" required 
                           value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="senha">Senha:</label>
                    <input type="password" id="senha" name="senha" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Entrar</button>
            </form>
            
            <div class="login-footer">
                <a href="../index.php">← Voltar para busca pública</a>
            </div>
        </div>
    </div>
</body>
</html>
