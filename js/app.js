(function () {
  "use strict";

  const API_PREFIX = "api/";

  let filiaisCache = [];
  let professoresCache = [];
  let auxiliaresCache = [];
  let atletasCache = [];
  let sessao = null;

  async function apiGet(path) {
    const res = await fetch(API_PREFIX + path, { credentials: "same-origin" });
    return res.json();
  }

  async function apiPost(path, body) {
    const res = await fetch(API_PREFIX + path, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(body || {}),
    });
    return res.json();
  }

  async function refreshFiliais() {
    const d = await apiGet("filiais.php");
    if (d.ok) filiaisCache = d.filiais;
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
    const d = await apiGet("atletas.php");
    if (d.ok) {
      atletasCache = d.atletas;
    } else {
      atletasCache = [];
    }
  }

  async function refreshSession() {
    const d = await apiGet("me.php");
    if (d.ok && d.sessao) {
      sessao = {
        professorId: d.sessao.professorId || null,
        auxiliarId: d.sessao.auxiliarId || null,
        filialId: d.sessao.filialId,
        papel: d.sessao.papel || "professor",
        nome: d.sessao.nome || "",
      };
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

  async function addProfessor(dados) {
    const d = await apiPost("professores.php", {
      filialId: dados.filialId,
      nome: dados.nome,
      email: dados.email,
      senha: dados.senha,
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
      };
      return d.auxiliar;
    }
    sessao = {
      professorId: d.professor.id,
      auxiliarId: null,
      filialId: d.professor.filialId,
      papel: "professor",
      nome: d.professor.nome,
    };
    return d.professor;
  }

  async function logout() {
    await apiPost("logout.php", {});
    sessao = null;
    atletasCache = [];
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
        '<tr><td colspan="2" class="empty-state">Nenhuma filial cadastrada.</td></tr>';
    } else {
      filiais.forEach(function (f) {
        var tr = document.createElement("tr");
        tr.innerHTML =
          "<td>" +
          escapeHtml(f.nome) +
          "</td><td>" +
          escapeHtml(f.cidade) +
          "</td>";
        tbF.appendChild(tr);
      });
    }

    var profs = professoresCache.slice();
    profs.sort(function (a, b) {
      return a.nome.localeCompare(b.nome, "pt-BR");
    });
    tbP.innerHTML = "";
    if (profs.length === 0) {
      tbP.innerHTML =
        '<tr><td colspan="3" class="empty-state">Nenhum professor cadastrado.</td></tr>';
    } else {
      profs.forEach(function (p) {
        var filial = getFilial(p.filialId);
        var tr = document.createElement("tr");
        tr.innerHTML =
          "<td>" +
          escapeHtml(p.nome) +
          "</td><td>" +
          escapeHtml(p.email) +
          "</td><td>" +
          escapeHtml(filial ? filial.nome : "—") +
          "</td>";
        tbP.appendChild(tr);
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
          '<tr><td colspan="4" class="empty-state">Nenhum auxiliar cadastrado.</td></tr>';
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
            "</td>";
          tbX.appendChild(tr);
        });
      }
    }

    fillFilialSelect($("adm-prof-filial"), true, "Selecione a filial");
    fillFilialSelect($("adm-aux-filial"), true, "Selecione a filial");
    fillProfessoresForAux();
  }

  function waLink(num) {
    const n = String(num).replace(/\D/g, "");
    return "https://wa.me/" + n;
  }

  function igLink(user) {
    const u = String(user).replace(/^@/, "").trim();
    return "https://instagram.com/" + encodeURIComponent(u);
  }

  /* --- DOM --- */

  function $(id) {
    return document.getElementById(id);
  }

  function showView(name) {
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
      var filial = getFilial(sess.filialId);
      var role = sess.papel === "auxiliar" ? "Auxiliar" : "Professor";
      var nome = sess.nome ? String(sess.nome).trim() : "";
      var prefix = nome ? role + ": " + nome + " · " : "";
      userEl.textContent = prefix + (filial ? filial.nome : "Filial");
      btnLogout.style.display = "inline-flex";
    } else {
      userEl.textContent = "";
      btnLogout.style.display = "none";
    }
  }

  function renderLogin() {
    $("login-error").textContent = "";
    $("login-email").value = "";
    $("login-senha").value = "";
  }

  function renderLista() {
    var sess = getSessao();
    if (!sess) return;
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
    if (!sess) return;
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
      metaRow("Observações", a.observacoes || "—");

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

  async function renderCadastroPublico() {
    await refreshFiliais();
    fillFilialSelect($("cad-filial"), true, "Selecione a filial");
    $("form-cadastro").reset();
    rebuildCadCategoriaPesoSelect();
    await renderPatrocinadoresPreview();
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
    await refreshFiliais();
    await refreshProfessores();
    var logged = await refreshSession();

    $("btn-home").addEventListener("click", function () {
      void (async function () {
        if (getSessao()) {
          await refreshAtletas();
          renderLista();
          showView("lista");
        } else {
          showView("home");
        }
      })();
    });

    $("nav-cadastro-aluno").addEventListener("click", function () {
      void (async function () {
        await renderCadastroPublico();
        showView("cadastro");
      })();
    });

    $("nav-area-aluno").addEventListener("click", function () {
      void (async function () {
        await renderAlunoArea();
        showView("aluno");
      })();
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

    $("btn-login-nav").addEventListener("click", function () {
      renderLogin();
      showView("login");
    });

    $("nav-admin-filiais").addEventListener("click", function () {
      void (async function () {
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
        if (getSessao()) await refreshAtletas();
        renderLista();
      })();
    });

    $("btn-voltar-lista").addEventListener("click", function () {
      void (async function () {
        if (getSessao()) await refreshAtletas();
        renderLista();
        showView("lista");
      })();
    });

    $("cad-filial").addEventListener("change", function () {
      void renderPatrocinadoresPreview();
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
        var resp = await apiPost("cadastro.php", {
          filialId: filialId,
          nome: nome,
          email: $("cad-email").value.trim(),
          telefone: $("cad-telefone").value.trim(),
          dataNascimento: $("cad-nasc").value,
          faixa: $("cad-faixa").value,
          pesoSexo: blocoPeso.pesoSexo,
          pesoDivisao: blocoPeso.pesoDivisao,
          categoriaPeso: blocoPeso.categoriaPeso,
          pesoKg: pesoKg,
          whatsapp: $("cad-wa").value.replace(/\D/g, ""),
          instagram: $("cad-ig").value.replace(/^@/, "").trim(),
          observacoes: $("cad-obs").value.trim(),
        });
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
        if (
          confirm(
            "Isso apaga todos os dados no servidor e recria o exemplo. Continuar?"
          )
        ) {
          await apiPost("reset-demo.php", {});
          sessao = null;
          atletasCache = [];
          await refreshFiliais();
          await refreshProfessores();
          renderHeader();
          showView("home");
        }
      })();
    });

    if (logged) {
      await refreshAtletas();
      renderHeader();
      renderLista();
      showView("lista");
    } else {
      showView("home");
    }
  }

  function boot() {
    init().catch(function (err) {
      console.error(err);
      alert("Erro ao conectar ao servidor. Verifique se o PHP está rodando.");
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
