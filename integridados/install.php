<?php
/**
 * Script de Instalação do Sistema de Gestão de Legislação
 * Execute este arquivo uma única vez após fazer o upload dos arquivos
 */

echo "<!DOCTYPE html>
<html lang='pt-BR'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Instalação - Sistema de Legislação</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .success { color: green; }
        .error { color: red; }
        .warning { color: orange; }
        .info { color: blue; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
        .step { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    </style>
</head>
<body>";

echo "<h1>Instalação do Sistema de Gestão de Legislação</h1>";

$errors = [];
$warnings = [];
$success = [];

// Verificar versão do PHP
echo "<div class='step'>";
echo "<h2>1. Verificando Versão do PHP</h2>";
if (version_compare(PHP_VERSION, '7.4.0', '>=')) {
    echo "<p class='success'>✓ PHP " . PHP_VERSION . " - OK</p>";
} else {
    echo "<p class='error'>✗ PHP " . PHP_VERSION . " - Versão mínima requerida: 7.4.0</p>";
    $errors[] = "Versão do PHP incompatível";
}
echo "</div>";

// Verificar extensões necessárias
echo "<div class='step'>";
echo "<h2>2. Verificando Extensões do PHP</h2>";

$required_extensions = ['sqlite3', 'json', 'fileinfo', 'session'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "<p class='success'>✓ Extensão '$ext' - OK</p>";
    } else {
        echo "<p class='error'>✗ Extensão '$ext' - NÃO ENCONTRADA</p>";
        $errors[] = "Extensão $ext não está instalada";
    }
}
echo "</div>";

// Verificar permissões de diretórios
echo "<div class='step'>";
echo "<h2>3. Verificando Permissões de Diretórios</h2>";

$directories = [
    'uploads' => 'Pasta para arquivos PDF',
    'data' => 'Pasta para dados JSON',
    'data/legislacoes' => 'Pasta para legislações',
    'db' => 'Pasta para banco de dados',
    'logs' => 'Pasta para logs (será criada automaticamente)'
];

foreach ($directories as $dir => $description) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "<p class='success'>✓ Diretório '$dir' criado com sucesso</p>";
        } else {
            echo "<p class='error'>✗ Não foi possível criar o diretório '$dir'</p>";
            $errors[] = "Erro ao criar diretório $dir";
        }
    } else {
        echo "<p class='info'>ℹ Diretório '$dir' já existe</p>";
    }
    
    if (is_dir($dir)) {
        if (is_writable($dir)) {
            echo "<p class='success'>✓ Diretório '$dir' tem permissão de escrita</p>";
        } else {
            echo "<p class='error'>✗ Diretório '$dir' não tem permissão de escrita</p>";
            $errors[] = "Diretório $dir sem permissão de escrita";
        }
    }
}
echo "</div>";

// Configurar banco de dados
if (empty($errors)) {
    echo "<div class='step'>";
    echo "<h2>4. Configurando Banco de Dados</h2>";
    
    try {
        $db = new SQLite3('db/admin.db');
        
        // Criar tabela de usuários
        $sql = "CREATE TABLE IF NOT EXISTS usuarios (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            usuario TEXT UNIQUE NOT NULL,
            senha TEXT NOT NULL,
            tipo TEXT DEFAULT 'admin',
            criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
        )";
        
        if ($db->exec($sql)) {
            echo "<p class='success'>✓ Tabela 'usuarios' criada com sucesso</p>";
            
            // Verificar se o usuário admin já existe
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM usuarios WHERE usuario = ?");
            $stmt->bindValue(1, 'admin', SQLITE3_TEXT);
            $result = $stmt->execute();
            $row = $result->fetchArray();
            
            if ($row['count'] == 0) {
                // Criar usuário admin
                $senha = password_hash('123456', PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO usuarios (usuario, senha, tipo) VALUES (?, ?, ?)");
                $stmt->bindValue(1, 'admin', SQLITE3_TEXT);
                $stmt->bindValue(2, $senha, SQLITE3_TEXT);
                $stmt->bindValue(3, 'super_admin', SQLITE3_TEXT);
                
                if ($stmt->execute()) {
                    echo "<p class='success'>✓ Usuário 'admin' criado com sucesso</p>";
                    $success[] = "Usuário administrativo criado";
                } else {
                    echo "<p class='error'>✗ Erro ao criar usuário admin</p>";
                    $errors[] = "Erro ao criar usuário administrativo";
                }
            } else {
                echo "<p class='info'>ℹ Usuário 'admin' já existe</p>";
            }
        } else {
            echo "<p class='error'>✗ Erro ao criar tabela de usuários</p>";
            $errors[] = "Erro ao configurar banco de dados";
        }
    } catch (Exception $e) {
        echo "<p class='error'>✗ Erro ao conectar com o banco: " . $e->getMessage() . "</p>";
        $errors[] = "Erro de conexão com banco";
    }
    echo "</div>";
    
    // Verificar arquivos de dados
    echo "<div class='step'>";
    echo "<h2>5. Verificando Arquivos de Dados</h2>";
    
    if (file_exists('data/tipos.json')) {
        echo "<p class='success'>✓ Arquivo 'tipos.json' encontrado</p>";
    } else {
        echo "<p class='warning'>⚠ Arquivo 'tipos.json' não encontrado</p>";
        $warnings[] = "Arquivo tipos.json não encontrado";
    }
    
    if (file_exists('data/assuntos.json')) {
        echo "<p class='success'>✓ Arquivo 'assuntos.json' encontrado</p>";
    } else {
        echo "<p class='warning'>⚠ Arquivo 'assuntos.json' não encontrado</p>";
        $warnings[] = "Arquivo assuntos.json não encontrado";
    }
    echo "</div>";
}

// Resultados finais
echo "<div class='step'>";
echo "<h2>6. Resultado da Instalação</h2>";

if (empty($errors)) {
    echo "<p class='success'><strong>✓ INSTALAÇÃO CONCLUÍDA COM SUCESSO!</strong></p>";
    
    echo "<h3>Informações de Acesso:</h3>";
    echo "<ul>";
    echo "<li><strong>Site Público:</strong> <a href='index.php'>index.php</a></li>";
    echo "<li><strong>Painel Administrativo:</strong> <a href='admin/login.php'>admin/login.php</a></li>";
    echo "<li><strong>Usuário:</strong> </li>";
    echo "<li><strong>Senha:</strong> aud2025ok</li>";
    echo "</ul>";
    
    if (!empty($warnings)) {
        echo "<h3 class='warning'>Avisos:</h3>";
        echo "<ul>";
        foreach ($warnings as $warning) {
            echo "<li class='warning'>$warning</li>";
        }
        echo "</ul>";
    }
    
    echo "<h3>Próximos Passos:</h3>";
    echo "<ol>";
    echo "<li>Acesse o painel administrativo e faça login</li>";
    echo "<li>Configure os tipos e assuntos conforme sua necessidade</li>";
    echo "<li>Comece a cadastrar as legislações</li>";
    echo "<li><strong>IMPORTANTE:</strong> Exclua este arquivo (install.php) por segurança</li>";
    echo "</ol>";
    
} else {
    echo "<p class='error'><strong>✗ INSTALAÇÃO FALHOU</strong></p>";
    echo "<h3>Erros encontrados:</h3>";
    echo "<ul>";
    foreach ($errors as $error) {
        echo "<li class='error'>$error</li>";
    }
    echo "</ul>";
    
    echo "<p>Corrija os erros acima e execute a instalação novamente.</p>";
}
echo "</div>";

echo "</body></html>";
?>
