<?php
session_start();
require_once __DIR__ . "/../includes/conexao.php";
require_once __DIR__ . "/../includes/activity_log.php";

// Verifica se o usuário está logado
if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit();
}

$post = [
    "id" => null,
    "titulo" => "",
    "conteudo" => "",
    "imagem" => "",
    "categoria_id" => "",
    "status" => 0 // Rascunho por padrão
];
$mensagem_sucesso = "";
$mensagem_erro = "";

// Função para sanitizar dados de entrada
function sanitizeInput($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Função para validar CSRF Token
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Gerar CSRF Token se não existir
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Carregar categorias
$categorias = [];
try {
    $stmt = $pdo->query("SELECT id, nome FROM categorias ORDER BY nome");
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erro ao carregar categorias: " . $e->getMessage());
    $mensagem_erro = "Erro ao carregar categorias.";
}

// Carregar tags
$tags = [];
try {
    $stmt = $pdo->query("SELECT id, nome FROM tags ORDER BY nome");
    $tags = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erro ao carregar tags: " . $e->getMessage());
    $mensagem_erro = "Erro ao carregar tags.";
}

// Se um ID de postagem for fornecido, carregar dados para edição
$tags_selecionadas = [];
if (isset($_GET["id"]) && is_numeric($_GET["id"])) {
    $post_id = intval($_GET["id"]);
    try {
        $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = :id");
        $stmt->execute([":id" => $post_id]);
        $post_data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($post_data) {
            $post = $post_data;
            
            // Carregar tags da postagem
            $stmt = $pdo->prepare("SELECT tag_id FROM posts_tags WHERE post_id = :post_id");
            $stmt->execute([":post_id" => $post_id]);
            $tags_selecionadas = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'tag_id');
        } else {
            $mensagem_erro = "Postagem não encontrada.";
        }
    } catch (PDOException $e) {
        error_log("Erro ao carregar postagem para edição: " . $e->getMessage());
        $mensagem_erro = "Erro ao carregar postagem.";
    }
}

// Função para validar tipo de arquivo por conteúdo
function validateFileType($filePath, $allowedTypes) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $filePath);
    finfo_close($finfo);
    
    $allowedMimeTypes = [
        'imagem' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
        'pdf' => ['application/pdf'],
        'video' => ['video/mp4', 'video/x-msvideo', 'video/quicktime', 'video/x-ms-wmv', 'video/x-flv']
    ];
    
    return isset($allowedMimeTypes[$allowedTypes]) && in_array($mimeType, $allowedMimeTypes[$allowedTypes]);
}

// Função para processar upload de arquivos
function processarUpload($arquivo, $tipo) {
    $upload_dir = __DIR__ . "/../uploads/";
    $allowed_extensions = [
        'imagem' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'pdf' => ['pdf'],
        'video' => ['mp4', 'avi', 'mov', 'wmv', 'flv']
    ];
    
    $max_sizes = [
        'imagem' => 5 * 1024 * 1024, // 5MB
        'pdf' => 100 * 1024 * 1024,   // 100MB
        'video' => 100 * 1024 * 1024  // 100MB
    ];
    
    // Verificar se houve erro no upload
    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'Arquivo muito grande (limite do servidor).',
            UPLOAD_ERR_FORM_SIZE => 'Arquivo muito grande (limite do formulário).',
            UPLOAD_ERR_PARTIAL => 'Upload incompleto.',
            UPLOAD_ERR_NO_FILE => 'Nenhum arquivo enviado.',
            UPLOAD_ERR_NO_TMP_DIR => 'Diretório temporário não encontrado.',
            UPLOAD_ERR_CANT_WRITE => 'Erro ao gravar arquivo no disco.',
            UPLOAD_ERR_EXTENSION => 'Upload bloqueado por extensão.'
        ];
        
        $message = $error_messages[$arquivo['error']] ?? 'Erro desconhecido no upload.';
        return ['success' => false, 'message' => $message];
    }
    
    // Validar nome do arquivo
    if (empty($arquivo['name']) || strlen($arquivo['name']) > 255) {
        return ['success' => false, 'message' => 'Nome do arquivo inválido.'];
    }
    
    $file_extension = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
    
    // Verificar extensão
    if (!in_array($file_extension, $allowed_extensions[$tipo])) {
        return ['success' => false, 'message' => "Tipo de arquivo não permitido para $tipo."];
    }
    
    // Verificar tamanho
    if ($arquivo['size'] > $max_sizes[$tipo]) {
        $size_mb = $max_sizes[$tipo] / (1024 * 1024);
        return ['success' => false, 'message' => "Arquivo muito grande. Tamanho máximo: {$size_mb}MB."];
    }
    
    // Verificar tipo MIME
    if (!validateFileType($arquivo['tmp_name'], $tipo)) {
        return ['success' => false, 'message' => 'Tipo de arquivo não corresponde à extensão.'];
    }
    
    // Gerar nome único para o arquivo
    $timestamp = time();
    $random = bin2hex(random_bytes(8));
    $new_filename = $timestamp . '_' . $random . '.' . $file_extension;
    
    // Determinar diretório de destino
    $dest_dir = $upload_dir;
    switch ($tipo) {
        case 'imagem':
            $dest_dir .= 'imagens/';
            break;
        case 'pdf':
            $dest_dir .= 'pdfs/';
            break;
        case 'video':
            $dest_dir .= 'videos/';
            break;
    }
    
    // Criar diretório se não existir
    if (!is_dir($dest_dir)) {
        if (!mkdir($dest_dir, 0755, true)) {
            return ['success' => false, 'message' => 'Erro ao criar diretório de destino.'];
        }
    }
    
    $dest_path = $dest_dir . $new_filename;
    
    // Mover arquivo
    if (move_uploaded_file($arquivo['tmp_name'], $dest_path)) {
        // Definir permissões do arquivo
        chmod($dest_path, 0644);
        return ['success' => true, 'filename' => $new_filename, 'path' => $dest_path];
    } else {
        return ['success' => false, 'message' => 'Erro ao mover arquivo para o destino.'];
    }
}

// Processar envio do formulário
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Verificar CSRF Token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $mensagem_erro = "Token de segurança inválido. Recarregue a página e tente novamente.";
    } else {
        $titulo = sanitizeInput($_POST["titulo"] ?? "");
        $conteudo = $_POST["conteudo"] ?? ""; // Não sanitizar conteúdo HTML do TinyMCE aqui
        $categoria_id = filter_var($_POST["categoria_id"] ?? null, FILTER_VALIDATE_INT);
        $status = isset($_POST["status"]) ? 1 : 0;
        $post_id = filter_var($_POST["post_id"] ?? null, FILTER_VALIDATE_INT);
        $tags_selecionadas_form = array_map('intval', $_POST["tags"] ?? []);
        $carousel_order = isset($_POST["carousel_order"]) ? intval($_POST["carousel_order"]) : null;

        // Validações
        if (empty($titulo) || strlen($titulo) > 255) {
            $mensagem_erro = "Título é obrigatório e deve ter no máximo 255 caracteres.";
        } elseif (empty($conteudo)) {
            $mensagem_erro = "Conteúdo é obrigatório.";
        } elseif (!$categoria_id) {
            $mensagem_erro = "Selecione uma categoria válida.";
        } else {
            try {
                $pdo->beginTransaction();
                
                if ($post_id) {
                    // Verificar se o post existe e pertence ao usuário (se aplicável)
                    $stmt = $pdo->prepare("SELECT id FROM posts WHERE id = :id");
                    $stmt->execute([":id" => $post_id]);
                    if (!$stmt->fetch()) {
                        throw new Exception("Postagem não encontrada.");
                    }
                    // Atualizar postagem existente
                    $stmt = $pdo->prepare("UPDATE posts SET titulo = :titulo, conteudo = :conteudo, categoria_id = :categoria_id, status = :status, carousel_order = :carousel_order, data_edicao = NOW() WHERE id = :id");
                    $stmt->execute([
                        ":titulo" => $titulo,
                        ":conteudo" => $conteudo,
                        ":categoria_id" => $categoria_id,
                        ":status" => $status,
                        ":carousel_order" => $carousel_order,
                        ":id" => $post_id
                    ]);
                    $mensagem_sucesso = "Postagem atualizada com sucesso!";
                        // Registrar log de edição de postagem
                        log_activity($pdo, $_SESSION['usuario_id'], 'Post Editado', "Post '{$titulo}' (ID: {$post_id}) foi editado");
                } else {
                    // Inserir nova postagem
                    $stmt = $pdo->prepare("INSERT INTO posts (titulo, conteudo, categoria_id, status, carousel_order, data_criacao, data_edicao) VALUES (:titulo, :conteudo, :categoria_id, :status, :carousel_order, NOW(), NOW())");
                    $stmt->execute([
                        ":titulo" => $titulo,
                        ":conteudo" => $conteudo,
                        ":categoria_id" => $categoria_id,
                        ":status" => $status,
                        ":carousel_order" => $carousel_order
                    ]);
                    $post_id = $pdo->lastInsertId();
                    $post["id"] = $post_id;
                    $mensagem_sucesso = "Postagem criada com sucesso!";
                        // Registrar log de criação de postagem
                        log_activity($pdo, $_SESSION['usuario_id'], 'Post Criado', "Post '{$titulo}' (ID: {$post_id}) foi criado");
                }
                
                // Gerenciar tags da postagem
                if ($post_id) {
                    // Remover todas as tags existentes da postagem
                    $stmt = $pdo->prepare("DELETE FROM posts_tags WHERE post_id = :post_id");
                    $stmt->execute([":post_id" => $post_id]);
                    
                    // Inserir as novas tags selecionadas
                    if (!empty($tags_selecionadas_form)) {
                        $stmt = $pdo->prepare("INSERT INTO posts_tags (post_id, tag_id) VALUES (:post_id, :tag_id)");
                        foreach ($tags_selecionadas_form as $tag_id) {
                            if (is_numeric($tag_id)) {
                                $stmt->execute([":post_id" => $post_id, ":tag_id" => $tag_id]);
                            }
                        }
                    }
                    
                    // Atualizar tags selecionadas para exibição
                    $tags_selecionadas = $tags_selecionadas_form;
                }
                
                // Processar uploads de arquivos
                $upload_errors = [];
                
                // Upload de imagem destacada
                if (isset($_FILES['imagem_destacada']) && $_FILES['imagem_destacada']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $result = processarUpload($_FILES['imagem_destacada'], 'imagem');
                    if ($result['success']) {
                        // Remover imagem antiga se existir
                        if (!empty($post['imagem'])) {
                            $old_image_path = __DIR__ . "/../uploads/imagens/" . $post['imagem'];
                            if (file_exists($old_image_path)) {
                                unlink($old_image_path);
                            }
                        }
                        
                        // Atualizar campo imagem na tabela posts
                        $stmt = $pdo->prepare("UPDATE posts SET imagem = :imagem WHERE id = :id");
                        $stmt->execute([':imagem' => $result['filename'], ':id' => $post_id]);
                        $post['imagem'] = $result['filename'];
                           // Registrar log de upload de imagem destacada
                           log_activity($pdo, $_SESSION['usuario_id'], 'Mídia Enviada', "Imagem destacada '{$result['filename']}' enviada para o post ID {$post_id}");
                    } else {
                        $upload_errors[] = "Imagem destacada: " . $result['message'];
                    }
                }
                
                // Função auxiliar para processar múltiplos arquivos
                $processMultipleFiles = function($files_array, $tipo, $db_tipo) use ($pdo, $post_id, &$upload_errors) {
                    if (isset($files_array) && is_array($files_array['tmp_name'])) {
                        foreach ($files_array['tmp_name'] as $key => $tmp_name) {
                            if ($files_array['error'][$key] === UPLOAD_ERR_OK) {
                                $arquivo = [
                                    'name' => $files_array['name'][$key],
                                    'tmp_name' => $tmp_name,
                                    'size' => $files_array['size'][$key],
                                    'error' => $files_array['error'][$key]
                                ];
                                
                                $result = processarUpload($arquivo, $tipo);
                                if ($result['success']) {
                                    $stmt = $pdo->prepare("INSERT INTO midias (post_id, tipo, arquivo, data_upload) VALUES (:post_id, :tipo, :arquivo, NOW())");
                                    $stmt->execute([
                                        ':post_id' => $post_id, 
                                        ':tipo' => $db_tipo, 
                                        ':arquivo' => $result['filename']
                                    ]);
                                } else {
                                    $upload_errors[] = ucfirst($tipo) . ": " . $result['message'];
                                }
                                    // Registrar log de upload de mídia
                                    log_activity($pdo, $_SESSION['usuario_id'], 'Mídia Enviada', "Arquivo '{$result['filename']}' do tipo '{$db_tipo}' enviado para o post ID {$post_id}");
                            }
                        }
                    }
                };
                
                // Upload de imagens extras
                $processMultipleFiles($_FILES['imagens_extras'] ?? null, 'imagem', 'imagem_extra');
                
                // Upload de PDFs com nome amigável
                if (isset($_FILES['pdfs']) && isset($_POST['pdf_titles'])) {
                    $pdf_titles = $_POST['pdf_titles'];
                    foreach ($_FILES['pdfs']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['pdfs']['error'][$key] === UPLOAD_ERR_OK) {
                            $arquivo = [
                                'name' => $_FILES['pdfs']['name'][$key],
                                'tmp_name' => $tmp_name,
                                'size' => $_FILES['pdfs']['size'][$key],
                                'error' => $_FILES['pdfs']['error'][$key]
                            ];
                            $titulo_pdf = sanitizeInput($pdf_titles[$key] ?? '');
                            if ($titulo_pdf === '') {
                                $upload_errors[] = 'PDF: Nome obrigatório não informado.';
                                continue;
                            }
                            $result = processarUpload($arquivo, 'pdf');
                            if ($result['success']) {
                                $stmt = $pdo->prepare("INSERT INTO midias (post_id, tipo, arquivo, titulo, data_upload) VALUES (:post_id, 'pdf', :arquivo, :titulo, NOW())");
                                $stmt->execute([':post_id' => $post_id, ':arquivo' => $result['filename'], ':titulo' => $titulo_pdf]);
                            } else {
                                $upload_errors[] = "PDF: " . $result['message'];
                            }
                                // Registrar log de upload de PDF
                                log_activity($pdo, $_SESSION['usuario_id'], 'Mídia Enviada', "PDF '{$result['filename']}' enviado para o post ID {$post_id}");
                        }
                    }
                }
                
                // Upload de vídeos com nome amigável
                if (isset($_FILES['videos']) && isset($_POST['video_titles'])) {
                    $video_titles = $_POST['video_titles'];
                    foreach ($_FILES['videos']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['videos']['error'][$key] === UPLOAD_ERR_OK) {
                            $arquivo = [
                                'name' => $_FILES['videos']['name'][$key],
                                'tmp_name' => $tmp_name,
                                'size' => $_FILES['videos']['size'][$key],
                                'error' => $_FILES['videos']['error'][$key]
                            ];
                            $titulo_video = sanitizeInput($video_titles[$key] ?? '');
                            if ($titulo_video === '') {
                                $upload_errors[] = 'Vídeo: Nome obrigatório não informado.';
                                continue;
                            }
                            $result = processarUpload($arquivo, 'video');
                            if ($result['success']) {
                                $stmt = $pdo->prepare("INSERT INTO midias (post_id, tipo, arquivo, titulo, data_upload) VALUES (:post_id, 'video', :arquivo, :titulo, NOW())");
                                $stmt->execute([':post_id' => $post_id, ':arquivo' => $result['filename'], ':titulo' => $titulo_video]);
                            } else {
                                $upload_errors[] = "Vídeo: " . $result['message'];
                            }
                                // Registrar log de upload de vídeo
                                log_activity($pdo, $_SESSION['usuario_id'], 'Mídia Enviada', "Vídeo '{$result['filename']}' enviado para o post ID {$post_id}");
                        }
                    }
                }
                
                $pdo->commit();
                
                if (!empty($upload_errors)) {
                    $mensagem_erro = "Postagem salva, mas alguns arquivos não foram enviados: " . implode('; ', $upload_errors);
                }
                
                // Atualiza os dados do formulário após sucesso
                $post["titulo"] = $titulo;
                $post["conteudo"] = $conteudo;
                $post["categoria_id"] = $categoria_id;
                $post["status"] = $status;

            } catch (Exception $e) {
                $pdo->rollBack();
                error_log("Erro ao salvar postagem: " . $e->getMessage());
                $mensagem_erro = "Ocorreu um erro ao salvar a postagem: " . $e->getMessage();
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log("Erro de banco ao salvar postagem: " . $e->getMessage());
                $mensagem_erro = "Ocorreu um erro ao salvar a postagem. Por favor, tente novamente.";
            }
        }
    }
}

// Carregar mídias existentes da postagem para exibição
$midias_existentes = [];
if ($post["id"]) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM midias WHERE post_id = :post_id ORDER BY tipo, data_upload");
        $stmt->execute([":post_id" => $post["id"]]);
        $midias_existentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao carregar mídias: " . $e->getMessage());
    }
}

?>




<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title><?php echo $post['id'] ? "Editar Postagem" : "Nova Postagem"; ?></title>
    <link rel="stylesheet" href="seu-estilo.css">
    <!-- CKEditor 5 CDN Classic -->
    <script src="/public/assets/ckeditor.js"></script>
</head>
<body>
    <?php if (!empty($mensagem_erro)): ?>
        <div class="erro"><?php echo $mensagem_erro; ?></div>
    <?php endif; ?>

    <?php if (!empty($mensagem_sucesso)): ?>
        <div class="sucesso"><?php echo $mensagem_sucesso; ?></div>
            <div style="margin-top:12px;">
                <a href="posts.php" style="color:#2563eb;text-decoration:underline;font-weight:500;">&larr; Voltar para a página de postagens</a>
            </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <?php if ($post['id']): ?>
            <input type="hidden" name="post_id" value="<?php echo htmlspecialchars($post['id']); ?>">
        <?php endif; ?>

        <label for="titulo">Título da Postagem:</label>
        <input type="text" name="titulo" id="titulo" value="<?php echo htmlspecialchars($post['titulo']); ?>" maxlength="255" required>

        <label for="conteudo">Conteúdo:</label>
    <textarea name="conteudo" id="conteudo" rows="20" style="min-height:400px;"><?php echo htmlspecialchars($post['conteudo']); ?></textarea>

        <label for="categoria_id">Categoria:</label>
        <select name="categoria_id" id="categoria_id" required>
            <option value="">Selecione</option>
            <?php foreach ($categorias as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php if ($cat['id'] == $post['categoria_id']) echo "selected"; ?>><?php echo htmlspecialchars($cat['nome']); ?></option>
            <?php endforeach; ?>
        </select>

        <label>Tags:</label>
        <div style="display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 8px;">
            <?php foreach ($tags as $tag): ?>
                <label style="background: #f3f4f6; padding: 6px 12px; border-radius: 6px; cursor: pointer;">
                    <input type="checkbox" name="tags[]" value="<?php echo $tag['id']; ?>" <?php echo in_array($tag['id'], $tags_selecionadas) ? 'checked' : ''; ?>>
                    <?php echo htmlspecialchars($tag['nome']); ?>
                </label>
            <?php endforeach; ?>
        </div>

        <label for="imagem_destacada">Imagem Destacada:</label>
        <input type="file" name="imagem_destacada" id="imagem_destacada" accept="image/jpeg, image/png, image/gif, image/webp">
        <?php if (!empty($post['imagem'])): ?>
            <div style="margin-top:8px; margin-bottom:12px;">
                <p style="margin-bottom:6px; color:#374151;">Imagem atual:</p>
                <img src="../uploads/imagens/<?php echo htmlspecialchars($post['imagem']); ?>" alt="Imagem Destacada" style="max-width:250px;">
            </div>
        <?php endif; ?>

    <label for="imagens_extras">Imagens Extras:</label>
    <input type="file" name="imagens_extras[]" multiple accept="image/jpeg, image/png, image/gif, image/webp">

    <label for="pdfs">PDFs:</label>
    <div id="pdf-upload-group">
        <input type="file" name="pdfs[]" multiple accept="application/pdf" onchange="updatePdfTitles(this)">
    </div>
    <div id="pdf-titles"></div>

        <label for="videos">Vídeos:</label>
        <div id="video-upload-group">
            <input type="file" name="videos[]" multiple accept="video/mp4,video/x-msvideo,video/quicktime,video/x-ms-wmv,video/x-flv" onchange="updateVideoTitles(this)">
        </div>
        <div id="video-titles"></div>
        <?php
        if (!empty($upload_errors)) {
            foreach ($upload_errors as $erro) {
                if (stripos($erro, 'Vídeo:') !== false) {
                    echo '<div style="color:red; margin-bottom:8px;">' . htmlspecialchars($erro) . '</div>';
                }
            }
        }
        ?>
        <label for="carousel_order" style="margin-top:18px;">Ordem no Carousel:</label>
        <input type="number" name="carousel_order" id="carousel_order" min="1" max="99" value="<?php echo isset($post['carousel_order']) ? htmlspecialchars($post['carousel_order']) : ''; ?>" style="width:80px;">

        <label style="margin-top:18px; display:flex; align-items:center; gap:8px;">
            <input type="checkbox" name="status" <?php echo $post['status'] ? 'checked' : ''; ?>>
            <span>Publicar (desmarque para rascunho)</span>
        </label>

    <button type="submit"><?php echo $post['id'] ? "Atualizar" : "Publicar"; ?></button>
    <a href="posts.php" style="margin-left:12px; text-decoration:none; background:#e5e7eb; color:#2563eb; padding:8px 18px; border-radius:6px; font-weight:500; border:1px solid #2563eb;">Voltar para Posts</a>
    </form>

    <?php if (!empty($midias_existentes)): ?>
        <h3>Mídias da postagem:</h3>
        <ul>
        <?php foreach ($midias_existentes as $midia): ?>
            <li>
                <?php
                switch($midia['tipo']) {
                    case 'imagem_extra':
                        echo "<span style='color:#2563eb;font-weight:500;'>Imagem:</span> <img src=\"../uploads/imagens/" . htmlspecialchars($midia['arquivo']) . "\" style=\"max-width:120px;\">";
                        break;
                    case 'pdf':
                        echo "<span style='color:#059669;font-weight:500;'>PDF:</span> <a href=\"../uploads/pdfs/" . htmlspecialchars($midia['arquivo']) . "\" target=\"_blank\">" . htmlspecialchars($midia['titulo']) . "</a>";
                        break;
                    case 'video':
                        echo "<span style='color:#be185d;font-weight:500;'>Vídeo:</span> <a href=\"../uploads/videos/" . htmlspecialchars($midia['arquivo']) . "\" target=\"_blank\">" . htmlspecialchars($midia['titulo']) . "</a> <br><video src=\"../uploads/videos/" . htmlspecialchars($midia['arquivo']) . "\" controls width=\"180\"></video>";
                        break;
                }
                ?>
            </li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <script>
    // Inicializar CKEditor 5 Classic no campo conteudo
    ClassicEditor
            .create( document.querySelector( '#conteudo' ), {
                // Configurações opcionais podem ser colocadas aqui
            } )
            .then(editor => {
                editor.ui.view.editable.element.style.minHeight = '400px';
            })
            .catch( error => {
                console.error( error );
            } );

    // Adiciona campos obrigatórios para nome dos PDFs
    function updatePdfTitles(input) {
        const container = document.getElementById('pdf-titles');
        container.innerHTML = '';
        if (input.files.length > 0) {
            for (let i = 0; i < input.files.length; i++) {
                const file = input.files[i];
                const label = document.createElement('label');
                label.textContent = 'Nome para o PDF: ' + file.name;
                label.style.display = 'block';
                label.style.marginTop = '8px';
                const textInput = document.createElement('input');
                textInput.type = 'text';
                textInput.name = 'pdf_titles[]';
                textInput.required = true;
                textInput.style.width = '100%';
                textInput.style.marginBottom = '8px';
                container.appendChild(label);
                container.appendChild(textInput);
            }
        }
    }

    // Adiciona campos obrigatórios para nome dos vídeos
    function updateVideoTitles(input) {
        const container = document.getElementById('video-titles');
        container.innerHTML = '';
        if (input.files.length > 0) {
            for (let i = 0; i < input.files.length; i++) {
                const file = input.files[i];
                const label = document.createElement('label');
                label.textContent = 'Nome para o vídeo: ' + file.name;
                label.style.display = 'block';
                label.style.marginTop = '8px';
                const textInput = document.createElement('input');
                textInput.type = 'text';
                textInput.name = 'video_titles[]';
                textInput.required = true;
                textInput.style.width = '100%';
                textInput.style.marginBottom = '8px';
                container.appendChild(label);
                container.appendChild(textInput);
            }
        }
    }
    </script>
</body>
</html>