<?php if (!isset($_SESSION))
  session_start(); ?>

<?php
// pega linha e lote via GET
$codLinha = (int) ($_GET['codlinhasepar'] ?? 0);
$seqlote = (int) ($_GET['seqlote'] ?? 0);
$nroquebra = (int) ($_GET['nroquebra'] ?? 0);

// se não veio linha, volta para letras
if ($codLinha <= 0) {
  echo "<script>window.location.href='index.php?page=letrasconfsepar';</script>";
  exit();
}

$nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
if ($nrocarga <= 0) {
  echo "<script>window.location.href='index.php?page=inicioconfsepar';</script>";
  exit();
}
?>

<div class="app-container pt-3 px-3">
  <div class="d-flex flex-column align-items-start mb-3">
    <div class="d-flex align-items-center mb-2">
      <a href="index.php?page=letrasconfsepar" class="text-dark me-2 text-decoration-none">
        <i class="bi bi-arrow-left fs-3"></i>
      </a>
      <h5 class="mb-0 fw-bold" style="font-size: 1.4rem;">Conferência</h5>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-1 w-100">
      <span class="badge bg-primary px-3 py-2 rounded-pill shadow-sm flex-fill text-center"
        style="font-size: 0.9rem;">Carga: <?= $nrocarga ?></span>
      <span class="badge bg-success px-3 py-2 rounded-pill shadow-sm flex-fill text-center"
        style="font-size: 0.9rem;">Lote: <?= $seqlote ?></span>
      <span class="badge bg-info text-dark px-3 py-2 rounded-pill shadow-sm flex-fill text-center"
        style="font-size: 0.9rem;">Quebra: <?= $nroquebra ?></span>
    </div>
  </div>

  <!-- Resumo solicitado removido a pedido -->
  <!-- Progresso da linha (stub) -->
  <div class="app-card p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <div class="text-label text-muted">Progresso da linha</div>
      <div class="fw-bold text-dark">
        <span id="itensFeitos">0</span> / <span id="itensTotal">0</span>
      </div>
    </div>
    <div class="progress" style="height: 8px; border-radius: 4px;">
      <div class="progress-bar bg-success" id="barraProgresso" role="progressbar" style="width:0%;"></div>
    </div>
  </div>

  <!-- Inputs -->
  <div class="mb-3">
    <label class="text-label mb-1">Etiqueta cliente</label>
    <div class="input-group">
      <span class="input-group-text bg-white border-end-0"><i class="bi bi-qr-code text-muted"></i></span>
      <input type="text" class="form-control app-input border-start-0 ps-0 text-center fw-bold" style="height: 54px;"
        id="etiquetaCliente" placeholder="Scan etiqueta cliente">
    </div>
  </div>

  <div class="mb-3">
    <label class="text-label mb-1">Etiqueta fornecedor (GS1-128)</label>
    <div class="input-group">
      <span class="input-group-text bg-white border-end-0"><i class="bi bi-upc-scan text-muted"></i></span>
      <input type="text" class="form-control app-input border-start-0 ps-0 text-center fw-bold text-primary"
        style="height: 54px;" id="etiquetaFornecedor" placeholder="Scan GS1-128">
      <button class="btn btn-primary px-3 shadow-none" type="button" onclick="confsepar_manualSubmitGS1()"
        style="z-index: 1;">
        <i class="bi bi-search" style="font-size: 1.2rem;"></i>
      </button>
    </div>
  </div>

  <!-- Loading Overlay -->
  <div id="loadingOverlay" style="
  display:none;
  position:fixed;
  inset:0;
  background:rgba(0,0,0,.35);
  z-index:9999;
">
    <div style="
    position:absolute;
    top:50%;
    left:50%;
    transform:translate(-50%,-50%);
    background:#fff;
    border-radius:12px;
    padding:16px 18px;
    min-width:240px;
    box-shadow:0 10px 30px rgba(0,0,0,.2);
    text-align:center;
    font-family:system-ui, -apple-system, Segoe UI, Roboto, Arial;
  ">
      <div class="spinner-border" role="status" aria-hidden="true"></div>
      <div style="margin-top:10px; font-weight:600;">Consultando etiqueta+GS1...</div>
      <div style="margin-top:4px; font-size:12px; color:#666;">
        Aguarde, isso pode levar alguns segundos.
      </div>
    </div>
  </div>

  <!-- peso e qtd -->
  <div class="row g-2 mb-3 d-none">
    <div class="col-6">
      <label class="text-label mb-1">Peso (KG)</label>
      <input type="text" inputmode="decimal" class="form-control app-input text-center fw-bold" style="height: 50px;"
        id="pesoKg" placeholder="Ex: 1,250">
    </div>
    <div class="col-6">
      <label class="text-label mb-1">Qtd caixas</label>
      <input type="number" inputmode="numeric" class="form-control app-input text-center fw-bold" style="height: 50px;"
        id="qtdCx" placeholder="1" value="1" min="1">
    </div>
  </div>

  <!-- Status -->
  <div class="mb-4">
    <div id="statusBox" class="alert alert-secondary py-3 mb-0 border-0 rounded-3 text-center fw-medium" role="alert"
      style="font-size:14px;">
      Aguardando leitura...
    </div>
  </div>

  <!-- Card do produto -->
  <div class="app-card highlight-box p-3 mb-4">
    <div class="row g-3">
      <div class="col-6">
        <div class="text-label">GTIN/DUN (AI 01)</div>
        <div class="fw-bold" id="gtin">---</div>
      </div>
      <div class="col-6">
        <div class="text-label">SeqProduto</div>
        <div class="fw-bold text-primary" id="codProduto">---</div>
      </div>

      <div class="col-12 border-top pt-2">
        <div class="text-label">Descrição</div>
        <div class="fw-bold text-truncate" id="descProduto">Aguardando leitura...</div>
      </div>

      <div class="col-6 border-top pt-2">
        <div class="text-label">Peso conf.</div>
        <div class="fw-bold text-success" id="pesoConferido">--,-- KG</div>
      </div>
      <div class="col-6 border-top pt-2">
        <div class="text-label">Qtd cx conf.</div>
        <div class="fw-bold text-success" id="caixasConferidas">--</div>
      </div>
    </div>
  </div>

  <div class="bottom-action-bar-spacer"></div>

  <!-- Bottom Action Bar Fixed -->
  <div class="bottom-action-bar">
    <button type="button" class="btn btn-outline-danger btn-app px-3" style="height: 56px;"
      onclick="confsepar_limparTudo()" title="Limpar Tudo">
      <i class="bi bi-trash"></i>
    </button>

    <button type="button" class="btn btn-outline-primary btn-app px-3" style="height: 56px;"
      onclick="confsepar_listarProdutos()" title="Lista de Produtos">
      <i class="bi bi-list-ul"></i>
    </button>

    <button type="button" class="btn btn-success btn-app flex-grow-1" style="height: 56px;"
      onclick="confsepar_pedirConfirmacaoFinalizar()">
      <i class="bi bi-flag-fill"></i> Concluir Quebra
    </button>
  </div>
</div>

<!-- Modal de Autorização do Gestor -->
<div class="modal fade" id="modalGestorLote" tabindex="-1" aria-labelledby="modalGestorLoteLabel" aria-hidden="true"
  data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title text-danger" id="modalGestorLoteLabel"><i class="bi bi-shield-lock"></i> Requer
          Autorização</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <p>A finalização deste lote requer aprovação do Gestor.</p>
        <div id="gestorLoteError" class="alert alert-danger d-none py-2 px-3 fw-bold mb-3 small" role="alert">
          <i class="bi bi-x-circle me-1"></i> Usuário ou senha inválidos
        </div>
        <div class="mb-3">
          <label class="form-label text-muted small fw-bold">Usuário do Gestor</label>
          <input type="text" class="form-control" id="gestorUserLote" placeholder="Digite o usuário" autocomplete="off">
        </div>
        <div class="mb-3">
          <label class="form-label text-muted small fw-bold">Senha do Gestor</label>
          <input type="password" class="form-control" id="gestorPassLote" placeholder="Digite a senha"
            autocomplete="off">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-danger" onclick="confsepar_confirmarGestorLote()">Autorizar e
          Concluir</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal de Lista de Produtos a Conferir -->
<div class="modal fade" id="modalListaProdutos" tabindex="-1" aria-labelledby="modalListaProdutosLabel"
  aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title text-primary"><i class="bi bi-list-nested"></i> Lista de Produtos (Quebra <span
            id="spanListaQuebra">0</span>)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body p-0">
        <div id="loadingListaProdutos" class="text-center py-4">
          <div class="spinner-border text-primary" role="status"></div><br><small class="text-muted mt-2">Carregando
            itens...</small>
        </div>
        <ul class="list-group list-group-flush" id="ulListaProdutos" style="display:none;">
          <!-- Items will be appended here -->
        </ul>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary w-100" data-bs-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Autorização Lista -->
<div class="modal fade" id="modalAutorizaLista" tabindex="-1" aria-labelledby="modalAutorizaListaLabel"
  aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-shield-lock text-danger"></i> Autorização Necessária</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted">Acesso restrito para visualizar os produtos pendentes da quebra.</p>
        <div class="mb-3">
          <label class="form-label fw-bold">Usuário do Gestor</label>
          <input type="text" class="form-control" id="gestorUserLista" placeholder="Digite o usuário">
        </div>
        <div class="mb-3">
          <label class="form-label fw-bold">Senha</label>
          <input type="password" class="form-control" id="gestorPassLista" placeholder="Digite a senha"
            autocomplete="off">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-danger" onclick="confsepar_confirmarAutorizaLista()">Autorizar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Confirmar Finalizar Lote -->
<div class="modal fade" id="modalConfirmarFinalizar" tabindex="-1" aria-labelledby="modalConfirmarFinalizarLabel"
  aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-body text-center p-4">
        <div class="mb-3 mt-2">
          <div
            class="d-inline-flex align-items-center justify-content-center bg-warning bg-opacity-10 text-warning rounded-circle shadow-sm"
            style="width: 80px; height: 80px;">
            <i class="bi bi-question-lg" style="font-size: 3rem;"></i>
          </div>
        </div>
        <h4 class="fw-bold mb-3 text-dark">Finalizar Quebra?</h4>
        <p class="text-muted mb-4" style="font-size: 0.95rem;">Tem certeza que deseja concluir a conferência desta quebra definitivamente?</p>
        
        <div class="mb-4 text-start">
          <label class="form-label fw-bold text-muted small"><i class="bi bi-printer me-1"></i> Selecione a Impressora</label>
          <select id="selectImpressoraFinalizar" class="form-select form-select-lg shadow-sm border-2">
            <option value="">Carregando impressoras...</option>
          </select>
        </div>
        <div class="d-flex gap-2 justify-content-center mt-2">
          <button type="button" class="btn btn-light px-4 py-2 flex-grow-1 fw-bold text-secondary border"
            data-bs-dismiss="modal">Cancelar</button>
          <button type="button" class="btn btn-success px-4 py-2 flex-grow-1 text-white shadow fw-bold"
            onclick="confsepar_finalizarLoteConfirmado()">
            <i class="bi bi-check-lg me-1"></i> Sim, Finalizar
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  // ==========================
  // CONTEXTO DA LINHA E LOTE
  // ==========================
  const COD_LINHA = <?= (int) $codLinha ?>; // codlinhasepar
  const SEQLOTE = <?= (int) $seqlote ?>; // Lote recebido via GET
  const NROQUEBRA = <?= (int) $nroquebra ?>; // Quebra recebido via GET
  const LETRA_PKG = String(COD_LINHA); // PKG usa TO_CHAR(codlinhasepar) como "letra"

  // memória do browser p/ bloquear etiqueta repetida (somente após sucesso)
  const etiquetasLidas = new Set();

  // estado atual
  let estado = {
    etiquetaCliente: '', // aqui é o MAPA (codmapa)
    mapaOk: false,

    etiquetaFornecedor: '',
    precisaAutorizacao: false,

    // retorno gs1
    dun: '',
    seqproduto: null,
    qtdSolic: null,
    qtdSep: null,
    qtdEmb: null,
    coddepossepar: '',
    descProdutoNome: '',

    // peso capturado da etiqueta
    pesoEtiquetaKg: 0,

    // resumo "restante" (topo)
    _initResumo: false,
    caixasRestantes: 0,
    pesoRestanteKg: 0,

    // progresso
    itensTotalLinha: 0,
    itensFinalizadosLinha: 0,
  };

  // trava para evitar duplo clique em finalizar (mobile)
  let confsepar_finalizando = false;

  // ==========================
  // UI HELPERS
  // ==========================
  function setStatus(msg, tipo) {
    const box = document.getElementById('statusBox');
    box.className = 'alert py-2 mb-0 d-flex align-items-center fw-bold';

    let iconClass = 'bi-info-circle';

    // Suporta os retornos originais e os do SweetAlert/PKG
    if (tipo === 'ok' || tipo === 'success') {
      box.classList.add('alert-success');
      iconClass = 'bi-check-circle';
    } else if (tipo === 'err' || tipo === 'error' || tipo === 'danger') {
      box.classList.add('alert-danger');
      iconClass = 'bi-x-circle';
    } else if (tipo === 'warn' || tipo === 'warning') {
      box.classList.add('alert-warning');
      iconClass = 'bi-exclamation-triangle';
    } else if (tipo === 'info') {
      box.classList.add('alert-info');
      iconClass = 'bi-info-circle';
    } else {
      box.classList.add('alert-secondary');
      iconClass = 'bi-app-indicator';
    }

    box.innerHTML = `<i class="bi ${iconClass} me-2" style="font-size: 1.2rem;"></i> <span>${msg || ''}</span>`;
  }

  function playSfx(sfxName) {
    if (!sfxName) return;
    try {
      const audio = new Audio('assets/sfx/' + sfxName + '.ogg');
      audio.play().catch(e => fallbackBeep());
    } catch (e) {
      fallbackBeep();
    }
  }

  function fallbackBeep() {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const o = ctx.createOscillator();
      const g = ctx.createGain();
      o.connect(g);
      g.connect(ctx.destination);
      o.type = 'square';
      o.frequency.value = 880;
      g.gain.value = 0.05;
      o.start();
      setTimeout(() => {
        o.stop();
        ctx.close();
      }, 120);
    } catch (e) { }
  }

  function fmtKg(v) {
    const n = (Number(v) || 0).toFixed(3).replace('.', ',');
    return `${n} KG`;
  }

  function parsePesoInput(v) {
    v = (v ?? '').toString().trim();
    if (!v) return 0;
    v = v.replace(',', '.');
    const n = parseFloat(v);
    return isNaN(n) ? 0 : n;
  }

  function parseQtdInput(v) {
    const n = parseInt((v ?? '0').toString(), 10);
    if (isNaN(n) || n <= 0) return 1;
    return n;
  }

  function atualizarCardConferido() {
    const peso = parsePesoInput(document.getElementById('pesoKg').value);
    const qtd = parseQtdInput(document.getElementById('qtdCx').value);
    document.getElementById('pesoConferido').innerText = (peso > 0 ? fmtKg(peso) : '--,-- KG');
    document.getElementById('caixasConferidas').innerText = String(qtd || '--');
  }

  function resetCardProduto() {
    document.getElementById('gtin').innerText = '---';
    document.getElementById('codProduto').innerText = '---';
    document.getElementById('descProduto').innerText = 'Aguardando leitura...';
    document.getElementById('pesoConferido').innerText = '--,-- KG';
    document.getElementById('caixasConferidas').innerText = '--';

    estado.dun = '';
    estado.seqproduto = null;
    estado.qtdSolic = null;
    estado.qtdSep = null;
    estado.qtdEmb = null;
    estado.coddepossepar = '';
    estado.descProdutoNome = '';
    estado.pesoEtiquetaKg = 0;
  }

  function atualizarProgressoLinha() {
    document.getElementById('itensFeitos').innerText = String(estado.itensFinalizadosLinha || 0);
    document.getElementById('itensTotal').innerText = String(estado.itensTotalLinha || 0);

    const total = Number(estado.itensTotalLinha || 0);
    const feitos = Number(estado.itensFinalizadosLinha || 0);
    let pct = 0;
    if (total > 0) pct = Math.min(100, Math.round((feitos / total) * 100));
    document.getElementById('barraProgresso').style.width = pct + '%';
  }

  // ==========================
  // RESUMO (stub inicial)
  // ==========================
  function carregarInfoLote(autoFinalizar = false) {
    $.post('controller/confseparcontroller.php', {
      action: 'InfoLoteConfsepar',
      seqlote: SEQLOTE,
      nroquebra: NROQUEBRA
    }, function (resp) {
      try {
        if (typeof resp === 'string') resp = JSON.parse(resp);
      } catch (e) { }

      let pesoSolic = 0.000;
      let cxSolic = 0;

      if (resp && resp.status === 200 && resp.item) {
        pesoSolic = Number(resp.item.QTDPEDIDA || resp.item.qtdpedida || 0);
        cxSolic = Number(resp.item.QTDETQTOTAL || resp.item.qtdetqtotal || resp.item.QTDTOTAL || resp.item.qtdtotal || 0);

        estado.itensFinalizadosLinha = Number(resp.item.QTDETQCONF || resp.item.qtdetqconf || resp.item.QTDCONF || resp.item.qtdconf || 0);

        estado.indPermVisProd = resp.item.INDPERMVISPROD || resp.item.indpermvisprod || '';
      }

      // document.getElementById('pesoSolicitado').innerText = fmtKg(pesoSolic);
      // document.getElementById('caixasSolicitadas').innerText = String(cxSolic);

      estado._initResumo = true; // não precisa sobrescrever mais no mapa/gs1
      estado.caixasRestantes = cxSolic;
      estado.pesoRestanteKg = pesoSolic;

      estado.itensTotalLinha = Number(cxSolic || 0);
      atualizarProgressoLinha();

      // Se todas as caixas foram conferidas, auto-sugere a finalização (se foi solicitado autoFinalizar)
      if (autoFinalizar && estado.itensTotalLinha > 0 && estado.itensFinalizadosLinha >= estado.itensTotalLinha) {
        setTimeout(() => {
          confsepar_pedirConfirmacaoFinalizar();
        }, 1200);
      }
    });
  }

  // ==========================
  // Loading Overlay (reaproveitado)
  // ==========================
  function setLoadingMapa(on, texto) {
    const ov = document.getElementById('loadingOverlay');
    if (!ov) return;

    // tenta trocar o texto do "Consultando etiqueta+GS1..." se existir
    if (texto) {
      // pega todos os divs dentro do card e tenta achar o que tem "Consultando"
      const inner = ov.querySelectorAll('div');
      for (const d of inner) {
        const t = (d.innerText || '').toLowerCase();
        if (t.includes('consultando') || t.includes('lendo') || t.includes('aguarde')) {
          // não mexe no "Aguarde..." (menor). troca o primeiro que parecer título.
          if (t.includes('consultando') || t.includes('lendo')) {
            d.innerText = texto;
            break;
          }
        }
      }
    }

    ov.style.display = on ? 'block' : 'none';

    // trava inputs enquanto consulta
    const inCli = document.getElementById('etiquetaCliente');
    const inFor = document.getElementById('etiquetaFornecedor');
    if (inCli) inCli.disabled = !!on;
    if (inFor) inFor.disabled = !!on;
  }

  function confsepar_lerMapa(codmapa, onOk, onFail) {
    if (typeof window.$ === 'undefined' || !$.post) {
      setStatus('jQuery não carregado.', 'err');
      if (typeof onFail === 'function') onFail(null);
      return;
    }

    codmapa = (codmapa ?? '').toString().trim();
    if (!codmapa) {
      setStatus('Informe/escaneie a etiqueta do cliente (mapa).', 'err');
      playSfx('error');
      if (typeof onFail === 'function') onFail(null);
      return;
    }

    setLoadingMapa(true, 'Consultando etiqueta+GS1...');
    setStatus('Validando etiqueta do cliente...', 'info');

    $.post('controller/confseparcontroller.php', {
      action: 'LeMapaConfsepar',
      codmapa: codmapa
    }, function (resp) {
      try {
        if (typeof resp === 'string') resp = JSON.parse(resp);
      } catch (e) { }

      setLoadingMapa(false);

      if (!resp || resp.status !== 200) {
        const msg = (resp && resp.msg) ? resp.msg : 'Falha ao consultar etiqueta do cliente.';
        setStatus(msg, resp && resp.ico ? resp.ico : 'err');
        playSfx(resp && resp.sfx ? resp.sfx : 'error');

        estado.mapaOk = false;
        estado.etiquetaCliente = '';

        if (typeof onFail === 'function') onFail(resp);
        // Reseta os inputs
        document.getElementById('etiquetaCliente').value = '';
        setTimeout(() => document.getElementById('etiquetaCliente').focus(), 50);
        return;
      }

      // Sucesso
      estado.mapaOk = true;
      estado.etiquetaCliente = codmapa;

      let qtdCx = 0;
      let pesoTot = 0;

      if (resp.dados_etiqueta) {
        qtdCx = Number(resp.dados_etiqueta.QTD_CAIXAS) || 0;
        pesoTot = confsepar_numFromPtbr(resp.dados_etiqueta.PESO_TOTAL) || 0;
        estado.descProdutoNome = resp.dados_etiqueta.DESC_PRODUTO || '';
        estado.seqproduto = resp.dados_etiqueta.SEQPRODUTO || null;

        document.getElementById('descProduto').innerText = estado.descProdutoNome || 'Aguardando GS1...';
        document.getElementById('codProduto').innerText = estado.seqproduto || '---';
      }

      setStatus('QR do Cliente escaneado. Agora leia o GS1 do fornecedor.', 'info');
      playSfx(resp && resp.sfx ? resp.sfx : 'success');

      setTimeout(() => {
        const el = document.getElementById('etiquetaFornecedor');
        if (el) el.focus();
      }, 50);

      if (typeof onOk === 'function') onOk(resp);
    }).fail(function () {
      setLoadingMapa(false);
      setStatus('Erro de conexão ao consultar mapa', 'err');
      playSfx('error');
      estado.mapaOk = false;
      estado.etiquetaCliente = '';
      document.getElementById('etiquetaCliente').value = '';
      setTimeout(() => document.getElementById('etiquetaCliente').focus(), 50);
      if (typeof onFail === 'function') onFail(null);
    });
  }

  // ==========================
  // HELPERS: parse msg "K=V | K=V"
  // ==========================
  function confsepar_parseMsgKv(msg) {
    const out = {};
    const s = (msg ?? '').toString();
    if (!s) return out;

    // Ex: "DESC=QUEIJO | DUN=... | PESO_CAIXA=2485 | PESO_TOT=99,4"
    const re = /([A-Z_]+)\s*=\s*([^|]+)/g;
    let m;
    while ((m = re.exec(s)) !== null) {
      const k = (m[1] || '').trim().toUpperCase();
      const v = (m[2] || '').trim();
      out[k] = v;
    }
    return out;
  }

  function confsepar_numFromPtbr(v) {
    // "99,4" -> 99.4   | "2.485" (às vezes) -> 2485 (não usamos aqui)
    const s = (v ?? '').toString().trim();
    if (!s) return 0;
    const n = Number(s.replace(/\./g, '').replace(',', '.'));
    return isNaN(n) ? 0 : n;
  }

  function confsepar_weightToKgAuto(raw) {
    // regra prática:
    // - se vier 2485 (gramas) => 2.485 kg (divide por 1000)
    // - se vier 2,485 => 2.485 kg
    // - se vier 99,4 => 99.4 kg
    if (raw === null || raw === undefined) return 0;
    let s = String(raw).trim();
    if (!s) return 0;

    // se tiver vírgula como decimal, converte
    // mas NÃO remove '.' aqui porque pode ser decimal em alguns casos
    // se for "2.485" e isso for kg decimal ou milhar? normalmente peso decimal pt-br seria "2,485"
    // então "2.485" pode ser 2485 (gramas) ou 2.485 kg; como o seu backend manda 2485 sem ponto, ok.
    s = s.replace(',', '.');

    let n = Number(s);
    if (!isFinite(n) || n <= 0) return 0;

    // heurística: acima de 100 provavelmente veio em gramas (2485) ou miligramas, etc.
    if (n > 100) n = n / 1000;

    return n;
  }



  // ==========================
  // GS1: consulta (proc_consulta_gs1)
  // - Preenche card
  // - Preenche automaticamente Peso (KG) com PESO_CAIXA / PESO_KG (2485 => 2,485)
  // - Inicializa topo (restante) pegando primeiro do retorno:
  //    * TOT_CAIXAS e PESO_TOT (se vierem em msg)
  //    * senão: g.qtd_solic
  // ==========================
  function confsepar_consultarGs1(gs1, onOk, onFail) {
    if (typeof window.$ === 'undefined' || !$.post) {
      setStatus('jQuery não carregado. Não foi possível consultar GS1.', 'err');
      playSfx('error');
      if (typeof onFail === 'function') onFail(null);
      return;
    }

    gs1 = (gs1 ?? '').toString().trim();
    if (!gs1) {
      setStatus('Informe/escaneie a etiqueta GS1-128 do fornecedor.', 'err');
      playSfx('error');
      if (typeof onFail === 'function') onFail(null);
      return;
    }

    // exige mapa (QR/Cliente) digitado na mesma tela
    const seqcontroletq = estado.etiquetaCliente || (document.getElementById('etiquetaCliente').value || '').trim();
    if (!seqcontroletq) {
      setStatus('Leia primeiro a etiqueta do cliente.', 'warn');
      playSfx('error');
      const el = document.getElementById('etiquetaCliente');
      if (el) el.focus();
      if (typeof onFail === 'function') onFail({
        msg: 'MAPA_NAO_LIDO'
      });
      return;
    }

    setLoadingMapa(true, 'Consultando produto...');
    setStatus('Consultando Etiqueta+GS1 no Oracle (proc_leitura_qr_gs1)...', 'info');

    $.post('controller/confseparcontroller.php', {
      action: 'ConsultaQrGs1Confsepar',
      seqcontroletq: seqcontroletq,
      gs1: gs1,
      seqlote: SEQLOTE,
      nroquebra: NROQUEBRA
    }, function (resp) {
      try {
        if (typeof resp === 'string') resp = JSON.parse(resp);
      } catch (e) { }

      setLoadingMapa(false);

      if (!resp || resp.status !== 200) {
        const msg = (resp && resp.msg) ? resp.msg : 'Falha ao consultar etiqueta.';
        setStatus(msg, resp && resp.ico ? resp.ico : 'err');
        playSfx(resp && resp.sfx ? resp.sfx : 'error');
        if (typeof onFail === 'function') onFail(resp);
        // Reseta o estado local do lado do cliente para obrigar tentar denovo
        estado.mapaOk = false;
        return;
      }

      // Se não resetou na linha 427, garante agora que tá ok
      estado.mapaOk = true;

      // dados vêm em resp.gs1 { dun, seqproduto, qtd_solic, ... }
      const g = (resp && resp.gs1 && typeof resp.gs1 === 'object') ? resp.gs1 : resp;

      // parse do msg do backend (é onde está vindo o DESC= e outros)
      const kv = confsepar_parseMsgKv(resp.msg || '');

      // ====== campos ======
      const dun = g.dun ?? kv.DUN ?? '';
      const seqproduto = g.seqproduto ?? kv.SEQPRODUTO ?? null;

      const qtdSolic = g.qtd_solic ?? kv.QTD_SOLIC ?? null;
      const qtdSep = g.qtd_sep ?? kv.QTD_SEP ?? null;
      const qtdEmb = g.qtd_emb ?? kv.QTD_EMB ?? null;
      const coddepossepar = g.coddepossepar ?? kv.DEP ?? kv.CODDEPOSSEPAR ?? '';

      // descrição SOMENTE do DESC= (ou aproveita do mapa se ja lido)
      const desc = (kv.DESC ? String(kv.DESC).trim() : (estado.descProdutoNome || ''));

      // ====== Extração direta do padrão GS1-128 ======
      let extractedPeso = null;
      let mPeso = gs1.match(/\(310(\d)\)(\d{6})/);
      if (mPeso) {
        let casasNum = parseInt(mPeso[1], 10);
        let valorNum = parseInt(mPeso[2], 10);
        extractedPeso = valorNum / Math.pow(10, casasNum);
      }

      let extractedQtd = null;
      let mQtd = gs1.match(/\(30\)(\d+)/);
      if (mQtd) {
        extractedQtd = parseInt(mQtd[1], 10);
      }

      // peso da etiqueta: prioriza a extração direta, depois PESO_CAIXA, depois PESO_KG, depois regex
      let pesoEtiquetaRaw = g.peso_caixa ?? g.pesoCaixa ?? g.peso_kg ?? g.pesoKg ?? kv.PESO_CAIXA ?? kv.PESO_KG ?? null;
      if (pesoEtiquetaRaw === null || pesoEtiquetaRaw === undefined || pesoEtiquetaRaw === '') {
        // fallback: encontra "PESO_CAIXA=2485" ou "PESO_KG=2485"
        let m = String(resp.msg || '').match(/PESO[_\s]?CAIXA\s*=?\s*([0-9]+(?:[.,][0-9]+)?)/i);
        if (!m) m = String(resp.msg || '').match(/PESO[_\s]?KG\s*=?\s*([0-9]+(?:[.,][0-9]+)?)/i);
        if (m && m[1]) pesoEtiquetaRaw = m[1];
      }

      // Se extraímos o peso diretamente do GS1, usamos ele já em KG absoluto, senão tenta auto-converter
      const pesoEtiquetaKg = extractedPeso !== null ? extractedPeso : confsepar_weightToKgAuto(pesoEtiquetaRaw);

      // ====== estado ======
      estado.dun = (dun ?? '').toString();
      estado.seqproduto = (seqproduto !== null && seqproduto !== '') ? Number(seqproduto) : null;

      estado.qtdSolic = (qtdSolic !== null && qtdSolic !== '') ? Number(qtdSolic) : null;
      estado.qtdSep = (qtdSep !== null && qtdSep !== '') ? Number(qtdSep) : null;
      estado.qtdEmb = (qtdEmb !== null && qtdEmb !== '') ? Number(qtdEmb) : null;

      estado.coddepossepar = (coddepossepar ?? '').toString();
      estado.descProdutoNome = desc;
      estado.pesoEtiquetaKg = pesoEtiquetaKg;

      // ====== UI: CARD ======
      document.getElementById('gtin').innerText = estado.dun || '---';
      document.getElementById('codProduto').innerText = (estado.seqproduto !== null ? String(estado.seqproduto) : '---');

      // ✅ AQUI É O PONTO PRINCIPAL: "Descrição / Retorno" recebe APENAS o DESC=
      document.getElementById('descProduto').innerText = (estado.descProdutoNome ? estado.descProdutoNome : '---');

      // ====== Auto-preenche peso (KG) e caixas com dados da etiqueta ======
      if (pesoEtiquetaKg > 0) {
        document.getElementById('pesoKg').value = pesoEtiquetaKg.toFixed(3).replace('.', ',');

        // Auto-preenche Quantidade a partir do GS1 também (se existir, senao assume 1)
        if (extractedQtd !== null && extractedQtd > 0) {
          document.getElementById('qtdCx').value = extractedQtd;
        } else {
          document.getElementById('qtdCx').value = '1';
        }

        atualizarCardConferido();
      }

      // Atualiza progresso localmente só para ver a barra mexendo de imediato
      if (estado.itensTotalLinha > 0) {
        estado.itensFinalizadosLinha = Number(estado.itensFinalizadosLinha || 0) + 1;
        atualizarProgressoLinha();
      }

      // Chama a querie infoLote novamente pra manter em sincronismo com o banco DB
      // E aciona a flag true para validar se já atingiu 100% (para abrir o modal de finalização)
      carregarInfoLote(true);

      setStatus(resp.msg || 'Item lido e conferido com sucesso.', resp.ico || 'ok');
      playSfx(resp && resp.sfx ? resp.sfx : 'success');

      // Limpa pra prox leitura após dar um tempo de visualizar a UI
      setTimeout(() => {
        document.getElementById('etiquetaCliente').value = '';
        estado.etiquetaCliente = '';
        estado.mapaOk = false;

        document.getElementById('etiquetaFornecedor').value = '';
        document.getElementById('pesoKg').value = '';
        document.getElementById('qtdCx').value = '1';
        estado.etiquetaFornecedor = '';
        resetCardProduto();

        document.getElementById('etiquetaCliente').focus();
      }, 1000);

      if (typeof onOk === 'function') onOk(resp);

    }).fail(function () {
      setLoadingMapa(false);
      setStatus('Falha ao consultar GS1 no servidor.', 'err');
      playSfx('error');
      if (typeof onFail === 'function') onFail(null);
    });
  }

  function confsepar_manualSubmitGS1() {
    const el = document.getElementById('etiquetaFornecedor');
    const gs1 = (el.value || '').trim();
    if (!gs1) {
      setStatus('Informe/escaneie a etiqueta do fornecedor.', 'err');
      playSfx('error');
      return;
    }
    if (document.getElementById('loadingOverlay').style.display !== 'none') return;
    estado.etiquetaFornecedor = gs1;
    confsepar_consultarGs1(gs1);
  }

  // ==========================
  // EVENTOS
  // ==========================
  window.addEventListener('DOMContentLoaded', function () {
    const inputFornecedor = document.getElementById('etiquetaFornecedor');
    const inputCliente = document.getElementById('etiquetaCliente');
    const pesoKg = document.getElementById('pesoKg');
    const qtdCx = document.getElementById('qtdCx');

    if (pesoKg) pesoKg.addEventListener('input', atualizarCardConferido);
    if (qtdCx) qtdCx.addEventListener('input', atualizarCardConferido);

    // ENTER/CHANGE no cliente: lê MAPA
    if (inputCliente) {
      inputCliente.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          const codmapa = (inputCliente.value || '').trim();
          if (codmapa && document.getElementById('loadingOverlay').style.display === 'none') {
            confsepar_lerMapa(codmapa);
          }
        }
      });

      inputCliente.addEventListener('change', function () {
        const codmapa = (inputCliente.value || '').trim();
        if (codmapa && document.getElementById('loadingOverlay').style.display === 'none') {
          confsepar_lerMapa(codmapa);
        }
      });
    }

    // ENTER no fornecedor: consulta GS1 e (se peso ok) finaliza
    if (inputFornecedor) {
      inputFornecedor.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();

          const gs1 = (inputFornecedor.value || '').trim();
          if (!gs1) {
            setStatus('Informe/escaneie a etiqueta do fornecedor.', 'err');
            playSfx('error');
            return;
          }

          if (document.getElementById('loadingOverlay').style.display !== 'none') return;

          estado.etiquetaFornecedor = gs1;

          // consulta GS1 -> vai preencher card, auto-preencher pesoKg
          confsepar_consultarGs1(gs1, function () {
            // GS1 lidado com sucesso = auto subtrai caixas e peso e auto-limpa a UI
          });
        }
      });

      inputFornecedor.addEventListener('change', function () {
        const gs1 = (inputFornecedor.value || '').trim();
        if (gs1 && document.getElementById('loadingOverlay').style.display === 'none') {
          estado.etiquetaFornecedor = gs1;
          confsepar_consultarGs1(gs1);
        }
      });
    }

    setTimeout(() => {
      if (inputCliente) inputCliente.focus();
    }, 150);
  });



  function confsepar_limparTudo() {
    document.getElementById('etiquetaCliente').value = '';
    document.getElementById('etiquetaFornecedor').value = '';
    document.getElementById('pesoKg').value = '';
    document.getElementById('qtdCx').value = '1';

    estado.etiquetaCliente = '';
    estado.mapaOk = false;

    estado.etiquetaFornecedor = '';
    estado.precisaAutorizacao = false;

    estado._initResumo = false;
    estado.caixasRestantes = 0;
    estado.pesoRestanteKg = 0;
    document.getElementById('pesoSolicitado').innerText = fmtKg(0);
    document.getElementById('caixasSolicitadas').innerText = '0';
    estado.itensTotalLinha = 0;
    estado.itensFinalizadosLinha = 0;
    atualizarProgressoLinha();

    // Agora busca a info no controller
    carregarInfoLote();

    resetCardProduto();
    setStatus('Aguardando leitura...', 'info');

    // Removemos o setTimeout para garantir que o focus ocorra na mesma thread da ação do botão
    document.getElementById('etiquetaCliente').focus();
  }

  // `confsepar_finalizarItem` foi completamente removido, pois o registro já é feito 
  // no ato da leitura da tag (`confsepar_consultarGs1` -> `proc_leitura_qr_gs1`)

  // ==========================
  // INÍCIO / FIM DA LETRA
  // ==========================
  function confsepar_iniciarLetra() {
    setStatus('Iniciando letra/linha...', 'info');
    $.post('controller/confseparcontroller.php', {
      action: 'IniciaLetraConfsepar',
      letra: LETRA_PKG,
      codlinhasepar: COD_LINHA,
      seqlote: SEQLOTE,
      nroquebra: NROQUEBRA
    }, function (resp) {
      try {
        if (typeof resp === 'string') resp = JSON.parse(resp);
      } catch (e) { }

      if (!resp || resp.status !== 200) {
        const msg = (resp && resp.msg) ? resp.msg : 'Não foi possível iniciar a letra.';
        setStatus(msg, 'err');
        beep();
        setTimeout(() => window.location.href = 'index.php?page=letrasconfsepar', 900);
        return;
      }

      setStatus('Letra iniciada. Leia o MAPA do cliente para continuar.', 'ok');
      setTimeout(() => {
        const el = document.getElementById('etiquetaCliente');
        if (el) el.focus();
      }, 50);
    }).fail(function () {
      setStatus('Falha ao iniciar letra no servidor.', 'err');
      playSfx('error');
      setTimeout(() => window.location.href = 'index.php?page=letrasconfsepar', 900);
    });
  }

  function confsepar_pedirConfirmacaoFinalizar() {
    if (estado && estado.precisaAutorizacao) {
      alert('Existe divergência pendente de autorização. Finalize/autorize antes de encerrar o lote.');
      return;
    }

    // Carrega impressoras antes de mostrar o modal
    const selectImp = document.getElementById('selectImpressoraFinalizar');
    selectImp.innerHTML = '<option value="">Carregando impressoras...</option>';

    $.post('controller/confseparcontroller.php', {
      action: 'ListarPrintersConfsepar'
    }, function (resp) {
      try {
        if (typeof resp === 'string') resp = JSON.parse(resp);
      } catch (e) { }

      if (resp && resp.status === 200 && resp.itens && resp.itens.length > 0) {
        let html = '<option value="">Selecione uma impressora</option>';
        resp.itens.forEach(function (imp) {
          // Ajustar as chaves de acordo com o retorno da view megag_vw_cad_impressorawms
          const id = imp.SEQPONTOIMPRESSAO || imp.seqpontoimpressao || '';
          const nome = imp.DESCRICAO || imp.descricao || '';
          html += `<option value="${id}">${nome}</option>`;
        });
        selectImp.innerHTML = html;
        
        // Se houver apenas uma, pré-seleciona
        if (resp.itens.length === 1) {
          selectImp.selectedIndex = 1;
        }
      } else {
        selectImp.innerHTML = '<option value="">Nenhuma impressora disponível</option>';
      }
    }).fail(function () {
      selectImp.innerHTML = '<option value="">Erro ao carregar impressoras</option>';
    });

    const modalConfirm = new bootstrap.Modal(document.getElementById('modalConfirmarFinalizar'));
    modalConfirm.show();
  }

  function confsepar_finalizarLoteConfirmado() {
    const printerId = document.getElementById('selectImpressoraFinalizar').value;
    if (!printerId) {
      alert('Selecione uma impressora para imprimir a etiqueta e finalizar.');
      return;
    }

    const modalEl = document.getElementById('modalConfirmarFinalizar');
    const modalObj = bootstrap.Modal.getInstance(modalEl);
    if (modalObj) modalObj.hide();

    // Pequeno delay para a animação do modal fechar antes de processar
    setTimeout(() => {
      confsepar_finalizarLote('', '', printerId);
    }, 150);
  }

  function confsepar_finalizarLote(usuarioGestor = '', senhaGestor = '', seqpontoimpressao = 0) {
    if (estado && estado.precisaAutorizacao) {
      alert('Existe divergência pendente de autorização. Finalize/autorize antes de encerrar o lote.');
      return;
    }

    // Se não veio printerId por argumento (ex: vindo do modal de gestor), tenta pegar do select
    if (!seqpontoimpressao) {
      seqpontoimpressao = document.getElementById('selectImpressoraFinalizar').value;
    }

    setStatus('Finalizando lote...', 'info');
    $.post('controller/confseparcontroller.php', {
      action: 'FinalizaLoteConfsepar',
      seqlote: SEQLOTE,
      nroquebra: NROQUEBRA,
      seqpontoimpressao: seqpontoimpressao,
      usuarioGestor: usuarioGestor,
      senhaGestor: senhaGestor
    }, function (resp) {
      try {
        if (typeof resp === 'string') resp = JSON.parse(resp);
      } catch (e) { }

      // Check if requires gestor authentication
      if (resp && resp.indrequersenha === 'S' && typeof bootstrap !== 'undefined') {
        const modalEl = document.getElementById('modalGestorLote');
        const modalObj = bootstrap.Modal.getOrCreateInstance(modalEl);

        if (!modalEl.classList.contains('show')) {
          document.getElementById('gestorUserLote').value = '';
          document.getElementById('gestorPassLote').value = '';

          const errDiv = document.getElementById('gestorLoteError');
          if (errDiv) errDiv.classList.add('d-none');

          setStatus('Autorização do gestor necessária para finalizar.', 'warn');
          playSfx('warning');

          modalObj.show();
          setTimeout(() => document.getElementById('gestorUserLote').focus(), 500);
          return;
        }
      }

      if (!resp || resp.status !== 200) {
        const msg = (resp && resp.msg) ? resp.msg : 'Não foi possível finalizar o lote.';

        const modalEl = document.getElementById('modalGestorLote');
        if (modalEl && modalEl.classList.contains('show')) {
          const errDiv = document.getElementById('gestorLoteError');
          if (errDiv) {
            errDiv.innerHTML = `<i class="bi bi-x-circle me-1"></i> ${msg}`;
            errDiv.classList.remove('d-none');
          }
        } else {
          setStatus(msg, resp && resp.ico ? resp.ico : 'err');
        }

        playSfx(resp && resp.sfx ? resp.sfx : 'error');
        return;
      }

      // Hide modal if open on success
      if (typeof bootstrap !== 'undefined') {
        const modalEl = document.getElementById('modalGestorLote');
        const modalObj = bootstrap.Modal.getInstance(modalEl);
        if (modalObj) modalObj.hide();
      }

      setStatus(resp.msg || 'Lote finalizado.', resp.ico || 'ok');
      playSfx(resp && resp.sfx ? resp.sfx : 'success');
      setTimeout(() => window.location.href = 'index.php?page=letrasconfsepar', 600);
    }).fail(function () {
      setStatus('Falha ao finalizar lote no servidor.', 'err');
      playSfx('error');
    });
  }

  function confsepar_confirmarGestorLote() {
    const user = document.getElementById('gestorUserLote').value.trim();
    const pass = document.getElementById('gestorPassLote').value.trim();
    if (!user || !pass) {
      alert('Informe o usuário e a senha do gestor.');
      return;
    }
    confsepar_finalizarLote(user, pass);
  }

  // ==========================
  // Lista de Produtos Extra
  // ==========================
  function confsepar_listarProdutos() {
    if (estado.indPermVisProd === 'S' && !estado.listaAutorizada) {
      document.getElementById('gestorUserLista').value = '';
      document.getElementById('gestorPassLista').value = '';
      const modalAuth = new bootstrap.Modal(document.getElementById('modalAutorizaLista'));
      modalAuth.show();
      return;
    }

    // Se já autorizado ou não exige, vai direto pra lista
    fetchListaProdutos();
  }

  function confsepar_confirmarAutorizaLista() {
    const user = document.getElementById('gestorUserLista').value.trim();
    const pass = document.getElementById('gestorPassLista').value.trim();
    if (!user || !pass) {
      alert('Informe o usuário e a senha do gestor.');
      return;
    }

    setLoadingMapa(true, 'Autorizando acesso...');
    $.post('controller/confseparcontroller.php', {
      action: 'LiberaVisProdConfsepar',
      seqlote: SEQLOTE,
      nroquebra: NROQUEBRA,
      gestorUser: user,
      gestorPass: pass
    }, function (resp) {
      setLoadingMapa(false);
      try {
        if (typeof resp === 'string') resp = JSON.parse(resp);
      } catch (e) { }

      if (!resp || resp.status !== 200) {
        setStatus(resp.msg || 'Acesso negado pela procedure.', 'err');
        playSfx('error');
        return;
      }

      // Hide auth modal
      const modalEl = document.getElementById('modalAutorizaLista');
      const modalObj = bootstrap.Modal.getInstance(modalEl);
      if (modalObj) modalObj.hide();

      playSfx('success');

      estado.listaAutorizada = true;
      fetchListaProdutos();
    }).fail(function () {
      setLoadingMapa(false);
      setStatus('Erro de conexão ao tentar autorizar.', 'err');
      playSfx('error');
    });
  }

  function fetchListaProdutos() {
    // Abre o modal
    const modalEl = document.getElementById('modalListaProdutos');
    const modalObj = new bootstrap.Modal(modalEl);

    document.getElementById('spanListaQuebra').innerText = NROQUEBRA;
    document.getElementById('ulListaProdutos').style.display = 'none';
    document.getElementById('loadingListaProdutos').style.display = 'block';
    document.getElementById('ulListaProdutos').innerHTML = '';

    modalObj.show();

    // Busca os dados via AJAX
    $.post('controller/confseparcontroller.php', {
      action: 'ListarProdutosLoteConfsepar',
      seqlote: SEQLOTE,
      nroquebra: NROQUEBRA
    }, function (resp) {
      try {
        if (typeof resp === 'string') resp = JSON.parse(resp);
      } catch (e) { }

      document.getElementById('loadingListaProdutos').style.display = 'none';
      document.getElementById('ulListaProdutos').style.display = 'block';

      if (resp && resp.status === 200 && resp.itens && resp.itens.length > 0) {
        let html = '';
        resp.itens.forEach(function (p) {
          const sku = p.SEQPRODUTO || p.seqproduto || '--';
          const desc = p.PRODUTO || p.produto || p.DESCPRODUTO || p.descproduto || 'Sem descrição';
          const max = Number(p.QTDETQTOTAL || p.qtdetqtotal || 0);
          const done = Number(p.QTDETQCONF || p.qtdetqconf || 0);
          const pedida = Number(p.QTDPEDIDA || p.qtdpedida || 0);
          const conferida = Number(p.QTDCONFERIDA || p.qtdconferida || 0);

          let stColor = 'danger'; // pendente/zerado
          let icColor = 'x-circle-fill text-danger';
          if (done >= max && max > 0) {
            stColor = 'success'; // ok
            icColor = 'check-circle-fill text-success';
          } else if (done > 0 && done < max) {
            stColor = 'warning text-dark'; // parcial
            icColor = 'dash-circle-fill text-warning';
          }

          html += `
            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
              <div class="me-auto" style="line-height:1.2;">
                <div class="fw-bold mb-1"><i class="bi bi-${icColor} me-1" style="font-size:1rem;"></i>${sku}</div>
                <div class="small text-muted mb-1" style="font-size: 0.75rem;">${desc}</div>
                <div class="small fw-bold text-secondary" style="font-size: 0.75rem;">
                  Qtd Pedida: <span class="text-primary">${pedida} KG</span> <span class="mx-1">|</span> Qtd Conf: <span class="text-success">${conferida} KG</span>
                </div>
              </div>
              <span class="badge bg-${stColor} rounded-pill fs-6 px-3 py-2 ms-2" title="Etiquetas lidas / total">${done} / ${max}</span>
            </li>
          `;
        });
        document.getElementById('ulListaProdutos').innerHTML = html;
      } else {
        document.getElementById('ulListaProdutos').innerHTML = '<li class="list-group-item text-center text-muted p-4">Nenhum produto pendente ou dados indisponíveis.</li>';
      }
    }).fail(function () {
      document.getElementById('loadingListaProdutos').style.display = 'none';
      document.getElementById('ulListaProdutos').style.display = 'block';
      document.getElementById('ulListaProdutos').innerHTML = '<li class="list-group-item text-center text-danger p-4">Erro ao buscar produtos.</li>';
    });
  }

  // init
  carregarInfoLote();
  resetCardProduto();
  atualizarCardConferido();
  setStatus('Aguardando leitura...', 'info');

  // opcional: iniciar letra automaticamente
  // confsepar_iniciarLetra();
</script>
