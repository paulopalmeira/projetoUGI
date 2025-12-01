<?php

// Configurações do banco de dados (idealmente, carregadas de variáveis de ambiente ou arquivo de configuração seguro)
// Por exemplo: getenv("DB_HOST"), getenv("DB_NAME"), etc.
$host = 'localhost';  
$db = 'nome_do_banco_de_dados';  // Substitua pelo nome do seu banco de dados
$user = 'nome_de_usuario'; // Substitua pelo seu nome de usuário do banco de dados
$pass = 'sua_senha';  // Substitua pela sua senha do banco de dados

$pdo = null; // Inicializa a variável PDO como nula

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Em ambiente de desenvolvimento, você pode querer ver a mensagem de sucesso
    // echo "Conexão com banco MySQL OK!"; 

} catch (PDOException $e) {
    // Em ambiente de produção, registre o erro e exiba uma mensagem genérica ao usuário
    error_log("Erro de conexão com o banco de dados: " . $e->getMessage());
    die("Ocorreu um erro ao conectar com o banco de dados. Por favor, tente novamente mais tarde.");
}

// Retorna a instância PDO para ser usada em outras partes da aplicação
return $pdo;

?>

