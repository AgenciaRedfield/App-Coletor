<?php if (!isset($_SESSION))
  session_start(); ?>

<div class="app-container pt-4 px-3">
  <?php include_once(__DIR__ . '/../includes/menucomlogout.php'); ?>

  <div class="app-card p-4 mt-4">
    <div class="text-center mb-4">

      <div class="text-center mb-4 mt-2">
        <img src="assets/img/logo_megag.png" alt="MegaG" style="max-width: 130px; height:auto;">
      </div>

      <div class="text-center mb-5 mt-2">
        <div class="text-label">Pesáveis</div>
        <div class="fw-bold text-dark mt-1" style="font-size: 1.6rem; letter-spacing: -0.5px;">
          Conf. Separação
        </div>
      </div>

      <form id="frmConfsepar" autocomplete="off" class="px-2">

        <div class="mb-3">
          <input inputmode="numeric" class="form-control app-input text-center fw-bold text-primary"
            id="v_seqcontroletq" name="v_seqcontroletq" placeholder="Escaneie o QR Code"
            style="height: 64px; font-size: 1.25rem;" autofocus>
        </div>

        <div class="mb-2 text-center">
          <span class="help-block text-danger mt-2 fw-medium text-center d-block" id="lbl_nrocarga"></span>
          <span class="help-block text-muted" id="lbl_resultado"></span>
        </div>

        <div class="d-grid mt-4 gap-3">
          <button type="button" class="btn btn-primary btn-app shadow-sm text-uppercase"
            style="height: 60px; font-size: 1.1rem; letter-spacing: 1px;" onclick="confsepar_iniciaCarga()">
            Entrar
          </button>
        </div>

      </form>

    </div>
  </div>
</div>

<script>
  // evita submit do form ao apertar Enter
  $('#frmConfsepar').on('submit', function (e) {
    e.preventDefault();
    return false;
  });

  $('#v_seqcontroletq').on('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      confsepar_iniciaCarga();
      return false;
    }
  });

  function confsepar_iniciaCarga() {
    let qr = $('#v_seqcontroletq').val().trim();
    if (!qr) { $('#lbl_nrocarga').text('Informe/Escaneie o QR Code'); return; }

    $('#lbl_nrocarga').text('');
    $('#lbl_resultado').text('Validando dados...');

    $.post('controller/confseparcontroller.php', {
      action: 'IniciaCargaConfsepar',
      v_seqcontroletq: qr,
      v_nrocarga: '',
      v_seqlote: ''
    }, function (resp) {
      try { if (typeof resp === 'string') resp = JSON.parse(resp); } catch (e) { }
      if (resp && resp.ret && (resp.ret + '').toUpperCase() === 'SUCESSO') {
        window.location.href = 'index.php?page=letrasconfsepar';
        return;
      }
      $('#lbl_resultado').text((resp && (resp.msg || resp.message)) ? (resp.msg || resp.message) : 'Erro');
    });
  }

</script>