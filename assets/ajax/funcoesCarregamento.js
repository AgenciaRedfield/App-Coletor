// resumo carregamento
var carregaLinhaSeparCarga = function (codprodutivo, transbordo) {


    var btn_finalizar = $("#btn_finalizar");

    debugger;
    $.ajax({
        url: "controller/carregamentocontroller.php",  // Caminho correto
        type: "POST",  // Certifique-se de que o método seja POST
        dataType: "json",  // Tipo de resposta esperado
        data: {
            action: 'CarregaLinhaSeparCarga'  // Se necessário, envie dados para o PHP

        },
        success: function (ret) {
            console.log("Resposta do servidor:", ret); // Teste a resposta aqui!
            console.log(ret);  // Verifique a resposta no console
            let tbody = '';

            debugger;

            if (ret.ret === 'SUCESSO' && ret.items.length > 0) {
                ret.items.forEach(item => {
                    let statusClass = '';
                    let status = '';
                    let ajax = '';
                    if (item.STATUSSEPAR === 'D') {
                        statusClass = 'table-danger';
                        status = 'Divergência';
                    } else if (item.STATUSSEPAR === 'F') {
                        statusClass = 'table-success';
                        status = 'Finalizado';
                    } else if (item.STATUSSEPAR === 'E' && codprodutivo != item.CODPRODUTIVO) {
                        statusClass = 'table-warning';
                        status = 'Em Conferência';
                        console.log(item.DESCLINHASEPAR, codprodutivo, item.CODPRODUTIVO, codprodutivo != item.CODPRODUTIVO, 's/ajax');
                        console.log(typeof codprodutivo, typeof item.CODPRODUTIVO);
                    } else if (item.STATUSSEPAR === 'E' && codprodutivo == item.CODPRODUTIVO) {
                        statusClass = 'table-warning';
                        status = 'Em Conferência';
                        ajax = `onclick="direcionaConferencia('${item.CODLINHASEPAR}','${transbordo}')"`;
                        console.log(item.DESCLINHASEPAR, codprodutivo, item.CODPRODUTIVO, codprodutivo == item.CODPRODUTIVO, 'c/ajax');
                        console.log(typeof codprodutivo, typeof item.CODPRODUTIVO);
                    } else {
                        status = 'Aguardando Conferência';
                        ajax = `onclick="direcionaConferencia('${item.CODLINHASEPAR}','${transbordo}')"`;
                    }

                    tbody += `<tr class="${statusClass}" ${ajax} ><td>${item.DESCLINHASEPAR}</td><td>${status}</td></tr>`;
                });
            } else {
                tbody += `<tr><td colspan="2" class="text-center">Sem dados para exibir</td></tr>`;
            }

            $('#tabelaCarga tbody').html(tbody);  // Insira os dados na tabela


            var total = ret.items.length;
            var totalF = ret.items.filter(item => item.STATUSSEPAR === 'F').length;

            if (total == totalF) {
                btn_finalizar.removeClass('d-none');
            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            console.error("Erro na requisição AJAX:", textStatus, errorThrown);
        }
    });
};

var carregaletra = function () {
    $("#letra").empty(); // Remove todas as opções existentes
    $("#letra").append($('<option>', {
        value: '',
        text: 'Selecione...' // Opcional: Adiciona uma opção inicial
    }));


    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: {
            action: 'CarregaLetra'
        },
        success: function (ret) {
            debugger;

            if (ret.ret == 'FINALIZADA') {

                bootbox.dialog({ message: 'Carga finalizada, redirecionando ...', centerVertical: true, closeButton: false });
                // window.location.href = "index.php?page=linhaseparConfReal";
                voltaconferencia();

            } else {

                $.each(ret.itens, function (index, i) {
                    $("#letra").append($('<option>', {
                        value: i['LETRA'],
                        text: `Letra - ${i['LETRA']}`
                    }));
                });
            }


        },
        error: function (jqXhr, textStatus, errorThrown) {
            console.log(errorThrown);
        },
    });
};

var resumoConferenciaRealT = function () {

    debugger;

    v_linhasepar = $("#confLinhaSepar"); // descrição da linha de separação
    v_confletra = $("#ConfLetra"); //Letra da vez
    v_volumesLetraValor = $("#ConfLetraValor");
    v_volumesLinhaValor = $("#ConfLinhaValor");

    v_ConfprogressoLinha = $("#ConfprogressoLinha");

    v_letra = $("#v_letra");
    v_codlinhasepar = $("#v_codlinhasepar");
    v_tipoconf = $("#v_tipoconf");


    v_seqetq = $("#v_seqetq");
    v_codbarra = $("#v_codbarra");

    lbl_resultado = $("#lbl_resultado");


    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: {
            action: 'ResumoConferenciaRealT'
        },
        success: function (ret) {

            console.log("Resposta do servidor:", ret); // Teste a resposta aqui!
            console.log(ret);  // Verifique a resposta no console
            debugger;


            if (ret.ret == 'LINHAFINALIZADA') {

                bootbox.dialog({ message: 'Linha finalizada, redirecionando ...', centerVertical: true, closeButton: false });
                window.location.href = "index.php?page=linhaseparConf";

            } else {

                /* Label Tipo de Conferencia/Carregamento */
                if (ret.itens.tipoconf == 'C') {
                    tipoConferencia = 'Conferindo';
                } else {
                    tipoConferencia = 'Reconferindo';
                }

                v_seqetq.val('');
                v_seqetq.focus();
                v_codbarra.val('');
                v_seqetq.parent().removeClass('d-none');

                carregadoslinhaletra = parseInt(ret.itens.totallinhaletra) - parseInt(ret.itens.pendenteslinhaletra);
                carregadoslinha = parseInt(ret.itens.totallinha) - parseInt(ret.itens.pendenteslinha);


                v_confletra.html('Volumes Letra ' + ret.itens.letra);
                v_volumesLetraValor.html(carregadoslinhaletra + '/' + ret.itens.totallinhaletra);
                v_volumesLinhaValor.html(carregadoslinha + '/' + ret.itens.totallinha);

                v_percentual = Math.ceil((carregadoslinha / ret.itens.totallinha) * 100);

                v_letra.val(ret.itens.letra);
                v_codlinhasepar.val(ret.itens.codlinhasepar);
                v_tipoconf.val(ret.itens.tipoconf);

                v_ConfprogressoLinha.html(`<div class="progress-bar bg-secondary" role="progressbar" style="width: ${v_percentual}%; min-width: 40px;" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100">${v_percentual}% </div>`);

                //Valida a linha e emite o som caso seja uma linha diferente a atual
                if (v_linhasepar.html() != '' && v_linhasepar.html() != ret.itens.linhasepar) {

                    audio = new Audio('assets/sfx/transition.ogg');
                    audio.play();

                }

                v_linhasepar.html(ret.itens.linhasepar);

            }

        },
        error: function (xhr, status, error) {
            console.error("Erro na requisição:", error);
            console.log("Resposta completa:", xhr.responseText); // Exibe a resposta completa no console
        }

    });

};

var carregaDivergencia = function () {

    debugger;
    itensDiverg = $("#itensDiverg");
    prodDiverg = $("#prodDiverg");
    clienteDiverg = $("#clienteDiverg");

    lbl_nrocarga = $("#lbl_nrocarga");
    lbl_carga = $("#lbl_carga");
    lbl_linha = $("#lbl_linha");
    lbl_cliente = $("#lbl_cliente");
    lbl_letra = $("#lbl_letra");
    lbl_lotequebra = $("#lbl_lotequebra");

    v_codlinhasepar = $("#v_codlinhasepar");

    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: { action: 'CarregaDivergencia' },
        success: function (ret) {
            console.log("Resposta do servidor:", ret); // Teste a resposta aqui!
            debugger;
            if (ret.itens.motivos.length == 0) {
                bootbox.dialog({ message: 'Nenhuma divergência encontrada, redirecionando ...', centerVertical: true, closeButton: false });
                window.location.href = 'index.php?page=linhaseparConfReal';

            } else {

                itensDiverg.append('<span class="fs-3">Motivos / Produtos</span>');

                $.each(ret.itens.clientes, function (index, iii) {

                    lbl_nrocarga.text(iii.NROCARGA);
                    lbl_carga.text(iii.CARGA);
                    lbl_linha.text(iii.LINHASEPAR);

                    v_codlinhasepar.val(iii.CODLINHASEPAR);

                    clienteDiverg.append(`<p><span class="fw-bold">Cliente:</span> ${iii.SEQPESSOA} - ${iii.CLIENTE} <span id="lbl_cliente"></span>
                                          <span class="fw-bold">Letra: </span>"${iii.LETRA}" <span id="lbl_letra"></span>
                                          <span class="fw-bold">Lote/Quebra: </span>${iii.SEQLOTE} / ${iii.NROQUEBRA} <span id="lbl_lotequebra"></span></p>`);

                });

                $.each(ret.itens.divergencias, function (index, ii) {

                    lbl_nrocarga.text(ii.nrocarga);
                    lbl_carga.text(ii.carga);
                    lbl_linha.text(ii.linhasepar);

                    v_codlinhasepar.val(ii.codlinhasepar);

                    prodDiverg.append(`<div class=""><label class="form-check-label"><span class="fw-bold">Letra: </span> "${ii.letra}" <span class="fw-bold">Produto:</span> ${ii.seqproduto} - ${ii.produto} <br><span class="fw-bold">Qtd:</span> ${ii.qtdseparado} </label></div>`);

                });

                $.each(ret.itens.motivos, function (index, i) {

                    itensDiverg.append('<div class="divergItem"><div class="d-flex justify-content-between"><a data-bs-toggle="collapse" href="#itemDiver' + i.codmotivo + '" role="button" aria-expanded="false" aria-controls="itemDiver' + i.codmotivo + '" class="text-black"><h3><label class="form-check-label" for="v_itemdiverg' + i.codmotivo + '"><span class="fw-bold"><i class="bi bi-plus"></i> ' + i.motivo + '</span></label></h3></a><div><a data-bs-toggle="collapse" href="#itemDiver' + i.codmotivo + '" role="button" aria-expanded="false" aria-controls="itemDiver' + i.codmotivo + '" class="text-black"></a></div></div>');

                    $.each(ret.itens.divergencias, function (index, ii) {

                        itensDiverg.append('<div id="itemDiver' + i.codmotivo + '" class="collapse"><div class="form-check"><input class="form-check-input" name="v_itemdiverg[]" type="checkbox" value="' + i.codmotivo + ';' + ii.chave + '" id="item' + i.codmotivo + '' + ii.chave + '"><label class="form-check-label" for="item' + i.codmotivo + '' + ii.chave + '"><span class="fw-bold">Produto:</span> ' + ii.seqproduto + ' ' + ii.produto + ' <span class="fw-bold">Qtd:</span> ' + ii.qtdseparado + ' </label></div></div>');

                    });

                    itensDiverg.append('</div></div>');

                });

            }

        },
        error: function (xhr, status, error) {
            console.error("Erro na requisição:", error);
            console.log("Resposta completa:", xhr.responseText); // Exibe a resposta completa no console
        }
    });

};

var carregaDivergenciaT = function () {
    debugger;
    itensDiverg = $("#itensDiverg");
    prodDiverg = $("#prodDiverg");
    clienteDiverg = $("#clienteDiverg");

    lbl_nrocarga = $("#lbl_nrocarga");
    lbl_carga = $("#lbl_carga");
    lbl_linha = $("#lbl_linha");
    lbl_cliente = $("#lbl_cliente");
    lbl_letra = $("#lbl_letra");
    lbl_lotequebra = $("#lbl_lotequebra");

    v_codlinhasepar = $("#v_codlinhasepar");

    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: { action: 'CarregaDivergencia' },
        success: function (ret) {
            console.log("Resposta do servidor:", ret); // Teste a resposta aqui!
            debugger;
            if (ret.itens.motivos.length == 0) {
                bootbox.dialog({ message: 'Nenhuma divergência encontrada, redirecionando ...', centerVertical: true, closeButton: false });
                window.location.href = 'index.php?page=linhaseparConf';

            } else {

                itensDiverg.append('<span class="fs-3">Motivos / Produtos</span>');

                $.each(ret.itens.clientes, function (index, iii) {

                    lbl_nrocarga.text(iii.NROCARGA);
                    lbl_carga.text(iii.CARGA);
                    lbl_linha.text(iii.LINHASEPAR);

                    v_codlinhasepar.val(iii.CODLINHASEPAR);

                    clienteDiverg.append(`<p><span class="fw-bold">Cliente:</span> ${iii.SEQPESSOA} - ${iii.CLIENTE} <span id="lbl_cliente"></span>
                                          <span class="fw-bold">Letra: </span>"${iii.LETRA}" <span id="lbl_letra"></span>
                                          <span class="fw-bold">Lote/Quebra: </span>${iii.SEQLOTE} / ${iii.NROQUEBRA} <span id="lbl_lotequebra"></span></p>`);

                });

                $.each(ret.itens.divergencias, function (index, ii) {

                    lbl_nrocarga.text(ii.nrocarga);
                    lbl_carga.text(ii.carga);
                    lbl_linha.text(ii.linhasepar);

                    v_codlinhasepar.val(ii.codlinhasepar);

                    prodDiverg.append(`<div class=""><label class="form-check-label"><span class="fw-bold">Letra: </span> "${ii.letra}" <span class="fw-bold">Produto:</span> ${ii.seqproduto} - ${ii.produto} <br><span class="fw-bold">Qtd:</span> ${ii.qtdseparado} </label></div>`);

                });

                $.each(ret.itens.motivos, function (index, i) {

                    itensDiverg.append('<div class="divergItem"><div class="d-flex justify-content-between"><a data-bs-toggle="collapse" href="#itemDiver' + i.codmotivo + '" role="button" aria-expanded="false" aria-controls="itemDiver' + i.codmotivo + '" class="text-black"><h3><label class="form-check-label" for="v_itemdiverg' + i.codmotivo + '"><span class="fw-bold"><i class="bi bi-plus"></i> ' + i.motivo + '</span></label></h3></a><div><a data-bs-toggle="collapse" href="#itemDiver' + i.codmotivo + '" role="button" aria-expanded="false" aria-controls="itemDiver' + i.codmotivo + '" class="text-black"></a></div></div>');

                    $.each(ret.itens.divergencias, function (index, ii) {

                        itensDiverg.append('<div id="itemDiver' + i.codmotivo + '" class="collapse"><div class="form-check"><input class="form-check-input" name="v_itemdiverg[]" type="checkbox" value="' + i.codmotivo + ';' + ii.chave + '" id="item' + i.codmotivo + '' + ii.chave + '"><label class="form-check-label" for="item' + i.codmotivo + '' + ii.chave + '"><span class="fw-bold">Produto:</span> ' + ii.seqproduto + ' ' + ii.produto + ' <span class="fw-bold">Qtd:</span> ' + ii.qtdseparado + ' </label></div></div>');

                    });

                    itensDiverg.append('</div></div>');

                });

            }

        },
        error: function (xhr, status, error) {
            console.error("Erro na requisição:", error);
            console.log("Resposta completa:", xhr.responseText); // Exibe a resposta completa no console
        }
    });

};

var verificaStatus = function () {
    var btn_finalizar = $("#v_statusConferencia");


    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: {
            action: 'VerificaStatus'
        },
        success: function (ret) {
            debugger;
            if (ret.ret == 'B') {

                bootbox.dialog({ message: 'Usuário Bloqueado! Acione a prevenção, redirecionando ...', centerVertical: true, closeButton: false });
                window.location.href = "index.php?page=bloqueio";
            } else {
                btn_finalizar.text(ret.msg)
            }

        },
        error: function (jqXhr, textStatus, errorThrown) {
            console.log(errorThrown);
        },
    });
};

var carregaStatus = function () {
    var btn_finalizar = $("#v_statusConferencia");


    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: {
            action: 'VerificaStatus'
        },
        success: function (ret) {
            debugger;
            btn_finalizar.text(ret.msg);

        },
        error: function (jqXhr, textStatus, errorThrown) {
            console.log(errorThrown);
        },
    });
};

var solicitarLiberacao = function () {
    var btn_finalizar = $("#v_statusConferencia");


    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: {
            action: 'VerificaStatus'
        },
        success: function (ret) {
            debugger;
            if (ret.ret == 'B') {

                bootbox.dialog({ message: 'Usuário ainda Bloqueado! Aguarde a prevenção, redirecionando ...', centerVertical: true, closeButton: false });
                window.location.href = "index.php?page=bloqueio";
            } else {
                bootbox.dialog({ message: 'Usuário Liberado! Redirecionando ...', centerVertical: true, closeButton: false });
                window.location.href = "index.php?page=inicioconferencia";
            }

        },
        error: function (jqXhr, textStatus, errorThrown) {
            console.log(errorThrown);
        },
    });
};

var carregaDivergenciaPrevencao = function () {

    debugger;
    $.ajax({
        url: "controller/carregamentocontroller.php",  // Caminho correto
        type: "POST",  // Certifique-se de que o método seja POST
        dataType: "json",  // Tipo de resposta esperado
        data: {
            action: 'CarregaDivergenciaPrevencao'  // Se necessário, envie dados para o PHP
        },
        success: function (ret) {
            console.log("Resposta do servidor:", ret); // Teste a resposta aqui!
            console.log(ret);  // Verifique a resposta no console
            let tbody = '';

            debugger;

            if (ret.ret === 'SUCESSO' && ret.items.length > 0) {
                ret.items.forEach(item => {
                    let ajax = '';
                    let carga = item.CARGA;
                    let doca = item.DOCA;
                    let conferente = item.CONFERENTE;
                    let codprodutivo = item.CODPRODUTIVO;

                    ajax = `onclick="direcionaListaItens('${carga}','${codprodutivo}')"`;


                    tbody += `<tr ${ajax} ><td>${carga}</td><td>${doca}</td><td>${conferente}</td></tr>`;
                });
            } else {
                tbody += `<tr><td colspan="2" class="text-center">Sem dados para exibir</td></tr>`;
            }

            $('#tabelaCarga tbody').html(tbody);  // Insira os dados na tabela
        },
        error: function (jqXHR, textStatus, errorThrown) {
            console.error("Erro na requisição AJAX:", textStatus, errorThrown);
        }
    });
};

var carregaItensDiverg = function () {

    debugger;
    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: {
            action: 'CarregaItensDiverg'
        },
        success: function (ret) {
            console.log("Resposta do servidor:", ret); // Teste a resposta aqui!
            debugger;

            prodDiverg = $("#prodDiverg");
            clienteDiverg = $("#clienteDiverg");

            if (ret.itens.clientes.length == 0) {
                clienteDiverg.append(`<p><span>Nenhum cliente para ser exibido</span></p>`);

            } else {

                $.each(ret.itens.clientes, function (index, iii) {
                    clienteDiverg.append(`<p><span class="fw-bold">Cliente:</span> ${iii.SEQPESSOA} - ${iii.CLIENTE} <span id="lbl_cliente"></span>
                                          <span class="fw-bold">Letra: </span>"${iii.LETRA}" <span id="lbl_letra"></span>
                                          <span class="fw-bold">Lote/Quebra: </span>${iii.SEQLOTE} / ${iii.NROQUEBRA} <span id="lbl_lotequebra"></span></p>`);

                });

            }


            if (ret.itens.produtos.length == 0) {
                prodDiverg.append(`<div><span>Nenhum produto para ser exibido</span></div>`);
            } else {

                $.each(ret.itens.produtos, function (index, ii) {

                    prodDiverg.append(`<div class=""><span class="fw-bold">Letra: </span> "${ii.LETRA}" <span class="fw-bold">Produto:</span> ${ii.SEQPRODUTO} - ${ii.PRODUTO} <br><span class="fw-bold">Qtd:</span> ${ii.QTDSEPARADO}</div>`);

                });

            }

        },
        error: function (jqXhr, textStatus, errorThrown) {
            console.log(errorThrown);
        },
    });
};

var carregaPendentesPrevencao = function () {

    debugger;
    $.ajax({
        url: "controller/carregamentocontroller.php",  // Caminho correto
        type: "POST",  // Certifique-se de que o método seja POST
        dataType: "json",  // Tipo de resposta esperado
        data: {
            action: 'CarregaPendentesPrevencao'  // Se necessário, envie dados para o PHP
        },
        success: function (ret) {
            console.log("Resposta do servidor:", ret); // Teste a resposta aqui!
            console.log(ret);  // Verifique a resposta no console
            let tbody = '';

            debugger;

            if (ret.ret === 'SUCESSO' && ret.items.length > 0) {
                ret.items.forEach(item => {
                    let ajax = '';
                    let carga = item.CARGA;
                    let doca = item.DOCA;
                    let conferente = item.CONFERENTE;

                    ajax = `onclick="direcionaListavolumes('${carga}')"`;


                    tbody += `<tr ${ajax} ><td>${carga}</td><td>${doca}</td><td>${conferente}</td></tr>`;
                });
            } else {
                tbody += `<tr><td colspan="2" class="text-center">Sem dados para exibir</td></tr>`;
            }

            $('#tabelaCarga tbody').html(tbody);  // Insira os dados na tabela
        },
        error: function (xhr, status, error) {
            console.error("Erro na requisição:", error);
            console.log("Resposta completa:", xhr.responseText); // Exibe a resposta completa no console
        }
    });
};

var carregaPendentesCarga = function () {

    debugger;
    $.ajax({
        url: "controller/carregamentocontroller.php",  // Caminho correto
        type: "POST",  // Certifique-se de que o método seja POST
        dataType: "json",  // Tipo de resposta esperado
        data: {
            action: 'CarregaPendentesCarga'  // Se necessário, envie dados para o PHP

        },
        success: function (ret) {
            console.log("Resposta do servidor:", ret); // Teste a resposta aqui!
            console.log(ret);  // Verifique a resposta no console

            debugger;
            if (ret.ret === 'SUCESSO' && ret.items.length > 0) {
                let tbody = '';
                ret.items.forEach(item => {
                    // let v_nrocarga = item.NROCARGA;
                    let v_codlinhasepar = item.CODLINHASEPAR;
                    let volumeEsperado = item.VOLUMES;

                    tbody += `
                                <div id="card_${v_codlinhasepar}" class="card-linha mb-2">
                                    <div class="linha-header">${item.DESCLINHASEPAR}</div>
                                    <div class="d-flex align-items-center gap-2 mt-2">
                                        <input 
                                            type="number" 
                                            class="form-control input-volume" 
                                            placeholder="Informe volumes"
                                            data-codlinhasepar="${v_codlinhasepar}" 
                                            data-volumeesperado="${volumeEsperado}"
                                            id="input_${v_codlinhasepar}"
                                        >
                                        <button 
                                            class="btn btn-success" 
                                            onclick="validaVolumePrevencao(${v_codlinhasepar})"
                                        >
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    </div>
                                </div>
                            `;
                });

                $('#listaSeparacoes').html(tbody);
            } else {
                $('#listaSeparacoes').html(`
                    <div class="text-center text-muted">Sem dados para exibir</div>
                `);
            }
        },
        error: function (xhr, status, error) {
            console.error("Erro na requisição:", error);
            console.log("Resposta completa:", xhr.responseText); // Exibe a resposta completa no console
        }
    });
};

var listMotDiverg = function () {

    debugger;
    itensDiverg = $("#itensDiverg");

    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: { action: 'ListMotDiverg'
        },
        success: function (ret) {
            debugger;
            console.log(ret);
            $.each(ret.items, function (index, i) {

                itensDiverg.append('<div><input class="form-check-input" name="v_itemdiverg[]" type="checkbox" value="' + i.CODMOTIVO + '" id="item' + i.CODMOTIVO + '"><label class="form-check-label" for="item' + i.CODMOTIVO + '">&nbsp;' + i.MOTIVO + '</label></div>');

            });
        },
        error: function (xhr, status, error) {
            console.error("Erro na requisição:", error);
            console.log("Resposta completa:", xhr.responseText); // Exibe a resposta completa no console
        }
    });

};