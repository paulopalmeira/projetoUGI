<?php
// Script para inicializar o banco de dados
echo "Inicializando banco de dados...\n";

// Criar diretório se não existir
if (!is_dir('db')) {
    mkdir('db', 0755, true);
    echo "Diretório 'db' criado.\n";
}

// Conectar ao banco SQLite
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
    echo "Tabela 'usuarios' criada com sucesso.\n";
} else {
    echo "Erro ao criar tabela: " . $db->lastErrorMsg() . "\n";
}

// Verificar se o usuário  já existe
$stmt = $db->prepare("SELECT COUNT(*) as count FROM usuarios WHERE usuario = ?");
$stmt->bindValue(1, '', SQLITE3_TEXT);
$result = $stmt->execute();
$row = $result->fetchArray();

if ($row['count'] == 0) {
    // Criar usuário 
    $senha = password_hash('123456', PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO usuarios (usuario, senha, tipo) VALUES (?, ?, ?)");
    $stmt->bindValue(1, 'admin', SQLITE3_TEXT);
    $stmt->bindValue(2, $senha, SQLITE3_TEXT);
    $stmt->bindValue(3, 'super_admin', SQLITE3_TEXT);
    
    if ($stmt->execute()) {
        echo "Usuário '' criado com sucesso.\n";
        echo "Login: \n";
        echo "Senha: aud2025ok\n";
    } else {
        echo "Erro ao criar usuário : " . $db->lastErrorMsg() . "\n";
    }
} else {
    echo "Usuário '' já existe.\n";
}

// Criar diretórios necessários
$dirs = [
    'uploads',
    'data',
    'data/legislacoes',
    'assets',
    'assets/css'
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        echo "Diretório '$dir' criado.\n";
    }
}

echo "\nInicialização concluída!\n";
echo "Acesse: http://localhost/admin/login.php\n";
echo "Usuário: \n";
echo "Senha: aud2025ok\n";
?>
