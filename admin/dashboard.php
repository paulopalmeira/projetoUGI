<?php
session_start();

// Verifica se o usuário está logado
if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit();
}

$usuario_nome = $_SESSION["usuario_nome"];
$nivel_acesso = $_SESSION["nivel_acesso"];

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CMS Interno</title>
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
            max-width: 800px;
            margin: 0 auto;
            text-align: center;
        }
        h2 {
            color: #333;
            margin-bottom: 20px;
        }
        p {
            color: #555;
            font-size: 1.1em;
        }
        .logout-btn {
            background-color: #dc3545;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1em;
            margin-top: 20px;
            transition: background-color 0.3s ease;
        }
        .logout-btn:hover {
            background-color: #c82333;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Sistema Penal de Gestão de Integridade - SPGI</h2>
        <p>Bem-vindo ao Dashboard,<strong> <?php echo htmlspecialchars($usuario_nome); ?>!</strong></p>
        <p>Seu nível de acesso é: <strong><?php echo $nivel_acesso == 1 ? 'Administrador' : 'Editor'; ?></strong></p>
        <p>Aqui você poderá gerenciar as postagens, categorias, tags e mídias do seu portal.</p>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 30px 0;">
            <a href="posts.php" style="background-color: #007bff; color: white; padding: 20px; text-decoration: none; border-radius: 8px; text-align: center;">
                <h3 style="margin: 0 0 10px 0;">📝 Postagens</h3>
                <p style="margin: 0; font-size: 0.9em;">Gerenciar posts do portal</p>
            </a>
            <?php if ($nivel_acesso == 1): ?>
                <a href="categories.php" style="background-color: #28a745; color: white; padding: 20px; text-decoration: none; border-radius: 8px; text-align: center;">
                    <h3 style="margin: 0 0 10px 0;">📂 Categorias</h3>
                    <p style="margin: 0; font-size: 0.9em;">Organizar conteúdo por categorias</p>
                </a>
                <a href="tags.php" style="background-color: #17a2b8; color: white; padding: 20px; text-decoration: none; border-radius: 8px; text-align: center;">
                    <h3 style="margin: 0 0 10px 0;">🏷️ Tags</h3>
                    <p style="margin: 0; font-size: 0.9em;">Gerenciar tags do sistema</p>
                </a>
            <?php endif; ?>
            
            <a href="dashboard_stats.php" style="background-color: #ffc107; color: #333; padding: 20px; text-decoration: none; border-radius: 8px; text-align: center;">
                <h3 style="margin: 0 0 10px 0;">📊 Estatísticas</h3>
                <p style="margin: 0; font-size: 0.9em;">Visualizar dados e métricas</p>
            </a>
            <?php if ($nivel_acesso == 1): ?>
                <a href="backup_manager.php" style="background-color: #6f42c1; color: white; padding: 20px; text-decoration: none; border-radius: 8px; text-align: center;">
                    <h3 style="margin: 0 0 10px 0;">🗄️ Backup</h3>
                    <p style="margin: 0; font-size: 0.9em;">Gerenciar backups do sistema</p>
                </a>
                <a href="activity_logger.php" style="background-color: #fd7e14; color: white; padding: 20px; text-decoration: none; border-radius: 8px; text-align: center;">
                    <h3 style="margin: 0 0 10px 0;">📋 Logs</h3>
                    <p style="margin: 0; font-size: 0.9em;">Visualizar atividades do sistema</p>
                </a>
            <?php endif; ?>
               <?php if ($nivel_acesso == 1): ?>
               <a href="usuarios.php" style="background-color: #343a40; color: white; padding: 20px; text-decoration: none; border-radius: 8px; text-align: center;">
                   <h3 style="margin: 0 0 10px 0;">👤 Usuários/Admins</h3>
                   <p style="margin: 0; font-size: 0.9em;">Gerenciar usuários e administradores</p>
               </a>
               <?php endif; ?>
        </div>
        
        <a href="logout.php" class="logout-btn">Sair</a>
    </div>
</body>
</html>

