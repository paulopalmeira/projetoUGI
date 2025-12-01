<?php
require_once __DIR__ . "/includes/conexao.php";

$query = trim($_GET['q'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$posts_per_page = 9;
$offset = ($page - 1) * $posts_per_page;

$posts = [];
$total_posts = 0;
$total_pages = 0;

if (!empty($query)) {
    // Contar total de resultados
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT p.id) as total 
            FROM posts p 
            JOIN categorias c ON p.categoria_id = c.id 
            LEFT JOIN posts_tags pt ON p.id = pt.post_id 
            LEFT JOIN tags t ON pt.tag_id = t.id 
            WHERE p.status = 1 AND (
                p.titulo LIKE :query OR 
                p.conteudo LIKE :query OR 
                c.nome LIKE :query OR 
                t.nome LIKE :query
            )
        ");
        $search_term = '%' . $query . '%';
        $stmt->execute([':query' => $search_term]);
        $result = $stmt->fetch();
        $total_posts = $result['total'];
        $total_pages = ceil($total_posts / $posts_per_page);
    } catch (PDOException $e) {
        error_log("Erro ao contar resultados da busca: " . $e->getMessage());
    }

    // Buscar posts
    if ($total_posts > 0) {
        try {
            $stmt = $pdo->prepare("
                SELECT DISTINCT p.*, c.nome as categoria_nome, c.id as categoria_id
                FROM posts p 
                JOIN categorias c ON p.categoria_id = c.id 
                LEFT JOIN posts_tags pt ON p.id = pt.post_id 
                LEFT JOIN tags t ON pt.tag_id = t.id 
                WHERE p.status = 1 AND (
                    p.titulo LIKE :query OR 
                    p.conteudo LIKE :query OR 
                    c.nome LIKE :query OR 
                    t.nome LIKE :query
                )
                ORDER BY p.data_criacao DESC 
                LIMIT :limit OFFSET :offset
            ");
            $stmt->bindValue(':query', $search_term, PDO::PARAM_STR);
            $stmt->bindValue(':limit', $posts_per_page, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $posts = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erro ao buscar posts: " . $e->getMessage());
        }
    }
}

$page_title = !empty($query) ? "Busca: " . htmlspecialchars($query) : "Busca";
$page_description = "Resultados da busca por '" . htmlspecialchars($query) . "' no Portal da Integridade";

include __DIR__ . "/public/header.php";
?>

<div class="container my-5">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Início</a></li>
                    <li class="breadcrumb-item active">Busca</li>
                </ol>
            </nav>
            
            <h1 class="mb-3">
                <i class="fas fa-search me-2 text-primary"></i>
                Resultados da Busca
            </h1>
        </div>
    </div>

    <!-- Search Form -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form action="search.php" method="GET" class="row g-3">
                        <div class="col-md-10">
                            <input type="text" class="form-control form-control-lg" name="q" 
                                   placeholder="Digite sua busca..." value="<?php echo htmlspecialchars($query); ?>" required>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-search me-1"></i>Buscar
                            </button>
                        </div>
                    </form>
                    
                    <?php if (!empty($query)): ?>
                        <div class="mt-3">
                            <small class="text-muted">
                                Buscando por: <strong>"<?php echo htmlspecialchars($query); ?>"</strong>
                                <?php if ($total_posts > 0): ?>
                                    - <?php echo $total_posts; ?> resultado<?php echo $total_posts == 1 ? '' : 's'; ?> encontrado<?php echo $total_posts == 1 ? '' : 's'; ?>
                                <?php endif; ?>
                            </small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Search Results -->
    <?php if (!empty($query)): ?>
        <?php if (!empty($posts)): ?>
            <div class="row">
                <?php foreach ($posts as $post): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100">
                            <?php if ($post['imagem']): ?>
                                <img src="uploads/imagens/<?php echo htmlspecialchars($post['imagem']); ?>" 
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
                                        <?php 
                                        // Destacar termo de busca no título
                                        $titulo = htmlspecialchars($post['titulo']);
                                        $titulo_destacado = str_ireplace($query, '<mark>' . htmlspecialchars($query) . '</mark>', $titulo);
                                        echo $titulo_destacado;
                                        ?>
                                    </a>
                                </h5>
                                
                                <p class="card-text post-excerpt flex-grow-1">
                                    <?php 
                                    // Destacar termo de busca no conteúdo
                                    $conteudo = htmlspecialchars(substr(strip_tags($post['conteudo']), 0, 120)) . '...';
                                    $conteudo_destacado = str_ireplace($query, '<mark>' . htmlspecialchars($query) . '</mark>', $conteudo);
                                    echo $conteudo_destacado;
                                    ?>
                                </p>
                                
                                <div class="post-meta">
                                    <small class="text-muted">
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

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Navegação de páginas" class="mt-5">
                    <ul class="pagination justify-content-center">
                        <!-- Previous Page -->
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?q=<?php echo urlencode($query); ?>&page=<?php echo $page - 1; ?>">
                                    <i class="fas fa-chevron-left"></i> Anterior
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <!-- Page Numbers -->
                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        if ($start_page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?q=<?php echo urlencode($query); ?>&page=1">1</a>
                            </li>
                            <?php if ($start_page > 2): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?q=<?php echo urlencode($query); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($end_page < $total_pages): ?>
                            <?php if ($end_page < $total_pages - 1): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                            <?php endif; ?>
                            <li class="page-item">
                                <a class="page-link" href="?q=<?php echo urlencode($query); ?>&page=<?php echo $total_pages; ?>"><?php echo $total_pages; ?></a>
                            </li>
                        <?php endif; ?>
                        
                        <!-- Next Page -->
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?q=<?php echo urlencode($query); ?>&page=<?php echo $page + 1; ?>">
                                    Próxima <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-search text-muted" style="font-size: 4rem;"></i>
                <h3 class="mt-3 text-muted">Nenhum resultado encontrado</h3>
                <p class="text-muted">Tente usar palavras-chave diferentes ou mais gerais.</p>
                
                <div class="mt-4">
                    <h5>Dicas para uma busca melhor:</h5>
                    <ul class="list-unstyled text-muted">
                        <li><i class="fas fa-lightbulb me-2"></i>Use palavras-chave mais gerais</li>
                        <li><i class="fas fa-lightbulb me-2"></i>Verifique a ortografia</li>
                        <li><i class="fas fa-lightbulb me-2"></i>Tente sinônimos</li>
                        <li><i class="fas fa-lightbulb me-2"></i>Use menos palavras</li>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-search text-muted" style="font-size: 4rem;"></i>
            <h3 class="mt-3 text-muted">Digite algo para buscar</h3>
            <p class="text-muted">Use o campo acima para encontrar publicações, categorias ou tags.</p>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . "/public/footer.php"; ?>

<style>
mark {
    background-color: #fff3cd;
    padding: 1px 2px;
    border-radius: 2px;
}
</style>

