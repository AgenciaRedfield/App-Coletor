<?php if (!isset($_SESSION)) session_start(); ?>
<?php $entradaSessao = $_SESSION['entradaestoque'] ?? []; ?>
<?php if (empty($entradaSessao['cabecalho'])) { echo "<script>window.location.href='index.php?page=inicioentradaestoque';</script>"; exit(); } ?>
<?php if (empty($entradaSessao['ajudantes'])) { echo "<script>window.location.href='index.php?page=entradaestoqueajudantes';</script>"; exit(); } ?>

<div class="app-container pt-3 px-3">
  <?php include_once(__DIR__ . '/../includes/menucomlogout.php'); ?>

  <div class="d-flex align-items-center mb-3">
    <a href="index.php?page=entradaestoqueajudantes" class="text-dark me-2 text-decoration-none">
      <i class="bi bi-arrow-left fs-3"></i>
    </a>
    <div>
      <div class="text-label">Etapa 2</div>
      <h5 class="mb-0 fw-bold" style="font-size: 1.35rem;">Recebimento por Palete</h5>
    </div>
  </div>

  <div class="app-card p-3 mb-3">
    <div class="row g-2">
      <div class="col-6">
        <div class="text-label">Nota</div>
        <div class="fw-bold" id="cardNota">--</div>
      </div>
      <div class="col-6">
        <div class="text-label">Fornecedor</div>
        <div class="fw-bold text-truncate" id="cardFornecedor">--</div>
      </div>
      <div class="col-6 border-top pt-2">
        <div class="text-label">Palete Atual</div>
        <div class="fw-bold text-primary" id="cardPaleteAtual">1</div>
      </div>
      <div class="col-6 border-top pt-2">
        <div class="text-label">Ajudantes</div>
        <div class="fw-bold" id="cardAjudantes">--</div>
      </div>
    </div>
  </div>

  <div class="app-card p-3 mb-3">
    <div class="mb-3">
      <label class="text-label mb-1">Etiqueta de pulmão</label>
      <div class="input-group">
        <span class="input-group-text bg-white border-end-0"><i class="bi bi-upc"></i></span>
        <input type="text" id="codigoPulmao" class="form-control app-input border-start-0 ps-0 text-center fw-bold"
          placeholder="Ex: PULM001" style="height: 54px;">
        <button class="btn btn-primary px-3 shadow-none" type="button" onclick="lerPulmaoEntrada()">
          <i class="bi bi-search"></i>
        </button>
      </div>
    </div>

    <div class="mb-3">
      <label class="text-label mb-1">Etiqueta GS1-128</label>
      <div class="input-group">
        <span class="input-group-text bg-white border-end-0"><i class="bi bi-upc-scan"></i></span>
        <input type="text" id="codigoGs1" class="form-control app-input border-start-0 ps-0 text-center fw-bold text-primary"
          placeholder="Ex: GS1CF001" style="height: 54px;">
        <button class="btn btn-primary px-3 shadow-none" type="button" onclick="lerGs1Entrada()">
          <i class="bi bi-plus-circle"></i>
        </button>
      </div>
    </div>

    <div class="mb-1 d-none" id="blocoValidade">
      <label class="text-label mb-1">Validade separada</label>
      <div class="input-group">
        <span class="input-group-text bg-white border-end-0"><i class="bi bi-calendar-event"></i></span>
        <input type="text" id="codigoValidade" class="form-control app-input border-start-0 ps-0 text-center fw-bold"
          placeholder="Escaneie a validade" style="height: 54px;">
        <button class="btn btn-warning px-3 shadow-none" type="button" onclick="registrarValidadeEntrada()">
          <i class="bi bi-check2-circle"></i>
        </button>
      </div>
    </div>
  </div>

  <div class="mb-3">
    <div id="statusEntrada" class="alert alert-secondary py-3 mb-0 border-0 rounded-3 text-center fw-medium">
      Aguardando leitura da etiqueta de pulmão.
    </div>
  </div>

  <div class="app-card highlight-box p-3 mb-3">
    <div class="row g-3">
      <div class="col-6">
        <div class="text-label">SeqProduto</div>
        <div class="fw-bold" id="seqProdutoAtual">---</div>
      </div>
      <div class="col-6">
        <div class="text-label">Norma Palete</div>
        <div class="fw-bold text-primary" id="normaPaleteAtual">---</div>
      </div>
      <div class="col-12 border-top pt-2">
        <div class="text-label">Descrição do Produto</div>
        <div class="fw-bold" id="descricaoProdutoAtual">Aguardando pulmão...</div>
      </div>
      <div class="col-4 border-top pt-2">
        <div class="text-label">Embalagem</div>
        <div class="fw-bold" id="embalagemAtual">---</div>
      </div>
      <div class="col-4 border-top pt-2">
        <div class="text-label">Caixas no Palete</div>
        <div class="fw-bold text-success" id="caixasPaleteAtual">0</div>
      </div>
      <div class="col-4 border-top pt-2">
        <div class="text-label">Peso no Palete</div>
        <div class="fw-bold text-success" id="pesoPaleteAtual">0,000 KG</div>
      </div>
    </div>
  </div>

  <div class="app-card p-3 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <div>
        <div class="text-label">Progresso total</div>
        <div class="fw-bold"><span id="totalCaixasRecebidas">0</span> caixas</div>
      </div>
      <div class="text-end">
        <div class="text-label">Peso conferido</div>
        <div class="fw-bold text-primary" id="pesoConferidoTotal">0,000 KG</div>
      </div>
    </div>
    <div class="small text-muted">
      Peso da nota: <span id="pesoNotaTotal">0,000 KG</span> • Tolerância: <span id="toleranciaTotal">0,000 KG</span>
    </div>
  </div>

  <div class="app-card p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <div class="text-label">Últimas caixas conferidas</div>
      <div class="small text-muted" id="contadorPaletes">0 paletes</div>
    </div>
    <div id="listaUltimosItens" class="small text-muted">Nenhuma leitura realizada até agora.</div>
  </div>

  <div class="bottom-action-bar-spacer"></div>

  <div class="bottom-action-bar">
    <button type="button" class="btn btn-outline-primary btn-app" style="height: 56px;"
      onclick="confirmarProximoPalete()">
      <i class="bi bi-box-arrow-right"></i>
    </button>

    <button type="button" class="btn btn-success btn-app flex-grow-1" style="height: 56px;"
      onclick="irParaFinalizacao()">
      <i class="bi bi-flag-fill"></i> Finalizar Carga
    </button>
  </div>
</div>

<script>
  let estadoEntrada = null;

  function formatKg(valor) {
    const numero = Number(valor || 0);
    return numero.toLocaleString('pt-BR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) + ' KG';
  }

  function setStatusEntrada(texto, tipo = 'secondary') {
    $('#statusEntrada')
      .removeClass('alert-secondary alert-success alert-danger alert-warning alert-info')
      .addClass('alert-' + tipo)
      .text(texto);
  }

  function atualizarTelaComEstado(estado, pendenciaValidade = null) {
    estadoEntrada = estado || {};

    const cabecalho = estadoEntrada.cabecalho || {};
    const produto = estadoEntrada.produtoAtual || {};
    const palete = estadoEntrada.paleteAtualResumo || {};
    const ajudantes = (estadoEntrada.ajudantes || []).map(item => item.apelido || item.nome).join(', ');
    const itens = palete.itens || [];

    $('#cardNota').text(cabecalho.nota || '--');
    $('#cardFornecedor').text(cabecalho.fornecedor || '--');
    $('#cardPaleteAtual').text(estadoEntrada.paleteAtual || 1);
    $('#cardAjudantes').text(ajudantes || '--');

    $('#seqProdutoAtual').text(produto.seqProduto || '---');
    $('#normaPaleteAtual').text(produto.normaPadraoPalete || '---');
    $('#descricaoProdutoAtual').text(produto.descricao || 'Aguardando pulmão...');
    $('#embalagemAtual').text(produto.embalagemPadrao || '---');
    $('#caixasPaleteAtual').text(palete.qtdCaixas || 0);
    $('#pesoPaleteAtual').text(formatKg(palete.pesoTotalKg || 0));

    $('#totalCaixasRecebidas').text(estadoEntrada.totalCaixas || 0);
    $('#pesoConferidoTotal').text(formatKg(estadoEntrada.totalPesoKg || 0));
    $('#pesoNotaTotal').text(formatKg(estadoEntrada.pesoNotaKg || 0));
    $('#toleranciaTotal').text(formatKg(estadoEntrada.toleranciaKg || 0));
    $('#contadorPaletes').text((estadoEntrada.totalPaletes || 0) + ' paletes');

    if (itens.length) {
      const ultimos = itens.slice(-4).reverse().map(item => {
        return `<div class="border-top py-2">
          <span class="fw-bold text-dark">${item.codigoGs1}</span>
          <span class="text-muted"> • ${formatKg(item.pesoKg)} • validade ${item.validade || '---'}</span>
        </div>`;
      }).join('');
      $('#listaUltimosItens').html(ultimos);
    } else {
      $('#listaUltimosItens').text('Nenhuma leitura realizada até agora.');
    }

    if (pendenciaValidade) {
      $('#blocoValidade').removeClass('d-none');
      $('#codigoValidade').focus();
    } else {
      $('#blocoValidade').addClass('d-none');
      $('#codigoValidade').val('');
    }
  }

  function carregarEstadoEntrada() {
    $.post('controller/entradaestoquecontroller.php', {
      action: 'ObterEstadoEntradaEstoqueMock'
    }, function (resp) {
      try { if (typeof resp === 'string') resp = JSON.parse(resp); } catch (e) { }
      if (resp && resp.ret === 'SUCESSO') {
        atualizarTelaComEstado(resp.estado, resp.pendenciaValidade || null);
      }
    });
  }

  function lerPulmaoEntrada() {
    const codigo = $('#codigoPulmao').val().trim();
    if (!codigo) {
      setStatusEntrada('Escaneie a etiqueta de pulmão para continuar.', 'danger');
      return;
    }

    $.post('controller/entradaestoquecontroller.php', {
      action: 'LerPulmaoEntradaEstoqueMock',
      codigo_pulmao: codigo
    }, function (resp) {
      try { if (typeof resp === 'string') resp = JSON.parse(resp); } catch (e) { }
      if (resp && resp.ret === 'SUCESSO') {
        atualizarTelaComEstado(resp.estado);
        setStatusEntrada(resp.msg, 'success');
        $('#codigoGs1').focus();
        return;
      }

      setStatusEntrada((resp && resp.msg) ? resp.msg : 'Falha ao ler o pulmão.', 'danger');
    });
  }

  function lerGs1Entrada() {
    const codigo = $('#codigoGs1').val().trim();
    if (!codigo) {
      setStatusEntrada('Escaneie a etiqueta GS1-128.', 'danger');
      return;
    }

    $.post('controller/entradaestoquecontroller.php', {
      action: 'LerGs1EntradaEstoqueMock',
      codigo_gs1: codigo
    }, function (resp) {
      try { if (typeof resp === 'string') resp = JSON.parse(resp); } catch (e) { }
      if (!resp) {
        setStatusEntrada('Falha inesperada ao processar GS1.', 'danger');
        return;
      }

      if (resp.ret === 'SUCESSO') {
        atualizarTelaComEstado(resp.estado);
        setStatusEntrada(resp.msg, 'success');
        $('#codigoGs1').val('').focus();
        return;
      }

      if (resp.ret === 'VALIDADE') {
        atualizarTelaComEstado(resp.estado, resp.pendenciaValidade || {});
        setStatusEntrada(resp.msg, 'warning');
        $('#codigoGs1').val('');
        return;
      }

      if (resp.ret === 'LIMITE') {
        atualizarTelaComEstado(resp.estado);
        setStatusEntrada(resp.msg, 'warning');
        return;
      }

      setStatusEntrada(resp.msg || 'Não foi possível ler a GS1.', 'danger');
    });
  }

  function registrarValidadeEntrada() {
    const codigo = $('#codigoValidade').val().trim();
    if (!codigo) {
      setStatusEntrada('Escaneie a validade para concluir a caixa pendente.', 'danger');
      return;
    }

    $.post('controller/entradaestoquecontroller.php', {
      action: 'RegistrarValidadeEntradaEstoqueMock',
      codigo_validade: codigo
    }, function (resp) {
      try { if (typeof resp === 'string') resp = JSON.parse(resp); } catch (e) { }
      if (resp && resp.ret === 'SUCESSO') {
        atualizarTelaComEstado(resp.estado);
        setStatusEntrada(resp.msg, 'success');
        $('#codigoGs1').focus();
        return;
      }

      atualizarTelaComEstado((resp && resp.estado) ? resp.estado : estadoEntrada);
      setStatusEntrada((resp && resp.msg) ? resp.msg : 'Falha ao registrar a validade.', 'danger');
    });
  }

  function confirmarProximoPalete() {
    bootbox.confirm({
      title: 'Próximo Palete',
      message: 'Deseja concluir o palete atual e iniciar o próximo?',
      buttons: {
        confirm: { label: 'Sim, avançar', className: 'btn-primary' },
        cancel: { label: 'Cancelar', className: 'btn-secondary' }
      },
      callback: function (result) {
        if (!result) return;

        $.post('controller/entradaestoquecontroller.php', {
          action: 'ProximoPaleteEntradaEstoqueMock'
        }, function (resp) {
          try { if (typeof resp === 'string') resp = JSON.parse(resp); } catch (e) { }
          if (resp && resp.ret === 'SUCESSO') {
            atualizarTelaComEstado(resp.estado);
            $('#codigoPulmao').val('').focus();
            $('#codigoGs1').val('');
            setStatusEntrada(resp.msg, 'info');
            return;
          }

          setStatusEntrada((resp && resp.msg) ? resp.msg : 'Não foi possível avançar o palete.', 'danger');
        });
      }
    });
  }

  function irParaFinalizacao() {
    bootbox.confirm({
      title: 'Finalizar Carga',
      message: 'Deseja abrir a etapa final de comparação e encerramento da carga?',
      buttons: {
        confirm: { label: 'Abrir finalização', className: 'btn-success' },
        cancel: { label: 'Continuar conferindo', className: 'btn-secondary' }
      },
      callback: function (result) {
        if (result) {
          window.location.href = 'index.php?page=finalizarentradaestoque';
        }
      }
    });
  }

  $('#codigoPulmao').on('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      lerPulmaoEntrada();
    }
  });

  $('#codigoGs1').on('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      lerGs1Entrada();
    }
  });

  $('#codigoValidade').on('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      registrarValidadeEntrada();
    }
  });

  carregarEstadoEntrada();
</script>
