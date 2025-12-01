<?php
session_start();

// Verificar se está logado e se é super admin
if (!isset($_SESSION['admin_user']) || $_SESSION['admin_tipo'] !== 'super_admin') {
    header('Location: dashboard.php');
    exit;
}

// Configuração do banco de dados
function getDatabase() {
    $dbPath = dirname(__DIR__) . '/db/admin.db';
    return new SQLite3($dbPath);
}

$message = '';
$messageType = '';

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $usuario = trim($_POST['usuario'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $confirmarSenha = $_POST['confirmar_senha'] ?? '';
        $tipo = $_POST['tipo'] ?? 'admin';
        
        if (empty($usuario) || empty($senha)) {
            $message = 'Por favor, preencha todos os campos obrigatórios.';
            $messageType = 'error';
        } elseif ($senha !== $confirmarSenha) {
            $message = 'As senhas não coincidem.';
            $messageType = 'error';
        } elseif (strlen($senha) < 6) {
            $message = 'A senha deve ter pelo menos 6 caracteres.';
            $messageType = 'error';
        } else {
            $db = getDatabase();
            
            // Verificar se o usuário já existe
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM usuarios WHERE usuario = ?");
            $stmt->bindValue(1, $usuario, SQLITE3_TEXT);
            $result = $stmt->execute();
            $row = $result->fetchArray();
            
            if ($row['count'] > 0) {
                $message = 'Este usuário já existe.';
                $messageType = 'error';
            } else {
                // Criar novo usuário
                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO usuarios (usuario, senha, tipo) VALUES (?, ?, ?)");
                $stmt->bindValue(1, $usuario, SQLITE3_TEXT);
                $stmt->bindValue(2, $senhaHash, SQLITE3_TEXT);
                $stmt->bindValue(3, $tipo, SQLITE3_TEXT);
                
                if ($stmt->execute()) {
                    $message = 'Usuário criado com sucesso.';
                    $messageType = 'success';
                } else {
                    $message = 'Erro ao criar o usuário.';
                    $messageType = 'error';
                }
            }
        }
    } elseif ($action === 'delete') {
        $userId = $_POST['user_id'] ?? '';
        
        if ($userId == $_SESSION['admin_id']) {
            $message = 'Você não pode excluir sua própria conta.';
            $messageType = 'error';
        } else {
            $db = getDatabase();
            
            $stmt = $db->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmt->bindValue(1, $userId, SQLITE3_INTEGER);
            
            if ($stmt->execute()) {
                $message = 'Usuário excluído com sucesso.';
                $messageType = 'success';
            } else {
                $message = 'Erro ao excluir o usuário.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'reset_password') {
        $userId = $_POST['user_id'] ?? '';
        $novaSenha = $_POST['nova_senha'] ?? '';
        
        if (empty($novaSenha) || strlen($novaSenha) < 6) {
            $message = 'A nova senha deve ter pelo menos 6 caracteres.';
            $messageType = 'error';
        } else {
            $db = getDatabase();
            
            $senhaHash = password_hash($novaSenha, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
            $stmt->bindValue(1, $senhaHash, SQLITE3_TEXT);
            $stmt->bindValue(2, $userId, SQLITE3_INTEGER);
            
            if ($stmt->execute()) {
                $message = 'Senha alterada com sucesso.';
                $messageType = 'success';
            } else {
                $message = 'Erro ao alterar a senha.';
                $messageType = 'error';
            }
        }
    }
}

// Carregar todos os usuários
$db = getDatabase();
$result = $db->query("SELECT * FROM usuarios ORDER BY criado_em DESC");
$usuarios = [];
while ($row = $result->fetchArray()) {
    $usuarios[] = $row;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Usuários - Sistema de Legislação</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-layout">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Painel Admin</h2>
                <p>Olá, <?= htmlspecialchars($_SESSION['admin_user']) ?>!</p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link">
                    📊 Dashboard
                </a>
                <a href="add_legislacao.php" class="nav-link">
                    ➕ Nova Legislação
                </a>
                <a href="manage_tipos.php" class="nav-link">
                    📝 Gerenciar Tipos
                </a>
                <a href="manage_assuntos.php" class="nav-link">
                    🏷️ Gerenciar Assuntos
                </a>
                <a href="manage_users.php" class="nav-link active">
                    👥 Gerenciar Usuários
                </a>
                <a href="../index.php" class="nav-link">
                    🌐 Site Público
                </a>
                <a href="logout.php" class="nav-link logout">
                    🚪 Sair
                </a>
            </nav>
        </aside>

        <main class="main-content">
            <header class="content-header">
                <h1>Gerenciar Usuários</h1>
                <a href="dashboard.php" class="btn btn-secondary">Voltar ao Dashboard</a>
            </header>

            <?php if ($message): ?>
                <div class="message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- Adicionar Novo Usuário -->
            <div class="table-container" style="margin-bottom: 2rem;">
                <form method="POST" style="padding: 2rem;">
                    <h3 style="margin-bottom: 1rem; color: #1e3c72;">Adicionar Novo Usuário</h3>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="usuario">Nome de Usuário:</label>
                            <input type="text" id="usuario" name="usuario" required 
                                   placeholder="Digite o nome de usuário">
                        </div>
                        
                        <div class="form-group">
                            <label for="tipo">Tipo de Usuário:</label>
                            <select id="tipo" name="tipo" required>
                                <option value="admin">Administrador</option>
                                <option value="super_admin">Super Administrador</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="senha">Senha:</label>
                            <input type="password" id="senha" name="senha" required 
                                   placeholder="Mínimo 6 caracteres">
                        </div>
                        
                        <div class="form-group">
                            <label for="confirmar_senha">Confirmar Senha:</label>
                            <input type="password" id="confirmar_senha" name="confirmar_senha" required 
                                   placeholder="Digite a senha novamente">
                        </div>
                    </div>
                    
                    <input type="hidden" name="action" value="add">
                    <button type="submit" class="btn btn-primary">Criar Usuário</button>
                </form>
            </div>

            <!-- Lista de Usuários -->
            <div class="table-container">
                <div style="padding: 2rem;">
                    <h3 style="margin-bottom: 1.5rem; color: #1e3c72;">
                        Usuários Cadastrados (<?= count($usuarios) ?>)
                    </h3>
                    
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Usuário</th>
                                <th>Tipo</th>
                                <th>Criado em</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $user): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($user['usuario']) ?></strong>
                                        <?php if ($user['id'] == $_SESSION['admin_id']): ?>
                                            <span style="color: #28a745; font-size: 0.8rem;">(Você)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="tipo-badge" style="<?= $user['tipo'] === 'super_admin' ? 'background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);' : '' ?>">
                                            <?= $user['tipo'] === 'super_admin' ? 'Super Admin' : 'Admin' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= date('d/m/Y H:i', strtotime($user['criado_em'])) ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <!-- Botão Alterar Senha -->
                                            <button onclick="alterarSenha(<?= $user['id'] ?>, '<?= htmlspecialchars($user['usuario'], ENT_QUOTES) ?>')" 
                                                    class="btn btn-sm btn-primary">
                                                Alterar Senha
                                            </button>
                                            
                                            <!-- Botão Excluir (não para o próprio usuário) -->
                                            <?php if ($user['id'] != $_SESSION['admin_id']): ?>
                                                <form method="POST" style="display: inline;" 
                                                      onsubmit="return confirm('Tem certeza que deseja excluir o usuário \'<?= htmlspecialchars($user['usuario'], ENT_QUOTES) ?>\'?')">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">Excluir</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal para alterar senha -->
    <div id="passwordModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 2rem; border-radius: 10px; width: 90%; max-width: 400px;">
            <h3 style="margin-bottom: 1rem; color: #1e3c72;">Alterar Senha</h3>
            <p style="margin-bottom: 1rem; color: #6c757d;">Usuário: <strong id="modalUsername"></strong></p>
            
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="modalUserId">
                
                <div class="form-group">
                    <label for="nova_senha">Nova Senha:</label>
                    <input type="password" id="nova_senha" name="nova_senha" required 
                           placeholder="Mínimo 6 caracteres">
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-primary">Alterar Senha</button>
                    <button type="button" onclick="fecharPasswordModal()" class="btn btn-secondary">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function alterarSenha(userId, username) {
            document.getElementById('modalUserId').value = userId;
            document.getElementById('modalUsername').textContent = username;
            document.getElementById('nova_senha').value = '';
            document.getElementById('passwordModal').style.display = 'block';
        }
        
        function fecharPasswordModal() {
            document.getElementById('passwordModal').style.display = 'none';
        }
        
        // Fechar modal ao clicar fora
        document.getElementById('passwordModal').addEventListener('click', function(e) {
            if (e.target === this) {
                fecharPasswordModal();
            }
        });
    </script>
</body>
</html>
