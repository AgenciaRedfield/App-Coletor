<?php if (!isset($_SESSION)) session_start(); ?>
<?php $entrada = $_SESSION['entradaestoque']['cabecalho'] ?? null; ?>
<?php if (!$entrada) { echo "<script>window.location.href='index.php?page=inicioentradaestoque';</script>"; exit(); } ?>

<div class="app-container pt-4 px-3">
  <?php include_once(__DIR__ . '/../includes/menucomlogout.php'); ?>

  <div class="app-card p-4 mt-4">
    <div class="d-flex align-items-center mb-3">
      <a href="index.php?page=inicioentradaestoque" class="text-dark me-2 text-decoration-none">
        <i class="bi bi-arrow-left fs-3"></i>
      </a>
      <div>
        <div class="text-label">Etapa 1</div>
        <div class="fw-bold text-dark">Seleção de Ajudantes</div>
      </div>
    </div>

    <div class="highlight-box p-3 mb-3">
      <div class="text-label">Recebimento ativo</div>
      <div class="fw-bold"><?= htmlspecialchars($entrada['nota']) ?></div>
      <div class="small text-muted"><?= htmlspecialchars($entrada['fornecedor']) ?></div>
    </div>

    <div class="mb-3">
      <label class="text-label mb-2">Pesquisar ajudante</label>
      <input type="text" id="filtroAjudante" class="form-control app-input" placeholder="Digite nome, apelido ou matrícula">
    </div>

    <div id="listaAjudantes" class="d-grid gap-2"></div>

    <div class="mt-3">
      <span class="help-block text-danger d-block text-center" id="lbl_ajudantes_erro"></span>
      <span class="help-block text-muted d-block text-center" id="lbl_ajudantes_info">
        A remuneração variável poderá usar os ajudantes selecionados quando o banco real for integrado.
      </span>
    </div>

    <div class="d-grid mt-4">
      <button type="button" class="btn btn-primary btn-app" style="height: 56px;" onclick="salvarAjudantesEntrada()">
        Continuar para Conferência
      </button>
    </div>
  </div>
</div>

<script>
  let ajudantesCatalogo = [];
  let ajudantesSelecionados = [];

  function renderizarAjudantes() {
    const filtro = ($('#filtroAjudante').val() || '').trim().toLowerCase();
    const alvo = $('#listaAjudantes');
    alvo.html('');

    const itens = ajudantesCatalogo.filter(item => {
      const texto = `${item.nome} ${item.apelido} ${item.matricula}`.toLowerCase();
      return filtro === '' || texto.includes(filtro);
    });

    if (!itens.length) {
      alvo.html('<div class="alert alert-light border text-center mb-0">Nenhum ajudante encontrado.</div>');
      return;
    }

    itens.forEach(item => {
      const checked = ajudantesSelecionados.includes(String(item.id)) ? 'checked' : '';
      alvo.append(`
        <label class="app-card p-3 mb-0" style="cursor:pointer;">
          <div class="form-check m-0">
            <input class="form-check-input" type="checkbox" value="${item.id}" id="ajudante_${item.id}" ${checked}
              onchange="alternarAjudante('${item.id}')">
            <span class="form-check-label ms-2">
              <span class="fw-bold d-block text-dark">${item.nome}</span>
              <span class="small text-muted">${item.apelido} • ${item.matricula}</span>
            </span>
          </div>
        </label>
      `);
    });
  }

  function alternarAjudante(id) {
    if (ajudantesSelecionados.includes(id)) {
      ajudantesSelecionados = ajudantesSelecionados.filter(item => item !== id);
    } else {
      ajudantesSelecionados.push(id);
    }
  }

  function carregarAjudantesEntrada() {
    $.post('controller/entradaestoquecontroller.php', {
      action: 'ListarAjudantesEntradaEstoqueMock'
    }, function (resp) {
      try { if (typeof resp === 'string') resp = JSON.parse(resp); } catch (e) { }
      ajudantesCatalogo = (resp && resp.itens) ? resp.itens : [];
      ajudantesSelecionados = (resp && resp.selecionados) ? resp.selecionados.map(item => String(item.id)) : [];
      renderizarAjudantes();
    });
  }

  function salvarAjudantesEntrada() {
    $('#lbl_ajudantes_erro').text('');

    $.post('controller/entradaestoquecontroller.php', {
      action: 'SalvarAjudantesEntradaEstoqueMock',
      ajudantes: ajudantesSelecionados
    }, function (resp) {
      try { if (typeof resp === 'string') resp = JSON.parse(resp); } catch (e) { }

      if (resp && resp.ret === 'SUCESSO' && resp.redirect) {
        window.location.href = resp.redirect;
        return;
      }

      $('#lbl_ajudantes_erro').text((resp && resp.msg) ? resp.msg : 'Não foi possível salvar os ajudantes.');
    });
  }

  $('#filtroAjudante').on('input', renderizarAjudantes);
  carregarAjudantesEntrada();
</script>
