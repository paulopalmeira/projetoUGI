<?php
require_once __DIR__ . "/includes/conexao.php";

$post_id = $_GET['id'] ?? null;

if (!$post_id || !is_numeric($post_id)) {
    header("Location: index.php");
    exit();
}

// Carregar dados da postagem
$post = null;
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.nome as categoria_nome, c.id as categoria_id
        FROM posts p 
        JOIN categorias c ON p.categoria_id = c.id 
        WHERE p.id = :id AND p.status = 1
    ");
    $stmt->execute([':id' => $post_id]);
    $post = $stmt->fetch();
    
    if (!$post) {
        header("Location: index.php");
        exit();
    }
} catch (PDOException $e) {
    error_log("Erro ao carregar postagem: " . $e->getMessage());
    header("Location: index.php");
    exit();
}

// Carregar tags da postagem
$tags = [];
try {
    $stmt = $pdo->prepare("
        SELECT t.id, t.nome 
        FROM tags t 
        JOIN posts_tags pt ON t.id = pt.tag_id 
        WHERE pt.post_id = :post_id 
        ORDER BY t.nome
    ");
    $stmt->execute([':post_id' => $post_id]);
    $tags = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao carregar tags: " . $e->getMessage());
}

// Carregar mídias da postagem
$midias = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM midias WHERE post_id = :post_id ORDER BY tipo, id");
    $stmt->execute([':post_id' => $post_id]);
    $midias = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao carregar mídias: " . $e->getMessage());
}

// Carregar posts relacionados (mesma categoria, excluindo o atual)
$posts_relacionados = [];
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.nome as categoria_nome 
        FROM posts p 
        JOIN categorias c ON p.categoria_id = c.id 
        WHERE p.categoria_id = :categoria_id AND p.id != :post_id AND p.status = 1 
        ORDER BY p.data_criacao DESC 
        LIMIT 3
    ");
    $stmt->execute([':categoria_id' => $post['categoria_id'], ':post_id' => $post_id]);
    $posts_relacionados = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao carregar posts relacionados: " . $e->getMessage());
}

$page_title = htmlspecialchars($post['titulo']);
$page_description = htmlspecialchars(substr(strip_tags($post['conteudo']), 0, 160));
$page_image = $post['imagem'] ? 'http://' . $_SERVER['HTTP_HOST'] . 'uploads/imagens/' . $post['imagem'] : null;

include __DIR__ . "/public/header.php";
?>

<div class="container my-5">
    <div class="row">
        <div class="col-lg-8">
            <!-- Post Header -->
            <article class="mb-5">
                <div class="mb-3">
                    <a href="category.php?id=<?php echo $post['categoria_id']; ?>" 
                       class="category-badge"><?php echo htmlspecialchars($post['categoria_nome']); ?></a>
                </div>
                
                <h1 class="mb-3"><?php echo htmlspecialchars($post['titulo']); ?></h1>
                
                <div class="post-meta mb-4">
                    <small class="text-muted">
                        <i class="fas fa-calendar me-1"></i>
                        Publicado em <?php echo date('d/m/Y \à\s H:i', strtotime($post['data_criacao'])); ?>
                        
                        <?php if ($post['data_edicao'] != $post['data_criacao']): ?>
                            <span class="ms-3">
                                <i class="fas fa-edit me-1"></i>
                                Atualizado em <?php echo date('d/m/Y \à\s H:i', strtotime($post['data_edicao'])); ?>
                            </span>
                        <?php endif; ?>
                    </small>
                </div>

                <!-- Featured Image -->
                <?php if ($post['imagem']): ?>
                    <div class="mb-4">
                        <img src="uploads/imagens/<?php echo htmlspecialchars($post['imagem']); ?>" 
                             class="img-fluid rounded" alt="<?php echo htmlspecialchars($post['titulo']); ?>">
                    </div>
                <?php endif; ?>

                <!-- Post Content -->
                <div class="post-content">
                    <?php echo $post['conteudo']; ?>
                </div>

                <!-- Tags -->
                <?php if (!empty($tags)): ?>
                    <div class="mt-4">
                        <h6><i class="fas fa-tags me-2"></i>Tags:</h6>
                        <div>
                            <?php foreach ($tags as $tag): ?>
                                <a href="tag.php?id=<?php echo $tag['id']; ?>" 
                                   class="tag"><?php echo htmlspecialchars($tag['nome']); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Additional Media -->
                <?php if (!empty($midias)): ?>
                    <div class="mt-5">
                        <h5><i class="fas fa-paperclip me-2"></i>Arquivos Anexos</h5>
                        
                        <?php
                        $imagens_extras = array_filter($midias, function($m) { return $m['tipo'] == 'imagem_extra'; });
                        $pdfs = array_filter($midias, function($m) { return $m['tipo'] == 'pdf'; });
                        $videos = array_filter($midias, function($m) { return $m['tipo'] == 'video'; });
                        ?>
                        
                        <!-- Extra Images -->
                        <?php if (!empty($imagens_extras)): ?>
                            <div class="mb-4">
                                <h6>Imagens:</h6>
                                <div class="row">
                                    <?php foreach ($imagens_extras as $imagem): ?>
                                        <div class="col-md-4 mb-3">
                                            <img src="uploads/imagens/<?php echo htmlspecialchars($imagem['arquivo']); ?>" 
                                                 class="img-fluid rounded" alt="Imagem anexa"
                                                 data-bs-toggle="modal" data-bs-target="#imageModal<?php echo $imagem['id']; ?>"
                                                 style="cursor: pointer;">
                                            
                                            <!-- Modal for image -->
                                            <div class="modal fade" id="imageModal<?php echo $imagem['id']; ?>" tabindex="-1">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-body p-0">
                                                            <img src="uploads/imagens/<?php echo htmlspecialchars($imagem['arquivo']); ?>" 
                                                                 class="img-fluid w-100" alt="Imagem anexa">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- PDFs -->
                        <?php if (!empty($pdfs)): ?>
                            <div class="mb-4">
                                <h6>Documentos PDF:</h6>
                                <div class="list-group">
                                    <?php foreach ($pdfs as $pdf): ?>
                                                     <a href="uploads/pdfs/<?php echo htmlspecialchars($pdf['arquivo']); ?>" 
                                                         target="_blank" class="list-group-item list-group-item-action">
                                                          <img src="public/assets/icone_pdf.png" alt="PDF" style="height:64px;vertical-align:middle;margin-right:18px;">
                                                          <?php echo htmlspecialchars($pdf['titulo']); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Videos -->
                        <?php if (!empty($videos)): ?>
                            <div class="mb-4">
                                <h6>Vídeos:</h6>
                                <div class="row">
                                    <?php foreach ($videos as $video): ?>
                                        <div class="col-md-6 mb-3">
                                            <div style="margin-bottom:6px;font-weight:500;color:#be185d;">
                                                <?php echo htmlspecialchars($video['titulo']); ?>
                                            </div>
                                            <video controls class="w-100 rounded">
                                                <source src="uploads/videos/<?php echo htmlspecialchars($video['arquivo']); ?>" type="video/mp4">
                                                Seu navegador não suporta o elemento de vídeo.
                                            </video>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                
            </article>
        </div>
        
        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Related Posts -->
            <?php if (!empty($posts_relacionados)): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-newspaper me-2"></i>Posts Relacionados</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($posts_relacionados as $relacionado): ?>
                            <div class="mb-3 <?php echo $relacionado !== end($posts_relacionados) ? 'border-bottom pb-3' : ''; ?>">
                                <h6>
                                    <a href="post.php?id=<?php echo $relacionado['id']; ?>" 
                                       class="text-decoration-none">
                                        <?php echo htmlspecialchars($relacionado['titulo']); ?>
                                    </a>
                                </h6>
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo date('d/m/Y', strtotime($relacionado['data_criacao'])); ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Back to Category -->
            <div class="card">
                <div class="card-body text-center">
                    <a href="category.php?id=<?php echo $post['categoria_id']; ?>" 
                       class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Voltar para <?php echo htmlspecialchars($post['categoria_nome']); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . "/public/footer.php"; ?>

