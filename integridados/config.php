<?php
// Configurações do Sistema de Legislação

// Configurações gerais
define('SITE_NAME', 'Sistema de Legislação');
define('SITE_VERSION', '1.0.0');

// Configurações de upload
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_EXTENSIONS', ['pdf']);
define('UPLOAD_PATH', 'uploads/');

// Configurações de paginação
define('ITEMS_PER_PAGE', 10);

// Configurações do banco de dados
define('DB_PATH', 'db/admin.db');

// Configurações de segurança
define('SESSION_TIMEOUT', 3600); // 1 hora em segundos
define('MIN_PASSWORD_LENGTH', 6);

// Configurações de data/hora
date_default_timezone_set('America/Sao_Paulo');

// Configurações de desenvolvimento (altere para false em produção)
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Função para logging de erros
function logError($message, $file = '', $line = '') {
    $logFile = 'logs/error.log';
    $dir = dirname($logFile);
    
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message";
    
    if ($file && $line) {
        $logMessage .= " in $file on line $line";
    }
    
    $logMessage .= PHP_EOL;
    
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

// Função para formatar bytes
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

// Função para validar arquivos de upload
function validateUpload($file) {
    $errors = [];
    
    // Verificar se houve erro no upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Erro no upload do arquivo.';
        return $errors;
    }
    
    // Verificar tamanho do arquivo
    if ($file['size'] > MAX_FILE_SIZE) {
        $errors[] = 'Arquivo muito grande. Tamanho máximo: ' . formatBytes(MAX_FILE_SIZE);
    }
    
    // Verificar extensão
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_EXTENSIONS)) {
        $errors[] = 'Tipo de arquivo não permitido. Tipos aceitos: ' . implode(', ', ALLOWED_EXTENSIONS);
    }
    
    // Verificar se é realmente um PDF
    if ($extension === 'pdf') {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if ($mimeType !== 'application/pdf') {
            $errors[] = 'O arquivo não é um PDF válido.';
        }
    }
    
    return $errors;
}

?>
