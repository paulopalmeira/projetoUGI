<?php
session_start();

// Somente super admin
if (!isset($_SESSION['admin_user']) || $_SESSION['admin_tipo'] !== 'super_admin') {
    header('Location: dashboard.php');
    exit;
}

$logFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'admin_actions.log';
$entries = [];

if (file_exists($logFile)) {
    $lines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    // Últimas 2000 linhas
    $lines = array_slice($lines, max(0, count($lines) - 2000));
    foreach ($lines as $line) {
        // ISO\tIP\tuser=...\taction=...\t...
        $parts = explode("\t", $line);
        if (count($parts) >= 4) {
            $timestamp = $parts[0] ?? '';
            $ip = $parts[1] ?? '';
            $user = '';
            $action = '';
            $details = '';
            for ($i = 2; $i < count($parts); $i++) {
                if (strpos($parts[$i], 'user=') === 0) { $user = substr($parts[$i], 5); }
                elseif (strpos($parts[$i], 'action=') === 0) { $action = substr($parts[$i], 7); }
                else { $details .= ($details ? ' ' : '') . $parts[$i]; }
            }
            $entries[] = [
                'time' => $timestamp,
                'ip' => $ip,
                'user' => $user,
                'action' => $action,
                'details' => $details,
            ];
        }
    }
}

// Agregações simples
$byAction = [];
$byUser = [];
foreach ($entries as $e) {
    $byAction[$e['action']] = ($byAction[$e['action']] ?? 0) + 1;
    $byUser[$e['user']] = ($byUser[$e['user']] ?? 0) + 1;
}
arsort($byAction);
arsort($byUser);

function toJs($arr) { return json_encode(array_values($arr), JSON_UNESCAPED_UNICODE); }
function toJsLabels($arr) { return json_encode(array_keys($arr), JSON_UNESCAPED_UNICODE); }
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log de Ações Administrativas</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="admin-layout">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Painel Admin</h2>
                <p>Olá, <?= htmlspecialchars($_SESSION['admin_user']) ?>!</p>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link">📊 Dashboard</a>
                <a href="view_logs.php" class="nav-link">🔎 Estatísticas de Buscas</a>
                <a href="view_admin_logs.php" class="nav-link active">🛡️ Log de Ações</a>
                <a href="manage_tipos.php" class="nav-link">📝 Gerenciar Tipos</a>
                <a href="manage_assuntos.php" class="nav-link">🏷️ Gerenciar Assuntos</a>
                <a href="logout.php" class="nav-link logout">🚪 Sair</a>
            </nav>
        </aside>
        <main class="main-content">
            <header class="content-header">
                <h1>Log de Ações Administrativas</h1>
                <a href="dashboard.php" class="btn btn-secondary">Voltar ao Dashboard</a>
            </header>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total de Registros</h3>
                    <div class="stat-number"><?= count($entries) ?></div>
                </div>
                <div class="stat-card">
                    <h3>Ações Distintas</h3>
                    <div class="stat-number"><?= count($byAction) ?></div>
                </div>
                <div class="stat-card">
                    <h3>Usuários Ativos</h3>
                    <div class="stat-number"><?= count($byUser) ?></div>
                </div>
            </div>

            <div class="stats-grid">
                <div class="table-container"><div style="padding:1rem;"><h3>Por Ação</h3><canvas id="chartAction" height="200"></canvas></div></div>
                <div class="table-container"><div style="padding:1rem;"><h3>Por Usuário</h3><canvas id="chartUser" height="200"></canvas></div></div>
            </div>

            <div class="table-container">
                <div style="padding: 1rem;">
                    <h3>Registros Recentes</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Data/Hora</th>
                                <th>IP</th>
                                <th>Usuário</th>
                                <th>Ação</th>
                                <th>Detalhes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_reverse($entries) as $e): ?>
                                <tr>
                                    <td><?= htmlspecialchars($e['time']) ?></td>
                                    <td><?= htmlspecialchars($e['ip']) ?></td>
                                    <td><?= htmlspecialchars($e['user']) ?></td>
                                    <td><?= htmlspecialchars($e['action']) ?></td>
                                    <td><?= htmlspecialchars($e['details']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($entries)): ?>
                                <tr><td colspan="5" class="no-data">Nenhum log encontrado.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        const actionLabels = <?= toJsLabels($byAction) ?>;
        const actionValues = <?= toJs($byAction) ?>;
        const userLabels = <?= toJsLabels($byUser) ?>;
        const userValues = <?= toJs($byUser) ?>;
        const palette = ['#1e3c72','#2a5298','#17a2b8','#28a745','#ffc107','#dc3545','#6f42c1','#20c997','#fd7e14','#6c757d'];

        new Chart(document.getElementById('chartAction'), {
            type: 'bar',
            data: { labels: actionLabels, datasets: [{ data: actionValues, backgroundColor: palette }]},
            options: { responsive: true, plugins: { legend: { display: false } }, indexAxis: 'y' }
        });
        new Chart(document.getElementById('chartUser'), {
            type: 'bar',
            data: { labels: userLabels, datasets: [{ data: userValues, backgroundColor: palette }]},
            options: { responsive: true, plugins: { legend: { display: false } }, indexAxis: 'y' }
        });
    </script>
</body>
</html>


