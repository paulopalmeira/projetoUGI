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

$assuntos = loadJSON('../data/assuntos.json');
$message = '';
$messageType = '';

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $novoAssunto = trim($_POST['novo_assunto'] ?? '');
        
        if (empty($novoAssunto)) {
            $message = 'Por favor, informe o nome do assunto.';
            $messageType = 'error';
        } elseif (in_array($novoAssunto, $assuntos)) {
            $message = 'Este assunto já existe.';
            $messageType = 'error';
        } else {
            $assuntos[] = $novoAssunto;
            sort($assuntos);
            
            if (saveJSON('../data/assuntos.json', $assuntos)) {
                adminLog('assunto_add', 'nome=' . $novoAssunto);
                $message = 'Assunto adicionado com sucesso.';
                $messageType = 'success';
            } else {
                $message = 'Erro ao salvar o assunto.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'delete') {
        $assuntoIndex = $_POST['assunto_index'] ?? '';
        
        if (isset($assuntos[$assuntoIndex])) {
            $assuntoRemovido = $assuntos[$assuntoIndex];
            unset($assuntos[$assuntoIndex]);
            $assuntos = array_values($assuntos);
            
            if (saveJSON('../data/assuntos.json', $assuntos)) {
                adminLog('assunto_delete', 'nome=' . $assuntoRemovido);
                $message = "Assunto '{$assuntoRemovido}' removido com sucesso.";
                $messageType = 'success';
            } else {
                $message = 'Erro ao remover o assunto.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'edit') {
        $assuntoIndex = $_POST['assunto_index'] ?? '';
        $novoNome = trim($_POST['novo_nome'] ?? '');
        
        if (isset($assuntos[$assuntoIndex]) && !empty($novoNome)) {
            $nomeAntigo = $assuntos[$assuntoIndex];
            
            if ($novoNome !== $nomeAntigo && in_array($novoNome, $assuntos)) {
                $message = 'Já existe um assunto com este nome.';
                $messageType = 'error';
            } else {
                $assuntos[$assuntoIndex] = $novoNome;
                sort($assuntos);
                
                if (saveJSON('../data/assuntos.json', $assuntos)) {
                    adminLog('assunto_update', 'de=' . $nomeAntigo . ' para=' . $novoNome);
                    $message = "Assunto atualizado de '{$nomeAntigo}' para '{$novoNome}'.";
                    $messageType = 'success';
                } else {
                    $message = 'Erro ao atualizar o assunto.';
                    $messageType = 'error';
                }
            }
        }
    }
    
    // Recarregar os assuntos após modificações
    $assuntos = loadJSON('../data/assuntos.json');
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Assuntos - Sistema de Legislação</title>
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
                <a href="manage_assuntos.php" class="nav-link active">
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
                <h1>Gerenciar Assuntos</h1>
                <a href="dashboard.php" class="btn btn-secondary">Voltar ao Dashboard</a>
            </header>

            <?php if ($message): ?>
                <div class="message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- Adicionar Novo Assunto -->
            <div class="table-container" style="margin-bottom: 2rem;">
                <form method="POST" style="padding: 2rem;">
                    <h3 style="margin-bottom: 1rem; color: #1e3c72;">Adicionar Novo Assunto</h3>
                    
                    <div style="display: flex; gap: 1rem; align-items: end;">
                        <div class="form-group" style="flex: 1; margin-bottom: 0;">
                            <label for="novo_assunto">Nome do Assunto:</label>
                            <input type="text" id="novo_assunto" name="novo_assunto" required 
                                   placeholder="Ex: Educação, Saúde, Meio Ambiente">
                        </div>
                        
                        <input type="hidden" name="action" value="add">
                        <button type="submit" class="btn btn-primary">Adicionar</button>
                    </div>
                </form>
            </div>

            <!-- Lista de Assuntos -->
            <div class="table-container">
                <div style="padding: 2rem;">
                    <h3 style="margin-bottom: 1.5rem; color: #1e3c72;">
                        Assuntos Cadastrados (<?= count($assuntos) ?>)
                    </h3>
                    
                    <?php if (empty($assuntos)): ?>
                        <p class="no-data">Nenhum assunto cadastrado.</p>
                    <?php else: ?>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem;">
                            <?php foreach ($assuntos as $index => $assunto): ?>
                                <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px; border: 1px solid #e9ecef;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <span class="assunto-tag" style="background-color: #e7f3ff; color: #0066cc; padding: 0.4rem 0.8rem; border-radius: 15px; font-weight: 500;">
                                            <?= htmlspecialchars($assunto) ?>
                                        </span>
                                        
                                        <div class="action-buttons">
                                            <!-- Botão Editar -->
                                            <button onclick="editarAssunto(<?= $index ?>, '<?= htmlspecialchars($assunto, ENT_QUOTES) ?>')" 
                                                    class="btn btn-sm btn-primary">
                                                ✏️
                                            </button>
                                            
                                            <!-- Formulário Excluir -->
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Tem certeza que deseja excluir o assunto \'<?= htmlspecialchars($assunto, ENT_QUOTES) ?>\'?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="assunto_index" value="<?= $index ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">🗑️</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal para edição -->
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 2rem; border-radius: 10px; width: 90%; max-width: 400px;">
            <h3 style="margin-bottom: 1rem; color: #1e3c72;">Editar Assunto</h3>
            
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="assunto_index" id="editIndex">
                
                <div class="form-group">
                    <label for="editNome">Nome do Assunto:</label>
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
        function editarAssunto(index, nome) {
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
