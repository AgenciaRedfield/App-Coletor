<?php if (!isset($_SESSION)) session_start(); ?>

<div class="app-container pt-4 px-3">
  <?php include_once(__DIR__ . '/../includes/menucomlogout.php'); ?>

  <div class="app-card p-4 mt-4">
    <div class="text-center mb-4 mt-2">
      <div class="text-label">Recebimento</div>
      <div class="fw-bold text-dark mt-1" style="font-size: 1.6rem; letter-spacing: -0.5px;">
        Entrada de Produtos
      </div>
      <div class="text-muted mt-2" style="font-size: 13px;">
        Fluxo mockável para leitura de pulmão, GS1, palete e finalização
      </div>
    </div>

    <div class="highlight-box p-3 mb-4">
      <div class="text-label">Base mock disponível</div>
      <div class="small text-muted">
        Use `1001`, `1002` ou `9999` como identificador para carregar cenários prontos.
      </div>
      <div class="small text-muted mt-1">
        Pulmões mock: `PULM001`, `PULM002`, `PULM003`
      </div>
    </div>

    <form id="frmEntradaEstoque" autocomplete="off" class="px-2">
      <div class="mb-3">
        <label class="text-label mb-2">Identificador do recebimento</label>
        <input inputmode="numeric" class="form-control app-input text-center fw-bold text-primary"
          id="codigo_recebimento" name="codigo_recebimento" placeholder="Informe a nota, carga ou código interno"
          style="height: 64px; font-size: 1.1rem;" autofocus>
      </div>

      <div class="mb-2 text-center">
        <span class="help-block text-danger mt-2 fw-medium text-center d-block" id="lbl_entradaestoque"></span>
        <span class="help-block text-muted d-block" id="lbl_resultado_entradaestoque">
          O login existente do app será reaproveitado. Aqui começamos direto no recebimento.
        </span>
      </div>

      <div class="d-grid mt-4 gap-3">
        <button type="button" class="btn btn-primary btn-app shadow-sm text-uppercase"
          style="height: 60px; font-size: 1.05rem; letter-spacing: 1px;" onclick="iniciarEntradaEstoqueMock()">
          Iniciar Recebimento
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  $('#frmEntradaEstoque').on('submit', function (e) {
    e.preventDefault();
    iniciarEntradaEstoqueMock();
    return false;
  });

  $('#codigo_recebimento').on('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      iniciarEntradaEstoqueMock();
      return false;
    }
  });

  function iniciarEntradaEstoqueMock() {
    const codigo = $('#codigo_recebimento').val().trim();

    if (!codigo) {
      $('#lbl_entradaestoque').text('Informe o identificador do recebimento para continuar.');
      $('#lbl_resultado_entradaestoque').text('');
      return;
    }

    $('#lbl_entradaestoque').text('');
    $('#lbl_resultado_entradaestoque').text('Preparando fluxo mock de recebimento...');

    $.post('controller/entradaestoquecontroller.php', {
      action: 'IniciarFluxoEntradaEstoqueMock',
      codigo_recebimento: codigo
    }, function (resp) {
      try { if (typeof resp === 'string') resp = JSON.parse(resp); } catch (e) { }

      if (resp && resp.ret === 'SUCESSO' && resp.redirect) {
        window.location.href = resp.redirect;
        return;
      }

      $('#lbl_entradaestoque').text((resp && resp.msg) ? resp.msg : 'Não foi possível iniciar o recebimento.');
      $('#lbl_resultado_entradaestoque').text('');
    });
  }
</script>
