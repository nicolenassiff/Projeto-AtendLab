# AtendeLab

Sistema de Controle de Atendimentos Acadêmicos, desenvolvido na disciplina de Fábrica de Software (Engenharia de Software).

O AtendeLab permite que uma instituição registre e acompanhe atendimentos prestados a pessoas (alunos, principalmente), organizados por tipo de atendimento e com histórico preservado (nada é excluído fisicamente — os registros são inativados).

## Tecnologias utilizadas
- PHP 8.x (sem framework, MVC simples feito à mão)
- MySQL + PDO
- Sessões nativas do PHP para autenticação
- HTML, CSS e Bootstrap 5 (+ Bootstrap Icons)
- JavaScript (Fetch API), sem frameworks front-end
- Git e GitHub

## Arquitetura do sistema

O PHP é responsável por **renderizar as páginas** (views) e o JavaScript é responsável por **buscar e gravar dados**.

Fluxo de uma ação típica (ex: carregar a lista de pessoas):

```
Navegador
  -> ?controller=frontend&action=pessoas       (abre a página)
  -> public/index.php -> routes.php
  -> exigirAutenticacao()                      (Middleware/auth.php)
  -> FrontendController::pessoas()
  -> app/Views/pessoas/index.php               (HTML + <script>)
  -> public/assets/js/api.js                   (fetch)
  -> ?controller=pessoas&action=listar          (JSON)
  -> routes.php -> PessoasController::listar()
  -> PDO -> banco atendelab
  -> JSON
  -> JavaScript atualiza a tabela na tela
```

## Estrutura do projeto

```
atendelab/
├── app/
│   ├── Controllers/
│   │   ├── AuthController.php          # login, logout, sessão, dashboard
│   │   ├── DashboardController.php     # indicadores e listas do dashboard
│   │   ├── FrontendController.php      # abre as páginas (views) dos módulos
│   │   ├── PessoasController.php       # CRUD de pessoas atendidas
│   │   ├── TiposAtendimentosController.php
│   │   ├── AtendimentosController.php
│   │   └── UsuariosController.php
│   ├── Middleware/
│   │   └── auth.php                    # sessão + exigirAutenticacao()
│   └── Views/
│       ├── auth/login.php
│       ├── dashboard/index.php
│       ├── pessoas/index.php
│       ├── tipos-atendimentos/index.php
│       ├── atendimentos/index.php
│       ├── usuarios/index.php
│       └── layouts/ (header.php, footer.php, config-view.php)
├── config/database.php                 # conexão PDO
├── database/atendelab.sql              # schema + dados de exemplo
├── public/
│   ├── index.php                       # front controller (chama routes.php)
│   └── assets/{css/style.css, js/api.js}
└── routes.php                          # roteador central (?controller=&action=)
```

## Perfis de usuário e permissões

O campo `perfil` do usuário aceita três valores: **`admin`**, **`atendente`** e **`aluno`**. Cada tela e cada endpoint valida o perfil antes de permitir uma ação — a interface esconde os botões que o usuário não pode usar, e o backend recusa a chamada mesmo que a pessoa tente acessar a rota diretamente.

| Módulo | Admin | Atendente | Aluno |
|---|---|---|---|
| **Dashboard** | Vê todos os indicadores e todos os atendimentos nas tabelas de próximos/últimos atendimentos | Vê os indicadores; nas tabelas, só os atendimentos pelos quais é responsável | Não vê os cards de Pessoas/Tipos; nas tabelas, só os atendimentos da própria pessoa vinculada |
| **Pessoas** | Cria, edita, inativa e reativa | Só visualiza (sem botões de ação) | Sem acesso — redirecionado para Atendimentos |
| **Tipos de atendimento** | Cria, edita, inativa, reativa e exclui | Cria e edita; não pode inativar/reativar/excluir | Sem acesso — redirecionado para Atendimentos |
| **Atendimentos** | Vê todos, cria, edita e altera status | Vê todos, cria, edita e altera status | Vê só os próprios atendimentos, sem botões de ação (somente leitura) |
| **Usuários** | Cria, edita, inativa e reativa | Sem acesso ao menu (aparece só para admin) | Sem acesso ao menu |

## Rotas/endpoints principais

Todas as rotas passam por `?controller=X&action=Y` em `routes.php`. Páginas visuais usam `controller=frontend`; os módulos de dados usam `controller=pessoas`, `tipos`, `atendimentos`, `usuarios` ou `dashboard`.

| Finalidade | URL |
|---|---|
| Login | `?controller=auth&action=login` |
| Autenticar | `?controller=auth&action=entrar` (POST) |
| Dashboard | `?controller=auth&action=dashboard` |
| Resumo do dashboard (JSON) | `?controller=dashboard&action=resumo` |
| Logout | `?controller=auth&action=logout` |
| Tela de Pessoas | `?controller=frontend&action=pessoas` |
| Tela de Tipos | `?controller=frontend&action=tipos` |
| Tela de Atendimentos | `?controller=frontend&action=atendimentos` |
| Tela de Usuários | `?controller=frontend&action=usuarios` |
| Listar pessoas (JSON) | `?controller=pessoas&action=listar` |
| Listar tipos (JSON) | `?controller=tipos&action=listar` |
| Listar atendimentos (JSON) | `?controller=atendimentos&action=listar` |
| Listar usuários (JSON) | `?controller=usuarios&action=listar` |

## Funcionalidades implementadas
- Login com sessão, mensagens de erro específicas (usuário não encontrado, usuário inativo, e-mail/senha inválidos) e logout seguro (regenera a sessão)
- Middleware de autenticação protegendo todas as rotas internas (`exigirAutenticacao()`)
- Dashboard com indicadores (pessoas, tipos e atendimentos cadastrados), tabela de **próximos atendimentos** (próximos 7 dias) e tabela de **últimos atendimentos** (últimos 5, com data já passada), ambas filtradas conforme o perfil de quem está logado
- CRUD de Pessoas atendidas, com inativação/reativação preservando histórico
- CRUD de Tipos de atendimento, com inativação/reativação/exclusão
- CRUD de Atendimentos, com alteração de status (`aberto` → `em_andamento` → `concluido`, com observação final obrigatória ao concluir) e responsável sempre atribuído pela sessão
- CRUD de Usuários (cadastro, edição, inativação/reativação), restrito ao perfil `admin`
- Controle de acesso por perfil (`admin` / `atendente` / `aluno`) em todos os módulos, tanto na interface (botões escondidos) quanto no backend (endpoints validam o perfil)
- Integração 100% via `fetch`/JSON entre as views PHP e os controllers, sem reload de página

## Funcionalidades previstas (ainda não implementadas)
- **Página pública**: hoje, acessar o sistema sem parâmetros já cai direto na tela de login; não existe uma landing page institucional antes disso.
- **Relatórios**: previsto no escopo da disciplina, mas ainda sem controller, rota, tela ou especificação de dados/filtros definida.

## Como executar localmente
1. Clonar o repositório.
2. Colocar a pasta no `htdocs` do XAMPP.
3. Iniciar Apache e MySQL.
4. Criar o banco `atendelab`.
5. Importar o script `database/atendelab.sql`.
6. Conferir se `config/database.php` aponta para o banco `atendelab` (host, usuário e senha do MySQL local).
7. Acessar `http://localhost/atendelab/public/`.

## Fluxo de autenticação
1. Acesse a tela de login (`?controller=auth&action=login`).
2. Informe e-mail e senha.
3. O backend valida, nesta ordem: usuário existe → usuário está ativo → senha confere. Cada falha mostra uma mensagem específica.
4. Após autenticar, a sessão é regenerada e o sistema redireciona para o dashboard.
5. Páginas e endpoints internos exigem sessão ativa; sem login, o acesso redireciona de volta para a tela de login.
6. Para encerrar a sessão, clique em "Sair".

## Usuário de teste
- E-mail: `admin@atendelab.com`
- Senha: `123456`
- Perfil: `admin` (acesso completo a todos os módulos)
