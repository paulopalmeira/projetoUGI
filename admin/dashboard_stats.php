<?php
session_start();
require_once __DIR__ . "/../includes/conexao.php";

// Verifica se o usuário está logado
if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit();
}

$usuario_nome = $_SESSION["usuario_nome"];
$nivel_acesso = $_SESSION["nivel_acesso"];

// Carregar estatísticas gerais
$stats = [];

try {
    // Total de posts
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM posts");
    $result = $stmt->fetch();
    $stats['total_posts'] = $result['total'];
    
    // Posts publicados
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM posts WHERE status = 1");
    $result = $stmt->fetch();
    $stats['posts_publicados'] = $result['total'];
    
    // Posts rascunho
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM posts WHERE status = 0");
    $result = $stmt->fetch();
    $stats['posts_rascunho'] = $result['total'];
    
    // Total de categorias
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM categorias");
    $result = $stmt->fetch();
    $stats['total_categorias'] = $result['total'];
    
    // Total de tags
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tags");
    $result = $stmt->fetch();
    $stats['total_tags'] = $result['total'];
    
    // Total de mídias
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM midias");
    $result = $stmt->fetch();
    $stats['total_midias'] = $result['total'];
    
    // Posts por categoria
    $stmt = $pdo->query("
        SELECT c.nome, COUNT(p.id) as total 
        FROM categorias c 
        LEFT JOIN posts p ON c.id = p.categoria_id 
        GROUP BY c.id, c.nome 
        ORDER BY total DESC 
        LIMIT 5
    ");
    $stats['posts_por_categoria'] = $stmt->fetchAll();
    
    // Posts mais recentes
    $stmt = $pdo->query("
        SELECT p.titulo, p.data_criacao, p.status, c.nome as categoria_nome 
        FROM posts p 
        JOIN categorias c ON p.categoria_id = c.id 
        ORDER BY p.data_criacao DESC 
        LIMIT 5
    ");
    $stats['posts_recentes'] = $stmt->fetchAll();
    
    // Mídias por tipo
    $stmt = $pdo->query("
        SELECT tipo, COUNT(*) as total 
        FROM midias 
        GROUP BY tipo 
        ORDER BY total DESC
    ");
    $stats['midias_por_tipo'] = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Erro ao carregar estatísticas: " . $e->getMessage());
}

// Carregar dados de acesso se existir o arquivo
$dados_acessos = [];
$arquivo_acessos = __DIR__ . '/../acessos.json';
if (file_exists($arquivo_acessos)) {
    $conteudo = file_get_contents($arquivo_acessos);
    if ($conteudo) {
        $dados_acessos = json_decode($conteudo, true) ?: [];
    }
}

$total_acessos = isset($dados_acessos['diario']) ? array_sum($dados_acessos['diario']) : 0;
$acessos_hoje = isset($dados_acessos['diario'][date('Y-m-d')]) ? $dados_acessos['diario'][date('Y-m-d')] : 0;
$acessos_mes = isset($dados_acessos['mensal'][date('Y-m')]) ? $dados_acessos['mensal'][date('Y-m')] : 0;

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estatísticas - CMS Interno</title>
    <script src="/public/assets/chart.min.js"></script>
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
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            max-width: 1200px;
            margin: 0 auto;
        }
        h2 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        .stat-card.success {
            background: linear-gradient(135deg, #28a745, #1e7e34);
        }
        .stat-card.warning {
            background: linear-gradient(135deg, #ffc107, #e0a800);
        }
        .stat-card.info {
            background: linear-gradient(135deg, #17a2b8, #138496);
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            display: block;
        }
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .chart-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .table th, .table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        .table th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .btn {
            background-color: #007bff;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1em;
            text-decoration: none;
            margin: 5px;
        }
        .btn-secondary {
            background-color: #6c757d;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            color: white;
        }
        .status-published {
            background-color: #28a745;
        }
        .status-draft {
            background-color: #ffc107;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>📊 Estatísticas do Portal</h2>
        
        <div class="text-center mb-4">
            <a href="dashboard.php" class="btn btn-secondary">← Voltar ao Dashboard</a>
        </div>

        <!-- Cards de Estatísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-number"><?php echo number_format($stats['total_posts']); ?></span>
                <span class="stat-label">Total de Posts</span>
            </div>
            <div class="stat-card success">
                <span class="stat-number"><?php echo number_format($stats['posts_publicados']); ?></span>
                <span class="stat-label">Posts Publicados</span>
            </div>
            <div class="stat-card warning">
                <span class="stat-number"><?php echo number_format($stats['posts_rascunho']); ?></span>
                <span class="stat-label">Rascunhos</span>
            </div>
            <div class="stat-card info">
                <span class="stat-number"><?php echo number_format($stats['total_categorias']); ?></span>
                <span class="stat-label">Categorias</span>
            </div>
            <div class="stat-card info">
                <span class="stat-number"><?php echo number_format($stats['total_tags']); ?></span>
                <span class="stat-label">Tags</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?php echo number_format($stats['total_midias']); ?></span>
                <span class="stat-label">Mídias</span>
            </div>
            <div class="stat-card success">
                <span class="stat-number"><?php echo number_format($acessos_hoje); ?></span>
                <span class="stat-label">Acessos Hoje</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?php echo number_format($total_acessos); ?></span>
                <span class="stat-label">Total de Acessos</span>
            </div>
        </div>

        <div class="row" style="display: flex; gap: 20px;">
            <!-- Gráfico de Posts por Categoria -->
            <div class="chart-container" style="flex: 1;">
                <h4>Posts por Categoria</h4>
                <canvas id="categoryChart" width="400" height="200"></canvas>
            </div>
            
            <!-- Gráfico de Mídias por Tipo -->
            <div class="chart-container" style="flex: 1;">
                <h4>Mídias por Tipo</h4>
                <canvas id="mediaChart" width="400" height="200"></canvas>
            </div>
        </div>

        <!-- Tabela de Posts Recentes -->
        <div class="chart-container">
            <h4>Posts Mais Recentes</h4>
            <table class="table">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Categoria</th>
                        <th>Status</th>
                        <th>Data de Criação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats['posts_recentes'] as $post): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($post['titulo']); ?></td>
                            <td><?php echo htmlspecialchars($post['categoria_nome']); ?></td>
                            <td>
                                <span class="status-badge <?php echo $post['status'] ? 'status-published' : 'status-draft'; ?>">
                                    <?php echo $post['status'] ? 'Publicado' : 'Rascunho'; ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($post['data_criacao'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Gráfico de Posts por Categoria
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryChart = new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php echo implode(',', array_map(function($cat) { return '"' . addslashes($cat['nome']) . '"'; }, $stats['posts_por_categoria'])); ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_column($stats['posts_por_categoria'], 'total')); ?>],
                    backgroundColor: [
                        '#007bff',
                        '#28a745',
                        '#ffc107',
                        '#17a2b8',
                        '#dc3545'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Gráfico de Mídias por Tipo
        const mediaCtx = document.getElementById('mediaChart').getContext('2d');
        const mediaChart = new Chart(mediaCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function($media) { return '"' . ucfirst(str_replace('_', ' ', $media['tipo'])) . '"'; }, $stats['midias_por_tipo'])); ?>],
                datasets: [{
                    label: 'Quantidade',
                    data: [<?php echo implode(',', array_column($stats['midias_por_tipo'], 'total')); ?>],
                    backgroundColor: '#007bff'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>

