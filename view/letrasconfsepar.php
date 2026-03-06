<?php if (!isset($_SESSION))
  session_start(); ?>

<div class="app-container pt-4 px-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold">Letras A Conferir</h5>
    <span class="badge bg-primary px-3 py-2 rounded-pill">Carga:
      <?= htmlspecialchars($_SESSION['confsepar']['nrocarga'] ?? '') ?></span>
  </div>

  <!-- Input de leitura de QR Code para buscar o lote diretamente -->
  <div class="mb-3">
    <div class="input-group">
      <span class="input-group-text bg-white border-end-0"><i class="bi bi-qr-code-scan text-muted"></i></span>
      <input type="text" class="form-control app-input border-start-0 ps-0 text-center fw-bold text-primary"
        style="height: 54px; letter-spacing: 0.5px;" id="qrBuscaLote"
        placeholder="Selecione abaixo ou leia o QR da quebra" autocomplete="off" autofocus>
      <button class="btn btn-primary px-3" type="button" onclick="confsepar_buscarLotePorQr()"><i
          class="bi bi-search"></i></button>
    </div>
    <div id="qrLoteError" class="text-danger small mt-1 fw-bold text-center d-none"></div>
  </div>

  <!-- Cabeçalho "LETRA | STATUS" -->
  <div class="d-flex fw-bold text-muted text-uppercase small mb-2 px-2"
    style="letter-spacing:.05em; font-size: 0.75rem;">
    <div style="width:80px;" class="text-center">Lote</div>
    <div class="flex-grow-1 text-center">Status / Produto</div>
  </div>

  <!-- Lista com scroll -->
  <div id="listaLetras" style="border:1px solid #ddd; border-radius:8px; overflow:hidden;">
    <div class="text-center py-3 text-muted">Carregando...</div>
  </div>

  <!-- Botão de Relatórios -->
  <div class="d-grid gap-3 mt-4">
    <button class="btn btn-light text-muted btn-app" style="height: 56px;"
      onclick="window.location.href='index.php?page=inicioconfsepar'">
      <i class="bi bi-arrow-left"></i> Voltar
    </button>
  </div>
</div>

<style>
  #listaLetras .scroll-area {
    max-height: 420px;
    overflow-y: auto;
    background: #fff;
  }

  .linha-item {
    display: flex;
    border-top: 1px solid rgba(0, 0, 0, 0.05);
    background: #ffffff;
    transition: background 0.2s;
  }

  .linha-item:first-child {
    border-top: none;
  }

  .linha-letra {
    width: 80px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 20px;
    border-right: 1px solid rgba(0, 0, 0, 0.05);
    padding: 16px 0;
  }

  .linha-meio {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 12px 16px;
  }

  .linha-status-txt {
    font-weight: 700;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
  }

  .linha-nome {
    font-size: 14px;
    line-height: 1.3;
    font-weight: 600;
    color: #212529;
  }

  .linha-qtd {
    width: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 14px;
    border-left: 1px solid rgba(0, 0, 0, 0.05);
    color: #6c757d;
  }

  .st-pendente {
    border-left: 4px solid #adb5bd;
  }

  .st-pendente .linha-status-txt {
    color: #6c757d;
  }

  .st-andamento {
    border-left: 4px solid #ffca2c;
  }

  .st-andamento .linha-status-txt {
    color: #b28900;
  }

  .st-ok {
    border-left: 4px solid #198754;
  }

  .st-ok .linha-status-txt {
    color: #198754;
  }

  .linha-item.clickable {
    cursor: pointer;
  }

  .linha-item.clickable:hover,
  .linha-item.clickable:active {
    background: #f8f9fa;
  }

  /* opcional: quando estiver bloqueado */
  .linha-item.locked {
    opacity: .85;
    cursor: not-allowed !important;
  }
</style>

<script>
  /**
   * Guarda o retorno do backend aqui para o clique usar os dados completos.
   */
  window.__confsepar_linhas = [];

  function statusToClass(st) {
    st = (st || '').toString().trim().toUpperCase();
    if (st === 'C' || st === 'F' || st === 'CONFERIDO' || st === 'FINALIZADO') return 'st-ok';
    if (st === 'E' || st === 'EM_CONFERENCIA' || st === 'EM CONFERENCIA') return 'st-andamento';
    return 'st-pendente'; // P
  }

  function statusToText(st) {
    st = (st || '').toString().trim().toUpperCase();
    if (st === 'C' || st === 'F' || st === 'CONFERIDO' || st === 'FINALIZADO' || st === 'CONCLUÍDA' || st === 'CONCLUIDA') return 'CONCLUÍDA';
    if (st === 'E' || st === 'EM CONFERENCIA' || st === 'EM CONFERÊNCIA' || st === 'EM_CONFERENCIA') return 'EM CONFERÊNCIA';
    if (st === 'D' || st === 'DIVERGENCIA' || st === 'DIVERGÊNCIA') return 'DIVERGÊNCIA';
    return 'PENDENTE';
  }

  function getLetra(item) {
    // agora vem do banco: LETRA
    let v = (item.LETRA || item.letra || '').toString().trim();
    // fallback: use CODLINHASEPAR as 'letra' da sessão (PKG grava TO_CHAR(codlinhasepar))
    if (!v || v === 'A') v = (item.CODLINHASEPAR || item.codlinhasepar || '').toString().trim();
    return v ? v.toUpperCase() : '?';
  }

  function getNomeSeparacao(item) {
    const ls = (item.LINHASEPAR || item.linhasepar || '').trim();
    if (!ls) return '';
    const idx = ls.indexOf('-');
    if (idx >= 0) return ls.substring(idx + 1).trim();
    return ls;
  }

  function confsepar_carregarLetras() {
    $('#listaLetras').html('<div class="text-center py-3 text-muted">Carregando...</div>');

    $.post('controller/confseparcontroller.php', {
      action: 'ListaLetrasConfsepar'
    }, function (resp) {
      try {
        if (typeof resp === 'string') resp = JSON.parse(resp);
      } catch (e) { }

      if (!resp || resp.status !== 200) {
        const msg = (resp && (resp.msg || resp.message)) ? (resp.msg || resp.message) : 'Erro ao buscar letras';
        $('#listaLetras').html('<div class="alert alert-danger m-2">' + msg + '</div>');
        return;
      }

      const items = resp.itens || resp.items || [];
      window.__confsepar_linhas = items;

      if (items.length === 0) {
        $('#listaLetras').html('<div class="alert alert-warning m-2">Nenhuma letra encontrada.</div>');
        return;
      }

      let html = '<div class="scroll-area">';

      items.forEach(it => {
        const letra = getLetra(it);
        const nomeSeparacao = getNomeSeparacao(it);

        const stRaw = (it.STATUSCONF || it.statusconf || it.STATUS || it.status || 'P');
        const stTxt = statusToText(stRaw);

        const codLinha = (it.CODLINHASEPAR || it.codlinhasepar || 0);
        const seqLote = (it.SEQLOTE || it.seqlote || 0);
        const nroQuebra = (it.NROQUEBRA || it.nroquebra || 0);
        const qtd = (it.QTDPRODUTOS || it.qtdprodutos || '');

        html += `
          <div class="linha-item clickable ${statusToClass(stRaw)}" onclick="confsepar_irParaLinha(${codLinha}, ${seqLote}, ${nroQuebra})">
            <div class="linha-letra d-flex flex-column align-items-center justify-content-center" style="background-color: #fcfcfc;">
              <div class="text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px; margin-bottom: 2px;">LOTE</div>
              <div class="text-primary fw-bold" style="font-size: 1.2rem; line-height: 1;">${seqLote}</div>
            </div>
            <div class="linha-meio">
              <div class="linha-status-txt">${stTxt}</div>
              <div class="linha-nome text-truncate">${nomeSeparacao}</div>
            </div>
            <div class="linha-quebra d-flex flex-column align-items-center justify-content-center border-start" style="width: 80px; background-color: #fcfcfc;">
              <div class="text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px; margin-bottom: 2px;">QUEBRA</div>
              <div class="text-info fw-bold" style="font-size: 1.2rem; line-height: 1;">${nroQuebra}</div>
            </div>
            ${qtd !== '' ? `<div class="linha-qtd">${qtd}</div>` : ``}
          </div>
        `;
      });

      html += '</div>';
      $('#listaLetras').html(html);
    });
  }

  function confsepar_irParaLinha(codLinha, seqLote, nroQuebra) {
    if (!seqLote) return;

    // (opcional) trava clique duplo
    $('.linha-item').addClass('pe-none').css('opacity', .85);

    $.post('controller/confseparcontroller.php', {
      action: 'IniciaLoteConfsepar',
      seqlote: seqLote,
      nroquebra: nroQuebra
    }, function (resp) {
      try {
        if (typeof resp === 'string') resp = JSON.parse(resp);
      } catch (e) { }

      if (resp && resp.status === 200) {
        // Redireciona para a tela de conferência (não recarrega letras)
        window.location.assign('index.php?page=conferirconfsepar&seqlote=' + encodeURIComponent(seqLote) + '&codlinhasepar=' + encodeURIComponent(codLinha || '') + '&nroquebra=' + encodeURIComponent(nroQuebra || 0));
        return;
      }

      // reabilita clique se falhar
      $('.linha-item').removeClass('pe-none').css('opacity', 1);

      const msg = (resp && (resp.msg || resp.message)) ? (resp.msg || resp.message) : 'Não foi possível iniciar a letra.';
      if (typeof bootbox !== 'undefined') bootbox.alert(msg);
      else alert(msg);
    }).fail(function () {
      $('.linha-item').removeClass('pe-none').css('opacity', 1);
      if (typeof bootbox !== 'undefined') bootbox.alert('Falha de comunicação com o servidor.');
      else alert('Falha de comunicação com o servidor.');
    });
  }

  confsepar_carregarLetras();
  function confsepar_buscarLotePorQr() {
    const qr = $('#qrBuscaLote').val().trim();
    if (!qr) return;

    $('#qrBuscaLote').prop('disabled', true);
    $('#qrLoteError').addClass('d-none').text('Buscando lote...');

    $.post('controller/confseparcontroller.php', {
      action: 'BuscaLotePorQrCode',
      qr_code: qr
    }, function (resp) {
      try {
        if (typeof resp === 'string') resp = JSON.parse(resp);
      } catch (e) { }

      if (resp && resp.status === 200) {
        // Find matching line in local list
        const seqLote = Number(resp.seqlote);
        const nroQuebra = Number(resp.nroquebra);

        let foundLine = null;
        for (const item of window.__confsepar_linhas) {
          const itSeq = Number(item.SEQLOTE || item.seqlote || 0);
          const itQuebra = Number(item.NROQUEBRA || item.nroquebra || 0);

          if (itSeq === seqLote && itQuebra === nroQuebra) {
            foundLine = item;
            break;
          }
        }

        if (foundLine) {
          const codLinha = (foundLine.CODLINHASEPAR || foundLine.codlinhasepar || 0);
          confsepar_irParaLinha(codLinha, seqLote, nroQuebra);
        } else {
          $('#qrBuscaLote').prop('disabled', false).val('');
          $('#qrLoteError').removeClass('d-none').text('O Lote do QR Code não pertence a esta listagem.');
        }

      } else {
        const msg = (resp && (resp.msg || resp.message)) ? (resp.msg || resp.message) : 'Não foi possível encontrar o lote correspondente.';
        $('#qrBuscaLote').prop('disabled', false).val('').focus();
        $('#qrLoteError').removeClass('d-none').text(msg);
      }
    }).fail(function () {
      $('#qrBuscaLote').prop('disabled', false).val('').focus();
      $('#qrLoteError').removeClass('d-none').text('Falha de comunicação com o servidor.');
    });
  }

  // Permite enviar com a tecla Enter
  $(document).ready(function () {
    $('#qrBuscaLote').on('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        confsepar_buscarLotePorQr();
      }
    });
  });

</script>