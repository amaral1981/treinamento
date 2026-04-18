<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>ACADEMIA BROTHERS COMPANY— Controle de cadastros</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,600;0,9..40,700;1,9..40,400&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="css/style.css" />
  </head>
  <body>
    <header class="app-header">
      <button type="button" class="logo" id="btn-home" style="background: none; border: none; cursor: pointer; font: inherit">
        Equipe <span>BJJ</span> — Cadastros
      </button>
      <div class="header-actions">
        <span class="badge-filial" id="header-user"></span>
        <button type="button" class="btn btn-ghost btn-sm" id="nav-cadastro-aluno">
          Cadastro de aluno
        </button>
        <button type="button" class="btn btn-ghost btn-sm" id="nav-area-aluno">
          Área do aluno
        </button>
        <button type="button" class="btn btn-ghost btn-sm" id="nav-admin-filiais">
          Filiais e professores
        </button>
        <button type="button" class="btn btn-ghost btn-sm" id="btn-login-nav">
          Área do professor
        </button>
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
        <p class="subtitle">
          Cada professor gerencia os alunos da sua unidade, confirma ou não
          confirma cadastros e visualiza WhatsApp e Instagram de cada atleta.
          Patrocinadores da filial aparecem na ficha e no formulário público.
        </p>
        <div class="card">
          <h2>Como usar</h2>
          <ul style="margin: 0; padding-left: 1.25rem; color: var(--muted)">
            <li>
              <strong style="color: var(--text)">Professor:</strong> entre em
              <em>Área do professor</em> com o e-mail e senha da sua filial.
            </li>
            <li>
              <strong style="color: var(--text)">Aluno:</strong> em
              <em>Área do aluno</em> veja parceiros e orientações; em
              <em>Cadastro de aluno</em> envie o formulário à filial (fica
              pendente até o professor confirmar).
            </li>
            <li>
              <strong style="color: var(--text)">Equipe / matriz:</strong> em
              <em>Filiais e professores</em> cadastre unidades e professores
              vinculados a cada filial.
            </li>
          </ul>
          <p style="margin-top: 1rem; font-size: 0.9rem; color: var(--muted)">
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
            <button type="button" class="btn btn-primary" id="btn-aluno-ir-cadastro">
              Fazer cadastro na equipe
            </button>
            <button type="button" class="btn btn-ghost" id="btn-aluno-voltar-home">
              ← Voltar ao início
            </button>
          </div>
        </div>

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
                <em>Área do professor</em> (acesso restrito).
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

      <section id="view-login" class="view">
        <h1>Área do professor ou auxiliar</h1>
        <p class="subtitle">Login com o e-mail e senha cadastrados na sua filial.</p>
        <div class="card" style="max-width: 420px">
          <form id="form-login">
            <div class="form-group">
              <label for="login-email">E-mail</label>
              <input
                type="email"
                id="login-email"
                required
                autocomplete="username"
              />
            </div>
            <div class="form-group">
              <label for="login-senha">Senha</label>
              <input
                type="password"
                id="login-senha"
                required
                autocomplete="current-password"
              />
            </div>
            <p class="error-msg" id="login-error"></p>
            <button type="submit" class="btn btn-primary">Entrar</button>
          </form>
        </div>
      </section>

      <section id="view-lista" class="view">
        <h1>Alunos da filial</h1>
        <p class="subtitle" id="lista-filial-nome"></p>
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
                  <th>Filial</th>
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
                </tr>
              </thead>
              <tbody id="tbody-admin-auxiliares"></tbody>
            </table>
          </div>
        </div>
      </section>

      <section id="view-cadastro" class="view">
        <h1>Cadastro de atleta</h1>
        <p class="subtitle">
          Preencha os dados. O professor da filial poderá confirmar ou não
          confirmar seu cadastro.
        </p>
        <div class="layout-ficha">
          <div>
            <div class="card">
              <h2>Dados do atleta</h2>
              <form id="form-cadastro">
                <div class="form-group">
                  <label for="cad-filial">Filial</label>
                  <select id="cad-filial" required>
                    <option value="">Selecione</option>
                  </select>
                </div>
                <div class="grid-2">
                  <div class="form-group">
                    <label for="cad-nome">Nome completo</label>
                    <input type="text" id="cad-nome" required />
                  </div>
                  <div class="form-group">
                    <label for="cad-email">E-mail</label>
                    <input type="email" id="cad-email" />
                  </div>
                  <div class="form-group">
                    <label for="cad-telefone">Telefone</label>
                    <input type="text" id="cad-telefone" placeholder="(11) 99999-9999" />
                  </div>
                  <div class="form-group">
                    <label for="cad-nasc">Data de nascimento</label>
                    <input type="date" id="cad-nasc" />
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

    <script src="js/app.js"></script>
  </body>
</html>
