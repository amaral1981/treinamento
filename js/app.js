(function () {
  "use strict";

  /** Prefixo absoluto desde a raiz do host (evita erro se a URL não for só /index.php). */
  var API_PREFIX = (function () {
    var m = document.querySelector('meta[name="app-base-path"]');
    var seg =
      m && m.getAttribute("content")
        ? String(m.getAttribute("content")).trim()
        : "";
    seg = seg.replace(/^\/+|\/+$/g, "");
    return seg === "" ? "/api/" : "/" + seg + "/api/";
  })();

  let filiaisCache = [];
  let professoresCache = [];
  let auxiliaresCache = [];
  let atletasCache = [];
  let sessao = null;
  let reunioesCache = [];
  let equipeWhatsappCache = [];
  let reunioesReminderTimer = null;
  let pontoMediaStream = null;
  /** Ao abrir a tela de login: `"staff"` (prof/aux) ou `"matriz"`. */
  let loginPreferTab = "staff";

  function closeAllNavDropdowns() {
    document.querySelectorAll(".nav-dropdown").forEach(function (dd) {
      dd.open = false;
    });
  }

  function setLoginTab(which) {
    loginPreferTab = which === "matriz" ? "matriz" : "staff";
    var tabS = $("login-tab-staff");
    var tabM = $("login-tab-matriz");
    var pS = $("login-panel-staff");
    var pM = $("login-panel-matriz");
    if (!tabS || !tabM || !pS || !pM) {
      return;
    }
    var isMatriz = loginPreferTab === "matriz";
    tabS.classList.toggle("active", !isMatriz);
    tabM.classList.toggle("active", isMatriz);
    tabS.setAttribute("aria-selected", (!isMatriz).toString());
    tabM.setAttribute("aria-selected", isMatriz.toString());
    pS.hidden = isMatriz;
    pM.hidden = !isMatriz;
  }

  /** Evita travar o app inteiro quando o PHP não está no ar ou a URL está errada. */
  async function apiGet(path) {
    try {
      const res = await fetch(API_PREFIX + path, {
        credentials: "same-origin",
        cache: "no-store",
      });
      const text = await res.text();
      if (!text) {
        return { ok: false, networkError: !res.ok };
      }
      try {
        return JSON.parse(text);
      } catch (_) {
        return {
          ok: false,
          error: !res.ok ? "HTTP " + res.status : "JSON inválido",
          networkError: !res.ok,
        };
      }
    } catch (e) {
      return {
        ok: false,
        networkError: true,
        error: e instanceof Error ? e.message : String(e),
      };
    }
  }

  async function apiPost(path, body) {
    try {
      const res = await fetch(API_PREFIX + path, {
        method: "POST",
        credentials: "same-origin",
        cache: "no-store",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(body || {}),
      });
      const text = await res.text();
      if (!text) {
        return { ok: false, networkError: !res.ok };
      }
      try {
        return JSON.parse(text);
      } catch (_) {
        return {
          ok: false,
          error: !res.ok ? "HTTP " + res.status : "JSON inválido",
          networkError: !res.ok,
        };
      }
    } catch (e) {
      return {
        ok: false,
        networkError: true,
        error: e instanceof Error ? e.message : String(e),
      };
    }
  }

  async function apiPostMultipart(path, formData) {
    try {
      const res = await fetch(API_PREFIX + path, {
        method: "POST",
        credentials: "same-origin",
        cache: "no-store",
        body: formData,
      });
      const text = await res.text();
      if (!text) {
        return { ok: false, networkError: !res.ok };
      }
      try {
        return JSON.parse(text);
      } catch (_) {
        return {
          ok: false,
          error: !res.ok ? "HTTP " + res.status : "JSON inválido",
          networkError: !res.ok,
        };
      }
    } catch (e) {
      return {
        ok: false,
        networkError: true,
        error: e instanceof Error ? e.message : String(e),
      };
    }
  }

  async function refreshFiliais() {
    const d = await apiGet("filiais.php");
    if (d.ok) filiaisCache = Array.isArray(d.filiais) ? d.filiais : [];
    return d;
  }

  async function refreshProfessores() {
    const d = await apiGet("professores.php");
    if (d.ok) professoresCache = d.professores;
  }

  async function refreshAuxiliares() {
    const d = await apiGet("auxiliares.php");
    if (d.ok) auxiliaresCache = d.auxiliares;
  }

  async function refreshAtletas() {
    if (getSessao() && getSessao().papel === "admin_master") {
      atletasCache = [];
      return;
    }
    const d = await apiGet("atletas.php");
    if (d.ok) {
      atletasCache = d.atletas;
    } else {
      atletasCache = [];
    }
  }

  async function refreshPontos() {
    var s = getSessao();
    if (
      !s ||
      (s.papel !== "admin_master" &&
        s.papel !== "professor" &&
        s.papel !== "auxiliar")
    ) {
      return [];
    }
    var d = await apiGet("pontos.php");
    if (d.ok && d.pontos) return d.pontos;
    return [];
  }

  async function fetchVideoAulas(filialId) {
    var qs = filialId ? "?filialId=" + encodeURIComponent(filialId) : "";
    var d = await apiGet("video-aulas.php" + qs);
    if (d.ok && d.videos) return d.videos;
    return [];
  }

  /** Só professores titulares podem cadastrar vídeo-aula (auxiliares apenas assistem). */
  function podeProfessorAnexarVideoAula() {
    var s = getSessao();
    return !!(s && s.papel === "professor");
  }

  function formatVideoFonte(v) {
    if (v.arquivoPath) {
      return { kind: "file", url: v.arquivoPath };
    }
    if (v.videoUrl) {
      return { kind: "link", url: v.videoUrl };
    }
    return null;
  }

  function formataCriador(tipo) {
    return tipo === "auxiliar" ? "Auxiliar" : "Professor";
  }

  async function renderVideoAulasCard(cardId, opts) {
    var card = $(cardId);
    if (!card) return;

    var filialAtual = opts.filialId || "";
    if (opts.filialSelectId) {
      var sel = $(opts.filialSelectId);
      if (sel) filialAtual = sel.value || "";
    }

    var canUpload = !!opts.allowUpload && podeProfessorAnexarVideoAula();
    var semCabecalhoNoCard = !!opts.semCabecalhoNoCard;

    var selectorHtml = "";
    if (opts.showFilialSelect) {
      selectorHtml =
        "<div class='form-group' style='min-width:260px;margin:0'>" +
        "<label for='" +
        opts.internalSelectId +
        "'>Filial</label>" +
        "<select id='" +
        opts.internalSelectId +
        "'><option value=''>Selecione a filial</option></select></div>";
    }

    var uploadHelp = canUpload
      ? ""
      : "<p class='muted' style='margin:0.45rem 0 0;font-size:0.85rem'>Apenas professores titulares podem anexar vídeos.</p>";

    var headLeft = semCabecalhoNoCard
      ? ""
      : "<div><h2>Posição do dia</h2><p class='muted' style='margin:0;font-size:0.85rem'>Vídeo-aulas por filial. Os arquivos enviados ficam na pasta <strong>uploads/video-aulas/posicao-do-dia/</strong>.</p></div>";

    card.innerHTML =
      "<div class='videoaulas-head'>" +
      headLeft +
      selectorHtml +
      "</div>" +
      "<div class='videoaulas-list' id='" +
      opts.listId +
      "'></div>" +
      (opts.allowUpload
        ? "<form id='" +
          opts.formId +
          "' class='videoaulas-upload'>" +
          "<div class='grid-2'>" +
          "<div class='form-group'><label for='" +
          opts.titleId +
          "'>Título</label><input type='text' id='" +
          opts.titleId +
          "' maxlength='120' required /></div>" +
          "<div class='form-group'><label for='" +
          opts.urlId +
          "'>Link externo (opcional)</label><input type='url' id='" +
          opts.urlId +
          "' placeholder='https://...' /></div>" +
          "<div class='form-group'><label for='" +
          opts.fileId +
          "'>Arquivo de vídeo (opcional)</label><input type='file' id='" +
          opts.fileId +
          "' accept='video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov' /></div>" +
          "<div class='form-group'><label for='" +
          opts.descId +
          "'>Descrição (opcional)</label><textarea id='" +
          opts.descId +
          "' maxlength='500'></textarea></div>" +
          "</div>" +
          "<p class='error-msg' id='" +
          opts.errorId +
          "' style='display:none'></p>" +
          "<button type='submit' class='btn btn-primary btn-sm' " +
          (canUpload ? "" : "disabled") +
          ">Anexar vídeo-aula</button>" +
          uploadHelp +
          "</form>"
        : "");

    var list = [];
    if (opts.showFilialSelect) {
      var selectLocal = $(opts.internalSelectId);
      var emptyLabel = opts.matrizVerTodas ? "Todas as filiais" : "Selecione a filial";
      fillFilialSelect(selectLocal, true, emptyLabel);
      if (filialAtual) selectLocal.value = filialAtual;
      selectLocal.addEventListener("change", function () {
        void renderVideoAulasCard(cardId, opts);
      });
      filialAtual = selectLocal.value || "";
      list = await fetchVideoAulas(filialAtual);
    } else {
      list = await fetchVideoAulas(filialAtual);
    }

    var emptyMsg;
    if (filialAtual) {
      emptyMsg = "Nenhuma vídeo-aula cadastrada para esta filial.";
    } else if (opts.matrizVerTodas) {
      emptyMsg = "Nenhuma vídeo-aula cadastrada.";
    } else {
      emptyMsg = "Selecione uma filial para ver as vídeo-aulas.";
    }

    var listEl = $(opts.listId);
    if (!listEl) return;
    if (!list.length) {
      listEl.innerHTML = "<p class='muted' style='margin:0'>" + emptyMsg + "</p>";
    } else {
      listEl.innerHTML = list
        .map(function (v) {
          var fonte = formatVideoFonte(v);
          var media = "";
          if (fonte && fonte.kind === "file") {
            media =
              "<video class='videoaula-media' controls preload='metadata' src='" +
              escapeHtml(fonte.url) +
              "'></video>";
          } else if (fonte && fonte.kind === "link") {
            media =
              "<p style='margin:0.35rem 0 0'><a class='btn btn-ghost btn-sm' href='" +
              escapeHtml(fonte.url) +
              "' target='_blank' rel='noopener'>Abrir vídeo</a></p>";
          }
          return (
            "<article class='videoaula-item'>" +
            "<h3>" +
            escapeHtml(v.titulo || "Vídeo-aula") +
            "</h3>" +
            "<p class='videoaula-meta'>" +
            escapeHtml(v.filialNome || "") +
            " · " +
            escapeHtml(formataCriador(v.criadoPorTipo)) +
            " · " +
            escapeHtml(formatDate(v.criadoEm)) +
            "</p>" +
            (v.descricao
              ? "<p style='margin:0 0 0.45rem'>" + escapeHtml(v.descricao) + "</p>"
              : "") +
            media +
            "</article>"
          );
        })
        .join("");
    }

    if (opts.allowUpload) {
      var form = $(opts.formId);
      var err = $(opts.errorId);
      if (form && err) {
        form.addEventListener("submit", function (ev) {
          ev.preventDefault();
          void (async function () {
            err.style.display = "none";
            err.textContent = "";
            if (!canUpload) {
              err.textContent = "Somente professores titulares podem anexar vídeos.";
              err.style.display = "block";
              return;
            }
            var titleEl = $(opts.titleId);
            var urlEl = $(opts.urlId);
            var descEl = $(opts.descId);
            var fileEl = $(opts.fileId);
            if (!titleEl || !urlEl || !descEl || !fileEl) return;
            var fd = new FormData();
            fd.append("titulo", String(titleEl.value || "").trim());
            fd.append("descricao", String(descEl.value || "").trim());
            fd.append("videoUrl", String(urlEl.value || "").trim());
            var f = fileEl.files && fileEl.files[0] ? fileEl.files[0] : null;
            if (f) fd.append("videoFile", f);
            var d = await apiPostMultipart("video-aulas.php", fd);
            if (!d.ok) {
              err.textContent = d.error || "Não foi possível anexar a vídeo-aula.";
              err.style.display = "block";
              return;
            }
            form.reset();
            await renderVideoAulasCard(cardId, opts);
          })();
        });
      }
    }
  }

  function stopPontoCamera() {
    if (pontoMediaStream) {
      pontoMediaStream.getTracks().forEach(function (t) {
        t.stop();
      });
      pontoMediaStream = null;
    }
    var vid = $("ponto-video");
    if (vid) vid.srcObject = null;
  }

  async function startPontoCamera() {
    var errEl = $("ponto-camera-error");
    var hintEl = $("ponto-fallback-wrap");
    if (errEl) errEl.textContent = "";
    if (hintEl) hintEl.style.display = "none";
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      if (errEl) {
        errEl.textContent =
          "Câmera indisponível neste aparelho. Use a opção abaixo ou abra o site com HTTPS/localhost.";
      }
      if (hintEl) hintEl.style.display = "block";
      return false;
    }
    try {
      stopPontoCamera();
      var v = $("ponto-video");
      pontoMediaStream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: "user" },
        audio: false,
      });
      if (v) {
        v.srcObject = pontoMediaStream;
        v.play().catch(function () {});
      }
      if (errEl) errEl.textContent = "";
      return true;
    } catch (e) {
      if (errEl) {
        errEl.textContent =
          "Não foi possível abrir a câmera. Permita o acesso ou use a opção alternativa abaixo.";
      }
      if (hintEl) hintEl.style.display = "block";
      return false;
    }
  }

  function pontoDesenhaSelfie() {
    var v = $("ponto-video");
    var c = $("ponto-canvas");
    if (!v || !c) return null;
    var w = v.videoWidth;
    var h = v.videoHeight;
    if (!w || !h) return null;
    c.width = w;
    c.height = h;
    var ctx = c.getContext("2d");
    if (!ctx) return null;
    ctx.drawImage(v, 0, 0, w, h);
    return c;
  }

  async function refreshSession() {
    const d = await apiGet("me.php");
    if (d.ok && d.sessao) {
      if (d.sessao.papel === "admin_master") {
        sessao = {
          professorId: null,
          auxiliarId: null,
          filialId: null,
          papel: "admin_master",
          adminMasterId: d.sessao.adminMasterId || null,
          nome: d.sessao.nome || "",
          email: d.sessao.email || "",
          whatsapp: "",
        };
      } else {
        sessao = {
          professorId: d.sessao.professorId || null,
          auxiliarId: d.sessao.auxiliarId || null,
          filialId: d.sessao.filialId,
          papel: d.sessao.papel || "professor",
          nome: d.sessao.nome || "",
          whatsapp: d.sessao.whatsapp || "",
        };
      }
      return true;
    }
    sessao = null;
    return false;
  }

  function listFiliais() {
    return filiaisCache;
  }

  async function addFilial(dados) {
    await apiPost("filiais.php", {
      nome: dados.nome,
      cidade: dados.cidade,
    });
    await refreshFiliais();
  }

  async function deleteFilial(id) {
    var d = await apiPost("filiais.php", { action: "delete", id: id });
    if (!d.ok) {
      return { erro: d.error || "Não foi possível excluir a filial." };
    }
    await refreshFiliais();
    await refreshProfessores();
    await refreshAuxiliares();
    return { ok: true };
  }

  async function deleteProfessor(id) {
    var d = await apiPost("professores.php", { action: "delete", id: id });
    if (!d.ok) {
      return { erro: d.error || "Não foi possível excluir o professor." };
    }
    await refreshProfessores();
    await refreshAuxiliares();
    return { ok: true };
  }

  async function addProfessor(dados) {
    const d = await apiPost("professores.php", {
      filialId: dados.filialId,
      nome: dados.nome,
      email: dados.email,
      senha: dados.senha,
      whatsapp: dados.whatsapp || "",
    });
    if (!d.ok) {
      return { erro: d.error || "Não foi possível salvar." };
    }
    await refreshProfessores();
    return { ok: true, professor: d.professor };
  }

  async function addAuxiliar(dados) {
    const d = await apiPost("auxiliares.php", {
      filialId: dados.filialId,
      professorId: dados.professorId,
      nome: dados.nome,
      email: dados.email,
      senha: dados.senha,
    });
    if (!d.ok) {
      return { erro: d.error || "Não foi possível salvar." };
    }
    await refreshAuxiliares();
    return { ok: true, auxiliar: d.auxiliar };
  }

  async function deleteAuxiliar(id) {
    var d = await apiPost("auxiliares.php", { action: "delete", id: id });
    if (!d.ok) {
      return { erro: d.error || "Não foi possível excluir o auxiliar." };
    }
    await refreshAuxiliares();
    return { ok: true };
  }

  async function loginProfessor(email, senha, professorId) {
    const body = { email: email, senha: senha };
    if (professorId) body.professorId = professorId;
    let d = await apiPost("login.php", body);
    if (d.choose && d.options) {
      const lines = d.options.map(function (o, i) {
        return i + 1 + ") " + o.filialNome;
      });
      const choice = window.prompt(
        "Este e-mail está em mais de uma filial. Digite o número:\n\n" +
          lines.join("\n"),
        "1"
      );
      if (choice == null) return null;
      const n = parseInt(String(choice).trim(), 10);
      if (n < 1 || n > d.options.length || Number.isNaN(n)) return null;
      const picked = d.options[n - 1];
      d = await apiPost("login.php", {
        email: email,
        senha: senha,
        professorId: picked.professorId,
      });
    }
    if (!d.ok) {
      return null;
    }
    if (d.papel === "auxiliar" && d.auxiliar) {
      sessao = {
        professorId: null,
        auxiliarId: d.auxiliar.id,
        filialId: d.auxiliar.filialId,
        papel: "auxiliar",
        nome: d.auxiliar.nome,
        whatsapp: d.auxiliar.whatsapp || "",
      };
      return d.auxiliar;
    }
    sessao = {
      professorId: d.professor.id,
      auxiliarId: null,
      filialId: d.professor.filialId,
      papel: "professor",
      nome: d.professor.nome,
      whatsapp: d.professor.whatsapp || "",
    };
    return d.professor;
  }

  async function loginAdminMatriz(email, senha) {
    var d = await apiPost("login.php", {
      email: email,
      senha: senha,
      modo: "admin_master",
    });
    if (!d.ok) {
      return null;
    }
    sessao = {
      professorId: null,
      auxiliarId: null,
      filialId: null,
      papel: "admin_master",
      adminMasterId: d.adminMaster ? d.adminMaster.id : null,
      nome: d.adminMaster ? d.adminMaster.nome : "",
      email: d.adminMaster ? d.adminMaster.email : "",
      whatsapp: "",
    };
    return d.adminMaster;
  }

  async function logout() {
    await apiPost("logout.php", {});
    sessao = null;
    atletasCache = [];
    reunioesCache = [];
    stopReuniaoReminders();
  }

  function getSessao() {
    return sessao;
  }

  function getFilial(id) {
    return filiaisCache.find(function (f) {
      return f.id === id;
    });
  }

  async function fetchPatrocinadoresFilial(filialId) {
    const d = await apiGet(
      "patrocinadores.php?filialId=" + encodeURIComponent(filialId)
    );
    return d.ok ? d.patrocinadores : [];
  }

  async function fetchPatrocinadoresTodos() {
    const d = await apiGet("patrocinadores.php");
    return d.ok ? d.patrocinadores : [];
  }

  function htmlPartnerCardShowcase(p) {
    var filial = p.filialNome ? escapeHtml(p.filialNome) : "—";
    var wa = p.whatsapp
      ? "<a class='wa' href='" +
        waLink(p.whatsapp) +
        "' target='_blank' rel='noopener'>WhatsApp</a>"
      : "";
    var ig = p.instagram
      ? "<a class='ig' href='" +
        igLink(p.instagram) +
        "' target='_blank' rel='noopener'>Instagram</a>"
      : "";
    var ctas =
      wa || ig
        ? "<div class='partner-ctas'>" + wa + ig + "</div>"
        : "<p class='muted' style='font-size:0.8rem;margin:0;color:var(--muted)'>Contatos em breve.</p>";
    return (
      "<article class='partner-card'>" +
      "<div class='partner-card-top'><span class='partner-badge'>Parceiro</span><span class='partner-filial'>" +
      filial +
      "</span></div>" +
      "<h3 class='partner-name'>" +
      escapeHtml(p.nome) +
      "</h3>" +
      ctas +
      "</article>"
    );
  }

  function htmlPartnerCardRail(p) {
    var filial = p.filialNome ? escapeHtml(p.filialNome) : "—";
    var wa = p.whatsapp
      ? "<a class='wa' href='" +
        waLink(p.whatsapp) +
        "' target='_blank' rel='noopener'>WhatsApp</a>"
      : "";
    var ig = p.instagram
      ? "<a class='ig' href='" +
        igLink(p.instagram) +
        "' target='_blank' rel='noopener'>Instagram</a>"
      : "";
    var ctas =
      wa || ig
        ? "<div class='partner-ctas'>" + wa + ig + "</div>"
        : "";
    return (
      "<div class='partner-card-rail'>" +
      "<div class='partner-filial-inline'>" +
      filial +
      "</div>" +
      "<h3>" +
      escapeHtml(p.nome) +
      "</h3>" +
      (ctas ||
        "<span class='muted' style='font-size:0.75rem;color:var(--muted)'>Contatos em breve</span>") +
      "</div>"
    );
  }

  function formatDataHoraCadastro(iso) {
    if (!iso) return "—";
    var d = new Date(iso);
    if (Number.isNaN(d.getTime())) return String(iso);
    return d.toLocaleString("pt-BR", {
      day: "2-digit",
      month: "2-digit",
      year: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    });
  }

  async function renderAlunoArea() {
    await refreshFiliais();
    fillFilialSelect($("hist-cad-filial"), true, "Todas as filiais");
    await renderVideoAulasCard("aluno-videoaulas-card", {
      showFilialSelect: true,
      internalSelectId: "aluno-videoaulas-filial",
      listId: "aluno-videoaulas-list",
      allowUpload: true,
      formId: "aluno-videoaulas-form",
      titleId: "aluno-videoaulas-titulo",
      urlId: "aluno-videoaulas-url",
      fileId: "aluno-videoaulas-file",
      descId: "aluno-videoaulas-desc",
      errorId: "aluno-videoaulas-error",
    });
    var errHist = $("hist-cad-error");
    if (errHist) {
      errHist.style.display = "none";
      errHist.textContent = "";
    }
    var rail = $("aluno-partners-rail");
    var grid = $("aluno-partners-showcase");
    if (!rail || !grid) return;
    rail.innerHTML =
      "<p class='muted' style='font-size:0.85rem;margin:0'>Carregando parceiros…</p>";
    grid.innerHTML = "";
    var list = await fetchPatrocinadoresTodos();
    if (list.length === 0) {
      rail.innerHTML =
        "<p class='muted' style='font-size:0.85rem;margin:0'>Nenhum parceiro cadastrado ainda. A equipe pode incluir patrocinadores por filial.</p>";
      grid.innerHTML =
        "<div class='partners-empty'>Vitrine reservada para patrocinadores e parceiros comerciais das unidades.</div>";
      return;
    }
    rail.innerHTML = list
      .slice(0, 5)
      .map(htmlPartnerCardRail)
      .join("");
    grid.innerHTML = list.map(htmlPartnerCardShowcase).join("");
  }

  async function consultarHistoricoCadastro() {
    var email = ($("hist-cad-email") && $("hist-cad-email").value) || "";
    var fid = ($("hist-cad-filial") && $("hist-cad-filial").value) || "";
    var errEl = $("hist-cad-error");
    var outEl = $("hist-cad-result");
    var btn = $("btn-hist-cad");
    if (!outEl) return;
    if (errEl) {
      errEl.style.display = "none";
      errEl.textContent = "";
    }
    if (btn) btn.disabled = true;
    outEl.innerHTML =
      "<p class='muted' style='margin:0.75rem 0 0;font-size:0.9rem'>Consultando…</p>";
    var body = { email: email.trim() };
    if (fid) body.filialId = fid;
    var d = await apiPost("cadastro-historico.php", body);
    if (btn) btn.disabled = false;
    if (!d.ok) {
      outEl.innerHTML = "";
      if (errEl) {
        errEl.textContent = d.error || "Não foi possível consultar.";
        errEl.style.display = "block";
      }
      return;
    }
    var rows = d.inscricoes || [];
    if (rows.length === 0) {
      outEl.innerHTML =
        "<p class='hist-cad-empty'>Nenhum cadastro encontrado para este e-mail" +
        (fid ? " nesta filial." : ".") +
        " Use o mesmo e-mail informado no formulário.</p>";
      return;
    }
    var thead =
      "<thead><tr><th>Data do cadastro</th><th>Filial</th><th>Nome</th><th>Status</th></tr></thead>";
    var tbody =
      "<tbody>" +
      rows
        .map(function (r) {
          return (
            "<tr><td>" +
            escapeHtml(formatDataHoraCadastro(r.criadoEm)) +
            "</td><td>" +
            escapeHtml(r.filialNome || "—") +
            "</td><td>" +
            escapeHtml(r.nome || "—") +
            "</td><td><span class=\"status status-" +
            (r.status === "aprovado"
              ? "aprovado"
              : r.status === "rejeitado"
                ? "rejeitado"
                : "pendente") +
            "\">" +
            escapeHtml(statusLabel(r.status)) +
            "</span></td></tr>"
          );
        })
        .join("") +
      "</tbody>";
    outEl.innerHTML =
      '<div class="table-wrap hist-cad-table-wrap"><table>' + thead + tbody + "</table></div>";
  }

  function getAtletasFilial(filialId) {
    return atletasCache.filter(function (a) {
      return a.filialId === filialId;
    });
  }

  async function updateAtleta(id, updates) {
    if (updates.status) {
      const d = await apiPost("atleta.php", { id: id, status: updates.status });
      if (d.ok) await refreshAtletas();
    }
  }

  /**
   * Pesagem com kimono — referência alinhada às tabelas IBJJF / CBJJ.
   * Limites superiores inclusivos (até X kg). Confira sempre o edital do evento.
   */
  const CBJJ_PESO_GI = {
    adulto_master: {
      M: [
        { id: "galo", n: "Galo", max: 57.5 },
        { id: "pluma", n: "Pluma", max: 64.0 },
        { id: "pena", n: "Pena", max: 70.0 },
        { id: "leve", n: "Leve", max: 76.0 },
        { id: "medio", n: "Médio", max: 82.3 },
        { id: "meio_pesado", n: "Meio-pesado", max: 88.3 },
        { id: "pesado", n: "Pesado", max: 94.3 },
        { id: "super_pesado", n: "Super-pesado", max: Infinity },
      ],
      F: [
        { id: "galo", n: "Galo", max: 48.5 },
        { id: "pluma", n: "Pluma", max: 53.5 },
        { id: "pena", n: "Pena", max: 58.5 },
        { id: "leve", n: "Leve", max: 64.0 },
        { id: "medio", n: "Médio", max: 69.0 },
        { id: "meio_pesado", n: "Meio-pesado", max: 74.0 },
        { id: "pesado", n: "Pesado", max: 79.3 },
        { id: "super_pesado", n: "Super-pesado", max: Infinity },
      ],
    },
    juvenil_1: {
      M: [
        { id: "galo", n: "Galo", max: 53.5 },
        { id: "pluma", n: "Pluma", max: 56.5 },
        { id: "pena", n: "Pena", max: 61.5 },
        { id: "leve", n: "Leve", max: 66.5 },
        { id: "medio", n: "Médio", max: 71.5 },
        { id: "meio_pesado", n: "Meio-pesado", max: 76.5 },
        { id: "pesado", n: "Pesado", max: 81.5 },
        { id: "super_pesado", n: "Super-pesado", max: 86.5 },
        { id: "peso_livre", n: "Peso livre", max: Infinity },
      ],
      F: [
        { id: "galo", n: "Galo", max: 43.5 },
        { id: "pluma", n: "Pluma", max: 46.5 },
        { id: "pena", n: "Pena", max: 50.5 },
        { id: "leve", n: "Leve", max: 55.5 },
        { id: "medio", n: "Médio", max: 60.5 },
        { id: "meio_pesado", n: "Meio-pesado", max: 65.5 },
        { id: "pesado", n: "Pesado", max: 70.5 },
        { id: "super_pesado", n: "Super-pesado", max: Infinity },
      ],
    },
    juvenil_2: {
      M: [
        { id: "galo", n: "Galo", max: 55.5 },
        { id: "pluma", n: "Pluma", max: 58.5 },
        { id: "pena", n: "Pena", max: 64.0 },
        { id: "leve", n: "Leve", max: 69.0 },
        { id: "medio", n: "Médio", max: 74.0 },
        { id: "meio_pesado", n: "Meio-pesado", max: 79.3 },
        { id: "pesado", n: "Pesado", max: 83.3 },
        { id: "super_pesado", n: "Super-pesado", max: 92.3 },
        { id: "peso_livre", n: "Peso livre", max: Infinity },
      ],
      F: [
        { id: "galo", n: "Galo", max: 44.5 },
        { id: "pluma", n: "Pluma", max: 48.5 },
        { id: "pena", n: "Pena", max: 53.5 },
        { id: "leve", n: "Leve", max: 58.5 },
        { id: "medio", n: "Médio", max: 64.0 },
        { id: "meio_pesado", n: "Meio-pesado", max: 69.0 },
        { id: "pesado", n: "Pesado", max: 74.0 },
        { id: "super_pesado", n: "Super-pesado", max: Infinity },
      ],
    },
  };

  /** Rótulos das divisões de idade (referência CBJJ / IBJJF — idade no ano da competição). */
  const DIVISAO_IDADE_LABELS = {
    inf_mite1: "Mighty Mite I (4 anos)",
    inf_mite2: "Mighty Mite II (5 anos)",
    inf_peewee1: "Peewee I (6 anos)",
    inf_peewee2: "Peewee II (7 anos)",
    inf_junior1: "Junior I (8 anos)",
    inf_junior2: "Junior II (9 anos)",
    inf_teen1: "Teen I (10 anos)",
    inf_teen2: "Teen II (11 anos)",
    inf_teen3: "Teen III (12 anos)",
    inf_ijuv1: "Infanto-juvenil I (13 anos)",
    inf_ijuv2: "Infanto-juvenil II (14 anos)",
    inf_ijuv3: "Infanto-juvenil III (15 anos)",
    juvenil_1: "Juvenil I (16 anos)",
    juvenil_2: "Juvenil II (17 anos)",
    adulto: "Adulto (18–29 anos)",
    adulto_master: "Adulto e Master (18+)",
    master_1: "Master 1 (30–35 anos)",
    master_2: "Master 2 (36–40 anos)",
    master_3: "Master 3 (41–45 anos)",
    master_4: "Master 4 (46–50 anos)",
    master_5: "Master 5 (51–55 anos)",
    master_6: "Master 6 (56–60 anos)",
    master_7: "Master 7 (61 anos ou mais)",
    absoluto: "Absoluto / aberta",
  };

  function isDivisaoInfantil(div) {
    return typeof div === "string" && div.indexOf("inf_") === 0;
  }

  /** Chave em CBJJ_PESO_GI usada para listar categorias de peso, ou null (infantil/absoluto). */
  function tabelaPesoInterna(div) {
    if (div === "juvenil_1" || div === "juvenil_2") return div;
    if (
      div === "adulto_master" ||
      div === "adulto" ||
      /^master_[1-7]$/.test(div)
    ) {
      return "adulto_master";
    }
    return null;
  }

  function fillFilialSelect(selectEl, includeEmpty, emptyLabel) {
    if (!selectEl) return;
    var cur = selectEl.value;
    selectEl.innerHTML = "";
    if (includeEmpty) {
      var opt0 = document.createElement("option");
      opt0.value = "";
      opt0.textContent = emptyLabel || "Selecione";
      selectEl.appendChild(opt0);
    }
    listFiliais().forEach(function (f) {
      var o = document.createElement("option");
      o.value = f.id;
      o.textContent = f.nome + " — " + f.cidade;
      selectEl.appendChild(o);
    });
    if (cur && listFiliais().some(function (f) { return f.id === cur; })) {
      selectEl.value = cur;
    }
  }

  function fillProfessoresForAux() {
    var selF = $("adm-aux-filial");
    var selP = $("adm-aux-professor");
    if (!selF || !selP) return;
    var fid = selF.value;
    var prev = selP.value;
    selP.innerHTML = "";
    var opt0 = document.createElement("option");
    opt0.value = "";
    opt0.textContent = "Selecione o professor titular";
    selP.appendChild(opt0);
    if (!fid) return;
    professoresCache
      .filter(function (p) {
        return p.filialId === fid;
      })
      .sort(function (a, b) {
        return a.nome.localeCompare(b.nome, "pt-BR");
      })
      .forEach(function (p) {
        var o = document.createElement("option");
        o.value = p.id;
        o.textContent = p.nome;
        selP.appendChild(o);
      });
    if (prev && professoresCache.some(function (p) { return p.id === prev && p.filialId === fid; })) {
      selP.value = prev;
    }
  }

  async function renderAdmin() {
    await refreshFiliais();
    await refreshProfessores();
    await refreshAuxiliares();
    var tbF = $("tbody-admin-filiais");
    var tbP = $("tbody-admin-professores");
    var tbX = $("tbody-admin-auxiliares");
    if (!tbF || !tbP) return;

    var filiais = listFiliais().slice();
    filiais.sort(function (a, b) {
      return a.nome.localeCompare(b.nome, "pt-BR");
    });
    tbF.innerHTML = "";
    if (filiais.length === 0) {
      tbF.innerHTML =
        '<tr><td colspan="3" class="empty-state">Nenhuma filial cadastrada.</td></tr>';
    } else {
      filiais.forEach(function (f) {
        var tr = document.createElement("tr");
        tr.innerHTML =
          "<td>" +
          escapeHtml(f.nome) +
          "</td><td>" +
          escapeHtml(f.cidade) +
          "</td><td class='td-actions'><button type='button' class='btn btn-danger btn-sm' data-del-filial='" +
          escapeHtml(f.id) +
          "' title='Excluir filial'>Excluir</button></td>";
        tbF.appendChild(tr);
      });
      tbF.querySelectorAll("[data-del-filial]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          var fid = btn.getAttribute("data-del-filial");
          if (
            !fid ||
            !confirm(
              "Excluir esta filial? Serão removidos professores, auxiliares, patrocinadores, reuniões, vídeo-aulas e alunos vinculados a ela. Esta ação não pode ser desfeita."
            )
          ) {
            return;
          }
          void (async function () {
            var r = await deleteFilial(fid);
            if (r.erro) {
              alert(r.erro);
              return;
            }
            await renderAdmin();
          })();
        });
      });
    }

    var profs = professoresCache.slice();
    profs.sort(function (a, b) {
      return a.nome.localeCompare(b.nome, "pt-BR");
    });
    tbP.innerHTML = "";
    if (profs.length === 0) {
      tbP.innerHTML =
        '<tr><td colspan="5" class="empty-state">Nenhum professor cadastrado.</td></tr>';
    } else {
      profs.forEach(function (p) {
        var filial = getFilial(p.filialId);
        var wa = p.whatsapp ? escapeHtml(p.whatsapp) : "—";
        var tr = document.createElement("tr");
        tr.innerHTML =
          "<td>" +
          escapeHtml(p.nome) +
          "</td><td>" +
          escapeHtml(p.email) +
          "</td><td>" +
          wa +
          "</td><td>" +
          escapeHtml(filial ? filial.nome : "—") +
          "</td><td class='td-actions'><button type='button' class='btn btn-danger btn-sm' data-del-professor='" +
          escapeHtml(p.id) +
          "' title='Excluir professor'>Excluir</button></td>";
        tbP.appendChild(tr);
      });
      tbP.querySelectorAll("[data-del-professor]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          var pid = btn.getAttribute("data-del-professor");
          if (
            !pid ||
            !confirm(
              "Excluir este professor? Os auxiliares vinculados a ele serão removidos. Os alunos da filial ficam sem professor titular (campo limpo). Esta ação não pode ser desfeita."
            )
          ) {
            return;
          }
          void (async function () {
            var r = await deleteProfessor(pid);
            if (r.erro) {
              alert(r.erro);
              return;
            }
            await renderAdmin();
          })();
        });
      });
    }

    if (tbX) {
      var auxs = auxiliaresCache.slice();
      auxs.sort(function (a, b) {
        return a.nome.localeCompare(b.nome, "pt-BR");
      });
      tbX.innerHTML = "";
      if (auxs.length === 0) {
        tbX.innerHTML =
          '<tr><td colspan="5" class="empty-state">Nenhum auxiliar cadastrado.</td></tr>';
      } else {
        auxs.forEach(function (x) {
          var filial = getFilial(x.filialId);
          var tr = document.createElement("tr");
          tr.innerHTML =
            "<td>" +
            escapeHtml(x.nome) +
            "</td><td>" +
            escapeHtml(x.email) +
            "</td><td>" +
            escapeHtml(filial ? filial.nome : "—") +
            "</td><td>" +
            escapeHtml(x.professorNome || "—") +
            "</td><td class='td-actions'><button type='button' class='btn btn-danger btn-sm' data-del-auxiliar='" +
            escapeHtml(x.id) +
            "' title='Excluir auxiliar'>Excluir</button></td>";
          tbX.appendChild(tr);
        });
        tbX.querySelectorAll("[data-del-auxiliar]").forEach(function (btn) {
          btn.addEventListener("click", function () {
            var aid = btn.getAttribute("data-del-auxiliar");
            if (!aid || !confirm("Excluir este auxiliar? Esta ação não pode ser desfeita.")) {
              return;
            }
            void (async function () {
              var r = await deleteAuxiliar(aid);
              if (r.erro) {
                alert(r.erro);
                return;
              }
              await renderAdmin();
            })();
          });
        });
      }
    }

    fillFilialSelect($("adm-prof-filial"), true, "Selecione a filial");
    fillFilialSelect($("adm-aux-filial"), true, "Selecione a filial");
    fillProfessoresForAux();
  }

  async function renderPosicaoDiaMatriz() {
    await refreshFiliais();
    await renderVideoAulasCard("matriz-posicao-dia-card", {
      showFilialSelect: true,
      matrizVerTodas: true,
      semCabecalhoNoCard: true,
      internalSelectId: "matriz-posicao-dia-filial",
      listId: "matriz-posicao-dia-list",
      allowUpload: false,
      formId: "matriz-posicao-dia-form",
      titleId: "matriz-posicao-dia-titulo",
      urlId: "matriz-posicao-dia-url",
      fileId: "matriz-posicao-dia-file",
      descId: "matriz-posicao-dia-desc",
      errorId: "matriz-posicao-dia-error",
    });
  }

  function waLink(num) {
    const n = String(num).replace(/\D/g, "");
    return "https://wa.me/" + n;
  }

  function igLink(user) {
    const u = String(user).replace(/^@/, "").trim();
    return "https://instagram.com/" + encodeURIComponent(u);
  }

  function formatReuniaoDataHora(iso) {
    try {
      var d = new Date(iso);
      if (Number.isNaN(d.getTime())) return iso;
      return d.toLocaleString("pt-BR", {
        dateStyle: "short",
        timeStyle: "short",
      });
    } catch (e) {
      return iso;
    }
  }

  /** Mensagem única enviada (link wa.me) para cada professor da filial ao avisar sobre a reunião. */
  function textoAvisoEquipeReuniao(r) {
    return (
      "Nova reunião agendada na equipe\n\n" +
      r.titulo +
      "\n\nHorário: " +
      formatReuniaoDataHora(r.inicioEm) +
      "\nLink: " +
      r.linkUrl
    );
  }

  async function fetchEquipeWhatsappFilial() {
    var d = await apiGet("professores-filial-aviso.php");
    if (d.ok && d.professores) {
      equipeWhatsappCache = d.professores;
    } else {
      equipeWhatsappCache = [];
    }
  }

  function renderBannerAvisoAgendamento(reuniao, professores) {
    var el = $("reunioes-banner-aviso");
    if (!el || !reuniao) return;
    var texto = textoAvisoEquipeReuniao(reuniao);
    var enc = encodeURIComponent(texto);
    if (!professores || !professores.length) {
      el.innerHTML =
        "<h3 class='reunioes-banner-title'>Reunião agendada</h3>" +
        "<p class='muted' style='font-size:0.9rem;margin:0 0 0.5rem'>Nenhum professor desta filial tem WhatsApp cadastrado em <em>Filiais e professores</em>. Inclua o número de cada um para gerar os links de aviso.</p>" +
        "<p style='margin:0'><button type='button' class='btn btn-ghost btn-sm' id='reunioes-banner-fechar'>Fechar</button></p>";
      el.style.display = "block";
      var f = $("reunioes-banner-fechar");
      if (f)
        f.onclick = function () {
          el.style.display = "none";
          el.innerHTML = "";
        };
      el.scrollIntoView({ behavior: "smooth", block: "nearest" });
      return;
    }
    var links = professores
      .map(function (p) {
        return (
          "<a class='btn btn-primary btn-sm' href='" +
          waLink(p.whatsapp) +
          "?text=" +
          enc +
          "' target='_blank' rel='noopener'>" +
          escapeHtml(p.nome) +
          "</a>"
        );
      })
      .join(" ");
    el.innerHTML =
      "<h3 class='reunioes-banner-title'>Reunião criada — avise todos os professores</h3>" +
      "<p class='muted' style='font-size:0.9rem;margin:0 0 0.75rem'>Professores desta filial com WhatsApp cadastrado (" +
      professores.length +
      "). Abra cada link para enviar a mesma mensagem. Se o navegador bloquear várias abas, use um botão de cada vez ou <strong>Tentar abrir todos</strong>.</p>" +
      "<div class='reuniao-equipe-btns reunioes-banner-btns'>" +
      links +
      "</div>" +
      "<p style='margin:0.75rem 0 0;display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center'>" +
      "<button type='button' class='btn btn-ghost btn-sm' id='reunioes-banner-wa-seq'>Tentar abrir todos (várias abas)</button>" +
      "<button type='button' class='btn btn-ghost btn-sm' id='reunioes-banner-fechar'>Fechar aviso</button>" +
      "</p>";
    el.style.display = "block";
    var seq = $("reunioes-banner-wa-seq");
    if (seq) {
      seq.onclick = function () {
        professores.forEach(function (p, i) {
          setTimeout(function () {
            window.open(
              waLink(p.whatsapp) + "?text=" + enc,
              "_blank",
              "noopener,noreferrer"
            );
          }, i * 450);
        });
      };
    }
    var f = $("reunioes-banner-fechar");
    if (f) {
      f.onclick = function () {
        el.style.display = "none";
        el.innerHTML = "";
      };
    }
    el.scrollIntoView({ behavior: "smooth", block: "nearest" });
  }

  function htmlEquipeReuniaoBlock(r) {
    if (!equipeWhatsappCache.length) {
      return (
        "<div class='reuniao-equipe-wa'>" +
        "<p class='muted' style='font-size:0.8rem;margin:0'>Nenhum professor com WhatsApp nesta filial. Cadastre em <em>Filiais e professores</em>.</p>" +
        "</div>"
      );
    }
    var texto = textoAvisoEquipeReuniao(r);
    var enc = encodeURIComponent(texto);
    var btns = equipeWhatsappCache
      .map(function (p) {
        return (
          "<a class='btn btn-ghost btn-sm' href='" +
          waLink(p.whatsapp) +
          "?text=" +
          enc +
          "' target='_blank' rel='noopener'>" +
          escapeHtml(p.nome) +
          "</a>"
        );
      })
      .join("");
    return (
      "<div class='reuniao-equipe-wa'>" +
      "<span class='reuniao-equipe-label'>Avisar professores (WhatsApp cadastrado)</span>" +
      "<div class='reuniao-equipe-btns'>" +
      btns +
      "</div>" +
      "<button type='button' class='btn btn-ghost btn-sm reuniao-wa-seq' data-reuniao-id='" +
      escapeHtml(r.id) +
      "'>Abrir todos em sequência</button>" +
      "</div>"
    );
  }

  function reuniaoNotifKey(id) {
    return "reuniao_notif_" + id;
  }

  async function fetchReunioesLista() {
    var d = await apiGet("reunioes.php");
    if (d.ok && d.reunioes) {
      reunioesCache = d.reunioes;
      return d.reunioes;
    }
    reunioesCache = [];
    return [];
  }

  function stopReuniaoReminders() {
    if (reunioesReminderTimer) {
      clearInterval(reunioesReminderTimer);
      reunioesReminderTimer = null;
    }
  }

  function startReuniaoReminders() {
    stopReuniaoReminders();
    if (!getSessao()) return;
    reunioesReminderTimer = window.setInterval(function () {
      void tickReuniaoReminders();
    }, 30000);
    void tickReuniaoReminders();
  }

  async function tickReuniaoReminders() {
    var s = getSessao();
    if (!s) return;
    if (typeof Notification === "undefined") return;
    if (Notification.permission !== "granted") return;
    await fetchReunioesLista();
    var lista = reunioesCache;
    var now = Date.now();
    lista.forEach(function (r) {
      var start = new Date(r.inicioEm).getTime();
      if (Number.isNaN(start)) return;
      var mins = r.lembreteMinutos != null ? Number(r.lembreteMinutos) : 15;
      var remindAt = start - mins * 60000;
      if (now < remindAt || now >= start) return;
      if (sessionStorage.getItem(reuniaoNotifKey(r.id))) return;
      sessionStorage.setItem(reuniaoNotifKey(r.id), "1");
      try {
        new Notification("Reunião: " + r.titulo, {
          body:
            "Em " +
            formatReuniaoDataHora(r.inicioEm) +
            ". Toque para abrir o link.",
          tag: "reuniao-" + r.id,
          requireInteraction: false,
        });
      } catch (e) {}
    });
  }

  async function renderReunioesView() {
    var gate = $("reunioes-login-hint");
    var painel = $("reunioes-painel");
    if (!gate || !painel) return;
    var logged = await refreshSession();
    await refreshFiliais();
    await renderVideoAulasCard("reunioes-videoaulas-card", {
      showFilialSelect: !getSessao() || getSessao().papel === "admin_master",
      internalSelectId: "reunioes-videoaulas-filial",
      filialId: getSessao() && getSessao().filialId ? getSessao().filialId : "",
      listId: "reunioes-videoaulas-list",
      allowUpload: true,
      formId: "reunioes-videoaulas-form",
      titleId: "reunioes-videoaulas-titulo",
      urlId: "reunioes-videoaulas-url",
      fileId: "reunioes-videoaulas-file",
      descId: "reunioes-videoaulas-desc",
      errorId: "reunioes-videoaulas-error",
    });
    if (!logged || !getSessao()) {
      gate.style.display = "block";
      painel.style.display = "none";
      return;
    }
    gate.style.display = "none";
    painel.style.display = "block";
    var ban = $("reunioes-banner-aviso");
    if (ban) {
      ban.style.display = "none";
      ban.innerHTML = "";
    }
    $("sessao-whatsapp-error").style.display = "none";
    $("sessao-whatsapp-error").textContent = "";
    $("sessao-whatsapp").value = getSessao().whatsapp || "";
    await fetchEquipeWhatsappFilial();
    await fetchReunioesLista();
    renderReunioesLista();
    startReuniaoReminders();
  }

  function renderReunioesLista() {
    var box = $("reunioes-lista");
    if (!box) return;
    var lista = reunioesCache.slice();
    lista.sort(function (a, b) {
      return new Date(a.inicioEm) - new Date(b.inicioEm);
    });
    if (lista.length === 0) {
      box.innerHTML =
        "<p class='muted' style='margin:0.75rem 0 0'>Nenhuma reunião agendada.</p>";
      return;
    }
    var html = "";
    lista.forEach(function (r) {
      html +=
        "<article class='reuniao-card'>" +
        "<h3 class='reuniao-card-title'>" +
        escapeHtml(r.titulo) +
        "</h3>" +
        "<p class='reuniao-card-meta'>" +
        escapeHtml(formatReuniaoDataHora(r.inicioEm)) +
        " · lembrete " +
        escapeHtml(String(r.lembreteMinutos != null ? r.lembreteMinutos : 15)) +
        " min antes</p>" +
        "<p class='reuniao-card-actions'><a class='btn btn-primary btn-sm' href='" +
        escapeHtml(r.linkUrl) +
        "' target='_blank' rel='noopener'>Abrir link</a> " +
        "<button type='button' class='btn btn-ghost btn-sm' data-del-reuniao='" +
        escapeHtml(r.id) +
        "'>Excluir</button></p>" +
        htmlEquipeReuniaoBlock(r) +
        "</article>";
    });
    box.innerHTML = html;
    box.querySelectorAll("[data-del-reuniao]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var id = btn.getAttribute("data-del-reuniao");
        if (!id || !confirm("Excluir esta reunião?")) return;
        void (async function () {
          var d = await apiPost("reunioes.php", { action: "delete", id: id });
          if (!d.ok) {
            alert(d.error || "Não foi possível excluir.");
            return;
          }
          sessionStorage.removeItem(reuniaoNotifKey(id));
          await fetchReunioesLista();
          renderReunioesLista();
        })();
      });
    });
  }

  /**
   * Remove SW antigo que interceptava fetch e gerava ERR_FAILED.
   * Sem registrar novo SW (PWA pode voltar depois com sw.js limpo).
   */
  async function unregisterAllServiceWorkersHard() {
    if (!("serviceWorker" in navigator)) return false;
    try {
      var regs = await navigator.serviceWorker.getRegistrations();
      await Promise.all(
        regs.map(function (r) {
          return r.unregister();
        })
      );
      /* Um reload só: solta o controller antigo antes das chamadas api/ */
      if (regs.length && sessionStorage.getItem("sw-unregistered-once") !== "1") {
        sessionStorage.setItem("sw-unregistered-once", "1");
        window.location.reload();
        return true;
      }
    } catch (e) {}
    return false;
  }

  /* --- DOM --- */

  function $(id) {
    return document.getElementById(id);
  }

  function showView(name) {
    if (name !== "ponto") {
      stopPontoCamera();
    }
    document.querySelectorAll(".view").forEach(function (el) {
      el.classList.remove("active");
    });
    var v = $("view-" + name);
    if (v) v.classList.add("active");
  }

  function renderHeader() {
    var sess = getSessao();
    var userEl = $("header-user");
    var btnLogout = $("btn-logout");

    if (sess) {
      var nome = sess.nome ? String(sess.nome).trim() : "";
      if (sess.papel === "admin_master") {
        userEl.textContent = nome ? "Matriz · " + nome : "Administrador da matriz";
      } else {
        var filial = getFilial(sess.filialId);
        var role = sess.papel === "auxiliar" ? "Auxiliar" : "Professor";
        var prefix = nome ? role + ": " + nome + " · " : "";
        userEl.textContent = prefix + (filial ? filial.nome : "Filial");
      }
      btnLogout.style.display = "inline-flex";
    } else {
      userEl.textContent = "";
      btnLogout.style.display = "none";
    }

    var matrizDd = $("nav-dd-matriz");
    if (matrizDd) {
      if (sess && (sess.papel === "professor" || sess.papel === "auxiliar")) {
        matrizDd.classList.add("is-hidden");
      } else {
        matrizDd.classList.remove("is-hidden");
      }
    }

    var equipeDd = $("nav-dd-equipe");
    if (equipeDd) {
      if (sess && sess.papel === "admin_master") {
        equipeDd.classList.add("is-hidden");
      } else {
        equipeDd.classList.remove("is-hidden");
      }
    }

    var eqGuest = $("equipe-panel-guest");
    var eqStaff = $("equipe-panel-staff");
    if (eqGuest && eqStaff) {
      var staff = !!(sess && (sess.papel === "professor" || sess.papel === "auxiliar"));
      eqGuest.hidden = staff;
      eqStaff.hidden = !staff;
    }

    var mzGuest = $("matriz-panel-guest");
    var mzAdmin = $("matriz-panel-admin");
    if (mzGuest && mzAdmin) {
      var adm = !!(sess && sess.papel === "admin_master");
      mzGuest.hidden = adm;
      mzAdmin.hidden = !adm;
    }
  }

  async function renderPonto() {
    var s = getSessao();
    if (!s) {
      return;
    }
    var staff = s.papel === "professor" || s.papel === "auxiliar";
    var adm = s.papel === "admin_master";
    var subS = $("ponto-subtitle-staff");
    var subA = $("ponto-subtitle-admin");
    if (subS) {
      subS.style.display = staff ? "block" : "none";
    }
    if (subA) {
      subA.style.display = adm ? "block" : "none";
    }
    var staffEl = $("ponto-staff-panel");
    var hintEl = $("ponto-admin-hint");
    if (staffEl) {
      staffEl.style.display = staff ? "block" : "none";
    }
    if (hintEl) {
      hintEl.style.display = adm ? "block" : "none";
    }
    var envErr = $("ponto-envio-error");
    if (envErr) {
      envErr.textContent = "";
    }
    if (staff) {
      var fb = $("ponto-fallback-file");
      if (fb) {
        fb.value = "";
      }
      var ce = $("ponto-camera-error");
      if (ce) {
        ce.textContent = "";
      }
      await startPontoCamera();
    } else {
      stopPontoCamera();
    }
    var list = await refreshPontos();
    var tb = $("tbody-pontos");
    if (!tb) {
      return;
    }
    tb.innerHTML = "";
    if (list.length === 0) {
      var tr0 = document.createElement("tr");
      tr0.innerHTML =
        '<td colspan="4" class="empty-state">Nenhum registro ainda.</td>';
      tb.appendChild(tr0);
      return;
    }
    list.forEach(function (p) {
      var tr = document.createElement("tr");
      var src = escapeHtml(p.fotoUrl || "");
      tr.innerHTML =
        '<td class="ponto-col-foto"><img class="ponto-thumb" src="' +
        src +
        '" alt="Selfie" loading="lazy" width="72" height="72"/></td><td>' +
        escapeHtml(p.filialNome || "—") +
        "</td><td>" +
        escapeHtml(p.staffNome || "—") +
        ' <span class="muted">(' +
        (p.staffTipo === "auxiliar" ? "auxiliar" : "professor") +
        ")</span></td><td>" +
        formatDate(p.registroEm) +
        "</td>";
      tb.appendChild(tr);
    });
  }

  function renderLogin() {
    $("login-error").textContent = "";
    $("login-email").value = "";
    $("login-senha").value = "";
    if ($("login-matriz-error")) $("login-matriz-error").textContent = "";
    if ($("login-matriz-email")) $("login-matriz-email").value = "";
    if ($("login-matriz-senha")) $("login-matriz-senha").value = "";
    setLoginTab(loginPreferTab);
  }

  function renderLista() {
    var sess = getSessao();
    if (!sess || sess.papel === "admin_master" || !sess.filialId) return;
    void renderVideoAulasCard("lista-videoaulas-card", {
      showFilialSelect: false,
      filialId: sess.filialId,
      listId: "lista-videoaulas-list",
      allowUpload: true,
      formId: "lista-videoaulas-form",
      titleId: "lista-videoaulas-titulo",
      urlId: "lista-videoaulas-url",
      fileId: "lista-videoaulas-file",
      descId: "lista-videoaulas-desc",
      errorId: "lista-videoaulas-error",
    });
    var filial = getFilial(sess.filialId);
    $("lista-filial-nome").textContent = filial ? filial.nome : "";

    var filtro = $("filtro-status").value;
    var atletas = getAtletasFilial(sess.filialId).filter(function (a) {
      if (filtro === "todos") return true;
      return a.status === filtro;
    });
    atletas.sort(function (a, b) {
      return new Date(b.criadoEm) - new Date(a.criadoEm);
    });

    var tbody = $("tbody-atletas");
    tbody.innerHTML = "";

    if (atletas.length === 0) {
      var tr = document.createElement("tr");
      tr.innerHTML =
        '<td colspan="7" class="empty-state">Nenhum cadastro neste filtro.</td>';
      tbody.appendChild(tr);
      return;
    }

    atletas.forEach(function (a) {
      var tr = document.createElement("tr");
      var stClass =
        "status status-" +
        (a.status === "aprovado"
          ? "aprovado"
          : a.status === "rejeitado"
            ? "rejeitado"
            : "pendente");
      tr.innerHTML =
        "<td>" +
        escapeHtml(a.nome) +
        "</td>" +
        "<td>" +
        escapeHtml(a.faixa || "—") +
        "</td>" +
        "<td>" +
        escapeHtml(resumoCategoriaPeso(a)) +
        "</td>" +
        "<td>" +
        escapeHtml(formatPesoKg(a.pesoKg)) +
        "</td>" +
        "<td><span class='" +
        stClass +
        "'>" +
        escapeHtml(statusLabel(a.status)) +
        "</span></td>" +
        "<td>" +
        formatDate(a.criadoEm) +
        "</td>" +
        "<td><button type='button' class='btn btn-sm btn-ghost btn-ver-ficha' data-id='" +
        a.id +
        "'>Ver ficha</button></td>";
      tbody.appendChild(tr);
    });

    tbody.querySelectorAll(".btn-ver-ficha").forEach(function (btn) {
      btn.addEventListener("click", function () {
        void openFicha(btn.getAttribute("data-id"));
      });
    });
  }

  function statusLabel(s) {
    if (s === "aprovado") return "Confirmado";
    if (s === "rejeitado") return "Não confirmado";
    return "Pendente";
  }

  function escapeHtml(t) {
    if (!t) return "";
    var d = document.createElement("div");
    d.textContent = t;
    return d.innerHTML;
  }

  function formatDate(iso) {
    try {
      var d = new Date(iso);
      return d.toLocaleDateString("pt-BR");
    } catch (_) {
      return iso;
    }
  }

  function formatPesoKg(v) {
    if (v === null || v === undefined || v === "") return "—";
    var n = Number(v);
    if (Number.isNaN(n) || n < 0) return "—";
    return (
      n.toLocaleString("pt-BR", {
        minimumFractionDigits: 0,
        maximumFractionDigits: 1,
      }) + " kg"
    );
  }

  function parsePesoKgInput(str) {
    var t = String(str || "").trim();
    if (t === "") return null;
    var n = parseFloat(t.replace(",", "."));
    if (Number.isNaN(n) || n < 0 || n > 300) return NaN;
    return Math.round(n * 10) / 10;
  }

  function fmtLimiteKg(x) {
    if (x === Infinity) return "";
    var hasDec = Math.abs(x % 1) > 1e-6;
    return x.toLocaleString("pt-BR", {
      minimumFractionDigits: hasDec ? 1 : 0,
      maximumFractionDigits: 1,
    });
  }

  function labelLinhaCategoria(row) {
    if (row.max === Infinity) {
      return row.n + " (sem limite superior)";
    }
    return row.n + " (até " + fmtLimiteKg(row.max) + " kg)";
  }

  function tituloDivisaoPeso(key) {
    if (!key) return "";
    if (DIVISAO_IDADE_LABELS[key]) return DIVISAO_IDADE_LABELS[key];
    return key;
  }

  function montarCategoriaPesoSalva(divisao, sexo, row) {
    var base = labelLinhaCategoria(row);
    var ctx =
      tituloDivisaoPeso(divisao) +
      " " +
      (sexo === "M" ? "masculino" : sexo === "F" ? "feminino" : "");
    return base + " — " + ctx;
  }

  function resumoCategoriaPeso(a) {
    if (a.categoriaPeso) {
      var t = a.categoriaPeso;
      return t.length > 42 ? t.slice(0, 40) + "…" : t;
    }
    return "—";
  }

  function findCategoriaRow(divisao, sexo, id) {
    var key = tabelaPesoInterna(divisao);
    if (!key || !sexo) return null;
    var tab = CBJJ_PESO_GI[key];
    if (!tab) return null;
    var rows = tab[sexo];
    if (!rows) return null;
    for (var i = 0; i < rows.length; i++) {
      if (rows[i].id === id) return rows[i];
    }
    return null;
  }

  function inferirCategoriaId(divisao, sexo, pesoKg) {
    var key = tabelaPesoInterna(divisao);
    if (!key || !sexo || pesoKg == null || Number.isNaN(pesoKg)) return null;
    var tab = CBJJ_PESO_GI[key];
    if (!tab) return null;
    var rows = tab[sexo];
    if (!rows) return null;
    for (var i = 0; i < rows.length; i++) {
      if (pesoKg <= rows[i].max) return rows[i].id;
    }
    return rows[rows.length - 1].id;
  }

  function rebuildCadCategoriaPesoSelect() {
    var sel = $("cad-categoria-peso");
    var sexo = $("cad-peso-sexo").value;
    var div = $("cad-peso-divisao").value;
    sel.innerHTML = "";

    if (div === "absoluto") {
      sel.disabled = false;
      var o1 = document.createElement("option");
      o1.value = "absoluto";
      o1.textContent = "Absoluto / categoria aberta";
      sel.appendChild(o1);
      sel.value = "absoluto";
      return;
    }

    if (isDivisaoInfantil(div)) {
      if (!sexo) {
        sel.disabled = true;
        var phI = document.createElement("option");
        phI.value = "";
        phI.textContent = "Selecione sexo e divisão";
        sel.appendChild(phI);
        return;
      }
      sel.disabled = false;
      var oInf = document.createElement("option");
      oInf.value = "infantil_regulamento";
      oInf.textContent =
        "Conforme tabela infantil do regulamento CBJJ / evento";
      sel.appendChild(oInf);
      sel.value = "infantil_regulamento";
      return;
    }

    var tabKey = tabelaPesoInterna(div);
    if (!div || !tabKey || !sexo) {
      sel.disabled = true;
      var ph = document.createElement("option");
      ph.value = "";
      ph.textContent = "Selecione sexo e divisão";
      sel.appendChild(ph);
      return;
    }

    sel.disabled = false;
    var first = document.createElement("option");
    first.value = "";
    first.textContent = "—";
    sel.appendChild(first);
    CBJJ_PESO_GI[tabKey][sexo].forEach(function (row) {
      var o = document.createElement("option");
      o.value = row.id;
      o.textContent = labelLinhaCategoria(row);
      sel.appendChild(o);
    });
  }

  function textoCategoriaSelecionada() {
    var sel = $("cad-categoria-peso");
    if (!sel || sel.disabled || !sel.value) return "";
    var opt = sel.options[sel.selectedIndex];
    return opt ? opt.textContent.trim() : "";
  }

  function validarBlocoPesagem() {
    var sexo = $("cad-peso-sexo").value;
    var div = $("cad-peso-divisao").value;
    var cat = $("cad-categoria-peso").value;
    if (!div && !sexo && !cat) return { ok: true };
    if (div === "absoluto") {
      if (!cat) {
        return {
          ok: false,
          msg: "Selecione a opção em categoria de peso (absoluto).",
        };
      }
      return { ok: true };
    }
    if (isDivisaoInfantil(div)) {
      if (!sexo) {
        return {
          ok: false,
          msg: "Para divisão infantil, informe o sexo.",
        };
      }
      if (!cat || cat !== "infantil_regulamento") {
        return {
          ok: false,
          msg: "Confirme a categoria de peso (infantil).",
        };
      }
      return { ok: true };
    }
    if (div) {
      if (!sexo) {
        return {
          ok: false,
          msg: "Para a divisão escolhida, informe o sexo (para listar a categoria de peso).",
        };
      }
      if (!cat) {
        return {
          ok: false,
          msg: "Selecione a categoria de peso ou limpe a divisão.",
        };
      }
    }
    if (sexo && !div) {
      return {
        ok: false,
        msg: "Selecione a divisão de pesagem ou limpe o sexo.",
      };
    }
    if (cat && !div) {
      return {
        ok: false,
        msg: "Selecione a divisão de pesagem.",
      };
    }
    return { ok: true };
  }

  function montarCategoriaParaSalvar() {
    var sexo = $("cad-peso-sexo").value;
    var div = $("cad-peso-divisao").value;
    var cat = $("cad-categoria-peso").value;
    if (!div && !cat) return { categoriaPeso: "", pesoSexo: null, pesoDivisao: null };
    if (div === "absoluto" && cat === "absoluto") {
      return {
        categoriaPeso: "Absoluto / categoria aberta",
        pesoSexo: sexo || null,
        pesoDivisao: "absoluto",
      };
    }
    if (isDivisaoInfantil(div) && cat === "infantil_regulamento") {
      return {
        categoriaPeso:
          tituloDivisaoPeso(div) +
          " — peso conforme tabela infantil CBJJ / regulamento do evento",
        pesoSexo: sexo,
        pesoDivisao: div,
      };
    }
    if (!div || !sexo || !cat) {
      return {
        categoriaPeso: "",
        pesoSexo: sexo || null,
        pesoDivisao: div || null,
      };
    }
    var row = findCategoriaRow(div, sexo, cat);
    if (!row) {
      return {
        categoriaPeso: textoCategoriaSelecionada(),
        pesoSexo: sexo,
        pesoDivisao: div,
      };
    }
    return {
      categoriaPeso: montarCategoriaPesoSalva(div, sexo, row),
      pesoSexo: sexo,
      pesoDivisao: div,
    };
  }

  async function renderPatrocinadoresSidebar(filialId, containerId) {
    var el = $(containerId);
    if (!el) return;
    var list = await fetchPatrocinadoresFilial(filialId);
    if (list.length === 0) {
      el.innerHTML =
        "<p class='empty-state' style='padding:1rem'>Espaço reservado para patrocinadores desta filial.</p>";
      return;
    }
    el.innerHTML = list
      .map(function (p) {
        return (
          "<div class='sponsor-item'>" +
          "<h3>" +
          escapeHtml(p.nome) +
          "</h3>" +
          "<div class='sponsor-links'>" +
          (p.whatsapp
            ? "<a class='wa' href='" +
              waLink(p.whatsapp) +
              "' target='_blank' rel='noopener'>WhatsApp</a>"
            : "") +
          (p.instagram
            ? "<a class='ig' href='" +
              igLink(p.instagram) +
              "' target='_blank' rel='noopener'>Instagram</a>"
            : "") +
          "</div></div>"
        );
      })
      .join("");
  }

  async function openFicha(atletaId) {
    var sess = getSessao();
    if (!sess || sess.papel === "admin_master" || !sess.filialId) return;
    var data = await apiGet(
      "atleta.php?id=" + encodeURIComponent(atletaId)
    );
    if (!data.ok || !data.atleta) {
      alert("Acesso negado.");
      return;
    }
    var a = data.atleta;
    if (a.filialId !== sess.filialId) {
      alert("Acesso negado.");
      return;
    }

    $("ficha-nome").textContent = a.nome;
    $("ficha-status").className =
      "status status-" +
      (a.status === "aprovado"
        ? "aprovado"
        : a.status === "rejeitado"
          ? "rejeitado"
          : "pendente");
    $("ficha-status").textContent = statusLabel(a.status);

    $("ficha-meta").innerHTML =
      metaRow("E-mail", a.email) +
      metaRow("Telefone", a.telefone) +
      metaRow("Data de nascimento", a.dataNascimento || "—") +
      metaRow("Faixa", a.faixa || "—") +
      metaRow(
        "Divisão (pesagem)",
        a.pesoDivisao ? tituloDivisaoPeso(a.pesoDivisao) : "—"
      ) +
      metaRow(
        "Sexo (categoria)",
        a.pesoSexo === "M"
          ? "Masculino"
          : a.pesoSexo === "F"
            ? "Feminino"
            : "—"
      ) +
      metaRow("Categoria de peso", a.categoriaPeso || "—") +
      metaRow("Peso com kimono", formatPesoKg(a.pesoKg)) +
      metaRow("CPF", formatCpfExibicao(a.cpf)) +
      metaRow("RG", a.rg ? String(a.rg) : "—") +
      metaRow("Observações", a.observacoes || "—");

    var docBox = $("ficha-docs");
    if (docBox) {
      docBox.innerHTML = "";
      var hasImg =
        a.fotoAluno ||
        a.docCpfFrente ||
        a.docCpfVerso ||
        a.docRgFrente ||
        a.docRgVerso;
      if (hasImg) {
        var h3 = document.createElement("h3");
        h3.textContent = "Imagens enviadas";
        docBox.appendChild(h3);
        var grid = document.createElement("div");
        grid.className = "ficha-docs-grid";
        function addFig(url, caption) {
          if (!url) return;
          var fig = document.createElement("figure");
          fig.className = "ficha-doc-figure";
          var im = document.createElement("img");
          im.src = url;
          im.alt = caption;
          im.loading = "lazy";
          var fc = document.createElement("figcaption");
          fc.textContent = caption;
          fig.appendChild(im);
          fig.appendChild(fc);
          grid.appendChild(fig);
        }
        addFig(a.fotoAluno, "Foto do aluno");
        addFig(a.docCpfFrente, "CPF — frente");
        addFig(a.docCpfVerso, "CPF — verso");
        addFig(a.docRgFrente, "RG — frente");
        addFig(a.docRgVerso, "RG — verso");
        docBox.appendChild(grid);
      }
    }

    var social = $("ficha-social");
    social.innerHTML = "";
    if (a.whatsapp) {
      var wa = document.createElement("a");
      wa.className = "wa";
      wa.href = waLink(a.whatsapp);
      wa.target = "_blank";
      wa.rel = "noopener";
      wa.textContent = "WhatsApp do atleta";
      social.appendChild(wa);
    }
    if (a.instagram) {
      var ig = document.createElement("a");
      ig.className = "ig";
      ig.href = igLink(a.instagram);
      ig.target = "_blank";
      ig.rel = "noopener";
      ig.textContent = "Instagram @" + a.instagram.replace(/^@/, "");
      social.appendChild(ig);
    }

    var acoes = $("ficha-acoes");
    acoes.innerHTML = "";
    if (a.status !== "aprovado") {
      var b1 = document.createElement("button");
      b1.type = "button";
      b1.className = "btn btn-success";
      b1.textContent = "Confirmar cadastro";
      b1.addEventListener("click", function () {
        void (async function () {
          await updateAtleta(atletaId, { status: "aprovado" });
          await openFicha(atletaId);
          renderLista();
        })();
      });
      acoes.appendChild(b1);
    }
    if (a.status !== "rejeitado") {
      var b2 = document.createElement("button");
      b2.type = "button";
      b2.className = "btn btn-danger";
      b2.textContent = "Não confirmar cadastro";
      b2.addEventListener("click", function () {
        if (confirm("Marcar este cadastro como não confirmado?")) {
          void (async function () {
            await updateAtleta(atletaId, { status: "rejeitado" });
            await openFicha(atletaId);
            renderLista();
          })();
        }
      });
      acoes.appendChild(b2);
    }

    await renderPatrocinadoresSidebar(a.filialId, "ficha-patrocinadores");
    showView("ficha");
  }

  function metaRow(label, value) {
    return (
      "<div class='meta-item'><strong>" +
      escapeHtml(label) +
      "</strong>" +
      escapeHtml(value) +
      "</div>"
    );
  }

  var cadastroUploadsBound = false;

  function limparPrevCadastro() {
    ["prev-foto-aluno", "prev-doc-cpf-f", "prev-doc-cpf-v", "prev-doc-rg-f", "prev-doc-rg-v"].forEach(
      function (pid) {
        var el = $(pid);
        if (!el) return;
        if (el.dataset.blobUrl) {
          URL.revokeObjectURL(el.dataset.blobUrl);
          delete el.dataset.blobUrl;
        }
        el.innerHTML = "";
      }
    );
    [
      "cad-foto-aluno-filename",
      "cad-doc-cpf-f-filename",
      "cad-doc-cpf-v-filename",
      "cad-doc-rg-f-filename",
      "cad-doc-rg-v-filename",
    ].forEach(function (fid) {
      var fe = $(fid);
      if (fe) fe.textContent = "Nenhum arquivo escolhido";
    });
  }

  function cadastroArquivoImagemPermitido(f) {
    var nome = String(f.name || "").toLowerCase();
    if (/\.(heic|heif|gif|bmp|tif|tiff)$/i.test(nome)) {
      return false;
    }
    var t = String(f.type || "").toLowerCase();
    if (t === "image/jpg" || t === "image/pjpeg") {
      return true;
    }
    if (/^image\/(jpeg|png|webp)$/i.test(t)) {
      return true;
    }
    if (!t || t === "application/octet-stream") {
      return /\.(jpe?g|png|webp)$/i.test(nome);
    }
    if (t.indexOf("image/") === 0 && /\.(jpe?g|png|webp)$/i.test(nome)) {
      return true;
    }
    return false;
  }

  function bindCadastroFilePreview(inputId, previewId) {
    var inp = $(inputId);
    var prev = $(previewId);
    var nameEl = $(inputId + "-filename");
    if (!inp || !prev) return;
    inp.addEventListener("change", function () {
      if (prev.dataset.blobUrl) {
        URL.revokeObjectURL(prev.dataset.blobUrl);
        delete prev.dataset.blobUrl;
      }
      prev.innerHTML = "";
      if (nameEl) nameEl.textContent = "Nenhum arquivo escolhido";
      var f = inp.files && inp.files[0];
      if (!f) return;
      if (!cadastroArquivoImagemPermitido(f)) {
        alert(
          "Use apenas imagem JPG, PNG ou WebP (máx. 5 MB). No iPhone, converta HEIC para JPG nas Fotos ou escolha “Mais compatível” ao exportar."
        );
        inp.value = "";
        return;
      }
      if (f.size > 5 * 1024 * 1024) {
        alert("Cada arquivo deve ter no máximo 5 MB.");
        inp.value = "";
        return;
      }
      if (nameEl) nameEl.textContent = f.name || "Arquivo selecionado";
      var u = URL.createObjectURL(f);
      prev.dataset.blobUrl = u;
      var im = document.createElement("img");
      im.className = "cad-preview-img";
      im.alt = "Pré-visualização";
      im.src = u;
      im.onerror = function () {
        URL.revokeObjectURL(u);
        delete prev.dataset.blobUrl;
        prev.innerHTML = "";
        if (nameEl) nameEl.textContent = "Nenhum arquivo escolhido";
        alert("Não foi possível pré-visualizar. Tente outro JPG ou PNG.");
        inp.value = "";
      };
      prev.appendChild(im);
    });
  }

  function bindCadastroCpfRgOnce() {
    var cpf = $("cad-cpf");
    if (cpf && !cpf.dataset.formatBound) {
      cpf.dataset.formatBound = "1";
      cpf.addEventListener("input", function () {
        cpf.value = String(cpf.value || "")
          .replace(/\D/g, "")
          .slice(0, 11);
      });
      cpf.addEventListener("blur", function () {
        cpf.value = String(cpf.value || "").replace(/\D/g, "").slice(0, 11);
      });
    }
    var rg = $("cad-rg");
    if (rg && !rg.dataset.formatBound) {
      rg.dataset.formatBound = "1";
      rg.addEventListener("input", function () {
        rg.value = String(rg.value || "")
          .replace(/[^\dA-Za-zÀ-ÖØ-öø-ÿ\s.\-_\/]/g, "")
          .slice(0, 32);
      });
    }
  }

  function bindCadastroUploadsOnce() {
    if (cadastroUploadsBound) return;
    cadastroUploadsBound = true;
    bindCadastroCpfRgOnce();
    bindCadastroFilePreview("cad-foto-aluno", "prev-foto-aluno");
    bindCadastroFilePreview("cad-doc-cpf-f", "prev-doc-cpf-f");
    bindCadastroFilePreview("cad-doc-cpf-v", "prev-doc-cpf-v");
    bindCadastroFilePreview("cad-doc-rg-f", "prev-doc-rg-f");
    bindCadastroFilePreview("cad-doc-rg-v", "prev-doc-rg-v");
  }

  function formatCpfExibicao(digits) {
    var d = String(digits || "").replace(/\D/g, "");
    if (d.length !== 11) {
      return digits ? String(digits) : "—";
    }
    return d.replace(/^(\d{3})(\d{3})(\d{3})(\d{2})$/, "$1.$2.$3-$4");
  }

  async function renderCadastroPublico() {
    await refreshFiliais();
    fillFilialSelect($("cad-filial"), true, "Selecione a filial");
    limparPrevCadastro();
    $("form-cadastro").reset();
    rebuildCadCategoriaPesoSelect();
    await renderPatrocinadoresPreview();
    await renderVideoAulasCard("cadastro-videoaulas-card", {
      showFilialSelect: false,
      filialSelectId: "cad-filial",
      listId: "cad-videoaulas-list",
      allowUpload: true,
      formId: "cad-videoaulas-form",
      titleId: "cad-videoaulas-titulo",
      urlId: "cad-videoaulas-url",
      fileId: "cad-videoaulas-file",
      descId: "cad-videoaulas-desc",
      errorId: "cad-videoaulas-error",
    });
  }

  async function renderPatrocinadoresPreview() {
    var fid = $("cad-filial").value;
    var box = $("cad-patrocinadores-preview");
    if (!fid) {
      box.innerHTML =
        "<p class='muted' style='color:var(--muted);font-size:0.9rem'>Ao escolher a filial, os patrocinadores aparecem aqui (área de marketing).</p>";
      return;
    }
    await renderPatrocinadoresSidebar(fid, "cad-patrocinadores-preview");
  }

  async function init() {
    if (await unregisterAllServiceWorkersHard()) {
      return;
    }
    var filialProbe = await refreshFiliais();
    await refreshProfessores();
    var logged = await refreshSession();

    bindCadastroUploadsOnce();

    $("btn-home").addEventListener("click", function () {
      void (async function () {
        var s = getSessao();
        if (s && s.papel === "admin_master") {
          await renderAdmin();
          showView("admin");
          return;
        }
        if (s) {
          await refreshAtletas();
          renderLista();
          showView("lista");
        } else {
          showView("home");
        }
      })();
    });

    $("menu-aluno-consultar").addEventListener("click", function () {
      closeAllNavDropdowns();
      void (async function () {
        await renderAlunoArea();
        showView("aluno");
      })();
    });

    $("menu-aluno-novo").addEventListener("click", function () {
      closeAllNavDropdowns();
      void (async function () {
        await renderCadastroPublico();
        showView("cadastro");
      })();
    });

    $("btn-aluno-scroll-hist").addEventListener("click", function () {
      var el = $("hist-cad-email");
      if (!el) return;
      var card = el.closest(".aluno-historico-card");
      if (card) {
        card.scrollIntoView({ behavior: "smooth", block: "center" });
      }
      try {
        el.focus({ preventScroll: true });
      } catch (_) {
        el.focus();
      }
    });

    $("btn-aluno-ir-cadastro").addEventListener("click", function () {
      void (async function () {
        await renderCadastroPublico();
        showView("cadastro");
      })();
    });

    $("btn-aluno-voltar-home").addEventListener("click", function () {
      showView("home");
    });

    $("form-hist-cad").addEventListener("submit", function (e) {
      e.preventDefault();
      void consultarHistoricoCadastro();
    });

    document.querySelectorAll(".nav-dropdown").forEach(function (dd) {
      dd.addEventListener("toggle", function () {
        if (dd.open) {
          document.querySelectorAll(".nav-dropdown").forEach(function (o) {
            if (o !== dd) {
              o.open = false;
            }
          });
        }
      });
    });

    $("login-tab-staff").addEventListener("click", function () {
      setLoginTab("staff");
    });
    $("login-tab-matriz").addEventListener("click", function () {
      setLoginTab("matriz");
    });

    $("menu-equipe-entrar").addEventListener("click", function () {
      closeAllNavDropdowns();
      loginPreferTab = "staff";
      renderLogin();
      showView("login");
      setLoginTab("staff");
    });

    $("menu-equipe-alunos").addEventListener("click", function () {
      closeAllNavDropdowns();
      void (async function () {
        var s = getSessao();
        if (!s || (s.papel !== "professor" && s.papel !== "auxiliar")) {
          loginPreferTab = "staff";
          renderLogin();
          showView("login");
          return;
        }
        await refreshAtletas();
        renderLista();
        showView("lista");
      })();
    });

    $("menu-equipe-reunioes").addEventListener("click", function () {
      closeAllNavDropdowns();
      if (getSessao() && getSessao().papel === "admin_master") {
        alert(
          "Reuniões são por filial. Entre com a conta do professor ou do auxiliar (menu Gestão da matriz → sair)."
        );
        return;
      }
      void renderReunioesView().then(function () {
        showView("reunioes");
      });
    });

    $("menu-equipe-ponto").addEventListener("click", function () {
      closeAllNavDropdowns();
      void (async function () {
        var s = getSessao();
        if (!s || (s.papel !== "professor" && s.papel !== "auxiliar")) {
          alert("Entre pela Área da unidade como professor ou auxiliar para registrar ponto.");
          loginPreferTab = "staff";
          renderLogin();
          showView("login");
          return;
        }
        showView("ponto");
        await renderPonto();
      })();
    });

    $("menu-matriz-entrar").addEventListener("click", function () {
      closeAllNavDropdowns();
      loginPreferTab = "matriz";
      renderLogin();
      showView("login");
      setLoginTab("matriz");
    });

    $("menu-matriz-filiais").addEventListener("click", function () {
      closeAllNavDropdowns();
      void (async function () {
        var s = getSessao();
        if (!s || s.papel !== "admin_master") {
          alert("Acesso da matriz. Use Gestão da matriz → Entrar como administrador.");
          loginPreferTab = "matriz";
          renderLogin();
          showView("login");
          setLoginTab("matriz");
          return;
        }
        await renderAdmin();
        $("form-add-filial").reset();
        $("form-add-professor").reset();
        $("form-add-auxiliar").reset();
        $("adm-prof-error").textContent = "";
        $("adm-aux-error").textContent = "";
        fillProfessoresForAux();
        showView("admin");
      })();
    });

    $("menu-matriz-posicao").addEventListener("click", function () {
      closeAllNavDropdowns();
      void (async function () {
        var s = getSessao();
        if (!s || s.papel !== "admin_master") {
          alert("Área da matriz. Entre em Gestão da matriz → Entrar como administrador.");
          loginPreferTab = "matriz";
          renderLogin();
          showView("login");
          setLoginTab("matriz");
          return;
        }
        await renderPosicaoDiaMatriz();
        showView("posicao-dia");
      })();
    });

    $("menu-matriz-registros").addEventListener("click", function () {
      closeAllNavDropdowns();
      void (async function () {
        var s = getSessao();
        if (!s || s.papel !== "admin_master") {
          alert("Só o administrador da matriz vê todos os registros. Entre em Gestão da matriz.");
          loginPreferTab = "matriz";
          renderLogin();
          showView("login");
          setLoginTab("matriz");
          return;
        }
        showView("ponto");
        await renderPonto();
      })();
    });

    $("ponto-btn-registrar").addEventListener("click", function () {
      void (async function () {
        var s = getSessao();
        if (!s || (s.papel !== "professor" && s.papel !== "auxiliar")) {
          return;
        }
        var err = $("ponto-envio-error");
        if (err) err.textContent = "";
        var fd = new FormData();
        var fallback = $("ponto-fallback-file");
        if (fallback && fallback.files && fallback.files[0]) {
          fd.append("foto", fallback.files[0]);
        } else {
          var canvas = pontoDesenhaSelfie();
          if (!canvas) {
            if (err) {
              err.textContent =
                "Não foi possível capturar a imagem. Aguarde a prévia do vídeo ou selecione a opção alternativa (câmera do sistema) abaixo.";
            }
            return;
          }
          var blob = await new Promise(function (res) {
            canvas.toBlob(
              function (b) {
                res(b);
              },
              "image/jpeg",
              0.88
            );
          });
          if (!blob) {
            if (err) err.textContent = "Não foi possível gerar a foto.";
            return;
          }
          fd.append("foto", blob, "selfie.jpg");
        }
        var resp = await apiPostMultipart("pontos.php", fd);
        if (!resp.ok) {
          if (err) {
            err.textContent = resp.error || "Não foi possível registrar o ponto.";
          }
          return;
        }
        if (fallback) fallback.value = "";
        await renderPonto();
      })();
    });

    $("btn-reunioes-notif").addEventListener("click", function () {
      if (typeof Notification === "undefined") {
        alert("Notificações não disponíveis neste navegador.");
        return;
      }
      Notification.requestPermission().catch(function () {});
    });

    $("form-sessao-whatsapp").addEventListener("submit", function (e) {
      e.preventDefault();
      void (async function () {
        var err = $("sessao-whatsapp-error");
        err.style.display = "none";
        err.textContent = "";
        var d = await apiPost("contato-whatsapp.php", {
          whatsapp: $("sessao-whatsapp").value,
        });
        if (!d.ok) {
          err.textContent = d.error || "Não foi possível salvar.";
          err.style.display = "block";
          return;
        }
        if (sessao) sessao.whatsapp = d.whatsapp || "";
        $("sessao-whatsapp").value = sessao ? sessao.whatsapp || "" : "";
        void fetchEquipeWhatsappFilial().then(function () {
          renderReunioesLista();
        });
      })();
    });

    $("reunioes-lista").addEventListener("click", function (ev) {
      var seq = ev.target.closest(".reuniao-wa-seq");
      if (!seq) return;
      var id = seq.getAttribute("data-reuniao-id");
      var r = reunioesCache.find(function (x) {
        return x.id === id;
      });
      if (!r || !equipeWhatsappCache.length) return;
      var texto = textoAvisoEquipeReuniao(r);
      var enc = encodeURIComponent(texto);
      equipeWhatsappCache.forEach(function (p, i) {
        setTimeout(function () {
          window.open(
            waLink(p.whatsapp) + "?text=" + enc,
            "_blank",
            "noopener,noreferrer"
          );
        }, i * 450);
      });
    });

    $("form-reuniao").addEventListener("submit", function (e) {
      e.preventDefault();
      void (async function () {
        var err = $("reun-error");
        err.style.display = "none";
        err.textContent = "";
        var v = $("reun-inicio").value;
        if (!v) {
          err.textContent = "Informe data e hora.";
          err.style.display = "block";
          return;
        }
        var inicioIso = new Date(v).toISOString();
        var d = await apiPost("reunioes.php", {
          titulo: $("reun-titulo").value.trim(),
          linkUrl: $("reun-link").value.trim(),
          inicioEm: inicioIso,
          lembreteMinutos: parseInt($("reun-lembrete").value, 10) || 15,
        });
        if (!d.ok) {
          err.textContent = d.error || "Não foi possível agendar.";
          err.style.display = "block";
          return;
        }
        $("form-reuniao").reset();
        if (d.professoresAviso) {
          equipeWhatsappCache = d.professoresAviso;
        } else {
          await fetchEquipeWhatsappFilial();
        }
        await fetchReunioesLista();
        renderReunioesLista();
        renderBannerAvisoAgendamento(d.reuniao, d.professoresAviso || []);
      })();
    });

    $("adm-aux-filial").addEventListener("change", function () {
      fillProfessoresForAux();
    });

    $("form-add-filial").addEventListener("submit", function (e) {
      e.preventDefault();
      void (async function () {
        await addFilial({
          nome: $("adm-filial-nome").value,
          cidade: $("adm-filial-cidade").value,
        });
        $("form-add-filial").reset();
        await renderAdmin();
      })();
    });

    $("form-add-professor").addEventListener("submit", function (e) {
      e.preventDefault();
      void (async function () {
        $("adm-prof-error").textContent = "";
        var r = await addProfessor({
          filialId: $("adm-prof-filial").value,
          nome: $("adm-prof-nome").value,
          email: $("adm-prof-email").value,
          senha: $("adm-prof-senha").value,
          whatsapp: $("adm-prof-whatsapp").value,
        });
        if (r.erro) {
          $("adm-prof-error").textContent = r.erro;
          return;
        }
        $("form-add-professor").reset();
        await renderAdmin();
      })();
    });

    $("form-add-auxiliar").addEventListener("submit", function (e) {
      e.preventDefault();
      void (async function () {
        $("adm-aux-error").textContent = "";
        var r = await addAuxiliar({
          filialId: $("adm-aux-filial").value,
          professorId: $("adm-aux-professor").value,
          nome: $("adm-aux-nome").value,
          email: $("adm-aux-email").value,
          senha: $("adm-aux-senha").value,
        });
        if (r.erro) {
          $("adm-aux-error").textContent = r.erro;
          return;
        }
        $("form-add-auxiliar").reset();
        await renderAdmin();
      })();
    });

    $("form-login").addEventListener("submit", function (e) {
      e.preventDefault();
      void (async function () {
        var email = $("login-email").value;
        var senha = $("login-senha").value;
        var p = await loginProfessor(email, senha);
        if (!p) {
          $("login-error").textContent = "E-mail ou senha incorretos.";
          return;
        }
        await refreshAtletas();
        renderHeader();
        renderLista();
        showView("lista");
        startReuniaoReminders();
      })();
    });

    $("form-login-matriz").addEventListener("submit", function (e) {
      e.preventDefault();
      void (async function () {
        $("login-matriz-error").textContent = "";
        var email = $("login-matriz-email").value;
        var senha = $("login-matriz-senha").value;
        var adm = await loginAdminMatriz(email, senha);
        if (!adm) {
          $("login-matriz-error").textContent = "E-mail ou senha incorretos.";
          return;
        }
        stopReuniaoReminders();
        atletasCache = [];
        await refreshFiliais();
        await refreshProfessores();
        await refreshAuxiliares();
        renderHeader();
        await renderAdmin();
        showView("admin");
      })();
    });

    $("btn-logout").addEventListener("click", function () {
      void (async function () {
        await logout();
        renderHeader();
        showView("home");
      })();
    });

    $("filtro-status").addEventListener("change", function () {
      void (async function () {
        var s = getSessao();
        if (s && s.papel !== "admin_master") await refreshAtletas();
        renderLista();
      })();
    });

    $("btn-voltar-lista").addEventListener("click", function () {
      void (async function () {
        var s = getSessao();
        if (s && s.papel === "admin_master") {
          await renderAdmin();
          showView("admin");
          return;
        }
        if (s) await refreshAtletas();
        renderLista();
        showView("lista");
      })();
    });

    $("cad-filial").addEventListener("change", function () {
      void renderPatrocinadoresPreview();
      void renderVideoAulasCard("cadastro-videoaulas-card", {
        showFilialSelect: false,
        filialSelectId: "cad-filial",
        listId: "cad-videoaulas-list",
        allowUpload: true,
        formId: "cad-videoaulas-form",
        titleId: "cad-videoaulas-titulo",
        urlId: "cad-videoaulas-url",
        fileId: "cad-videoaulas-file",
        descId: "cad-videoaulas-desc",
        errorId: "cad-videoaulas-error",
      });
    });

    $("cad-peso-sexo").addEventListener("change", rebuildCadCategoriaPesoSelect);
    $("cad-peso-divisao").addEventListener(
      "change",
      rebuildCadCategoriaPesoSelect
    );

    $("btn-sugerir-peso").addEventListener("click", function () {
      var pesoKg = parsePesoKgInput($("cad-peso").value);
      if (pesoKg == null || Number.isNaN(pesoKg)) {
        alert("Informe o peso com kimono (kg) para sugerir a categoria.");
        return;
      }
      var sexo = $("cad-peso-sexo").value;
      var div = $("cad-peso-divisao").value;
      if (!sexo || !div || div === "absoluto") {
        alert(
          "Selecione sexo e divisão (Adulto/Master ou Juvenil) para usar a sugestão."
        );
        return;
      }
      if (isDivisaoInfantil(div)) {
        alert(
          "Na divisão infantil, a tabela de peso varia por idade e evento — use o regulamento CBJJ / edital."
        );
        return;
      }
      rebuildCadCategoriaPesoSelect();
      var id = inferirCategoriaId(div, sexo, pesoKg);
      if (id) $("cad-categoria-peso").value = id;
    });

    $("form-cadastro").addEventListener("submit", function (e) {
      e.preventDefault();
      void (async function () {
        var filialId = $("cad-filial").value;
        if (!filialId) {
          alert("Selecione a filial.");
          return;
        }
        var nome = $("cad-nome").value.trim();
        if (!nome) {
          alert("Informe o nome.");
          return;
        }
        var chk = validarBlocoPesagem();
        if (!chk.ok) {
          alert(chk.msg);
          return;
        }
        var pesoKg = parsePesoKgInput($("cad-peso").value);
        if (Number.isNaN(pesoKg)) {
          alert("Informe um peso válido em kg (0 a 300) ou deixe em branco.");
          return;
        }
        var blocoPeso = montarCategoriaParaSalvar();
        var fd = new FormData();
        fd.append("filialId", filialId);
        fd.append("nome", nome);
        fd.append("email", $("cad-email").value.trim());
        fd.append("telefone", $("cad-telefone").value.trim());
        fd.append("dataNascimento", $("cad-nasc").value);
        fd.append("faixa", $("cad-faixa").value);
        if (blocoPeso.pesoSexo != null && blocoPeso.pesoSexo !== "") {
          fd.append("pesoSexo", blocoPeso.pesoSexo);
        }
        if (blocoPeso.pesoDivisao != null && blocoPeso.pesoDivisao !== "") {
          fd.append("pesoDivisao", blocoPeso.pesoDivisao);
        }
        fd.append("categoriaPeso", blocoPeso.categoriaPeso || "");
        fd.append(
          "pesoKg",
          pesoKg === null || pesoKg === undefined ? "" : String(pesoKg)
        );
        fd.append("whatsapp", $("cad-wa").value.replace(/\D/g, ""));
        fd.append("instagram", $("cad-ig").value.replace(/^@/, "").trim());
        fd.append("observacoes", $("cad-obs").value.trim());
        fd.append("cpf", $("cad-cpf").value.replace(/\D/g, ""));
        fd.append("rg", $("cad-rg").value.trim());
        var fFoto = $("cad-foto-aluno").files && $("cad-foto-aluno").files[0];
        if (fFoto) fd.append("foto_aluno", fFoto);
        var fCpfF = $("cad-doc-cpf-f").files && $("cad-doc-cpf-f").files[0];
        if (fCpfF) fd.append("doc_cpf_frente", fCpfF);
        var fCpfV = $("cad-doc-cpf-v").files && $("cad-doc-cpf-v").files[0];
        if (fCpfV) fd.append("doc_cpf_verso", fCpfV);
        var fRgF = $("cad-doc-rg-f").files && $("cad-doc-rg-f").files[0];
        if (fRgF) fd.append("doc_rg_frente", fRgF);
        var fRgV = $("cad-doc-rg-v").files && $("cad-doc-rg-v").files[0];
        if (fRgV) fd.append("doc_rg_verso", fRgV);
        var resp = await apiPostMultipart("cadastro.php", fd);
        if (!resp.ok) {
          alert(resp.error || "Não foi possível enviar o cadastro.");
          return;
        }
        alert(
          "Cadastro enviado! O professor da filial irá analisar e confirmar ou não o cadastro."
        );
        await renderCadastroPublico();
      })();
    });

    $("link-reset-demo").addEventListener("click", function (e) {
      e.preventDefault();
      void (async function () {
        var s = getSessao();
        if (!s || s.papel !== "admin_master") {
          alert(
            "Somente o administrador da matriz pode restaurar os dados de exemplo. Entre em Gestão da matriz → Entrar como administrador."
          );
          return;
        }
        if (
          confirm(
            "Isso apaga todos os dados no servidor e recria o exemplo. Continuar?"
          )
        ) {
          var resp = await apiPost("reset-demo.php", {});
          if (!resp.ok) {
            alert(resp.error || "Não foi possível restaurar.");
            return;
          }
          sessao = null;
          atletasCache = [];
          await refreshFiliais();
          await refreshProfessores();
          await refreshAuxiliares();
          renderHeader();
          showView("home");
          alert(
            "Dados restaurados. Faça login novamente como ADM da matriz (matriz@brotherscompany.com.br / matriz2026)."
          );
        }
      })();
    });

    if (logged) {
      if (getSessao() && getSessao().papel === "admin_master") {
        renderHeader();
        await renderAdmin();
        showView("admin");
      } else {
        await refreshAtletas();
        renderHeader();
        renderLista();
        showView("lista");
        startReuniaoReminders();
      }
    } else {
      showView("home");
    }

    if (filialProbe && filialProbe.networkError === true) {
      bootApiOfflineBanner(
        filialProbe.error || "Servidor não respondeu (PHP parado ou endereço errado)."
      );
    }
  }

  function bootApiOfflineBanner(det) {
    var main = document.querySelector("main");
    if (!main) return;
    var old = $("api-offline-banner");
    if (old) old.remove();
    var el = document.createElement("div");
    el.id = "api-offline-banner";
    el.className = "card";
    el.setAttribute("role", "alert");
    el.style.cssText =
      "margin: 1rem 0; border-color: rgba(196,76,76,0.55); background: rgba(196,76,76,0.12)";
    var prot = window.location.protocol;
    var tip =
      prot === "file:"
        ? "Não abra o arquivo direto do disco. Use o atalho <strong>abrir-site-local.bat</strong> ou o servidor PHP na pasta do projeto."
        : "Inicie o PHP na pasta deste projeto (scripts <strong>servidor-local.ps1</strong> ou <strong>abrir-site-local.bat</strong>) e atualize usando o endereço mostrado na janela do servidor.";
    var testApi = "";
    try {
      testApi = new URL("filiais.php", window.location.origin + API_PREFIX).href;
    } catch (e2) {
      testApi = window.location.origin + API_PREFIX + "filiais.php";
    }
    var portHint =
      prot === "http:" || prot === "https:"
        ? "<br /><small>Página atual: " +
          escapeHtml(window.location.origin + window.location.pathname) +
          "<br />Teste a API direto (deve aparecer JSON): " +
          '<span style="user-select:all">' +
          escapeHtml(testApi) +
          "</span>" +
          "<br />Abra sempre pelo <strong>abrir-site-local.bat</strong> e use a porta que aparece na janela preta.</small>"
        : "";
    el.innerHTML =
      "<h2 style='margin-top:0;font-size:1.05rem;color:#fca5a5'>Sem conexão com o servidor PHP</h2>" +
      "<p style='margin:0.5rem 0 0;font-size:0.95rem'>" +
      escapeHtml(det) +
      ". " +
      tip +
      portHint +
      "</p>";
    main.insertBefore(el, main.firstChild);
    showView("home");
    renderHeader();
  }

  function boot() {
    init().catch(function (err) {
      console.error(err);
      bootApiOfflineBanner(
        err instanceof Error ? err.message : "Erro inesperado ao iniciar."
      );
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
