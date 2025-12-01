<?php
// Página de visualização detalhada da legislação
session_start();

function loadJSON($file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        return json_decode($content, true) ?: [];
    }
    return [];
}

$id = $_GET['id'] ?? '';
$legislacao = null;

if ($id) {
    $file = 'data/legislacoes/' . $id . '.json';
    $legislacao = loadJSON($file);
}

if (!$legislacao) {
    header('HTTP/1.0 404 Not Found');
    echo '<h1>Legislação não encontrada</h1>';
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($legislacao['tipo'] . ' ' . $legislacao['numero'] . '/' . $legislacao['ano']) ?> - Sistema de Legislação</title>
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
            <?php 
                $ret = $_GET['return'] ?? '';
                $returnUrl = 'index.php';
                if (!empty($ret)) {
                    // Segurança básica: permitir apenas retorno interno para index com query
                    if (strpos($ret, 'index.php') === 0 || strpos($ret, '?') === 0) {
                        $returnUrl = $ret;
                    }
                }
            ?>
            <div style="margin: 1rem 0;">
                <a href="<?= htmlspecialchars($returnUrl) ?>" class="back-link">← Voltar</a>
            </div>

            <article class="legislacao-detail">
                <header class="legislacao-header">
                    <h1><?= htmlspecialchars($legislacao['tipo']) ?> nº <?= htmlspecialchars($legislacao['numero']) ?>/<?= htmlspecialchars($legislacao['ano']) ?></h1>
                </header>

                <section class="ementa-section">
                    <h2>Ementa</h2>
                    <p><?= htmlspecialchars($legislacao['ementa']) ?></p>
                </section>

                                <section class="conteudo-section">
                    <h2>Texto Integral</h2>
                    <div class="conteudo">
                        <?= nl2br(htmlspecialchars($legislacao['conteudo'])) ?>
                    </div>
                </section>

                <section class="assuntos-section">
                    <h2>Assuntos</h2>
                    <div class="assuntos">
                        <?php foreach ($legislacao['assuntos'] as $assunto): ?>
                            <span class="assunto-tag"><?= htmlspecialchars($assunto) ?></span>
                        <?php endforeach; ?>
                    </div>
                </section>

                <?php if (!empty($legislacao['anexo'])): ?>
                <section class="anexo-section">
                    <h2>Anexo</h2>
                    <a href="uploads/<?= urlencode($legislacao['anexo']) ?>" 
                       class="btn btn-primary" target="_blank">
                        Visualizar Anexo (PDF)
                    </a>
                </section>
                <?php endif; ?>

                <div class="actions">
                    <a href="index.php" class="btn btn-secondary">Voltar à Busca</a>
                    
                </div>
            </article>
        </div>
    </main>

    <div style="width:100%;text-align:center;margin-top:32px;">
    <a href="index.php" target="_blank" rel="noopener">
            <img src="rodape.png" alt="Rodapé" style="max-width:100%;height:auto;cursor:pointer;">
        </a>
    </div>
</body>
</html>
