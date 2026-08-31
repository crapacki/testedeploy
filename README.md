# ABV CRM

CRM interno para a equipe de vendas da ABV. Gerencia os leads/clientes capturados pela automacao de
WhatsApp (n8n), com pipeline visual, ficha de cliente com historico de conversa, notas internas e
dashboard de metricas.

## Stack

- PHP 8.1+ puro (sem framework), PDO (`pdo_pgsql`)
- PostgreSQL do Supabase (conexao direta via Postgres, sem depender da REST API)
- Tailwind CSS (via CDN) + Chart.js para os graficos do dashboard
- Sem build step, sem Composer — basta apontar um servidor PHP para a pasta `public/`

## Estrutura

```
config/     configuracao (.env loader, constantes)
src/        classes de dominio (Auth, Database, repositorios) e layout
public/     document root: paginas e assets publicos
  api/      endpoints AJAX (ex.: atualizar estagio no Kanban)
sql/        migrations versionadas em SQL (espelham o que foi aplicado no Supabase)
```

## Banco de dados

O CRM usa o projeto Supabase **ABV** e a tabela `customers` que ja existe e e alimentada pela
automacao de vendas via WhatsApp/n8n (colunas como `prospect_stage`, `followup`, `payment_url`, etc).
**O schema dessa tabela nao e alterado** para nao quebrar a automacao existente.

Foram adicionadas apenas tabelas novas (ver `sql/`):

- `app_users` — contas da equipe que acessam o CRM
- `customer_notes` — anotacoes internas por cliente
- `stage_history` — historico de mudancas de estagio no funil
- `login_attempts` — controle de tentativas de login (protecao contra forca bruta)

Se precisar recriar essas tabelas em outro projeto Supabase, rode os arquivos de `sql/` em ordem.

## Configuracao

1. Copie `.env.example` para `.env`.
2. Preencha os dados de conexao com o Postgres do Supabase (`Project Settings > Database >
   Connection string`). Recomenda-se usar o **Session pooler**, que e compativel com IPv4 —
   a conexao direta (`db.<ref>.supabase.co`) exige IPv6 nativo por parte do seu servidor.
3. Gere um `APP_SECRET` aleatorio (ex.: `openssl rand -hex 32`).

## Rodando localmente

```bash
php -S localhost:8000 -t public
```

Acesse `http://localhost:8000`. Como ainda nao existe nenhum usuario, a aplicacao redireciona
automaticamente para a tela de configuracao inicial (`/setup.php`), onde voce cria a primeira
conta de administrador. Depois disso, novos usuarios sao criados pela tela **Usuarios** (menu
lateral, visivel apenas para administradores).

## Deploy em producao

- Aponte o document root do servidor (Apache/Nginx) para a pasta `public/`.
- Garanta que a extensao `pdo_pgsql` esteja habilitada no PHP.
- Configure as variaveis de ambiente do `.env` no servidor (nunca versione o `.env`).
- Sirva a aplicacao sob HTTPS — os cookies de sessao sao marcados como `Secure` automaticamente
  quando a requisicao chega via HTTPS.

## Funcionalidades

- **Dashboard** — KPIs (total de clientes, associados/conversao, follow-ups pendentes, pagamentos
  em aberto) e graficos (distribuicao por estagio, clientes mais engajados no WhatsApp).
- **Pipeline (Kanban)** — colunas por estagio do funil, com drag-and-drop para mover clientes entre
  estagios (grava historico em `stage_history`).
- **Clientes** — busca e filtros (nome, empresa, telefone, e-mail, CNPJ, estagio, follow-up
  pendente) e ficha de detalhe com dados cadastrais, historico de conversa do WhatsApp, notas
  internas da equipe e historico de mudancas de estagio.
- **Usuarios** (admin) — criacao de contas da equipe, ativar/desativar e redefinir senha.

## Seguranca

- Senhas com hash `bcrypt` (`password_hash`/`password_verify`).
- Protecao contra CSRF em todos os formularios e endpoints de API.
- Bloqueio temporario de login apos 5 tentativas invalidas em 10 minutos.
- Sessao regenerada no login, cookies `HttpOnly` + `SameSite=Lax` (+ `Secure` em HTTPS).
- Todas as consultas usam *prepared statements* (PDO) — sem concatenacao de SQL.
- Saida sempre escapada (`htmlspecialchars`) para evitar XSS.
