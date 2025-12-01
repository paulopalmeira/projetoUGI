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

// Carregar legislação para edição
$id = $_GET['id'] ?? '';
$legislacao = null;

if ($id) {
    $file = '../data/legislacoes/' . $id . '.json';
    $legislacao = loadJSON($file);
}

if (!$legislacao) {
    header('Location: dashboard.php');
    exit;
}

// Carregar tipos e assuntos
$tipos = loadJSON('../data/tipos.json');
$assuntos = loadJSON('../data/assuntos.json');

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update') {
        $tipo = $_POST['tipo'] ?? '';
        $numero = $_POST['numero'] ?? '';
        $ano = $_POST['ano'] ?? '';
        $ementa = $_POST['ementa'] ?? '';
        $conteudo = $_POST['conteudo'] ?? '';
        $selectedAssuntos = $_POST['assuntos'] ?? [];
        
        // Validações básicas
        if (empty($tipo) || empty($numero) || empty($ano) || empty($ementa) || empty($conteudo)) {
            $message = 'Por favor, preencha todos os campos obrigatórios.';
            $messageType = 'error';
        } else {
            // Processar upload do novo arquivo
            $anexo = $legislacao['anexo']; // Manter o anexo atual por padrão
            
            if (isset($_FILES['anexo']) && $_FILES['anexo']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/';
                
                $fileInfo = pathinfo($_FILES['anexo']['name']);
                $extension = strtolower($fileInfo['extension']);
                
                if ($extension === 'pdf') {
                    $fileName = $id . '.pdf';
                    $uploadPath = $uploadDir . $fileName;
                    
                    // Excluir arquivo antigo se existir
                    if (!empty($anexo) && file_exists($uploadDir . $anexo)) {
                        unlink($uploadDir . $anexo);
                    }
                    
                    if (move_uploaded_file($_FILES['anexo']['tmp_name'], $uploadPath)) {
                        $anexo = $fileName;
                    } else {
                        $message = 'Erro ao fazer upload do arquivo.';
                        $messageType = 'error';
                    }
                } else {
                    $message = 'Apenas arquivos PDF são permitidos.';
                    $messageType = 'error';
                }
            }
            
            if (empty($message)) {
                // Atualizar dados da legislação
                $legislacao['tipo'] = $tipo;
                $legislacao['numero'] = $numero;
                $legislacao['ano'] = $ano;
                $legislacao['ementa'] = $ementa;
                $legislacao['conteudo'] = $conteudo;
                $legislacao['assuntos'] = $selectedAssuntos;
                $legislacao['anexo'] = $anexo;
                $legislacao['atualizado_em'] = date('Y-m-d H:i:s');
                $legislacao['atualizado_por'] = $_SESSION['admin_user'];
                
                // Salvar arquivo JSON
                if (saveJSON($file, $legislacao)) {
                    adminLog('legislacao_update', 'id=' . $id . ' tipo=' . $tipo . ' numero=' . $numero . ' ano=' . $ano);
                    $message = 'Legislação atualizada com sucesso.';
                    $messageType = 'success';
                } else {
                    $message = 'Erro ao salvar a legislação.';
                    $messageType = 'error';
                }
            }
        }
    } elseif ($action === 'delete_anexo') {
        if (!empty($legislacao['anexo'])) {
            $uploadPath = '../uploads/' . $legislacao['anexo'];
            
            if (file_exists($uploadPath)) {
                unlink($uploadPath);
            }
            
            $legislacao['anexo'] = '';
            $legislacao['atualizado_em'] = date('Y-m-d H:i:s');
            $legislacao['atualizado_por'] = $_SESSION['admin_user'];
            
            if (saveJSON($file, $legislacao)) {
                adminLog('legislacao_delete_anexo', 'id=' . $id);
                $message = 'Anexo removido com sucesso.';
                $messageType = 'success';
            } else {
                $message = 'Erro ao remover o anexo.';
                $messageType = 'error';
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
    <title>Editar Legislação - Sistema de Legislação</title>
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
                <h1>Editar Legislação</h1>
                <div>
                    <a href="../view.php?id=<?= urlencode($legislacao['id']) ?>" 
                       target="_blank" class="btn btn-secondary">Ver Legislação</a>
                    <a href="dashboard.php" class="btn btn-secondary">Voltar ao Dashboard</a>
                </div>
            </header>

            <?php if ($message): ?>
                <div class="message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <div class="table-container">
                <form method="POST" enctype="multipart/form-data" style="padding: 2rem;">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="tipo">Tipo de Legislação *:</label>
                            <select id="tipo" name="tipo" required>
                                <option value="">Selecione o tipo</option>
                                <?php foreach ($tipos as $tipoOption): ?>
                                    <option value="<?= htmlspecialchars($tipoOption) ?>" 
                                            <?= $legislacao['tipo'] === $tipoOption ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($tipoOption) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="numero">Número *:</label>
                            <input type="number" id="numero" name="numero" required 
                                   value="<?= htmlspecialchars($legislacao['numero']) ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="ano">Ano *:</label>
                            <input type="number" id="ano" name="ano" required 
                                   min="1900" max="<?= date('Y') + 1 ?>"
                                   value="<?= htmlspecialchars($legislacao['ano']) ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="ementa">Ementa *:</label>
                        <textarea id="ementa" name="ementa" required 
                                  placeholder="Descreva brevemente o objeto da legislação"><?= htmlspecialchars($legislacao['ementa']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="conteudo">Texto Integral *:</label>
                        <textarea id="conteudo" name="conteudo" required 
                                  style="min-height: 300px;"
                                  placeholder="Cole aqui o texto completo da legislação"><?= htmlspecialchars($legislacao['conteudo']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Assuntos:</label>
                        <div class="checkbox-group">
                            <?php foreach ($assuntos as $assunto): ?>
                                <div class="checkbox-item">
                                    <input type="checkbox" 
                                           id="assunto_<?= md5($assunto) ?>" 
                                           name="assuntos[]" 
                                           value="<?= htmlspecialchars($assunto) ?>"
                                           <?= in_array($assunto, $legislacao['assuntos']) ? 'checked' : '' ?>>
                                    <label for="assunto_<?= md5($assunto) ?>">
                                        <?= htmlspecialchars($assunto) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Anexo Atual:</label>
                        <?php if (!empty($legislacao['anexo'])): ?>
                            <div class="current-file">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        📄 <a href="../uploads/<?= urlencode($legislacao['anexo']) ?>" 
                                              target="_blank"><?= htmlspecialchars($legislacao['anexo']) ?></a>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-danger" 
                                            onclick="if(confirm('Tem certeza que deseja remover o anexo?')) { document.getElementById('deleteAnexoForm').submit(); }">
                                        Remover
                                    </button>
                                </div>
                            </div>
                        <?php else: ?>
                            <p style="color: #6c757d; font-style: italic;">Nenhum anexo</p>
                        <?php endif; ?>
                        
                        <label for="anexo" style="margin-top: 1rem;">
                            <?= !empty($legislacao['anexo']) ? 'Substituir Anexo (PDF):' : 'Adicionar Anexo (PDF):' ?>
                        </label>
                        <div class="file-upload">
                            <input type="file" id="anexo" name="anexo" accept=".pdf">
                            <label for="anexo" class="file-upload-label">
                                📄 Escolher novo arquivo PDF
                            </label>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                        <input type="hidden" name="action" value="update">
                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                        <a href="dashboard.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>

            <!-- Formulário separado para remover anexo -->
            <form id="deleteAnexoForm" method="POST" style="display: none;">
                <input type="hidden" name="action" value="delete_anexo">
            </form>

            <!-- Informações adicionais -->
            <div class="table-container" style="margin-top: 2rem;">
                <div style="padding: 1.5rem;">
                    <h3 style="color: #1e3c72; margin-bottom: 1rem;">Informações da Legislação</h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; font-size: 0.9rem; color: #6c757d;">
                        <div>
                            <strong>ID:</strong> <?= htmlspecialchars($legislacao['id']) ?>
                        </div>
                        <div>
                            <strong>Criado em:</strong> 
                            <?= isset($legislacao['criado_em']) ? date('d/m/Y H:i', strtotime($legislacao['criado_em'])) : 'N/A' ?>
                        </div>
                        <div>
                            <strong>Criado por:</strong> 
                            <?= htmlspecialchars($legislacao['criado_por'] ?? 'N/A') ?>
                        </div>
                        <?php if (isset($legislacao['atualizado_em'])): ?>
                        <div>
                            <strong>Última atualização:</strong> 
                            <?= date('d/m/Y H:i', strtotime($legislacao['atualizado_em'])) ?>
                        </div>
                        <div>
                            <strong>Atualizado por:</strong> 
                            <?= htmlspecialchars($legislacao['atualizado_por']) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Atualizar label do arquivo quando selecionado
        document.getElementById('anexo').addEventListener('change', function(e) {
            const label = document.querySelector('.file-upload-label');
            if (e.target.files.length > 0) {
                label.textContent = '📄 ' + e.target.files[0].name;
            } else {
                label.textContent = '📄 Escolher novo arquivo PDF';
            }
        });
    </script>
</body>
</html>
