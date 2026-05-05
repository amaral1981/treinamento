<?php
$assetVer = [
  'css' => @filemtime(__DIR__ . '/css/style.css') ?: '1',
  'js' => @filemtime(__DIR__ . '/js/app.js') ?: '1',
];
$appBasePath = '';
if (!empty($_SERVER['SCRIPT_NAME'])) {
    $d = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    if ($d !== '/' && $d !== '.' && $d !== '') {
        $appBasePath = trim($d, '/');
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta
      name="app-base-path"
      content="<?php echo htmlspecialchars($appBasePath, ENT_QUOTES, 'UTF-8'); ?>"
    />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1.0, viewport-fit=cover"
    />
    <meta name="theme-color" content="#141820" />
    <meta name="mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
    <title>Brothers Company de Jiu Jitsu — Controle de cadastros</title>
    <link rel="icon" href="images/icon-192.png" sizes="192x192" type="image/png" />
    <link rel="manifest" href="manifest.webmanifest" />
    <link rel="apple-touch-icon" href="images/icon-192.png" sizes="180x180" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,600;0,9..40,700;1,9..40,400&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="css/style.css?v=<?php echo htmlspecialchars((string) $assetVer['css'], ENT_QUOTES, 'UTF-8'); ?>" />
  </head>
  <body>
    <header class="app-header">
      <button type="button" class="logo" id="btn-home" style="background: none; border: none; cursor: pointer; font: inherit">
        Equipe <span>BJJ</span> — Cadastros
      </button>
      <div class="header-actions">
        <span class="badge-filial" id="header-user"></span>

        <details class="nav-dropdown" id="nav-dd-aluno">
          <summary class="nav-dropdown-trigger btn btn-ghost btn-sm">Sou aluno</summary>
          <div class="nav-dropdown-panel" role="menu">
            <button type="button" class="nav-dropdown-item" id="menu-aluno-consultar" role="menuitem">
              Consultar cadastro e histórico
            </button>
            <button type="button" class="nav-dropdown-item" id="menu-aluno-novo" role="menuitem">
              Novo cadastro (formulário)
            </button>
          </div>
        </details>

        <details class="nav-dropdown" id="nav-dd-equipe">
          <summary class="nav-dropdown-trigger btn btn-ghost btn-sm">Área da unidade</summary>
          <div class="nav-dropdown-panel" role="menu">
            <div id="equipe-panel-guest" class="nav-dd-subpanel">
              <button type="button" class="nav-dropdown-item" id="menu-equipe-entrar" role="menuitem">
                Entrar (professor ou auxiliar)
              </button>
            </div>
            <div id="equipe-panel-staff" class="nav-dd-subpanel" hidden>
              <button type="button" class="nav-dropdown-item" id="menu-equipe-alunos" role="menuitem">
                Alunos da filial
              </button>
              <button type="button" class="nav-dropdown-item" id="menu-equipe-reunioes" role="menuitem">
                Reuniões online
              </button>
              <button type="button" class="nav-dropdown-item" id="menu-equipe-ponto" role="menuitem">
                Registrar ponto (selfie)
              </button>
            </div>
          </div>
        </details>

        <details class="nav-dropdown header-nav--matriz" id="nav-dd-matriz">
          <summary class="nav-dropdown-trigger btn btn-ghost btn-sm">Gestão da matriz</summary>
          <div class="nav-dropdown-panel" role="menu">
            <div id="matriz-panel-guest" class="nav-dd-subpanel">
              <button type="button" class="nav-dropdown-item" id="menu-matriz-entrar" role="menuitem">
                Entrar como administrador
              </button>
            </div>
            <div id="matriz-panel-admin" class="nav-dd-subpanel" hidden>
              <button type="button" class="nav-dropdown-item" id="menu-matriz-filiais" role="menuitem">
                Filiais, professores e auxiliares
              </button>
              <button type="button" class="nav-dropdown-item" id="menu-matriz-posicao" role="menuitem">
                Posição do dia (todas as filiais)
              </button>
              <button type="button" class="nav-dropdown-item" id="menu-matriz-registros" role="menuitem">
                Registros de ponto (todas as filiais)
              </button>
            </div>
          </div>
        </details>

        <button
          type="button"
          class="btn btn-primary btn-sm"
          id="btn-logout"
          style="display: none"
        >
          Sair
        </button>
      </div>
    </header>

    <main>
      <section id="view-home" class="view active">
        <h1>Controle de cadastro por filial</h1>
        <p class="subtitle" style="margin-top: -0.35rem; color: var(--accent); font-weight: 700">
          De Manaus para o mundo
        </p>
        <p class="subtitle">
          Cada professor gerencia os alunos da sua unidade, confirma ou não
          confirma cadastros e visualiza WhatsApp e Instagram de cada atleta.
          Patrocinadores da filial aparecem na ficha e no formulário público.
        </p>
        <div class="card">
          <h2>Como usar (um menu por tipo de usuário)</h2>
          <ul style="margin: 0; padding-left: 1.25rem; color: var(--muted)">
            <li>
              <strong style="color: var(--text)">Aluno:</strong>
              menu <em>Sou aluno</em> — consultar histórico ou abrir o formulário de novo cadastro (sem login de professor).
            </li>
            <li>
              <strong style="color: var(--text)">Professor ou auxiliar:</strong>
              <em>Área da unidade</em> → Entrar. Depois, no mesmo menu: alunos, reuniões e registro de ponto com selfie.
            </li>
            <li>
              <strong style="color: var(--text)">Administrador da matriz:</strong>
              <em>Gestão da matriz</em> → Entrar. Com a sessão ativa, o mesmo menu reúne filiais, posição do dia e registros de todas as unidades.
            </li>
          </ul>
          <p style="margin-top: 1rem; font-size: 0.9rem; color: var(--muted)">
            <strong>Administrador da matriz (demo):</strong><br />
            <code style="color: var(--accent)">matriz@brotherscompany.com.br</code> /
            <code>matriz2026</code>
            <br /><br />
            <strong>Demonstração (professores):</strong><br />
            <code style="color: var(--accent)">prof.centro@equipe.com</code> /
            <code>demo123</code><br />
            <code style="color: var(--accent)">prof.sul@equipe.com</code> /
            <code>demo123</code>
            <br /><br />
            <strong>Demonstração (auxiliares):</strong><br />
            <code style="color: var(--accent)">aux.centro@equipe.com</code> /
            <code>demo123</code><br />
            <code style="color: var(--accent)">aux.sul@equipe.com</code> /
            <code>demo123</code>
          </p>
        </div>
        <p class="footer-note">
          Dados armazenados no servidor (PHP + SQLite). Use um ambiente com HTTPS em produção.
          <a href="#" id="link-reset-demo">Restaurar dados de exemplo</a>
        </p>
      </section>

      <section id="view-aluno" class="view page-aluno">
        <div class="aluno-hero">
          <p class="aluno-hero-tag">Equipe BJJ</p>
          <h1>Área do aluno</h1>
          <p class="subtitle aluno-hero-lead">
            Espaço dedicado a quem treina conosco: cadastro, consulta do
            histórico com data, status do seu envio e vitrine dos
            patrocinadores e parceiros que apoiam cada unidade.
          </p>
          <div class="aluno-hero-actions">
            <button type="button" class="btn btn-primary" id="btn-aluno-scroll-hist">
              Consultar meu histórico
            </button>
            <button type="button" class="btn btn-ghost" id="btn-aluno-voltar-home">
              ← Início
            </button>
            <button type="button" class="btn btn-outline btn-sm" id="btn-aluno-ir-cadastro">
              Primeiro cadastro — formulário
            </button>
          </div>
        </div>
        <div class="card" id="aluno-videoaulas-card"></div>

        <div class="aluno-layout">
          <div class="aluno-main">
            <div class="card">
              <h2>Seu cadastro</h2>
              <ol class="aluno-steps">
                <li>
                  Escolha a <strong>filial</strong> no formulário de cadastro e
                  preencha peso, faixa e contatos com atenção.
                </li>
                <li>
                  O envio fica <strong>pendente</strong> até um professor da
                  unidade analisar e confirmar ou não confirmar.
                </li>
                <li>
                  Dúvidas sobre status ou dados fale direto com a recepção ou
                  WhatsApp da sua filial.
                </li>
              </ol>
              <p class="muted" style="margin: 1rem 0 0; font-size: 0.9rem">
                A lista de alunos e aprovações ficam na
                menu <em>Área da unidade</em> (acesso restrito).
              </p>
            </div>

            <div class="card aluno-historico-card">
              <h2>Histórico de cadastro</h2>
              <p class="subtitle" style="font-size: 0.9rem; margin-top: -0.25rem">
                Consulte envios feitos com o mesmo e-mail do formulário. Mostramos
                data do cadastro, filial e status (pendente, confirmado ou não
                confirmado).
              </p>
              <form id="form-hist-cad">
                <div class="grid-2">
                  <div class="form-group">
                    <label for="hist-cad-email">E-mail usado no cadastro</label>
                    <input
                      type="email"
                      id="hist-cad-email"
                      required
                      autocomplete="email"
                      placeholder="seu@email.com"
                    />
                  </div>
                  <div class="form-group">
                    <label for="hist-cad-filial">Filial (opcional)</label>
                    <select id="hist-cad-filial">
                      <option value="">Todas as filiais</option>
                    </select>
                  </div>
                </div>
                <p class="error-msg" id="hist-cad-error" style="display: none"></p>
                <button type="submit" class="btn btn-primary" id="btn-hist-cad">
                  Consultar histórico
                </button>
              </form>
              <div id="hist-cad-result" class="hist-cad-result" aria-live="polite"></div>
            </div>
          </div>
          <aside class="aluno-aside card partners-rail" aria-labelledby="aluno-rail-heading">
            <h2 id="aluno-rail-heading">Parceiros na sua região</h2>
            <p class="partners-rail-lead">
              Destaque comercial — marcas que aparecem nas fichas e no
              formulário de cada filial.
            </p>
            <div id="aluno-partners-rail" class="partners-rail-list"></div>
          </aside>
        </div>

        <section class="partners-showcase" aria-labelledby="partners-heading">
          <div class="partners-showcase-head">
            <h2 id="partners-heading">Patrocinadores &amp; parceiros</h2>
            <p class="subtitle partners-showcase-lead">
              Layout comercial do site: apoie quem investe no tatame e na
              comunidade.
            </p>
          </div>
          <div id="aluno-partners-showcase" class="partners-grid"></div>
        </section>
      </section>

      <section id="view-reunioes" class="view page-reunioes">
        <h1>Reuniões online</h1>
        <p class="subtitle">
          Ao agendar, o sistema monta o aviso para <strong>todos os professores da filial</strong> que tiverem WhatsApp
          cadastrado em <em>Filiais e professores</em>. O envio ao aparelho de cada um é feito pelo WhatsApp (link);
          disparo automático sem abrir o app exige WhatsApp Business API.
        </p>
        <div class="card" id="reunioes-videoaulas-card"></div>
        <div id="reunioes-login-hint" class="card reunioes-gate" style="display: none">
          <p style="margin: 0">
            Para agendar reuniões, entre com a conta da <strong>sua unidade</strong> no menu superior:
            <strong>Área da unidade</strong> → <strong>Entrar (professor ou auxiliar)</strong>.
          </p>
        </div>
        <div id="reunioes-painel" class="reunioes-painel" style="display: none">
          <div
            id="reunioes-banner-aviso"
            class="card reunioes-banner-aviso"
            style="display: none"
            role="status"
            aria-live="polite"
          ></div>
          <div class="card reunioes-wa-card">
            <h2>Seu WhatsApp (lembretes)</h2>
            <p class="muted" style="font-size: 0.9rem; margin-top: -0.25rem">
              Salve o número com DDI (ex.: 5511999998888). Usamos para abrir o WhatsApp com o texto do lembrete.
            </p>
            <form id="form-sessao-whatsapp" class="reunioes-wa-form">
              <div class="form-group" style="max-width: 320px">
                <label for="sessao-whatsapp">WhatsApp</label>
                <input
                  type="text"
                  id="sessao-whatsapp"
                  inputmode="numeric"
                  autocomplete="tel"
                  placeholder="5511999998888"
                />
              </div>
              <p class="error-msg" id="sessao-whatsapp-error" style="display: none"></p>
              <button type="submit" class="btn btn-primary btn-sm">Salvar número</button>
            </form>
          </div>
          <div class="grid-2 reunioes-grid" style="align-items: start">
            <div class="card">
              <h2>Nova reunião</h2>
              <form id="form-reuniao">
                <div class="form-group">
                  <label for="reun-titulo">Título</label>
                  <input type="text" id="reun-titulo" required placeholder="Ex.: Planejamento mensal" />
                </div>
                <div class="form-group">
                  <label for="reun-link">Link da reunião (URL)</label>
                  <input
                    type="url"
                    id="reun-link"
                    required
                    placeholder="https://meet.google.com/..."
                  />
                </div>
                <div class="form-group">
                  <label for="reun-inicio">Data e hora de início</label>
                  <input type="datetime-local" id="reun-inicio" required />
                </div>
                <div class="form-group">
                  <label for="reun-lembrete">Lembrete (minutos antes)</label>
                  <select id="reun-lembrete">
                    <option value="5">5 minutos</option>
                    <option value="10">10 minutos</option>
                    <option value="15" selected>15 minutos</option>
                    <option value="30">30 minutos</option>
                    <option value="60">1 hora</option>
                    <option value="120">2 horas</option>
                  </select>
                </div>
                <p class="error-msg" id="reun-error" style="display: none"></p>
                <button type="submit" class="btn btn-primary">Agendar</button>
              </form>
            </div>
            <div class="card">
              <h2>Próximas reuniões</h2>
              <p class="muted" style="font-size: 0.85rem; margin-top: -0.35rem">
                Cada reunião lista botões de WhatsApp para todos os professores com número na filial. Ative as
                notificações deste aparelho para lembrete no horário (quem estiver logado aqui).
              </p>
              <button type="button" class="btn btn-ghost btn-sm" id="btn-reunioes-notif">
                Permitir notificações neste aparelho
              </button>
              <div id="reunioes-lista" class="reunioes-lista" aria-live="polite"></div>
            </div>
          </div>
        </div>
        <p class="footer-note pwa-hint" id="pwa-install-hint">
          <strong>Instalar como app:</strong> no Chrome ou Edge, use o menu do navegador →
          “Instalar aplicativo” ou “Adicionar à tela inicial” para abrir em tela cheia em qualquer sistema.
        </p>
      </section>

      <section id="view-ponto" class="view page-ponto">
        <h1>Registro de ponto (selfie)</h1>
        <p class="subtitle" id="ponto-subtitle-staff" style="display: none">
          Use a câmera <strong>frontal</strong> no celular. Não abrimos a galeria: a foto vem do vídeo ao vivo ou, se
          o navegador exigir, do fluxo de câmera abaixo.
        </p>
        <p class="subtitle" id="ponto-subtitle-admin" style="display: none">
          Visão geral de todas as unidades. Para registrar, entre como professor ou auxiliar.
        </p>
        <div id="ponto-staff-panel" class="ponto-staff" style="display: none">
          <div class="ponto-video-box">
            <video id="ponto-video" class="ponto-video" playsinline autoplay muted></video>
            <canvas id="ponto-canvas" class="ponto-canvas" aria-hidden="true"></canvas>
          </div>
          <p class="error-msg" id="ponto-camera-error"></p>
          <div id="ponto-fallback-wrap" class="ponto-fallback" style="display: none">
            <label for="ponto-fallback-file" class="muted" style="font-size: 0.9rem"
              >Alternativa (câmera do sistema, sem pastas de fotos antigas no fluxo padrão):</label
            >
            <input
              type="file"
              id="ponto-fallback-file"
              accept="image/*"
              capture="user"
              class="ponto-fallback-input"
            />
          </div>
          <p class="error-msg" id="ponto-envio-error"></p>
          <div class="ponto-actions">
            <button type="button" class="btn btn-primary" id="ponto-btn-registrar">Registrar ponto (selfie)</button>
          </div>
        </div>
        <div id="ponto-admin-hint" class="card" style="display: none; max-width: 640px">
          <p style="margin: 0; font-size: 0.95rem">
            Como <strong>administrador da matriz</strong>, a tabela abaixo lista todos os registros. Professores e
            auxiliares usam <em>Área da unidade</em> → <em>Registrar ponto</em>; a câmera abre com permissão do
            navegador.
          </p>
        </div>
        <h2 style="margin-top: 1.75rem; font-size: 1.15rem">Histórico</h2>
        <div class="table-wrap ponto-tabela">
          <table>
            <thead>
              <tr>
                <th class="ponto-col-foto">Foto</th>
                <th>Filial</th>
                <th>Colaborador</th>
                <th>Data e hora</th>
              </tr>
            </thead>
            <tbody id="tbody-pontos"></tbody>
          </table>
        </div>
        <p class="footer-note" style="margin-top: 1.25rem">
          Em produção, use <strong>HTTPS</strong> para a câmera funcionar no celular. Em teste, use
          <code>localhost</code> ou 127.0.0.1.
        </p>
      </section>

      <section id="view-login" class="view page-login-view">
        <h1>Acesso ao sistema</h1>
        <p class="subtitle">
          Escolha o tipo de conta abaixo. Professores e auxiliares usam um login; administrador da matriz usa outro.
          Depois do login da unidade, o ponto com selfie fica em <strong>Área da unidade</strong> →
          <strong>Registrar ponto</strong>.
        </p>
        <div class="login-tabs-wrap">
          <div class="login-tabs" role="tablist" aria-label="Tipo de login">
            <button type="button" class="login-tab active" id="login-tab-staff" role="tab" aria-selected="true" aria-controls="login-panel-staff">
              Professor ou auxiliar
            </button>
            <button type="button" class="login-tab" id="login-tab-matriz" role="tab" aria-selected="false" aria-controls="login-panel-matriz">
              Administrador da matriz
            </button>
          </div>
          <div class="login-panel-single">
            <div id="login-panel-staff" class="card login-panel" role="tabpanel" aria-labelledby="login-tab-staff">
              <h2 class="login-panel-title">Professor ou auxiliar</h2>
              <p class="muted" style="font-size: 0.85rem; margin-top: -0.25rem">
                E-mail e senha cadastrados na sua filial.
              </p>
              <form id="form-login">
                <div class="form-group">
                  <label for="login-email">E-mail</label>
                  <input type="email" id="login-email" required autocomplete="username" />
                </div>
                <div class="form-group">
                  <label for="login-senha">Senha</label>
                  <input type="password" id="login-senha" required autocomplete="current-password" />
                </div>
                <p class="error-msg" id="login-error"></p>
                <button type="submit" class="btn btn-primary">Entrar</button>
              </form>
            </div>
            <div id="login-panel-matriz" class="card login-panel" role="tabpanel" aria-labelledby="login-tab-matriz" hidden>
              <h2 class="login-panel-title">Administrador da matriz</h2>
              <p class="muted" style="font-size: 0.85rem; margin-top: -0.25rem">
                Gerencia filiais, professores e auxiliares de todas as unidades.
              </p>
              <form id="form-login-matriz">
                <div class="form-group">
                  <label for="login-matriz-email">E-mail</label>
                  <input type="email" id="login-matriz-email" required autocomplete="username" />
                </div>
                <div class="form-group">
                  <label for="login-matriz-senha">Senha</label>
                  <input type="password" id="login-matriz-senha" required autocomplete="current-password" />
                </div>
                <p class="error-msg" id="login-matriz-error"></p>
                <button type="submit" class="btn btn-primary">Entrar</button>
              </form>
            </div>
          </div>
        </div>
      </section>

      <section id="view-lista" class="view">
        <h1>Alunos da filial</h1>
        <p class="subtitle" id="lista-filial-nome"></p>
        <div class="card" id="lista-videoaulas-card"></div>
        <div class="form-group" style="max-width: 220px">
          <label for="filtro-status">Filtrar por status</label>
          <select id="filtro-status">
            <option value="todos">Todos</option>
            <option value="pendente">Pendente</option>
            <option value="aprovado">Confirmado</option>
            <option value="rejeitado">Não confirmado</option>
          </select>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Nome</th>
                <th>Faixa</th>
                <th>Cat. peso</th>
                <th>Peso</th>
                <th>Status</th>
                <th>Cadastro</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="tbody-atletas"></tbody>
          </table>
        </div>
      </section>

      <section id="view-ficha" class="view">
        <div class="nav-inline">
          <button type="button" class="btn btn-ghost btn-sm" id="btn-voltar-lista">
            ← Voltar à lista
          </button>
        </div>
        <div class="layout-ficha">
          <div class="ficha-main">
            <div class="card">
              <h2>Ficha do atleta</h2>
              <h1
                id="ficha-nome"
                style="font-size: 1.35rem; margin-bottom: 0.5rem"
              ></h1>
              <p style="margin: 0 0 1rem">
                <span id="ficha-status" class="status"></span>
              </p>
              <div class="athlete-meta" id="ficha-meta"></div>
              <div id="ficha-docs" class="ficha-docs"></div>
              <div class="social-row" id="ficha-social"></div>
              <div
                id="ficha-acoes"
                style="
                  margin-top: 1.25rem;
                  display: flex;
                  flex-wrap: wrap;
                  gap: 0.5rem;
                "
              ></div>
            </div>
          </div>
          <aside class="sponsor-column">
            <div class="card">
              <h2>Patrocinadores da filial</h2>
              <p
                style="
                  font-size: 0.85rem;
                  color: var(--muted);
                  margin: -0.5rem 0 1rem;
                "
              >
                Espaço para marketing — WhatsApp e Instagram dos apoiadores.
              </p>
              <div id="ficha-patrocinadores"></div>
            </div>
          </aside>
        </div>
      </section>

      <section id="view-admin" class="view page-admin">
        <h1>Filiais, professores e auxiliares</h1>
        <p class="subtitle">
          Cadastre unidades, professores titulares e auxiliares vinculados a um
          professor da filial. Auxiliares usam o mesmo login da área do professor
          para gerenciar alunos da unidade.
        </p>
        <div
          class="card"
          style="max-width: 720px; margin-bottom: 1.5rem; border: 1px solid rgba(201, 162, 39, 0.45)"
        >
          <h2 style="margin-top: 0; font-size: 1.1rem; color: var(--accent)">Tavares Top Team — Controle de Aulas</h2>
          <p class="muted" style="font-size: 0.9rem; margin-top: 0.25rem">
            Cadastro de aulas, check-in e check-out com selfie e horário do servidor, GPS opcional, relatórios e valor por
            hora. Use após fazer login como <strong>administrador da matriz</strong> ou professor (com vínculo
            cadastrado no módulo).
          </p>
          <a class="btn btn-primary" href="tavares/index.html#/admin/aulas" target="_blank" rel="noopener"
            >Abrir Controle de Aulas (nova janela)</a
          >
        </div>
        <div class="grid-2" style="align-items: start">
          <div class="card">
            <h2>Nova filial</h2>
            <form id="form-add-filial">
              <div class="form-group">
                <label for="adm-filial-nome">Nome da unidade</label>
                <input type="text" id="adm-filial-nome" required placeholder="Ex.: Academia Centro" />
              </div>
              <div class="form-group">
                <label for="adm-filial-cidade">Cidade / região</label>
                <input type="text" id="adm-filial-cidade" required placeholder="Ex.: Rio de Janeiro — RJ" />
              </div>
              <button type="submit" class="btn btn-primary">Salvar filial</button>
            </form>
          </div>
          <div class="card">
            <h2>Novo professor</h2>
            <form id="form-add-professor">
              <div class="form-group">
                <label for="adm-prof-filial">Filial</label>
                <select id="adm-prof-filial" required>
                  <option value="">Selecione a filial</option>
                </select>
              </div>
              <div class="form-group">
                <label for="adm-prof-nome">Nome completo</label>
                <input type="text" id="adm-prof-nome" required />
              </div>
              <div class="form-group">
                <label for="adm-prof-email">E-mail (login)</label>
                <input type="email" id="adm-prof-email" required autocomplete="off" />
              </div>
              <div class="form-group">
                <label for="adm-prof-senha">Senha</label>
                <input type="password" id="adm-prof-senha" required minlength="4" autocomplete="new-password" />
              </div>
              <div class="form-group">
                <label for="adm-prof-whatsapp">WhatsApp (opcional, DDI + DDD)</label>
                <input
                  type="text"
                  id="adm-prof-whatsapp"
                  inputmode="numeric"
                  autocomplete="off"
                  placeholder="5511999998888"
                />
              </div>
              <p class="error-msg" id="adm-prof-error"></p>
              <button type="submit" class="btn btn-primary">Salvar professor</button>
            </form>
          </div>
        </div>
        <div class="card" style="margin-top: 1rem">
          <h2>Novo auxiliar de professor</h2>
          <p class="subtitle" style="font-size: 0.9rem; margin-top: -0.25rem">
            Ajuda nas aulas e no mesmo painel de alunos; fica vinculado ao
            professor titular escolhido.
          </p>
          <form id="form-add-auxiliar">
            <div class="grid-2">
              <div class="form-group">
                <label for="adm-aux-filial">Filial</label>
                <select id="adm-aux-filial" required>
                  <option value="">Selecione a filial</option>
                </select>
              </div>
              <div class="form-group">
                <label for="adm-aux-professor">Professor titular</label>
                <select id="adm-aux-professor" required>
                  <option value="">Selecione o professor titular</option>
                </select>
              </div>
              <div class="form-group">
                <label for="adm-aux-nome">Nome completo</label>
                <input type="text" id="adm-aux-nome" required />
              </div>
              <div class="form-group">
                <label for="adm-aux-email">E-mail (login)</label>
                <input type="email" id="adm-aux-email" required autocomplete="off" />
              </div>
              <div class="form-group">
                <label for="adm-aux-senha">Senha</label>
                <input type="password" id="adm-aux-senha" required minlength="4" autocomplete="new-password" />
              </div>
            </div>
            <p class="error-msg" id="adm-aux-error"></p>
            <button type="submit" class="btn btn-primary">Salvar auxiliar</button>
          </form>
        </div>
        <div class="card">
          <h2>Filiais cadastradas</h2>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Nome</th>
                  <th>Cidade / região</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="tbody-admin-filiais"></tbody>
            </table>
          </div>
        </div>
        <div class="card">
          <h2>Professores cadastrados</h2>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Nome</th>
                  <th>E-mail</th>
                  <th>WhatsApp</th>
                  <th>Filial</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="tbody-admin-professores"></tbody>
            </table>
          </div>
        </div>
        <div class="card">
          <h2>Auxiliares cadastrados</h2>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Nome</th>
                  <th>E-mail</th>
                  <th>Filial</th>
                  <th>Professor titular</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="tbody-admin-auxiliares"></tbody>
            </table>
          </div>
        </div>
      </section>

      <section id="view-posicao-dia" class="view page-admin">
        <h1>Posição do dia — vídeo-aulas</h1>
        <p class="subtitle">
          Área só da matriz para acompanhar todas as vídeo-aulas. O envio continua sendo feito pelo
          <strong>professor titular</strong> de cada filial. Arquivos ficam em
          <code>uploads/video-aulas/posicao-do-dia/</code>.
        </p>
        <div class="card" id="matriz-posicao-dia-card"></div>
      </section>

      <section id="view-cadastro" class="view">
        <h1>Cadastro de atleta</h1>
        <p class="subtitle">
          Preencha os dados. O professor da filial poderá confirmar ou não
          confirmar seu cadastro.
        </p>
        <div class="card" id="cadastro-videoaulas-card"></div>
        <div class="layout-ficha">
          <div>
            <div class="card">
              <h2>Dados do atleta</h2>
              <form id="form-cadastro" enctype="multipart/form-data" method="post" action="#">
                <div class="form-group">
                  <label for="cad-filial">Filial</label>
                  <select id="cad-filial" required>
                    <option value="">Selecione</option>
                  </select>
                </div>
                <div class="grid-2">
                  <div class="form-group">
                    <label for="cad-nome">Nome completo</label>
                    <input type="text" id="cad-nome" name="nome" required />
                  </div>
                  <div class="form-group">
                    <label for="cad-email">E-mail</label>
                    <input type="email" id="cad-email" name="email" />
                  </div>
                  <div class="form-group">
                    <label for="cad-telefone">Telefone</label>
                    <input type="text" id="cad-telefone" name="telefone" placeholder="(11) 99999-9999" />
                  </div>
                  <div class="form-group">
                    <label for="cad-nasc">Data de nascimento</label>
                    <input type="date" id="cad-nasc" name="dataNascimento" />
                  </div>
                  <div class="form-group">
                    <label for="cad-faixa">Faixa (CBJJ / IBJJF)</label>
                    <select id="cad-faixa">
                      <option value="">—</option>
                      <option value="Branca">Branca</option>
                      <optgroup label="Infantil e juvenil">
                        <option value="Cinza e branca">Cinza e branca</option>
                        <option value="Cinza">Cinza</option>
                        <option value="Cinza e preta">Cinza e preta</option>
                        <option value="Amarela e branca">Amarela e branca</option>
                        <option value="Amarela">Amarela</option>
                        <option value="Amarela e preta">Amarela e preta</option>
                        <option value="Laranja e branca">Laranja e branca</option>
                        <option value="Laranja">Laranja</option>
                        <option value="Laranja e preta">Laranja e preta</option>
                        <option value="Verde e branca">Verde e branca</option>
                        <option value="Verde">Verde</option>
                        <option value="Verde e preta">Verde e preta</option>
                      </optgroup>
                      <optgroup label="Adulto">
                        <option value="Azul">Azul</option>
                        <option value="Roxa">Roxa</option>
                        <option value="Marrom">Marrom</option>
                        <option value="Preta">Preta</option>
                      </optgroup>
                      <optgroup label="Mestres">
                        <option value="Coral (vermelha e preta)">
                          Coral (vermelha e preta)
                        </option>
                        <option value="Vermelha">Vermelha</option>
                      </optgroup>
                    </select>
                  </div>
                </div>

                <h3 class="cadastro-section-title">CPF, RG e imagens</h3>
                <p class="muted" style="font-size: 0.85rem; margin: -0.25rem 0 0.75rem">
                  Pré-visualização das fotos antes de enviar. Formatos aceitos: JPG, PNG ou WebP (máx. 5 MB por arquivo).
                </p>
                <div class="grid-2">
                  <div class="form-group">
                    <label for="cad-cpf">CPF</label>
                    <input
                      type="text"
                      id="cad-cpf"
                      inputmode="numeric"
                      pattern="[0-9]*"
                      autocomplete="off"
                      maxlength="11"
                      placeholder="11 dígitos, só números"
                    />
                  </div>
                  <div class="form-group">
                    <label for="cad-rg">RG</label>
                    <input type="text" id="cad-rg" maxlength="32" placeholder="Número do documento" />
                  </div>
                </div>
                <div class="form-group">
                  <label for="cad-foto-aluno">Foto do aluno</label>
                  <div class="cad-file-hit">
                    <input
                      type="file"
                      id="cad-foto-aluno"
                      name="foto_aluno"
                      class="cad-file-native"
                      accept="image/jpeg,image/jpg,image/png,image/webp,image/*,.jpg,.jpeg,.png,.webp"
                    />
                    <span class="cad-file-cta">Escolher imagem (JPG, PNG ou WebP)</span>
                    <span class="cad-file-name" id="cad-foto-aluno-filename">Nenhum arquivo escolhido</span>
                  </div>
                  <div id="prev-foto-aluno" class="cad-file-preview" aria-live="polite"></div>
                </div>
                <div class="grid-2">
                  <div class="form-group">
                    <label for="cad-doc-cpf-f">CPF — foto da frente</label>
                    <div class="cad-file-hit">
                      <input
                        type="file"
                        id="cad-doc-cpf-f"
                        name="doc_cpf_frente"
                        class="cad-file-native"
                        accept="image/jpeg,image/jpg,image/png,image/webp,image/*,.jpg,.jpeg,.png,.webp"
                      />
                      <span class="cad-file-cta">Escolher imagem</span>
                      <span class="cad-file-name" id="cad-doc-cpf-f-filename">Nenhum arquivo escolhido</span>
                    </div>
                    <div id="prev-doc-cpf-f" class="cad-file-preview" aria-live="polite"></div>
                  </div>
                  <div class="form-group">
                    <label for="cad-doc-cpf-v">CPF — foto do verso</label>
                    <div class="cad-file-hit">
                      <input
                        type="file"
                        id="cad-doc-cpf-v"
                        name="doc_cpf_verso"
                        class="cad-file-native"
                        accept="image/jpeg,image/jpg,image/png,image/webp,image/*,.jpg,.jpeg,.png,.webp"
                      />
                      <span class="cad-file-cta">Escolher imagem</span>
                      <span class="cad-file-name" id="cad-doc-cpf-v-filename">Nenhum arquivo escolhido</span>
                    </div>
                    <div id="prev-doc-cpf-v" class="cad-file-preview" aria-live="polite"></div>
                  </div>
                  <div class="form-group">
                    <label for="cad-doc-rg-f">RG — foto da frente</label>
                    <div class="cad-file-hit">
                      <input
                        type="file"
                        id="cad-doc-rg-f"
                        name="doc_rg_frente"
                        class="cad-file-native"
                        accept="image/jpeg,image/jpg,image/png,image/webp,image/*,.jpg,.jpeg,.png,.webp"
                      />
                      <span class="cad-file-cta">Escolher imagem</span>
                      <span class="cad-file-name" id="cad-doc-rg-f-filename">Nenhum arquivo escolhido</span>
                    </div>
                    <div id="prev-doc-rg-f" class="cad-file-preview" aria-live="polite"></div>
                  </div>
                  <div class="form-group">
                    <label for="cad-doc-rg-v">RG — foto do verso</label>
                    <div class="cad-file-hit">
                      <input
                        type="file"
                        id="cad-doc-rg-v"
                        name="doc_rg_verso"
                        class="cad-file-native"
                        accept="image/jpeg,image/jpg,image/png,image/webp,image/*,.jpg,.jpeg,.png,.webp"
                      />
                      <span class="cad-file-cta">Escolher imagem</span>
                      <span class="cad-file-name" id="cad-doc-rg-v-filename">Nenhum arquivo escolhido</span>
                    </div>
                    <div id="prev-doc-rg-v" class="cad-file-preview" aria-live="polite"></div>
                  </div>
                </div>

                <div class="form-group" style="margin-top: 0.25rem">
                  <p
                    class="muted"
                    style="
                      font-size: 0.85rem;
                      color: var(--muted);
                      margin: 0 0 0.75rem;
                    "
                  >
                    Pesagem de referência CBJJ / IBJJF (com kimono). Idade
                    conforme o ano da competição. Confira sempre o regulamento
                    do evento.
                  </p>
                  <div class="grid-2">
                    <div class="form-group">
                      <label for="cad-peso-sexo">Sexo (para categoria)</label>
                      <select id="cad-peso-sexo">
                        <option value="">—</option>
                        <option value="M">Masculino</option>
                        <option value="F">Feminino</option>
                      </select>
                    </div>
                    <div class="form-group">
                      <label for="cad-peso-divisao">Divisão</label>
                      <select id="cad-peso-divisao">
                        <option value="">—</option>
                        <optgroup label="Infantil (CBJJ / IBJJF)">
                          <option value="inf_mite1">
                            Mighty Mite I (4 anos)
                          </option>
                          <option value="inf_mite2">
                            Mighty Mite II (5 anos)
                          </option>
                          <option value="inf_peewee1">Peewee I (6 anos)</option>
                          <option value="inf_peewee2">Peewee II (7 anos)</option>
                          <option value="inf_junior1">Junior I (8 anos)</option>
                          <option value="inf_junior2">Junior II (9 anos)</option>
                          <option value="inf_teen1">Teen I (10 anos)</option>
                          <option value="inf_teen2">Teen II (11 anos)</option>
                          <option value="inf_teen3">Teen III (12 anos)</option>
                          <option value="inf_ijuv1">
                            Infanto-juvenil I (13 anos)
                          </option>
                          <option value="inf_ijuv2">
                            Infanto-juvenil II (14 anos)
                          </option>
                          <option value="inf_ijuv3">
                            Infanto-juvenil III (15 anos)
                          </option>
                        </optgroup>
                        <optgroup label="Juvenil">
                          <option value="juvenil_1">Juvenil I (16 anos)</option>
                          <option value="juvenil_2">Juvenil II (17 anos)</option>
                        </optgroup>
                        <optgroup label="Adulto">
                          <option value="adulto">Adulto (18–29 anos)</option>
                        </optgroup>
                        <optgroup label="Master (mesma tabela de peso GI)">
                          <option value="master_1">Master 1 (30–35 anos)</option>
                          <option value="master_2">Master 2 (36–40 anos)</option>
                          <option value="master_3">Master 3 (41–45 anos)</option>
                          <option value="master_4">Master 4 (46–50 anos)</option>
                          <option value="master_5">Master 5 (51–55 anos)</option>
                          <option value="master_6">Master 6 (56–60 anos)</option>
                          <option value="master_7">
                            Master 7 (61 anos ou mais)
                          </option>
                        </optgroup>
                        <optgroup label="Outros">
                          <option value="adulto_master">
                            Adulto e Master (18+) — opção única
                          </option>
                          <option value="absoluto">Absoluto / aberta</option>
                        </optgroup>
                      </select>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="cad-categoria-peso">Categoria de peso</label>
                    <select id="cad-categoria-peso" disabled>
                      <option value="">Selecione sexo e divisão</option>
                    </select>
                  </div>
                  <div class="grid-2">
                    <div class="form-group">
                      <label for="cad-peso">Peso com kimono (kg)</label>
                      <input
                        type="number"
                        id="cad-peso"
                        min="0"
                        max="300"
                        step="0.1"
                        placeholder="opcional"
                        inputmode="decimal"
                      />
                    </div>
                    <div
                      class="form-group"
                      style="align-self: end; padding-top: 1.5rem"
                    >
                      <button
                        type="button"
                        class="btn btn-ghost"
                        id="btn-sugerir-peso"
                        style="width: 100%"
                        aria-label="Sugerir categoria de peso pelo peso com kimono"
                      >
                        Sugerir categoria pelo peso
                      </button>
                    </div>
                  </div>
                </div>
                <div class="grid-2">
                  <div class="form-group">
                    <label for="cad-wa">WhatsApp (DDI + DDD + número)</label>
                    <input
                      type="text"
                      id="cad-wa"
                      placeholder="5511999998888"
                    />
                  </div>
                  <div class="form-group">
                    <label for="cad-ig">Instagram (usuário)</label>
                    <input type="text" id="cad-ig" placeholder="@seuuser ou seuuser" />
                  </div>
                </div>
                <div class="form-group">
                  <label for="cad-obs">Observações</label>
                  <textarea id="cad-obs"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">
                  Enviar cadastro
                </button>
              </form>
            </div>
          </div>
          <aside class="sponsor-column">
            <div class="card">
              <h2>Patrocinadores (preview)</h2>
              <p
                style="
                  font-size: 0.85rem;
                  color: var(--muted);
                  margin: -0.5rem 0 1rem;
                "
              >
                Ao escolher a filial, a área de patrocinadores é exibida para
                reforço de marca no fluxo de cadastro.
              </p>
              <div id="cad-patrocinadores-preview"></div>
            </div>
          </aside>
        </div>
      </section>
    </main>

    <script src="js/app.js?v=<?php echo htmlspecialchars((string) $assetVer['js'], ENT_QUOTES, 'UTF-8'); ?>"></script>
  </body>
</html>
