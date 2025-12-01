<?php
session_start();

// Verificar se está logado
if (!isset($_SESSION['admin_user'])) {
    header('Location: login.php');
    exit;
}

// Funções auxiliares
function loadJSON($file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        return json_decode($content, true) ?: [];
    }
    return [];
}

function saveJSON($file, $data) {
    $dir = dirname($file);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function adminLog($action, $details) {
    try {
        $logsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs';
        if (!is_dir($logsDir)) { @mkdir($logsDir, 0777, true); }
        $file = $logsDir . DIRECTORY_SEPARATOR . 'admin_actions.log';
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $user = $_SESSION['admin_user'] ?? 'unknown';
        $line = sprintf("%s\t%s\tuser=%s\taction=%s\t%s",
            date('c'), $ip, $user, $action, str_replace(["\r","\n","\t"], ' ', $details)
        );
        @file_put_contents($file, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    } catch (Throwable $e) {}
}

$tipos = loadJSON('../data/tipos.json');
$message = '';
$messageType = '';

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $novoTipo = trim($_POST['novo_tipo'] ?? '');
        
        if (empty($novoTipo)) {
            $message = 'Por favor, informe o nome do tipo.';
            $messageType = 'error';
        } elseif (in_array($novoTipo, $tipos)) {
            $message = 'Este tipo já existe.';
            $messageType = 'error';
        } else {
            $tipos[] = $novoTipo;
            sort($tipos);
            
            if (saveJSON('../data/tipos.json', $tipos)) {
                adminLog('tipo_add', 'nome=' . $novoTipo);
                $message = 'Tipo adicionado com sucesso.';
                $messageType = 'success';
            } else {
                $message = 'Erro ao salvar o tipo.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'delete') {
        $tipoIndex = $_POST['tipo_index'] ?? '';
        
        if (isset($tipos[$tipoIndex])) {
            $tipoRemovido = $tipos[$tipoIndex];
            unset($tipos[$tipoIndex]);
            $tipos = array_values($tipos);
            
            if (saveJSON('../data/tipos.json', $tipos)) {
                adminLog('tipo_delete', 'nome=' . $tipoRemovido);
                $message = "Tipo '{$tipoRemovido}' removido com sucesso.";
                $messageType = 'success';
            } else {
                $message = 'Erro ao remover o tipo.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'edit') {
        $tipoIndex = $_POST['tipo_index'] ?? '';
        $novoNome = trim($_POST['novo_nome'] ?? '');
        
        if (isset($tipos[$tipoIndex]) && !empty($novoNome)) {
            $nomeAntigo = $tipos[$tipoIndex];
            
            if ($novoNome !== $nomeAntigo && in_array($novoNome, $tipos)) {
                $message = 'Já existe um tipo com este nome.';
                $messageType = 'error';
            } else {
                $tipos[$tipoIndex] = $novoNome;
                sort($tipos);
                
                if (saveJSON('../data/tipos.json', $tipos)) {
                    adminLog('tipo_update', 'de=' . $nomeAntigo . ' para=' . $novoNome);
                    $message = "Tipo atualizado de '{$nomeAntigo}' para '{$novoNome}'.";
                    $messageType = 'success';
                } else {
                    $message = 'Erro ao atualizar o tipo.';
                    $messageType = 'error';
                }
            }
        }
    }
    
    // Recarregar os tipos após modificações
    $tipos = loadJSON('../data/tipos.json');
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Tipos - Sistema de Legislação</title>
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
                <a href="manage_tipos.php" class="nav-link active">
                    📝 Gerenciar Tipos
                </a>
                <a href="manage_assuntos.php" class="nav-link">
                    🏷️ Gerenciar Assuntos
                </a>
                <?php if ($_SESSION['admin_tipo'] === 'super_admin'): ?>
                <a href="manage_users.php" class="nav-link">
                    👥 Gerenciar Usuários
                </a>
                <?php endif; ?>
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
                <h1>Gerenciar Tipos de Legislação</h1>
                <a href="dashboard.php" class="btn btn-secondary">Voltar ao Dashboard</a>
            </header>

            <?php if ($message): ?>
                <div class="message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- Adicionar Novo Tipo -->
            <div class="table-container" style="margin-bottom: 2rem;">
                <form method="POST" style="padding: 2rem;">
                    <h3 style="margin-bottom: 1rem; color: #1e3c72;">Adicionar Novo Tipo</h3>
                    
                    <div style="display: flex; gap: 1rem; align-items: end;">
                        <div class="form-group" style="flex: 1; margin-bottom: 0;">
                            <label for="novo_tipo">Nome do Tipo:</label>
                            <input type="text" id="novo_tipo" name="novo_tipo" required 
                                   placeholder="Ex: Lei, Decreto, Portaria">
                        </div>
                        
                        <input type="hidden" name="action" value="add">
                        <button type="submit" class="btn btn-primary">Adicionar</button>
                    </div>
                </form>
            </div>

            <!-- Lista de Tipos -->
            <div class="table-container">
                <div style="padding: 2rem;">
                    <h3 style="margin-bottom: 1.5rem; color: #1e3c72;">
                        Tipos Cadastrados (<?= count($tipos) ?>)
                    </h3>
                    
                    <?php if (empty($tipos)): ?>
                        <p class="no-data">Nenhum tipo cadastrado.</p>
                    <?php else: ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nome do Tipo</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tipos as $index => $tipo): ?>
                                    <tr>
                                        <td>
                                            <span class="tipo-badge"><?= htmlspecialchars($tipo) ?></span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <!-- Botão Editar -->
                                                <button onclick="editarTipo(<?= $index ?>, '<?= htmlspecialchars($tipo, ENT_QUOTES) ?>')" 
                                                        class="btn btn-sm btn-primary">
                                                    Editar
                                                </button>
                                                
                                                <!-- Formulário Excluir -->
                                                <form method="POST" style="display: inline;" 
                                                      onsubmit="return confirm('Tem certeza que deseja excluir o tipo \'<?= htmlspecialchars($tipo, ENT_QUOTES) ?>\'?')">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="tipo_index" value="<?= $index ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">Excluir</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal para edição -->
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 2rem; border-radius: 10px; width: 90%; max-width: 400px;">
            <h3 style="margin-bottom: 1rem; color: #1e3c72;">Editar Tipo</h3>
            
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="tipo_index" id="editIndex">
                
                <div class="form-group">
                    <label for="editNome">Nome do Tipo:</label>
                    <input type="text" id="editNome" name="novo_nome" required>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-primary">Salvar</button>
                    <button type="button" onclick="fecharModal()" class="btn btn-secondary">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editarTipo(index, nome) {
            document.getElementById('editIndex').value = index;
            document.getElementById('editNome').value = nome;
            document.getElementById('editModal').style.display = 'block';
        }
        
        function fecharModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Fechar modal ao clicar fora
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                fecharModal();
            }
        });
    </script>
</body>
</html>
