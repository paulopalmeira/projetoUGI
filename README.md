# Portal de Integridade para UGIs com Sistema de Legislação

Este projeto é uma solução completa de CMS (Content Management System) focada em transparência e gestão de legislação. Ele combina um portal para postagens para o tema Integridade com um sistema especializado para gestão e busca de legislações.

## 📋 Sobre o Projeto

O sistema é composto por dois módulos principais integrados:

1.  **Portal de Integridade (CMS Principal)**:
    *   Gerenciamento de publicações.
    *   Categorização e sistema de tags.
    *   Upload de mídias e imagens.
    *   Controle de acessos e estatísticas de visualização.
    *   Painel administrativo.

2.  **Sistema de Legislação (Integrados)**:
    *   Busca avançada de legislações (Leis, Decretos, Portarias, etc.).
    *   Visualização de textos integrais e anexos (PDF).
    *   Painel administrativo independente para gestão do acervo legal.

## 🚀 Tecnologias Utilizadas

*   **Linguagem**: PHP 7.4+
*   **Banco de Dados**:
    *   MySQL (para o Portal de Integridade)
    *   SQLite (para o Sistema de Legislação)
*   **Frontend**: HTML5, CSS3, JavaScript (Bootstrap, FontAwesome)
*   **Servidor Web**: Apache/Nginx

## ⚙️ Pré-requisitos

Certifique-se de que seu servidor possui:
*   PHP >= 7.4
*   Extensões PHP: `pdo_mysql`, `sqlite3`, `fileinfo`, `mbstring`
*   MySQL Server
*   Permissões de escrita no diretório do projeto

## 📦 Instalação e Configuração

Siga os passos abaixo para colocar o sistema em funcionamento.

### 1. Configuração do Portal de Integridade (CMS Principal)

1.  **Banco de Dados MySQL**:
    *   Crie um banco de dados no seu servidor MySQL (ex: `portal_ugis`).
    *   Importe o arquivo `schema.sql` localizado na raiz do projeto para criar as tabelas necessárias.

2.  **Conexão**:
    *   Abra o arquivo `includes/conexao.php`.
    *   Edite as variáveis `$host`, `$db`, `$user` e `$pass` com as credenciais do seu banco de dados MySQL.

3.  **Criar Primeiro Administrador**:
    *   Abra o arquivo `admin/criar_admin.php`.
    *   Edite as variáveis `$email` e `$senha` com os dados desejados para o primeiro acesso.
    *   Acesse o script pelo navegador (ex: `/admin/criar_admin.php`) ou execute via terminal.
    *   **Importante**: Após criar o usuário, remova ou proteja este arquivo por segurança.

### 2. Configuração do Sistema de Legislação (Módulo Integrados)

1.  **Inicialização**:
    *   Acesse o script de inicialização pelo navegador: `/integridados/init_db.php`.
    *   Este script irá criar automaticamente o banco de dados SQLite (`db/admin.db`) e as pastas necessárias (`uploads`, `data`, etc.).

2.  **Credenciais Padrão**:
    *   O script de inicialização criará um usuário padrão (lembre-se de alterar, depois):
        *   **Usuário**: `admin`
        *   **Senha**: `123456`

### 3. Permissões de Pasta

Garanta que o servidor web tenha permissão de **escrita** nas seguintes pastas:

*   `/uploads` (Raiz do CMS)
*   `/acessos.json` (Arquivo de log de acessos na raiz)
*   `/integridados/db/`
*   `/integridados/uploads/`
*   `/integridados/data/`
*   `/integridados/logs/`

## 🖥️ Como Usar

### Acesso ao Portal
*   **Página Inicial**: `http://localhost/cms/`
*   **Painel Admin**: `http://localhost/cms/admin/login.php`

### Acesso ao Sistema de Legislação
*   **Busca Pública**: `http://localhost/cms/integridados/`
*   **Painel Admin**: `http://localhost/cms/integridados/admin/login.php`

## 🛡️ Estrutura de Pastas

```
/
├── admin/              # Painel administrativo do CMS Principal
├── includes/           # Arquivos de configuração e conexão (MySQL)
├── integridados/       # Módulo do Sistema de Legislação (SQLite)
│   ├── admin/          # Painel do Sistema de Legislação
│   ├── db/             # Banco de dados SQLite
│   └── uploads/        # PDFs das legislações
├── public/             # Assets públicos (CSS, JS, Imagens do tema)
├── uploads/            # Uploads do CMS Principal
├── schema.sql          # Estrutura do banco MySQL
└── index.php           # Home do Portal
```

## Gostou?

1.  Faça um Fork do projeto
2.  Crie uma Branch para sua Feature (`git checkout -b feature/MinhaFeature`)
3.  Faça o Commit (`git commit -m 'Adicionando nova feature'`)
4.  Faça o Push (`git push origin feature/MinhaFeature`)
5.  Abra um Pull Request
