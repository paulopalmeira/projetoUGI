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

function getAllLegislacoes() {
    $legislacoes = [];
    $dir = '../data/legislacoes/';
    
    if (is_dir($dir)) {
        $files = glob($dir . '*.json');
        foreach ($files as $file) {
            $data = loadJSON($file);
            if ($data) {
                $legislacoes[] = $data;
            }
        }
    }
    
    // Ordenar por ano e número (mais recentes primeiro)
    usort($legislacoes, function($a, $b) {
        if ($a['ano'] != $b['ano']) {
            return $b['ano'] - $a['ano'];
        }
        return $b['numero'] - $a['numero'];
    });
    
    return $legislacoes;
}

// Processar ações
$message = '';
$messageType = '';

// Filtros de busca no dashboard
$adminKeyword = $_GET['keyword'] ?? '';
$adminTipo = $_GET['tipo'] ?? '';
$adminAssunto = $_GET['assunto'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete' && isset($_POST['id'])) {
        $id = $_POST['id'];
        $file = '../data/legislacoes/' . $id . '.json';
        
        if (file_exists($file)) {
            $data = loadJSON($file);
            
            // Excluir arquivo PDF se existir
            if (!empty($data['anexo']) && file_exists('../uploads/' . $data['anexo'])) {
                unlink('../uploads/' . $data['anexo']);
            }
            
            // Excluir arquivo JSON
            if (unlink($file)) {
                $message = 'Legislação excluída com sucesso.';
                $messageType = 'success';
                adminLog('legislacao_delete', "id=$id tipo=" . ($data['tipo'] ?? '') . " numero=" . ($data['numero'] ?? '') . " ano=" . ($data['ano'] ?? ''));
            } else {
                $message = 'Erro ao excluir a legislação.';
                $messageType = 'error';
            }
        }
    }
}

$legislacoes = getAllLegislacoes();

// Aplicar filtros
if (!empty(trim($adminKeyword)) || !empty($adminTipo) || !empty($adminAssunto)) {
    $kwRaw = strtolower(trim($adminKeyword ?? ''));
    $kwCollapsed = preg_replace('/[^a-z0-9]+/iu', '', $kwRaw);
    $legislacoes = array_values(array_filter($legislacoes, function($d) use ($kwRaw, $kwCollapsed, $adminTipo, $adminAssunto) {
        $match = true;
        if (!empty($kwRaw)) {
            $text = strtolower((($d['ementa'] ?? '') . ' ' . ($d['conteudo'] ?? '') . ' ' . ($d['numero'] ?? '') . ' ' . ($d['ano'] ?? '') . ' ' . ($d['tipo'] ?? '') . ' ' . (($d['tipo'] ?? '') . ' ' . ($d['numero'] ?? '')) . ' ' . (($d['tipo'] ?? '') . ' ' . ($d['numero'] ?? '') . '/' . ($d['ano'] ?? ''))));
            $textCollapsed = preg_replace('/[^a-z0-9]+/iu', '', $text);
            if (strpos($text, $kwRaw) === false && strpos($textCollapsed, $kwCollapsed) === false) {
                $match = false;
            }
        }
        if ($match && !empty($adminTipo) && ($d['tipo'] ?? '') !== $adminTipo) {
            $match = false;
        }
        if ($match && !empty($adminAssunto) && !in_array($adminAssunto, $d['assuntos'] ?? [])) {
            $match = false;
        }
        return $match;
    }));
}

// Paginação
$itensPorPagina = 10;
$paginaAtual = $_GET['page'] ?? 1;
$totalItens = count($legislacoes);
$totalPaginas = ceil($totalItens / $itensPorPagina);
$offset = ($paginaAtual - 1) * $itensPorPagina;
$legislacoesPagina = array_slice($legislacoes, $offset, $itensPorPagina);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema de Legislação</title>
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
                <a href="dashboard.php" class="nav-link active">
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
                <a href="view_logs.php" class="nav-link">
                    🔎 Estatísticas de Buscas
                </a>
                <?php endif; ?>
                <?php if ($_SESSION['admin_tipo'] === 'super_admin'): ?>
                <a href="manage_users.php" class="nav-link">
                    👥 Gerenciar Usuários
                </a>
                <a href="view_admin_logs.php" class="nav-link">
                    🛡️ Log de Ações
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
                <h1>Dashboard - Legislações</h1>
                <a href="add_legislacao.php" class="btn btn-primary">Nova Legislação</a>
            </header>

            <section class="search-section" style="margin-bottom: 1rem;">
                <form method="GET" class="search-form" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; align-items: end;">
                    <div class="form-group">
                        <label for="keyword">Palavra-chave:</label>
                        <input type="text" id="keyword" name="keyword" value="<?= htmlspecialchars($adminKeyword) ?>" placeholder="Ex: SAP 12, número, texto">
                    </div>
                    <div class="form-group">
                        <label for="tipo">Tipo:</label>
                        <select id="tipo" name="tipo">
                            <option value="">Todos</option>
                            <?php foreach (loadJSON('../data/tipos.json') as $tipo): ?>
                                <option value="<?= htmlspecialchars($tipo) ?>" <?= $adminTipo === $tipo ? 'selected' : '' ?>><?= htmlspecialchars($tipo) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="assunto">Assunto:</label>
                        <select id="assunto" name="assunto">
                            <option value="">Todos</option>
                            <?php foreach (loadJSON('../data/assuntos.json') as $ass): ?>
                                <option value="<?= htmlspecialchars($ass) ?>" <?= $adminAssunto === $ass ? 'selected' : '' ?>><?= htmlspecialchars($ass) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="visibility: hidden;">Ações</label>
                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                            <button type="submit" class="btn btn-secondary">Filtrar</button>
                            <a href="dashboard.php" class="btn btn-outline">Limpar</a>
                        </div>
                    </div>
                </form>
            </section>

            <?php if ($message): ?>
                <div class="message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total de Legislações</h3>
                    <div class="stat-number"><?= count($legislacoes) ?></div>
                </div>
                <div class="stat-card">
                    <h3>Tipos Cadastrados</h3>
                    <div class="stat-number"><?= count(loadJSON('../data/tipos.json')) ?></div>
                </div>
                <div class="stat-card">
                    <h3>Assuntos Cadastrados</h3>
                    <div class="stat-number"><?= count(loadJSON('../data/assuntos.json')) ?></div>
                </div>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Número/Ano</th>
                            <th>Ementa</th>
                            <th>Anexo</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($legislacoesPagina)): ?>
                            <tr>
                                <td colspan="5" class="no-data">Nenhuma legislação cadastrada.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($legislacoesPagina as $legislacao): ?>
                                <tr>
                                    <td>
                                        <span class="tipo-badge"><?= htmlspecialchars($legislacao['tipo']) ?></span>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($legislacao['numero']) ?>/<?= htmlspecialchars($legislacao['ano']) ?></strong>
                                    </td>
                                    <td class="ementa-cell">
                                        <?= htmlspecialchars(substr($legislacao['ementa'], 0, 100)) ?>
                                        <?= strlen($legislacao['ementa']) > 100 ? '...' : '' ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($legislacao['anexo'])): ?>
                                            <a href="../uploads/<?= urlencode($legislacao['anexo']) ?>" 
                                               target="_blank" class="anexo-link">📄 PDF</a>
                                        <?php else: ?>
                                            <span class="no-anexo">Sem anexo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="../view.php?id=<?= urlencode($legislacao['id']) ?>" 
                                               target="_blank" class="btn btn-sm btn-secondary">Ver</a>
                                            <a href="edit_legislacao.php?id=<?= urlencode($legislacao['id']) ?>" 
                                               class="btn btn-sm btn-primary">Editar</a>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Tem certeza que deseja excluir esta legislação?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= htmlspecialchars($legislacao['id']) ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Excluir</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPaginas > 1): ?>
                <div class="pagination">
                    <?php if ($paginaAtual > 1): ?>
                        <a href="?page=<?= $paginaAtual - 1 ?>" class="pagination-link">‹ Anterior</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                        <a href="?page=<?= $i ?>" 
                           class="pagination-link <?= $i == $paginaAtual ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($paginaAtual < $totalPaginas): ?>
                        <a href="?page=<?= $paginaAtual + 1 ?>" class="pagination-link">Próximo ›</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
