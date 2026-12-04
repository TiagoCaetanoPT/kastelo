K'astelo — Karaté Leiria (karateleiria.pt)Manual Técnico Completo de Arquitetura, Instalação, Deploy em VPS e ManutençãoPlataforma web oficial da K'astelo — Karaté Leiria, desenvolvida para unificar o website institucional do clube com um sistema completo de CRM, Gestão Técnica de Treinos, Folha de Chamada, Graduações, Controlo Financeiro, Portal do Praticante e Automação WhatsApp.Direção Técnica: Treinador Tiago Caetano (Grau I IPDJ)Enquadramento Institucional: FNK-P (Federação Nacional de Karaté - Portugal) & ANAM (Associação Nacional de Artes Marciais)Domínio Oficial: https://karateleiria.ptContacto Técnico / Admin: tiago.o.caetano@gmail.com | WhatsApp: +351 917 271 029ÍndiceVisão Geral & Funcionalidades por PerfilStack Tecnológica & Estrutura de PastasGuia de Variáveis de Ambiente (.env) — Local vs. ProduçãoInstalação Local no Windows (Laragon)Configuração de E-mail (SMTP Gmail)Configuração do WhatsApp (Evolution API)Gestão de Utilizadores, Perfis & Recuperação de AcessoDeploy Completo em Produção (VPS Ubuntu + Nginx + SSL)Tarefas Agendadas (Cron), Filas e BackupsResolução de Problemas Comuns (Troubleshooting)1. Visão Geral & Funcionalidades por PerfilO sistema está dividido entre a zona pública (acessível a qualquer visitante em /) e a área reservada (/login $\rightarrow$ /dashboard), protegida pelo middleware CheckRole com 4 perfis distintos:Funcionalidade / MódulodiretortreinadoradministrativoalunoPortal Institucional Público (Home.vue)PúblicoPúblicoPúblicoPúblicoCRM & Pipeline de Aulas ExperimentaisTotal—Total—Fichas de Praticantes (Ativos & Inativos)TotalConsulta / Edição TécnicaTotalApenas a própria fichaFolha de Chamada & Histórico de PresençasTotalTotal—Apenas o próprio históricoBiblioteca de Planos Técnicos de TreinoTotalTotal——Exames de Graduação & Evolução de CintosTotalConsultaTotalApenas as próprias graduaçõesFinanceiro (Mensalidades, Isenções & Recibos PDF)Total—TotalConsulta & Download dos seus recibosGestão de Polos / Locais de TreinoTotal (inclui apagar)—Criar / Editar—Gestão de Grupos WhatsApp (Evolution API)Total—Total—A Minha Conta (PerfilController)Nome, E-mail, PasswordNome, E-mail, PasswordNome, E-mail, PasswordContactos, Morada, Faturação, Password2. Stack Tecnológica & Estrutura de PastasBackend: PHP 8.2+ & Laravel 11Frontend: Vue 3 (Composition API) + Inertia.js + Tailwind CSS v3Base de Dados: MySQL 8.0+ / MariaDB 10.6+ (Schema normalizado)Servidor Web Local: Laragon (Windows)Servidor Web Produção: Nginx + PHP-FPM + Certbot (SSL Let's Encrypt)Integrações Externas:Gmail SMTP (envio de e-mails transacionais e recuperação de password)Evolution API v2 (WhatsApp automático para notificações e gestão de grupos)kastelo/
├── app/
│   ├── Console/Commands/
│   │   └── ResetMensalidadesMensais.php   # Comando mensal de abertura de cobranças
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AlunoController.php        # CRUD praticantes, arquivo/reativação e conversão de leads
│   │   │   ├── DojoController.php         # Dashboard principal por perfil e exportação CSV
│   │   │   ├── FinanceiroController.php   # Pagamentos mensais, isenções e upload/download de recibos PDF
│   │   │   ├── GraduacaoController.php    # Gestão de cintos/graduações e histórico
│   │   │   ├── PerfilController.php       # Edição de dados pessoais e alteração de password
│   │   │   ├── PoloController.php         # Gestão centralizada dos locais de treino
│   │   │   ├── TreinoController.php       # Sessões de treino, folha de chamada e planos técnicos
│   │   │   └── WhatsappController.php     # Sincronização e gestão de grupos WhatsApp
│   │   └── Middleware/
│   │       ├── CheckRole.php              # Bloqueio de rotas por perfil (role)
│   │       └── HandleInertiaRequests.php  # Partilha global de auth, flash messages e erros
│   ├── Models/                            # Aluno, User, Polo, Graduacao, SessaoTreino, Presenca, PlanoTreino, PagamentoMensal, PedidoExperimental, WhatsappGrupo
│   └── Services/
│       └── EvolutionService.php           # Cliente HTTP para a Evolution API (WhatsApp)
├── config/
│   └── services.php                       # Mapeamento das credenciais da Evolution API
├── database/
│   ├── migrations/                        # Histórico completo da estrutura relacional
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── DojoDemoSeeder.php             # Dados realistas de teste (alunos, dívidas, leads)
│       └── PlanoTreinoSeeder.php          # Biblioteca inicial de planos técnicos
├── public/
│   ├── assets/img/                        # Logótipos e imagens públicas
│   └── build/                             # Assets compilados pelo Vite (gerado via npm run build)
├── resources/
│   ├── css/
│   │   ├── app.css                        # Diretivas Tailwind v3 + utilitários
│   │   └── kastelo.css                    # Estilos institucionais (acordeão FAQ, selo Hanko, animações)
│   ├── js/
│   │   ├── Components/Dojo/               # Componentes modulares do CRM, Chamada, Financeiro, Polos, WhatsApp
│   │   ├── Composables/                   # useCrmMetrics, useCrmMenuCustomization, useDojoHelpers, useToast
│   │   └── Pages/                         # Home.vue (Landing Page), Dashboard.vue, Auth/*, Profile/*
│   └── views/
│       └── app.blade.php                  # Template raiz Inertia + Google Fonts (Space Grotesk & Plus Jakarta Sans)
└── routes/
    ├── web.php                            # Rotas públicas e autenticadas protegidas por CheckRole
    └── auth.php                           # Rotas de login, logout e recuperação de password
3. Guia de Variáveis de Ambiente (.env) — Local vs. ProduçãoAVISO DE SEGURANÇA: Nunca faças commit do ficheiro .env para o GitHub. Guarda uma cópia segura das chaves no teu gestor de passwords.Abaixo está a referência documentada de todas as variáveis usadas no projeto, comparando o ambiente local (Laragon) e o servidor final (VPS):# =========================================================================
# 1. IDENTIFICAÇÃO E URL DA APLICAÇÃO
# =========================================================================
APP_NAME="K'ASTELO - Karaté Leiria"
APP_ENV=local                                    # Produção: production
APP_KEY=base64:GERAR_COM_PHP_ARTISAN_KEY_GENERATE
APP_DEBUG=true                                   # Produção: false (OBRIGATÓRIO)
APP_URL=http://localhost/kastelo/public          # Produção: https://karateleiria.pt
VITE_APP_NAME="${APP_NAME}"

# =========================================================================
# 2. BASE DE DADOS MYSQL / MARIADB
# =========================================================================
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kastelo_laravel
DB_USERNAME=root                                 # Produção: kastelo_user
DB_PASSWORD=                                     # Produção: PASSWORD_FORTE_AQUI

# =========================================================================
# 3. SESSÕES, CACHE E FILAS
# =========================================================================
SESSION_DRIVER=database                          # Se der erro de login em subpasta local, usar: file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null                              # Produção: karateleiria.pt

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database

# =========================================================================
# 4. WHATSAPP — EVOLUTION API
# =========================================================================
# Variáveis principais lidas por config/services.php e EvolutionService.php:
EVOLUTION_API_URL=http://localhost:8080          # Produção: http://127.0.0.1:8080 (se correr na mesma VPS)
EVOLUTION_INSTANCE=kastelo
EVOLUTION_API_KEY="625517CA3F7D-4343-B1AE-EE75E85127E0"
EVOLUTION_MOCK=false                             # true = simula envios no log sem precisar da API ligada

# Variáveis legadas / auxiliares de notificação direta:
EVO_ATIVO=true
EVO_URL=http://127.0.0.1:8080/message/sendText/kastelo
EVO_API_KEY=KasteloKarate2026
TREINADOR_WHATSAPP=351917271029

# =========================================================================
# 5. ENVIO DE E-MAILS (SMTP GMAIL)
# =========================================================================
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=tiago.o.caetano@gmail.com
MAIL_PASSWORD=SUA_APP_PASSWORD_16_LETRAS         # Gerada em myaccount.google.com -> Palavras-passe de aplicações
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="tiago.o.caetano@gmail.com"
MAIL_FROM_NAME="${APP_NAME}"
Nota sobre config/services.php: Garante que o ficheiro config/services.php contém o mapeamento da Evolution API para que o comando php artisan config:cache em produção funcione sem perder as variáveis:'evolution' => [
    'url'      => env('EVOLUTION_API_URL', 'http://localhost:8080'),
    'instance' => env('EVOLUTION_INSTANCE', 'kastelo'),
    'key'      => env('EVOLUTION_API_KEY', ''),
],
4. Instalação Local no Windows (Laragon)Caso precises de reinstalar o projeto do zero num computador novo:Pré-requisitos no Laragon:PHP 8.2 ou superiorMySQL 8.0 ou MariaDBNode.js 18+ & NPMComposerClonar o repositório na pasta www do Laragon:cd C:\laragon\www
git clone https://github.com/tiagocaetanopt/kastelo.git
cd kastelo
Instalar dependências PHP e JavaScript:composer install
npm install
Criar a base de dados e configurar .env:Cria a base de dados kastelo_laravel no HeidiSQL (collation utf8mb4_unicode_ci).Copia .env.example para .env, ajusta as variáveis conforme a Secção 3 e gera a chave:cp .env.example .env
php artisan key:generate
Executar as Migrations (e Seeders se for ambiente de testes):php artisan migrate
# Opcional (apenas para ambiente de testes com dados fictícios):
# php artisan db:seed --class=DojoDemoSeeder
# php artisan db:seed --class=PlanoTreinoSeeder
Criar o link simbólico de armazenamento (para recibos PDF e uploads):php artisan storage:link
Compilar o frontend (Vue + Tailwind):npm run build
(Durante desenvolvimento ativo, podes usar npm run dev num terminal separado).Aceder no navegador:Recomendado (Virtual Host Laragon): http://kastelo.testAlternativa por subpasta: http://localhost/kastelo/public5. Configuração de E-mail (SMTP Gmail)O Gmail não aceita a palavra-passe normal da conta em aplicações externas. Se mudares de conta ou revogares a chave no futuro:Acede a myaccount.google.com com tiago.o.caetano@gmail.com.Vai a Segurança e confirma que a Verificação em dois passos (2FA) está ativa.Pesquisa por Palavras-passe de aplicações (App Passwords).Cria uma nova chave com o nome Kastelo Laravel e copia o código de 16 letras.Cola esse código sem espaços na variável MAIL_PASSWORD do ficheiro .env.Limpa a cache e testa o envio no terminal:php artisan config:clear
php artisan tinker
Dentro do Tinker, executa:\Illuminate\Support\Facades\Mail::raw("Teste SMTP K'astelo", function ($m) {
    $m->to('tiago.o.caetano@gmail.com')->subject('Teste Laravel');
});
6. Configuração do WhatsApp (Evolution API)A plataforma comunica com a Evolution API para enviar notificações de novos pedidos de aula experimental e gerir membros dos grupos de WhatsApp do Dojo.Como arrancar a Evolution API:Via Docker (Recomendado na VPS):docker compose up -d
Via Node.js local (Windows / Laragon):cd C:\laragon\bin\evolution-api
npm run start:prod
Como ligar o número de WhatsApp:Acede ao gestor da Evolution API: http://localhost:8080/manager (ou no domínio/porta configurada na VPS).Faz login com a AUTHENTICATION_API_KEY definida no .env da Evolution API.Cria (ou abre) a instância com o nome exato kastelo.Copia o Token / API Key da instância e confirma que coincide com EVOLUTION_API_KEY no .env do Laravel.Clica em Connect / Get QR Code e lê o código no telemóvel em WhatsApp $\rightarrow$ Dispositivos associados $\rightarrow$ Associar dispositivo.Quando o estado estiver CONNECTED, entra no CRM do site $\rightarrow$ separador Grupos WhatsApp $\rightarrow$ clica em Sincronizar Grupos do WhatsApp.7. Gestão de Utilizadores, Perfis & Recuperação de AcessoCriar ou redefinir a tua conta de Diretor via Terminal (tinker)Se algum dia perderes o acesso ao painel, entra na pasta do projeto via SSH/Terminal e executa:php artisan tinker
\App\Models\User::updateOrCreate(
    ['email' => 'tiago.o.caetano@gmail.com'],
    [
        'name' => 'Tiago Caetano',
        'password' => bcrypt('NovaPasswordSegura2026!'),
        'role' => 'diretor',
        'email_verified_at' => now(),
    ]
);
Criar contas para outros Treinadores ou Administrativos\App\Models\User::create([
    'name' => 'Nome do Treinador',
    'email' => 'treinador@karateleiria.pt',
    'password' => bcrypt('PasswordTemporaria123!'),
    'role' => 'treinador', // Opções: 'diretor', 'treinador', 'administrativo', 'aluno'
    'email_verified_at' => now(),
]);
Nota sobre Contas de Alunos: Sempre que um aluno é inscrito no CRM (ou convertido a partir de uma Aula Experimental), o sistema cria automaticamente um utilizador com role = 'aluno' e associa-o à ficha (user_id). Caso existam alunos antigos sem utilizador associado, podes gerá-los em lote:php artisan tinker --execute="\App\Models\Aluno::whereNull('user_id')->each(function(\$a) { \$slug = \Illuminate\Support\Str::slug(\$a->nome, '.') ?: 'atleta'; \$email = \$slug . '@aluno.karateleiria.pt'; \$i = 2; while (\App\Models\User::where('email', \$email)->exists()) { \$email = \$slug . \$i . '@aluno.karateleiria.pt'; \$i++; } \$u = \App\Models\User::create(['name' => \$a->nome, 'email' => \$email, 'password' => bcrypt('KasteloAluno2026!'), 'role' => 'aluno', 'email_verified_at' => now()]); \$a->update(['user_id' => \$u->id]); echo \$a->nome . ' -> ' . \$email . PHP_EOL; });"
8. Deploy Completo em Produção (VPS Ubuntu + Nginx + SSL)Passo a passo exato para colocar o projeto online no domínio karateleiria.pt numa VPS Ubuntu 24.04 LTS limpa:Passo 1: Preparar o Servidor (Ubuntu 24.04)Liga-te por SSH à VPS e instala Nginx, PHP 8.3, MySQL, Composer e Node.js:sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mysql-server unzip git curl supervisor certbot python3-certbot-nginx

# Instalar PHP 8.3 e extensões exigidas pelo Laravel
sudo apt install -y php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-bcmath php8.3-curl php8.3-zip php8.3-intl php8.3-gd

# Instalar Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Instalar Node.js 20 LTS
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
Passo 2: Configurar Firewall (UFW)sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
Passo 3: Criar Base de Dados MySQL na VPSsudo mysql
Dentro do prompt do MySQL:CREATE DATABASE kastelo_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'kastelo_user'@'localhost' IDENTIFIED BY 'COLOCA_AQUI_UMA_PASSWORD_FORTE';
GRANT ALL PRIVILEGES ON kastelo_laravel.* TO 'kastelo_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
Passo 4: Clonar o Projeto e Compilarcd /var/www
sudo git clone https://github.com/tiagocaetanopt/kastelo.git kastelo
sudo chown -R $USER:www-data /var/www/kastelo
cd /var/www/kastelo

composer install --no-dev --optimize-autoloader
npm install
npm run build

cp .env.example .env
php artisan key:generate
Edita o ficheiro /var/www/kastelo/.env com nano .env e define:APP_ENV=productionAPP_DEBUG=falseAPP_URL=https://karateleiria.ptDB_DATABASE=kastelo_laravel, DB_USERNAME=kastelo_user e DB_PASSWORD=...As credenciais SMTP do Gmail e da Evolution API.Executa as migrations, cria o link de storage e aplica as permissões corretas:php artisan migrate --force
php artisan storage:link
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
Passo 5: Configurar o Nginx (karateleiria.pt)Cria o ficheiro de configuração do site:sudo nano /etc/nginx/sites-available/karateleiria.pt
Cola esta configuração (aponta diretamente para /var/www/kastelo/public, eliminando qualquer necessidade de .htaccess ou /public no URL):server {
    listen 80;
    server_name karateleiria.pt www.karateleiria.pt;
    root /var/www/kastelo/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    client_max_body_size 20M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
Ativa o site, valida o Nginx e gera o certificado HTTPS (SSL gratuito):sudo ln -s /etc/nginx/sites-available/karateleiria.pt /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx

# Gerar certificado SSL automático (após apontar o DNS A do domínio para o IP da VPS)
sudo certbot --nginx -d karateleiria.pt -d www.karateleiria.pt
Passo 6: Otimizar Cache de Produçãocd /var/www/kastelo
php artisan optimize
Como atualizar o site no futuro após fazeres git pushSempre que alterares código no teu PC e enviares para o GitHub, basta correr na VPS:cd /var/www/kastelo
git pull origin main
composer install --no-dev --optimize-autoloader
npm install && npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
9. Tarefas Agendadas (Cron), Filas e Backups1. Agendador do Laravel (Scheduler / Reset Mensal de Mensalidades)Para que o comando ResetMensalidadesMensais e tarefas agendadas corram automaticamente, adiciona o Cron do Laravel na VPS:sudo crontab -u www-data -e
Adiciona esta linha no final:* * * * * cd /var/www/kastelo && php artisan schedule:run >> /dev/null 2>&1
2. Backup Automático Diário da Base de Dados e Recibos PDFCria um script simples /usr/local/bin/backup-kastelo.sh para guardar cópias diárias do MySQL e da pasta storage/app (onde ficam os recibos PDF):#!/bin/bash
DATA=$(date +%Y-%m-%d_%H-%M)
BACKUP_DIR="/var/backups/kastelo"
mkdir -p "$BACKUP_DIR"

mysqldump -u kastelo_user -p'SUA_PASSWORD_BD' kastelo_laravel | gzip > "$BACKUP_DIR/db_$DATA.sql.gz"
tar -czf "$BACKUP_DIR/storage_$DATA.tar.gz" -C /var/www/kastelo/storage/app .

# Manter apenas os últimos 30 dias de backups
find "$BACKUP_DIR" -type f -mtime +30 -delete
10. Resolução de Problemas Comuns (Troubleshooting)Erro Vite manifest not found at .../public/build/manifest.json:Causa: Os ficheiros Vue/Tailwind ainda não foram compilados.Solução: Corre npm install && npm run build na raiz do projeto. Se existir o ficheiro public/hot de uma sessão npm run dev interrompida, apaga public/hot.Página em branco ou JSON cru ({"component":"Auth/Login"...}) ao fazer login:Causa: Cache de configuração desatualizada ou conflito de APP_URL / SESSION_PATH quando acedido em subpasta local.Solução: Confirma que APP_URL no .env corresponde exatamente ao endereço no navegador, limpa a cache com php artisan optimize:clear e testa numa janela anónima.Erro URI must include a scheme and host ou 401 Unauthorized na Evolution API:Causa: EVOLUTION_API_URL sem http:// ou EVOLUTION_API_KEY diferente do token da instância kastelo.Solução: Coloca a chave exata entre aspas duplas no .env (EVOLUTION_API_KEY="..."), confirma config/services.php e corre php artisan config:clear.Erro 500 ou falha de escrita em produção após git pull:Causa: Permissões de pasta pertencentes a root em vez de www-data.Solução: Corre sudo chown -R www-data:www-data /var/www/kastelo/storage /var/www/kastelo/bootstrap/cache.Licença & DireitosSoftware proprietário desenvolvido exclusivamente para a K'astelo — Karaté Leiria (karateleiria.pt). Todos os direitos reservados.