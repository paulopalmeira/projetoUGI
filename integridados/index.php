<?php
// Página principal - Busca Pública de Legislação
session_start();

// Função para carregar dados JSON
function loadJSON($file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        return json_decode($content, true) ?: [];
    }
    return [];
}

// Função para buscar legislações
function searchLegislacao($keyword = '', $tipo = '', $assunto = '') {
    $legislacoes = [];
    $dir = 'data/legislacoes/';
    
    if (is_dir($dir)) {
        $files = glob($dir . '*.json');
        foreach ($files as $file) {
            $data = loadJSON($file);
            if ($data) {
                // Aplicar filtros
                $match = true;
                
                if ($keyword && !empty(trim($keyword))) {
                    $searchText = strtolower(
                        ($data['ementa'] ?? '') . ' ' .
                        ($data['conteudo'] ?? '') . ' ' .
                        ($data['numero'] ?? '') . ' ' .
                        ($data['ano'] ?? '') . ' ' .
                        ($data['tipo'] ?? '') . ' ' .
                        (($data['tipo'] ?? '') . ' ' . ($data['numero'] ?? '')) . ' ' .
                        (($data['tipo'] ?? '') . ' ' . ($data['numero'] ?? '') . '/' . ($data['ano'] ?? ''))
                    );

                    $kwRaw = strtolower(trim($keyword));
                    $kwCollapsed = preg_replace('/[^a-z0-9]+/iu', '', $kwRaw);
                    $searchCollapsed = preg_replace('/[^a-z0-9]+/iu', '', $searchText);

                    if (strpos($searchText, $kwRaw) === false && strpos($searchCollapsed, $kwCollapsed) === false) {
                        $match = false;
                    }
                }
                
                if ($tipo && $data['tipo'] !== $tipo) {
                    $match = false;
                }
                
                if ($assunto && !in_array($assunto, $data['assuntos'])) {
                    $match = false;
                }
                
                if ($match) {
                    $legislacoes[] = $data;
                }
            }
        }
    }
    
    // Ordenar resultados: primeiro por ano (mais recente primeiro), depois por número (crescente)
    usort($legislacoes, function($a, $b) {
        if ($a['ano'] == $b['ano']) {
            return intval($a['numero']) - intval($b['numero']); // número crescente
        }
        return intval($b['ano']) - intval($a['ano']); // ano decrescente (mais recente primeiro)
    });
    
    return $legislacoes;
}

// Carregar tipos e assuntos
$tipos = loadJSON('data/tipos.json');
$assuntos = loadJSON('data/assuntos.json');

// Processar busca
$resultados = [];
$keyword = '';
$selectedTipo = '';
$selectedAssunto = '';
$searchMessage = ''; // <-- Variável para mensagens de erro/aviso

if (isset($_GET['submit_search'])) {
    $keyword = $_GET['keyword'] ?? '';
    $selectedTipo = $_GET['tipo'] ?? '';
    $selectedAssunto = $_GET['assunto'] ?? '';
    
    // --- NOVA VALIDAÇÃO ---
    // Verifica se a palavra-chave tem menos de 3 caracteres (ignorando espaços)
    if (strlen(trim($keyword)) > 0 && strlen(trim($keyword)) < 3) {
        $searchMessage = 'Por favor, digite pelo menos 3 caracteres para buscar.';
    } else {
        $resultados = searchLegislacao($keyword, $selectedTipo, $selectedAssunto);

        // Log de buscas para estatísticas
        try {
            $logsDir = __DIR__ . DIRECTORY_SEPARATOR . 'logs';
            if (!is_dir($logsDir)) { @mkdir($logsDir, 0777, true); }
            $logFile = $logsDir . DIRECTORY_SEPARATOR . 'search.log';
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $line = sprintf(
                "%s\t%s\tkw=%s\ttipo=%s\tassunto=%s\tresults=%d\tua=%s",
                date('c'), $ip,
                str_replace(["\r", "\n", "\t"], ' ', (string)$keyword),
                str_replace(["\r", "\n", "\t"], ' ', (string)$selectedTipo),
                str_replace(["\r", "\n", "\t"], ' ', (string)$selectedAssunto),
                is_array($resultados) ? count($resultados) : 0,
                str_replace(["\r", "\n", "\t"], ' ', (string)$ua)
            );
            @file_put_contents($logFile, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
        } catch (Throwable $e) { /* Silencia erros de log */ }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Legislação - Busca Pública</title>
    <link rel="stylesheet" href="assets/css/public.css">
</head>
<body>
    <header class="header">
        <a href="index.php" target="_blank">
            <img src="topo.png" class="logo" alt="Portal de Integridade">
        </a>
    </header>

    <main class="main">
        <div class="container">
            <section class="search-section">
                <h2>Buscar Legislação</h2>
                
                <form method="GET" class="search-form" action="index.php">
                    <div class="form-group">
                        <label for="keyword">Palavra-chave:</label>
                        <input type="text" id="keyword" name="keyword" value="<?= htmlspecialchars($keyword) ?>" 
                               placeholder="Digite uma palavra-chave (mín. 3 caracteres)">
                    </div>
                    
                    <div class="form-group">
                        <label for="tipo">Tipo de Legislação:</label>
                        <select id="tipo" name="tipo">
                            <option value="">Todos os tipos</option>
                            <?php foreach ($tipos as $tipo): ?>
                                <option value="<?= htmlspecialchars($tipo) ?>" <?= $selectedTipo === $tipo ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($tipo) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="assunto">Assunto:</label>
                        <select id="assunto" name="assunto">
                            <option value="">Todos os assuntos</option>
                            <?php foreach ($assuntos as $assunto): ?>
                                <option value="<?= htmlspecialchars($assunto) ?>" <?= $selectedAssunto === $assunto ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($assunto) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" name="submit_search" class="btn btn-primary">Buscar</button>
                </form>
            </section>

            <?php if (isset($_GET['submit_search'])): ?>
            <section class="results-section">
                <?php if (!empty($searchMessage)): ?>
                    <p class="no-results"><?= htmlspecialchars($searchMessage) ?></p>
                <?php else: ?>
                    <h3>Resultados da Busca (<?= count($resultados) ?> encontrado(s))</h3>
                    
                    <?php if (empty($resultados)): ?>
                        <p class="no-results">Nenhuma legislação encontrada com os critérios informados.</p>
                    <?php else: ?>
                        <div class="results-grid">
                            <?php foreach ($resultados as $legislacao): ?>
                                <div class="card">
                                    <div class="card-header">
                                        <h4 class="legislacao-title"><?= htmlspecialchars($legislacao['tipo']) ?> <?= htmlspecialchars($legislacao['numero']) ?>/<?= htmlspecialchars($legislacao['ano']) ?></h4>
                                    </div>
                                    <div class="card-body">
                                        <p class="ementa"><?= htmlspecialchars($legislacao['ementa']) ?></p>
                                        <div class="assuntos">
                                            <?php foreach ($legislacao['assuntos'] as $assunto): ?>
                                                <span class="assunto-tag"><?= htmlspecialchars($assunto) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="card-actions">
                                        <a href="view.php?id=<?= urlencode($legislacao['id']) ?>" class="btn btn-secondary" target="_blank">Ver Legislação Completa</a>
                                        <?php if (!empty($legislacao['anexo'])): ?>
                                            <a href="uploads/<?= urlencode($legislacao['anexo']) ?>" class="btn btn-outline" target="_blank">Ver Anexo (PDF)</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
            <?php endif; ?>
        </div>
    </main>

    <div style="width:100%;text-align:center;margin-top:32px;">
        <a href="index.php" target="_blank" rel="noopener">
            <img src="rodape.png" alt="Rodapé" style="max-width:100%;height:auto;cursor:pointer;">
        </a>
    </div>
</body>
</html>