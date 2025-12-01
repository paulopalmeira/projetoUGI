<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Portal de Integridade</title>
    <meta name="description" content="<?php echo isset($page_description) ? $page_description : 'Portal de Integridade - Informações e conteúdo sobre integridade pública'; ?>">
    <meta name="keywords" content="integridade, transparência, público, governo, ética">
    <meta name="author" content="Portal de Integridade">

    <!-- Canonical URL -->
    <link rel="canonical" href="<?php echo 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>">
    
        <!-- Favicon -->
        <link rel="icon" href="public/assets/favicon.ico" type="image/x-icon">
    
    <!-- Bootstrap CSS -->
    <link href="/public/assets/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="/public/assets/fontawesome.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #2c5aa0;
            --secondary-color: #f8f9fa;
            --accent-color: #28a745;
            --text-color: #333;
            --border-color: #dee2e6;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--text-color);
        }
        
        .navbar-brand {
            font-weight: bold;
            color: var(--primary-color) !important;
        }
        
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .card {
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        
        .card:hover {
            transform: translateY(-2px);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #1e3d6f;
            border-color: #1e3d6f;
        }
        
        .text-primary {
            color: var(--primary-color) !important;
        }
        
        .carousel-item img {
            height: 400px;
            object-fit: cover;
        }
        
        .post-meta {
            font-size: 0.9em;
            color: #6c757d;
        }
        
        .post-excerpt {
            color: #666;
            line-height: 1.5;
        }
        
        .tag {
            display: inline-block;
            background-color: #e9ecef;
            color: #495057;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            margin: 2px;
            text-decoration: none;
        }
        
        .tag:hover {
            background-color: #dee2e6;
            color: #495057;
            text-decoration: none;
        }
        
        .category-badge {
            background-color: var(--accent-color);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            text-decoration: none;
        }
        
        .category-badge:hover {
            background-color: #1e7e34;
            color: white;
            text-decoration: none;
        }
        
        .search-form {
            max-width: 400px;
        }
        
        footer {
            background-color: var(--primary-color);
            color: white;
            margin-top: 50px;
        }
        
        .stats-counter {
            background: linear-gradient(135deg, var(--primary-color), #1e3d6f);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stats-number {
            font-size: 2rem;
            font-weight: bold;
            display: block;
        }
        
        .stats-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top">
        <div class="container">
            <a class="navbar-brand" href="/../index.php">
                🛡️Portal de Integridade 
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/../index.php">Início</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/../posts.php">Publicações</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/../integridados/index.php">Legislações</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            Categorias
                        </a>
                        <ul class="dropdown-menu">
                            <?php
                            // Carregar categorias para o menu
                            try {
                                $stmt = $pdo->query("SELECT id, nome FROM categorias ORDER BY nome");
                                $categorias_menu = $stmt->fetchAll();
                                foreach ($categorias_menu as $cat) {
                                    echo '<li><a class="dropdown-item" href="/../category.php?id=' . $cat['id'] . '">' . htmlspecialchars($cat['nome']) . '</a></li>';
                                }
                            } catch (PDOException $e) {
                                echo '<li><a class="dropdown-item" href="#">Erro ao carregar categorias</a></li>';
                            }
                            ?>
                        </ul>
                    </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="document.getElementById('faleConoscoModal').style.display='block';return false;">Fale Conosco</a>
                        </li>
                </ul>
                
                <!-- Search Form -->
                <form class="d-flex search-form" action="/../search.php" method="GET">
                    <input class="form-control me-2" type="search" name="q" placeholder="Buscar..." value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                    <button class="btn btn-outline-primary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
        </div>
    </nav>

