<?php
session_start();
require_once __DIR__ . "/../includes/conexao.php";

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

// Carregar categorias
$categorias = [];
try {
    $stmt = $pdo->query("SELECT id, nome FROM categorias ORDER BY nome");
    $categorias = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao carregar categorias: " . $e->getMessage());
    $mensagem_erro = "Erro ao carregar categorias.";
}

// Se um ID de postagem for fornecido, carregar dados para edição
if (isset($_GET["id"]) && is_numeric($_GET["id"])) {
    $post_id = $_GET["id"];
    try {
        $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = :id");
        $stmt->execute([":id" => $post_id]);
        $post_data = $stmt->fetch();
        if ($post_data) {
            $post = $post_data;
        } else {
            $mensagem_erro = "Postagem não encontrada.";
        }
    } catch (PDOException $e) {
        error_log("Erro ao carregar postagem para edição: " . $e->getMessage());
        $mensagem_erro = "Erro ao carregar postagem.";
    }
}

// Função para processar upload de arquivos
function processarUpload($arquivo, $tipo) {
    $upload_dir = __DIR__ . "/../uploads/";
    $allowed_types = [
        'imagem' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'pdf' => ['pdf'],
        'video' => ['mp4', 'avi', 'mov', 'wmv', 'flv']
    ];
    
    $max_sizes = [
        'imagem' => 5 * 1024 * 1024, // 5MB
        'pdf' => 100 * 1024 * 1024,   // 100MB
        'video' => 100 * 1024 * 1024  // 100MB
    ];
    
    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Erro no upload do arquivo.'];
    }
    
    $file_extension = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_types[$tipo])) {
        return ['success' => false, 'message' => "Tipo de arquivo não permitido para $tipo."];
    }
    
    if ($arquivo['size'] > $max_sizes[$tipo]) {
        $size_mb = $max_sizes[$tipo] / (1024 * 1024);
        return ['success' => false, 'message' => "Arquivo muito grande. Tamanho máximo: {$size_mb}MB."];
    }
    
    // Gerar nome único para o arquivo
    $timestamp = time();
    $random = mt_rand(1000, 9999);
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
    
    $dest_path = $dest_dir . $new_filename;
    
    if (move_uploaded_file($arquivo['tmp_name'], $dest_path)) {
        return ['success' => true, 'filename' => $new_filename, 'path' => $dest_path];
    } else {
        return ['success' => false, 'message' => 'Erro ao mover arquivo para o destino.'];
    }
}

// Processar envio do formulário
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $titulo = trim($_POST["titulo"] ?? "");
    $conteudo = trim($_POST["conteudo"] ?? "");
    $categoria_id = $_POST["categoria_id"] ?? null;
    $status = isset($_POST["status"]) ? 1 : 0; // 1 para publicado, 0 para rascunho
    $post_id = $_POST["post_id"] ?? null;

    if (empty($titulo) || empty($conteudo) || empty($categoria_id)) {
        $mensagem_erro = "Por favor, preencha todos os campos obrigatórios.";
    } else {
        try {
            $pdo->beginTransaction();
            
            if ($post_id) {
                // Atualizar postagem existente
                $stmt = $pdo->prepare("UPDATE posts SET titulo = :titulo, conteudo = :conteudo, categoria_id = :categoria_id, status = :status, data_edicao = NOW() WHERE id = :id");
                $stmt->execute([
                    ":titulo" => $titulo,
                    ":conteudo" => $conteudo,
                    ":categoria_id" => $categoria_id,
                    ":status" => $status,
                    ":id" => $post_id
                ]);
                $mensagem_sucesso = "Postagem atualizada com sucesso!";
            } else {
                // Inserir nova postagem
                $stmt = $pdo->prepare("INSERT INTO posts (titulo, conteudo, categoria_id, status, data_criacao, data_edicao) VALUES (:titulo, :conteudo, :categoria_id, :status, NOW(), NOW())");
                $stmt->execute([
                    ":titulo" => $titulo,
                    ":conteudo" => $conteudo,
                    ":categoria_id" => $categoria_id,
                    ":status" => $status
                ]);
                $post_id = $pdo->lastInsertId();
                $post["id"] = $post_id;
                $mensagem_sucesso = "Postagem criada com sucesso!";
            }
            
            // Processar uploads de arquivos
            $upload_errors = [];
            
            // Upload de imagem destacada
            if (isset($_FILES['imagem_destacada']) && $_FILES['imagem_destacada']['error'] !== UPLOAD_ERR_NO_FILE) {
                $result = processarUpload($_FILES['imagem_destacada'], 'imagem');
                if ($result['success']) {
                    // Atualizar campo imagem na tabela posts
                    $stmt = $pdo->prepare("UPDATE posts SET imagem = :imagem WHERE id = :id");
                    $stmt->execute([':imagem' => $result['filename'], ':id' => $post_id]);
                } else {
                    $upload_errors[] = "Imagem destacada: " . $result['message'];
                }
            }
            
            // Upload de imagens extras
            if (isset($_FILES['imagens_extras'])) {
                foreach ($_FILES['imagens_extras']['tmp_name'] as $key => $tmp_name) {
                    if ($_FILES['imagens_extras']['error'][$key] === UPLOAD_ERR_OK) {
                        $arquivo = [
                            'name' => $_FILES['imagens_extras']['name'][$key],
                            'tmp_name' => $tmp_name,
                            'size' => $_FILES['imagens_extras']['size'][$key],
                            'error' => $_FILES['imagens_extras']['error'][$key]
                        ];
                        
                        $result = processarUpload($arquivo, 'imagem');
                        if ($result['success']) {
                            $stmt = $pdo->prepare("INSERT INTO midias (post_id, tipo, arquivo) VALUES (:post_id, 'imagem_extra', :arquivo)");
                            $stmt->execute([':post_id' => $post_id, ':arquivo' => $result['filename']]);
                        } else {
                            $upload_errors[] = "Imagem extra: " . $result['message'];
                        }
                    }
                }
            }
            
            // Upload de PDFs
            if (isset($_FILES['pdfs'])) {
                foreach ($_FILES['pdfs']['tmp_name'] as $key => $tmp_name) {
                    if ($_FILES['pdfs']['error'][$key] === UPLOAD_ERR_OK) {
                        $arquivo = [
                            'name' => $_FILES['pdfs']['name'][$key],
                            'tmp_name' => $tmp_name,
                            'size' => $_FILES['pdfs']['size'][$key],
                            'error' => $_FILES['pdfs']['error'][$key]
                        ];
                        
                        $result = processarUpload($arquivo, 'pdf');
                        if ($result['success']) {
                            $stmt = $pdo->prepare("INSERT INTO midias (post_id, tipo, arquivo) VALUES (:post_id, 'pdf', :arquivo)");
                            $stmt->execute([':post_id' => $post_id, ':arquivo' => $result['filename']]);
                        } else {
                            $upload_errors[] = "PDF: " . $result['message'];
                        }
                    }
                }
            }
            
            // Upload de vídeos
            if (isset($_FILES['videos'])) {
                foreach ($_FILES['videos']['tmp_name'] as $key => $tmp_name) {
                    if ($_FILES['videos']['error'][$key] === UPLOAD_ERR_OK) {
                        $arquivo = [
                            'name' => $_FILES['videos']['name'][$key],
                            'tmp_name' => $tmp_name,
                            'size' => $_FILES['videos']['size'][$key],
                            'error' => $_FILES['videos']['error'][$key]
                        ];
                        
                        $result = processarUpload($arquivo, 'video');
                        if ($result['success']) {
                            $stmt = $pdo->prepare("INSERT INTO midias (post_id, tipo, arquivo) VALUES (:post_id, 'video', :arquivo)");
                            $stmt->execute([':post_id' => $post_id, ':arquivo' => $result['filename']]);
                        } else {
                            $upload_errors[] = "Vídeo: " . $result['message'];
                        }
                    }
                }
            }
            
            $pdo->commit();
            
            if (!empty($upload_errors)) {
                $mensagem_erro = "Postagem salva, mas alguns arquivos não foram enviados: " . implode(', ', $upload_errors);
            }
            
            // Atualiza os dados do formulário após sucesso
            $post["titulo"] = $titulo;
            $post["conteudo"] = $conteudo;
            $post["categoria_id"] = $categoria_id;
            $post["status"] = $status;

        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Erro ao salvar postagem: " . $e->getMessage());
            $mensagem_erro = "Ocorreu um erro ao salvar a postagem. Por favor, tente novamente.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $post["id"] ? "Editar" : "Nova"; ?> Postagem - CMS Interno</title>
    <script src="/public/assets/tinymce.min.js" referrerpolicy="origin"></script>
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
            max-width: 900px;
            margin: 0 auto;
        }
        h2 {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: bold;
        }
        input[type="text"],
        textarea,
        select,
        input[type="file"] {
            width: calc(100% - 22px);
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        textarea {
            min-height: 150px;
            resize: vertical;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            margin-top: 10px;
        }
        .checkbox-group input {
            margin-right: 10px;
        }
        .btn-group {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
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
        }
        .btn-success {
            background-color: #28a745;
        }
        .btn-secondary {
            background-color: #6c757d;
        }
        .message-success {
            color: green;
            text-align: center;
            margin-bottom: 15px;
        }
        .message-error {
            color: red;
            text-align: center;
            margin-bottom: 15px;
        }
        .upload-section {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .upload-section h3 {
            color: #495057;
            margin-bottom: 15px;
        }
        .file-info {
            font-size: 0.9em;
            color: #6c757d;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2><?php echo $post["id"] ? "Editar" : "Nova"; ?> Postagem</h2>

        <?php if ($mensagem_sucesso): ?>
            <p class="message-success"><?php echo $mensagem_sucesso; ?></p>
        <?php endif; ?>
        <?php if ($mensagem_erro): ?>
            <p class="message-error"><?php echo $mensagem_erro; ?></p>
        <?php endif; ?>

        <form action="post_form_with_upload.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="post_id" value="<?php echo htmlspecialchars($post["id"]); ?>">

            <div class="form-group">
                <label for="titulo">Título:</label>
                <input type="text" id="titulo" name="titulo" value="<?php echo htmlspecialchars($post["titulo"]); ?>" required>
            </div>

            <div class="form-group">
                <label for="conteudo">Conteúdo:</label>
                <textarea id="conteudo" name="conteudo" required><?php echo htmlspecialchars($post["conteudo"]); ?></textarea>
            </div>

            <div class="form-group">
                <label for="categoria_id">Categoria:</label>
                <select id="categoria_id" name="categoria_id" required>
                    <option value="">Selecione uma categoria</option>
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?php echo htmlspecialchars($categoria["id"]); ?>" <?php echo ($post["categoria_id"] == $categoria["id"]) ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars($categoria["nome"]); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="upload-section">
                <h3>Upload de Arquivos</h3>
                
                <div class="form-group">
                    <label for="imagem_destacada">Imagem Destacada:</label>
                    <input type="file" id="imagem_destacada" name="imagem_destacada" accept="image/*">
                    <div class="file-info">Formatos aceitos: JPG, PNG, GIF, WEBP. Tamanho máximo: 5MB</div>
                </div>

                <div class="form-group">
                    <label for="imagens_extras">Imagens Extras:</label>
                    <input type="file" id="imagens_extras" name="imagens_extras[]" accept="image/*" multiple>
                    <div class="file-info">Formatos aceitos: JPG, PNG, GIF, WEBP. Tamanho máximo por arquivo: 5MB</div>
                </div>

                <div class="form-group">
                    <label for="pdfs">Arquivos PDF:</label>
                    <input type="file" id="pdfs" name="pdfs[]" accept=".pdf" multiple>
                    <div class="file-info">Formato aceito: PDF. Tamanho máximo por arquivo: 10MB</div>
                </div>

                <div class="form-group">
                    <label for="videos">Vídeos:</label>
                    <input type="file" id="videos" name="videos[]" accept="video/*" multiple>
                    <div class="file-info">Formatos aceitos: MP4, AVI, MOV, WMV, FLV. Tamanho máximo por arquivo: 50MB</div>
                </div>
            </div>

            <div class="form-group checkbox-group">
                <input type="checkbox" id="status" name="status" value="1" <?php echo ($post["status"] == 1) ? "checked" : ""; ?>>
                <label for="status">Publicar agora</label>
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-success">Salvar Postagem</button>
                <a href="posts.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>

    <script>
        tinymce.init({
            selector: '#conteudo',
            height: 400,
            menubar: false,
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | ' +
                'bold italic forecolor | alignleft aligncenter ' +
                'alignright alignjustify | bullist numlist outdent indent | ' +
                'removeformat | help',
            content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }',
            language: 'pt_BR',
            branding: false,
            promotion: false
        });
    </script>
</body>
</html>

