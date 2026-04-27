<?php if (!isset($_SESSION)) session_start(); ?>
<?php if (empty($_SESSION['entradaestoque']['cabecalho'])) { echo "<script>window.location.href='index.php?page=inicioentradaestoque';</script>"; exit(); } ?>

<div class="app-container pt-3 px-3">
  <?php include_once(__DIR__ . '/../includes/menucomlogout.php'); ?>

  <div class="d-flex align-items-center mb-3">
    <a href="index.php?page=receberentradaestoque" class="text-dark me-2 text-decoration-none">
      <i class="bi bi-arrow-left fs-3"></i>
    </a>
    <div>
      <div class="text-label">Etapa 3</div>
      <h5 class="mb-0 fw-bold" style="font-size: 1.35rem;">Finalizacao da Carga</h5>
    </div>
  </div>

  <div class="app-card p-3 mb-3">
    <div class="row g-3">
      <div class="col-6">
        <div class="text-label">Peso Conferido</div>
        <div class="fw-bold text-primary" id="resumoPesoConferido">0,000 KG</div>
      </div>
      <div class="col-6">
        <div class="text-label">Peso da Nota</div>
        <div class="fw-bold" id="resumoPesoNota">0,000 KG</div>
      </div>
      <div class="col-6 border-top pt-2">
        <div class="text-label">Divergencia</div>
        <div class="fw-bold" id="resumoDivergencia">0,000 KG</div>
      </div>
      <div class="col-6 border-top pt-2">
        <div class="text-label">Tolerancia</div>
        <div class="fw-bold" id="resumoTolerancia">0,000 KG</div>
      </div>
    </div>
  </div>

  <div class="mb-3">
    <div id="statusFinalizacao" class="alert alert-secondary py-3 mb-0 border-0 rounded-3 text-center fw-medium">
      Carregando resumo do recebimento...
    </div>
  </div>

  <div class="app-card p-3 mb-3">
    <div class="text-label mb-2">Status de Autorizacao</div>
    <div id="autorizacaoInfo" class="small text-muted">
      Nenhuma autorizacao registrada.
    </div>
  </div>

  <div class="app-card p-3 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <div class="text-label">Paletes conferidos</div>
      <div class="small text-muted" id="totalPaletesResumo">0 paletes</div>
    </div>
    <div id="listaPaletesResumo" class="small text-muted">Sem paletes conferidos.</div>
  </div>

  <div class="app-card p-3 mb-4">
    <div class="text-label mb-2">Eventos do processo</div>
    <div id="listaEventosResumo" class="small text-muted">Sem eventos registrados.</div>
  </div>

  <div class="d-grid gap-2 mb-4">
    <button type="button" class="btn btn-success btn-app" style="height: 56px;" id="btnFinalizarWms"
      onclick="finalizarRecebimentoEntrada()">
      Finalizar e Preparar Envio ao WMS
    </button>
    <button type="button" class="btn btn-warning btn-app d-none" style="height: 52px;" id="btnAbrirSupervisor"
      onclick="abrirModalSupervisor()">
      Autorizar com Supervisor
    </button>
    <a class="btn btn-outline-dark btn-app" style="height: 52px;" href="index.php?page=menu">
      Voltar ao Menu
    </a>
    <a class="btn btn-outline-primary btn-app" style="height: 52px;"
      href="controller/entradaestoquecontroller.php?action=ExportarRelatorioEntradaEstoqueMock&tipo=SINTETICO">
      Exportar Relatorio Sintetico
    </a>
    <a class="btn btn-outline-secondary btn-app" style="height: 52px;"
      href="controller/entradaestoquecontroller.php?action=ExportarRelatorioEntradaEstoqueMock&tipo=ANALITICO">
      Exportar Relatorio Analitico
    </a>
  </div>
</div>

<div class="modal fade" id="modalSupervisorEntrada" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-shield-lock"></i> Autorizacao do Supervisor</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <div class="small text-muted mb-3">
          Credenciais mock para teste: usuario <strong>supervisor</strong> e senha <strong>123456</strong>
        </div>
        <div id="erroSupervisorModal" class="alert alert-danger py-2 d-none"></div>
        <div class="mb-3">
          <label class="text-label mb-2">Usuario</label>
          <input type="text" id="supervisorUsuario" class="form-control app-input" placeholder="Usuario do supervisor">
        </div>
        <div class="mb-1">
          <label class="text-label mb-2">Senha</label>
          <input type="password" id="supervisorSenha" class="form-control app-input" placeholder="Senha do supervisor">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-warning" onclick="autorizarSupervisorEntrada()">Autorizar</button>
      </div>
    </div>
  </div>
</div>

<script>
  let resumoFinal = null;
  let modalSupervisor = null;

  function formatKgResumo(valor) {
    const numero = Number(valor || 0);
    return numero.toLocaleString('pt-BR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) + ' KG';
  }

  function setStatusFinalizacao(texto, tipo = 'secondary') {
    $('#statusFinalizacao')
      .removeClass('alert-secondary alert-success alert-danger alert-warning alert-info')
      .addClass('alert-' + tipo)
      .text(texto);
  }

  function abrirModalSupervisor() {
    $('#erroSupervisorModal').addClass('d-none').text('');
    $('#supervisorSenha').val('');
    if (!modalSupervisor) {
      modalSupervisor = new bootstrap.Modal(document.getElementById('modalSupervisorEntrada'));
    }
    modalSupervisor.show();
    setTimeout(() => $('#supervisorUsuario').trigger('focus'), 200);
  }

  function renderizarResumoFinal(resp) {
    resumoFinal = resp || {};
    const resumo = resumoFinal.resumo || {};
    const eventos = resumoFinal.eventos || [];
    const paletes = resumoFinal.paletes || [];

    $('#resumoPesoConferido').text(formatKgResumo(resumo.totalPesoKg || 0));
    $('#resumoPesoNota').text(formatKgResumo(resumo.pesoNotaKg || 0));
    $('#resumoDivergencia').text(formatKgResumo(resumo.divergenciaKg || 0));
    $('#resumoTolerancia').text(formatKgResumo(resumo.toleranciaKg || 0));
    $('#totalPaletesResumo').text((resumo.totalPaletes || 0) + ' paletes');

    if (paletes.length) {
      $('#listaPaletesResumo').html(paletes.map(palete => {
        const produto = palete.produto || {};
        return `<div class="border-top py-2">
          <span class="fw-bold text-dark">Palete ${palete.numero}</span>
          <span class="text-muted"> | ${produto.descricao || 'Sem produto'} | ${palete.qtdCaixas || 0} caixas | ${formatKgResumo(palete.pesoTotalKg || 0)}</span>
        </div>`;
      }).join(''));
    } else {
      $('#listaPaletesResumo').text('Sem paletes conferidos.');
    }

    if (eventos.length) {
      $('#listaEventosResumo').html(eventos.slice().reverse().map(item => {
        return `<div class="border-top py-2">
          <span class="fw-bold">${item.evento}</span>
          <span class="text-muted"> | ${item.dataHora}</span>
          <div>${item.observacao || ''}</div>
        </div>`;
      }).join(''));
    } else {
      $('#listaEventosResumo').text('Sem eventos registrados.');
    }

    if (resumo.autorizacao) {
      $('#autorizacaoInfo')
        .removeClass('text-muted')
        .addClass('text-success')
        .text(`Autorizado por ${resumo.autorizacao.nome} em ${resumo.autorizacao.dataHora}.`);
      $('#btnAbrirSupervisor')
        .removeClass('btn-warning d-none')
        .addClass('btn-secondary')
        .prop('disabled', true)
        .text('Supervisor Ja Autorizou');
    } else {
      $('#autorizacaoInfo')
        .removeClass('text-success')
        .addClass('text-muted')
        .text('Nenhuma autorizacao registrada.');
      $('#btnAbrirSupervisor')
        .removeClass('btn-secondary')
        .addClass('btn-warning')
        .prop('disabled', false)
        .text('Autorizar com Supervisor');
    }

    if (resumo.finalizado) {
      $('#btnFinalizarWms')
        .prop('disabled', true)
        .removeClass('btn-success')
        .addClass('btn-secondary')
        .text('Recebimento ja Finalizado');
      setStatusFinalizacao('Recebimento ja finalizado e mantido neste resumo final.', 'success');
      return;
    }

    $('#btnFinalizarWms')
      .prop('disabled', false)
      .removeClass('btn-secondary')
      .addClass('btn-success')
      .text('Finalizar e Preparar Envio ao WMS');

    if (resumo.exigeAutorizacao) {
      if (!resumo.autorizacao) {
        $('#btnAbrirSupervisor').removeClass('d-none');
      }
      setStatusFinalizacao('Divergencia fora da tolerancia. E necessaria autorizacao do supervisor para finalizar.', 'warning');
    } else {
      $('#btnAbrirSupervisor').addClass('d-none');
      setStatusFinalizacao('Carga dentro da tolerancia. Pronta para finalizacao.', 'success');
    }
  }

  function carregarResumoFinal() {
    $.post('controller/entradaestoquecontroller.php', {
      action: 'ResumoFinalEntradaEstoqueMock'
    }, function (resp) {
      try { if (typeof resp === 'string') resp = JSON.parse(resp); } catch (e) { }
      if (resp && resp.ret === 'SUCESSO') {
        renderizarResumoFinal(resp);
        return;
      }

      setStatusFinalizacao((resp && resp.msg) ? resp.msg : 'Nao foi possivel carregar o resumo.', 'danger');
    });
  }

  function autorizarSupervisorEntrada() {
    $.post('controller/entradaestoquecontroller.php', {
      action: 'AutorizarSupervisorEntradaEstoqueMock',
      usuario: $('#supervisorUsuario').val().trim(),
      senha: $('#supervisorSenha').val().trim()
    }, function (resp) {
      try { if (typeof resp === 'string') resp = JSON.parse(resp); } catch (e) { }
      if (resp && resp.ret === 'SUCESSO') {
        $('#erroSupervisorModal').addClass('d-none').text('');
        if (modalSupervisor) modalSupervisor.hide();
        carregarResumoFinal();
        return;
      }

      $('#erroSupervisorModal')
        .removeClass('d-none')
        .text((resp && resp.msg) ? resp.msg : 'Falha ao autorizar supervisor.');
    });
  }

  function finalizarRecebimentoEntrada() {
    $.post('controller/entradaestoquecontroller.php', {
      action: 'FinalizarRecebimentoEntradaEstoqueMock'
    }, function (resp) {
      try { if (typeof resp === 'string') resp = JSON.parse(resp); } catch (e) { }
      if (resp && resp.ret === 'SUCESSO') {
        renderizarResumoFinal(resp);
        bootbox.alert({
          title: 'Recebimento Finalizado',
          message: resp.msg || 'Recebimento finalizado com sucesso.'
        });
        return;
      }

      setStatusFinalizacao((resp && resp.msg) ? resp.msg : 'Nao foi possivel finalizar o recebimento.', 'danger');
      if (resp && resp.status === 409) {
        $('#btnAbrirSupervisor').removeClass('d-none');
      }
    });
  }

  carregarResumoFinal();
</script>
