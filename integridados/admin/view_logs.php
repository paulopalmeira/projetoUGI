<?php
session_start();

// Somente super admin
if (!isset($_SESSION['admin_user']) || $_SESSION['admin_tipo'] !== 'super_admin') {
    header('Location: dashboard.php');
    exit;
}

$logFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'search.log';
$entries = [];

if (file_exists($logFile)) {
    $lines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    // Pegar até as últimas 1000 linhas para performance
    $lines = array_slice($lines, max(0, count($lines) - 1000));
    foreach ($lines as $line) {
        // Formato: ISO\tIP\tkw=...\ttipo=...\tassunto=...\tresults=N\tua=...
        $parts = explode("\t", $line);
        if (count($parts) >= 6) {
            $timestamp = $parts[0] ?? '';
            $ip = $parts[1] ?? '';
            $kv = [
                'kw' => '',
                'tipo' => '',
                'assunto' => '',
                'results' => 0,
                'ua' => ''
            ];
            for ($i = 2; $i < count($parts); $i++) {
                if (strpos($parts[$i], 'kw=') === 0) { $kv['kw'] = substr($parts[$i], 3); }
                elseif (strpos($parts[$i], 'tipo=') === 0) { $kv['tipo'] = substr($parts[$i], 5); }
                elseif (strpos($parts[$i], 'assunto=') === 0) { $kv['assunto'] = substr($parts[$i], 8); }
                elseif (strpos($parts[$i], 'results=') === 0) { $kv['results'] = (int)substr($parts[$i], 8); }
                elseif (strpos($parts[$i], 'ua=') === 0) { $kv['ua'] = substr($parts[$i], 3); }
            }
            $entries[] = [
                'time' => $timestamp,
                'ip' => $ip,
                'kw' => $kv['kw'],
                'tipo' => $kv['tipo'],
                'assunto' => $kv['assunto'],
                'results' => $kv['results'],
                'ua' => $kv['ua'],
            ];
        }
    }
}

// Agregações
$byDay = [];
$kwCount = [];
$tipoCount = [];
$assuntoCount = [];
$resultsDist = [
    '0' => 0,
    '1-5' => 0,
    '6-20' => 0,
    '21+' => 0
];

foreach ($entries as $e) {
    $day = substr($e['time'], 0, 10);
    $byDay[$day] = ($byDay[$day] ?? 0) + 1;
    if ($e['kw'] !== '') {
        $kwCount[strtolower($e['kw'])] = ($kwCount[strtolower($e['kw'])] ?? 0) + 1;
    }
    if ($e['tipo'] !== '') {
        $tipoCount[$e['tipo']] = ($tipoCount[$e['tipo']] ?? 0) + 1;
    }
    if ($e['assunto'] !== '') {
        $assuntoCount[$e['assunto']] = ($assuntoCount[$e['assunto']] ?? 0) + 1;
    }
    $r = (int)$e['results'];
    if ($r <= 0) $resultsDist['0']++;
    elseif ($r <= 5) $resultsDist['1-5']++;
    elseif ($r <= 20) $resultsDist['6-20']++;
    else $resultsDist['21+']++;
}

// Top N
arsort($kwCount);
$topKw = array_slice($kwCount, 0, 10, true);
arsort($tipoCount);
$topTipo = array_slice($tipoCount, 0, 10, true);
arsort($assuntoCount);
$topAssunto = array_slice($assuntoCount, 0, 10, true);

// Ordenar dias
ksort($byDay);

// Preparar dados para JS
function toJs($arr) {
    return json_encode(array_values($arr), JSON_UNESCAPED_UNICODE);
}
function toJsLabels($arr) {
    return json_encode(array_keys($arr), JSON_UNESCAPED_UNICODE);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estatísticas de Buscas</title>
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
                <a href="view_logs.php" class="nav-link active">🔎 Estatísticas de Buscas</a>
                <a href="manage_tipos.php" class="nav-link">📝 Gerenciar Tipos</a>
                <a href="manage_assuntos.php" class="nav-link">🏷️ Gerenciar Assuntos</a>
                <?php if ($_SESSION['admin_tipo'] === 'super_admin'): ?>
                <a href="manage_users.php" class="nav-link">👥 Gerenciar Usuários</a>
                <?php endif; ?>
                <a href="logout.php" class="nav-link logout">🚪 Sair</a>
            </nav>
        </aside>
        <main class="main-content">
            <header class="content-header">
                <h1>Estatísticas de Buscas</h1>
                <a href="dashboard.php" class="btn btn-secondary">Voltar ao Dashboard</a>
            </header>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total de Buscas (amostra)</h3>
                    <div class="stat-number"><?= count($entries) ?></div>
                </div>
                <div class="stat-card">
                    <h3>Dias no histórico</h3>
                    <div class="stat-number"><?= count($byDay) ?></div>
                </div>
                <div class="stat-card">
                    <h3>Top palavras-chave</h3>
                    <div class="stat-number"><?= count($topKw) ?></div>
                </div>
            </div>

            <div class="table-container">
                <div style="padding: 1rem 1rem 0 1rem;">
                    <canvas id="chartByDay" height="80"></canvas>
                </div>
            </div>

            <div class="stats-grid">
                <div class="table-container">
                    <div style="padding: 1rem;">
                        <h3>Top 10 Palavras-chave</h3>
                        <canvas id="chartTopKw" height="200"></canvas>
                    </div>
                </div>
                <div class="table-container">
                    <div style="padding: 1rem;">
                        <h3>Distribuição por Tipo</h3>
                        <canvas id="chartTipo" height="200"></canvas>
                    </div>
                </div>
                <div class="table-container">
                    <div style="padding: 1rem;">
                        <h3>Distribuição de Resultados</h3>
                        <canvas id="chartResults" height="200"></canvas>
                    </div>
                </div>
            </div>

            <div class="table-container">
                <div style="padding: 1rem;">
                    <h3>Buscas Recentes</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Data/Hora</th>
                                <th>IP</th>
                                <th>Palavra-chave</th>
                                <th>Tipo</th>
                                <th>Assunto</th>
                                <th># Resultados</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_reverse($entries) as $e): ?>
                                <tr>
                                    <td><?= htmlspecialchars($e['time']) ?></td>
                                    <td><?= htmlspecialchars($e['ip']) ?></td>
                                    <td><?= htmlspecialchars($e['kw']) ?></td>
                                    <td><?= htmlspecialchars($e['tipo']) ?></td>
                                    <td><?= htmlspecialchars($e['assunto']) ?></td>
                                    <td><?= (int)$e['results'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($entries)): ?>
                                <tr><td colspan="6" class="no-data">Nenhum log encontrado.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        const byDayLabels = <?= toJsLabels($byDay) ?>;
        const byDayValues = <?= toJs($byDay) ?>;
        const topKwLabels = <?= toJsLabels($topKw) ?>;
        const topKwValues = <?= toJs($topKw) ?>;
        const tipoLabels = <?= toJsLabels($topTipo) ?>;
        const tipoValues = <?= toJs($topTipo) ?>;
        const resultsLabels = <?= toJsLabels($resultsDist) ?>;
        const resultsValues = <?= toJs($resultsDist) ?>;

        const palette = ['#1e3c72','#2a5298','#17a2b8','#28a745','#ffc107','#dc3545','#6f42c1','#20c997','#fd7e14','#6c757d'];

        new Chart(document.getElementById('chartByDay'), {
            type: 'line',
            data: {
                labels: byDayLabels,
                datasets: [{
                    label: 'Buscas por dia',
                    data: byDayValues,
                    borderColor: '#1e3c72',
                    backgroundColor: 'rgba(30,60,114,0.1)',
                    tension: 0.2,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });

        new Chart(document.getElementById('chartTopKw'), {
            type: 'bar',
            data: {
                labels: topKwLabels,
                datasets: [{
                    label: 'Ocorrências',
                    data: topKwValues,
                    backgroundColor: palette
                }]
            },
            options: { responsive: true, indexAxis: 'y', plugins: { legend: { display: false } } }
        });

        new Chart(document.getElementById('chartTipo'), {
            type: 'doughnut',
            data: {
                labels: tipoLabels,
                datasets: [{ data: tipoValues, backgroundColor: palette }]
            },
            options: { responsive: true }
        });

        new Chart(document.getElementById('chartResults'), {
            type: 'bar',
            data: {
                labels: resultsLabels,
                datasets: [{ data: resultsValues, backgroundColor: ['#dc3545','#ffc107','#17a2b8','#28a745'] }]
            },
            options: { responsive: true, plugins: { legend: { display: false } } }
        });
    </script>
</body>
</html>


