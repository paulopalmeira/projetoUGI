<?php
require_once __DIR__ . "/includes/conexao.php";

$page = max(1, intval($_GET['page'] ?? 1));
$categoria_filter = $_GET['categoria'] ?? null;
$posts_per_page = 12;
$offset = ($page - 1) * $posts_per_page;

// Construir query base
$where_clause = "WHERE p.status = 1";
$params = [];

if ($categoria_filter && is_numeric($categoria_filter)) {
    $where_clause .= " AND p.categoria_id = :categoria_id";
    $params[':categoria_id'] = $categoria_filter;
}

// Contar total de posts
$total_posts = 0;
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM posts p 
        JOIN categorias c ON p.categoria_id = c.id 
        $where_clause
    ");
    $stmt->execute($params);
    $result = $stmt->fetch();
    $total_posts = $result['total'];
} catch (PDOException $e) {
    error_log("Erro ao contar posts: " . $e->getMessage());
}

// Carregar posts com paginação
$posts = [];
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.nome as categoria_nome, c.id as categoria_id
        FROM posts p 
        JOIN categorias c ON p.categoria_id = c.id 
        $where_clause
        ORDER BY p.data_criacao DESC 
        LIMIT :limit OFFSET :offset
    ");
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    }
    $stmt->bindValue(':limit', $posts_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $posts = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao carregar posts: " . $e->getMessage());
}

// Carregar categorias para filtro
$categorias = [];
try {
    $stmt = $pdo->query("SELECT id, nome FROM categorias ORDER BY nome");
    $categorias = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao carregar categorias: " . $e->getMessage());
}

$total_pages = ceil($total_posts / $posts_per_page);

$page_title = "Todas as Publicações";
$page_description = "Todas as publicações do Portal da Integridade";

include __DIR__ . "/public/header.php";
?>

<div class="container my-5">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Início</a></li>
                    <li class="breadcrumb-item active">Todas as Publicações</li>
                </ol>
            </nav>
            
            <div class="d-flex align-items-center justify-content-between flex-wrap">
                <div>
                    <h1 class="mb-2">
                        <i class="fas fa-newspaper me-2 text-primary"></i>
                        Todas as Publicações
                    </h1>
                    <p class="text-muted mb-0">
                        <?php echo $total_posts; ?> publicaç<?php echo $total_posts == 1 ? 'ão' : 'ões'; ?> encontrada<?php echo $total_posts == 1 ? '' : 's'; ?>
                    </p>
                </div>
                
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Voltar ao Início
                </a>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="categoria" class="form-label">Filtrar por Categoria:</label>
                            <select name="categoria" id="categoria" class="form-select">
                                <option value="">Todas as categorias</option>
                                <?php foreach ($categorias as $categoria): ?>
                                    <option value="<?php echo $categoria['id']; ?>" 
                                            <?php echo $categoria_filter == $categoria['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($categoria['nome']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter me-1"></i>Filtrar
                            </button>
                        </div>
                        <?php if ($categoria_filter): ?>
                            <div class="col-md-2">
                                <a href="posts.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-times me-1"></i>Limpar
                                </a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Posts Grid -->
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
                                    <?php echo htmlspecialchars($post['titulo']); ?>
                                </a>
                            </h5>
                            
                            <p class="card-text post-excerpt flex-grow-1">
                                <?php echo htmlspecialchars(substr(strip_tags($post['conteudo']), 0, 120)) . '...'; ?>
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
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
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
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])); ?>">1</a>
                        </li>
                        <?php if ($start_page > 2): ?>
                            <li class="page-item disabled">
                                <span class="page-link">...</span>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>
                    
                    <?php if ($end_page < $total_pages): ?>
                        <?php if ($end_page < $total_pages - 1): ?>
                            <li class="page-item disabled">
                                <span class="page-link">...</span>
                            </li>
                        <?php endif; ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $total_pages])); ?>"><?php echo $total_pages; ?></a>
                        </li>
                    <?php endif; ?>
                    
                    <!-- Next Page -->
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                Próxima <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-newspaper text-muted" style="font-size: 4rem;"></i>
            <h3 class="mt-3 text-muted">Nenhuma publicação encontrada</h3>
            <p class="text-muted">
                <?php if ($categoria_filter): ?>
                    Não há publicações nesta categoria.
                <?php else: ?>
                    Ainda não há publicações disponíveis.
                <?php endif; ?>
            </p>
            <a href="index.php" class="btn btn-primary">Voltar ao Início</a>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . "/public/footer.php"; ?>

