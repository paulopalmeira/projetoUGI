<?php
session_start();
require_once __DIR__ . "/../includes/conexao.php";
require_once __DIR__ . "/../includes/csrf.php";

// Verifica se o usuário está logado
if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit();
}

$mensagem_sucesso = "";
$mensagem_erro = "";

// Configurações de paginação
$registros_por_pagina = 20;
$pagina_atual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($pagina_atual - 1) * $registros_por_pagina;

// Filtros
$filtro_usuario = $_GET['usuario'] ?? '';
$filtro_acao = $_GET['acao'] ?? '';
$filtro_data_inicio = $_GET['data_inicio'] ?? '';
$filtro_data_fim = $_GET['data_fim'] ?? '';

// Construir query com filtros
$where_conditions = [];
$params = [];

if (!empty($filtro_usuario)) {
    $where_conditions[] = "u.nome LIKE :usuario";
    $params[':usuario'] = '%' . $filtro_usuario . '%';
}

if (!empty($filtro_acao)) {
    $where_conditions[] = "al.acao LIKE :acao";
    $params[':acao'] = '%' . $filtro_acao . '%';
}

if (!empty($filtro_data_inicio)) {
    $where_conditions[] = "DATE(al.data_hora) >= :data_inicio";
    $params[':data_inicio'] = $filtro_data_inicio;
}

if (!empty($filtro_data_fim)) {
    $where_conditions[] = "DATE(al.data_hora) <= :data_fim";
    $params[':data_fim'] = $filtro_data_fim;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Contar total de registros
try {
    $count_query = "
        SELECT COUNT(*) as total 
        FROM activity_logs al 
        LEFT JOIN usuarios u ON al.usuario_id = u.id 
        {$where_clause}
    ";
    $stmt = $pdo->prepare($count_query);
    $stmt->execute($params);
    $total_registros = $stmt->fetch()['total'];
    $total_paginas = ceil($total_registros / $registros_por_pagina);
} catch (PDOException $e) {
    error_log("Erro ao contar logs: " . $e->getMessage());
    $total_registros = 0;
    $total_paginas = 0;
}

// Buscar logs com paginação
$logs = [];
try {
    $query = "
        SELECT 
            al.id,
            al.usuario_id,
            u.nome as usuario_nome,
            al.acao,
            al.detalhes,
            al.ip_address,
            al.user_agent,
            al.data_hora
        FROM activity_logs al 
        LEFT JOIN usuarios u ON al.usuario_id = u.id 
        {$where_clause}
        ORDER BY al.data_hora DESC 
        LIMIT {$registros_por_pagina} OFFSET {$offset}
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao carregar logs: " . $e->getMessage());
    $mensagem_erro = "Erro ao carregar logs de atividades.";
}

// Buscar usuários para filtro
$usuarios = [];
try {
    $stmt = $pdo->query("SELECT id, nome FROM usuarios ORDER BY nome");
    $usuarios = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao carregar usuários: " . $e->getMessage());
}

// Processar limpeza de logs antigos
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['limpar_logs'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $mensagem_erro = 'Erro de segurança: Token CSRF inválido.';
    } else {
        $dias = (int)($_POST['dias'] ?? 30);
        if ($dias > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM activity_logs WHERE data_hora < DATE_SUB(NOW(), INTERVAL :dias DAY)");
                $stmt->execute([':dias' => $dias]);
                $registros_removidos = $stmt->rowCount();
                $mensagem_sucesso = "Logs antigos removidos: {$registros_removidos} registros.";
            } catch (PDOException $e) {
                error_log("Erro ao limpar logs: " . $e->getMessage());
                $mensagem_erro = "Erro ao limpar logs antigos.";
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
    <title>Logs de Atividades - CMS Interno</title>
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
            display: inline-block;
        }
        .btn-secondary {
            background-color: #6c757d;
        }
        .btn-danger {
            background-color: #dc3545;
        }
        .message-success {
            color: green;
            text-align: center;
            margin-bottom: 15px;
            padding: 10px;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 4px;
        }
        .message-error {
            color: red;
            text-align: center;
            margin-bottom: 15px;
            padding: 10px;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 4px;
        }
        .filters {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .filters h3 {
            margin-top: 0;
            color: #495057;
        }
        .filter-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .log-details {
            max-width: 300px;
            word-wrap: break-word;
            font-size: 0.9em;
        }
        .log-ip {
            font-family: monospace;
            font-size: 0.9em;
            color: #6c757d;
        }
        .log-date {
            font-size: 0.9em;
            color: #495057;
        }
        .pagination {
            text-align: center;
            margin-top: 20px;
        }
        .pagination a {
            display: inline-block;
            padding: 8px 12px;
            margin: 0 4px;
            text-decoration: none;
            border: 1px solid #ddd;
            border-radius: 4px;
            color: #007bff;
        }
        .pagination a.active {
            background-color: #007bff;
            color: white;
        }
        .pagination a:hover {
            background-color: #e9ecef;
        }
        .stats {
            background-color: #e9ecef;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .cleanup-section {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 4px;
            margin-top: 20px;
        }
        .cleanup-section h4 {
            margin-top: 0;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>📋 Logs de Atividades</h2>
        
        <div class="text-center mb-4">
            <a href="dashboard.php" class="btn btn-secondary">← Voltar ao Dashboard</a>
        </div>

        <?php if ($mensagem_sucesso): ?>
            <div class="message-success"><?php echo $mensagem_sucesso; ?></div>
        <?php endif; ?>
        <?php if ($mensagem_erro): ?>
            <div class="message-error"><?php echo $mensagem_erro; ?></div>
        <?php endif; ?>

        <div class="stats">
            <strong>📊 Estatísticas:</strong> 
            Total de registros: <?php echo number_format($total_registros); ?> | 
            Página <?php echo $pagina_atual; ?> de <?php echo $total_paginas; ?>
        </div>

        <!-- Filtros -->
        <div class="filters">
            <h3>🔍 Filtros</h3>
            <form method="GET">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="usuario">Usuário:</label>
                        <input type="text" id="usuario" name="usuario" value="<?php echo htmlspecialchars($filtro_usuario); ?>" placeholder="Nome do usuário">
                    </div>
                    <div class="filter-group">
                        <label for="acao">Ação:</label>
                        <input type="text" id="acao" name="acao" value="<?php echo htmlspecialchars($filtro_acao); ?>" placeholder="Tipo de ação">
                    </div>
                    <div class="filter-group">
                        <label for="data_inicio">Data Início:</label>
                        <input type="date" id="data_inicio" name="data_inicio" value="<?php echo htmlspecialchars($filtro_data_inicio); ?>">
                    </div>
                    <div class="filter-group">
                        <label for="data_fim">Data Fim:</label>
                        <input type="date" id="data_fim" name="data_fim" value="<?php echo htmlspecialchars($filtro_data_fim); ?>">
                    </div>
                </div>
                <div style="text-align: center;">
                    <button type="submit" class="btn">🔍 Filtrar</button>
                    <a href="activity_logger.php" class="btn btn-secondary">🔄 Limpar Filtros</a>
                </div>
            </form>
        </div>

        <!-- Tabela de Logs -->
        <?php if (empty($logs)): ?>
            <div style="text-align: center; color: #6c757d; font-style: italic; padding: 20px;">
                Nenhum log encontrado com os filtros aplicados.
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Data/Hora</th>
                        <th>Usuário</th>
                        <th>Ação</th>
                        <th>Detalhes</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="log-date">
                                <?php echo date('d/m/Y H:i:s', strtotime($log['data_hora'])); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($log['usuario_nome'] ?? 'Sistema'); ?>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($log['acao']); ?></strong>
                            </td>
                            <td class="log-details">
                                <?php echo htmlspecialchars($log['detalhes'] ?? '-'); ?>
                            </td>
                            <td class="log-ip">
                                <?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <!-- Paginação -->
        <?php if ($total_paginas > 1): ?>
            <div class="pagination">
                <?php
                $query_params = $_GET;
                unset($query_params['pagina']);
                $base_url = 'activity_logger.php?' . http_build_query($query_params);
                $base_url .= empty($query_params) ? '?' : '&';
                
                if ($pagina_atual > 1): ?>
                    <a href="<?php echo $base_url; ?>pagina=<?php echo $pagina_atual - 1; ?>">« Anterior</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $pagina_atual - 2); $i <= min($total_paginas, $pagina_atual + 2); $i++): ?>
                    <a href="<?php echo $base_url; ?>pagina=<?php echo $i; ?>" <?php echo $i == $pagina_atual ? 'class="active"' : ''; ?>>
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($pagina_atual < $total_paginas): ?>
                    <a href="<?php echo $base_url; ?>pagina=<?php echo $pagina_atual + 1; ?>">Próxima »</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Seção de Limpeza -->
        <?php if ($_SESSION["nivel_acesso"] == 1): ?>
            <div class="cleanup-section">
                <h4>🧹 Limpeza de Logs</h4>
                <p>Remover logs mais antigos que um determinado número de dias:</p>
                <form method="POST" onsubmit="return confirm('Tem certeza que deseja remover os logs antigos? Esta ação não pode ser desfeita.');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="limpar_logs" value="1">
                    <label for="dias">Remover logs com mais de:</label>
                    <select name="dias" id="dias">
                        <option value="30">30 dias</option>
                        <option value="60">60 dias</option>
                        <option value="90">90 dias</option>
                        <option value="180">180 dias</option>
                        <option value="365">1 ano</option>
                    </select>
                    <button type="submit" class="btn btn-danger">🗑️ Limpar Logs</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

