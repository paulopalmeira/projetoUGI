<?php 
require_once __DIR__ . "/includes/conexao.php";

// LÓGICA PARA CONTABILIZAR ACESSOS
$arquivo_acessos = __DIR__ . '/acessos.json';
$hoje = date('Y-m-d');
$mes_atual = date('Y-m');
$ano_atual = date('Y');

$dados_acessos = [];

if (file_exists($arquivo_acessos)) {
    $conteudo = file_get_contents($arquivo_acessos);
    if ($conteudo) {
        $dados_acessos = json_decode($conteudo, true) ?: [];
    }
}

if (!isset($dados_acessos['diario'])) $dados_acessos['diario'] = [];
if (!isset($dados_acessos['mensal'])) $dados_acessos['mensal'] = [];
if (!isset($dados_acessos['anual'])) $dados_acessos['anual'] = [];

$dados_acessos['diario'][$hoje] = ($dados_acessos['diario'][$hoje] ?? 0) + 1;
$dados_acessos['mensal'][$mes_atual] = ($dados_acessos['mensal'][$mes_atual] ?? 0) + 1;
$dados_acessos['anual'][$ano_atual] = ($dados_acessos['anual'][$ano_atual] ?? 0) + 1;

file_put_contents($arquivo_acessos, json_encode($dados_acessos, JSON_PRETTY_PRINT));

$contabilizador_hoje = $dados_acessos['diario'][$hoje];
$contabilizador_mes = $dados_acessos['mensal'][$mes_atual];
$contabilizador_ano = $dados_acessos['anual'][$ano_atual];
$total_geral = array_sum($dados_acessos['diario']);

// Carregar postagens recentes (últimas 6)
$posts_recentes = [];
try {
    $stmt = $pdo->query("
        SELECT p.*, c.nome as categoria_nome 
        FROM posts p 
        JOIN categorias c ON p.categoria_id = c.id 
        WHERE p.status = 1 
        ORDER BY p.data_criacao DESC 
        LIMIT 9
    ");
    $posts_recentes = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao carregar posts recentes: " . $e->getMessage());
}

// Carregar estatísticas
$total_posts = 0;
$total_categorias = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM posts WHERE status = 1");
    $result = $stmt->fetch();
    $total_posts = $result['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM categorias");
    $result = $stmt->fetch();
    $total_categorias = $result['total'];
} catch (PDOException $e) {
    error_log("Erro ao carregar estatísticas: " . $e->getMessage());
}

$page_title = "Início";
$page_description = "Portal de Integridade da XYZ";

include __DIR__ . "/public/header.php";
?>

<style>
.publicacoes-recentes-titulo {
    font-size: 1.5rem;
    font-weight: bold;
}
</style>

<div class="container">
    <!-- Espaçamento entre header e carousel -->
    <div style="margin-top: 32px;"></div>
    <div class="carousel-container">
    <!-- Carousel alinhado -->
    <?php include __DIR__ . "/public/carousel.php"; ?>

    <!-- Publicações Recentes -->
    <div class="row mt-4">
        <div class="col-12">
            <h2 class="mb-4 publicacoes-recentes-titulo">
                <i class="fas fa-newspaper me-3 text-primary"></i>Publicações Recentes
            </h2>
        </div>
    </div>
</div>
    <?php if (!empty($posts_recentes)): ?>
        <div class="row">
            <?php foreach ($posts_recentes as $post): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <?php if ($post['imagem']): ?>
                            <img src="/uploads/imagens/<?php echo htmlspecialchars($post['imagem']); ?>" 
                                 class="card-img-top" alt="<?php echo htmlspecialchars($post['titulo']); ?>" 
                                 style="height: 200px; object-fit: cover;">
                        <?php endif; ?>
                        
                        <div class="card-body d-flex flex-column">
                            <div class="mb-2">
                                <a href="category.php?id=<?php echo $post['categoria_id']; ?>" 
                                   class="category-badge"><?php echo htmlspecialchars($post['categoria_nome']); ?></a>
                            </div>
                            
                            <h5 class="card-title">
                                <a href="post.php?id=<?php echo $post['id']; ?>" 
                                   class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars($post['titulo']); ?>
                                </a>
                            </h5>
                            
                            <p class="card-text post-excerpt flex-grow-1">
                                <?php echo htmlspecialchars(substr(strip_tags($post['conteudo']), 0, 120)) . '...'; ?>
                            </p>
                            
                            <div class="post-meta">
                                <small>
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo date('d/m/Y', strtotime($post['data_criacao'])); ?>
                                </small>
                            </div>
                            
                            <div class="mt-3">
                                <a href="post.php?id=<?php echo $post['id']; ?>" 
                                   class="btn btn-primary btn-sm">Leia Mais</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="posts.php" class="btn btn-outline-primary">
                Ver Todas as Publicações <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-newspaper text-muted" style="font-size: 4rem;"></i>
            <h3 class="mt-3 text-muted">Nenhuma publicação encontrada</h3>
            <p class="text-muted">Em breve teremos conteúdo disponível.</p>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . "/public/footer.php"; ?>
