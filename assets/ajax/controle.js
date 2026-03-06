//Inicio.php

var frmCarregamento = function () {

    debugger;
    // Seleção dos campos
    var div_doca = $("#div_doca");
    var doca = $("#doca").val() || '';
    var v_nrocarga = $("#v_nrocarga");
    var lbl_nrocarga = $("#lbl_nrocarga");
    var lbl_resultado = $("#lbl_resultado");

    var btnEntrar = $("#btnEntrar");
    var btnLimpar = $("#btnLimpar");

    // Validação dos campos
    if (v_nrocarga.val() !== '') {

        // Envia a requisição AJAX para validar a carga e o veículo
        $.ajax({
            url: "controller/carregamentocontroller.php",
            type: "POST",
            data: {
                action: 'ValidarCargaVeiculo',
                'v_nrocarga': v_nrocarga.val(),
                'v_placaveiculo': null,
                'v_doca': doca
            },
            beforeSend: function () {
                debugger;
                // Desabilita os botões enquanto a requisição é feita
                btnEntrar.attr('disabled', 'disabled');
                btnLimpar.attr('disabled', 'disabled');

                // Remove as classes de erro e limpa a mensagem de resultado
                v_nrocarga.removeClass('is-invalid');
                lbl_resultado.text('');
            },
            success: function (ret) {
                console.log("Resposta do servidor:", ret); // Teste a resposta aqui!
                console.log(ret);  // Verifique a resposta no console
                debugger;
                // Toca o som de acordo com o retorno
                var audio = new Audio('assets/sfx/' + ret.sfx + '.ogg');
                audio.play();

                if (doca == '' && ret.ret === 'NAOPOSSUI') {

                    carregadoca(v_nrocarga.val());

                    div_doca.removeClass('d-none');
                    lbl_resultado.text(ret.msg);
                    lbl_resultado.addClass('text-success');

                    // Reabilita os botões e mostra os erros nos campos
                    btnEntrar.removeAttr('disabled');
                    btnLimpar.removeAttr('disabled');


                } else if (ret.ret === 'ERRO') {
                    // Reabilita os botões e mostra os erros nos campos
                    btnEntrar.removeAttr('disabled');
                    btnLimpar.removeAttr('disabled');

                    v_nrocarga.addClass('is-invalid');

                    lbl_resultado.text(ret.msg);
                    lbl_resultado.addClass('text-danger');
                } else {
                    // Caso a validação seja bem-sucedida
                    v_nrocarga.removeClass('is-invalid').addClass('is-valid');

                    lbl_nrocarga.text('');
                    lbl_resultado.text('');

                    // Exibe um diálogo de sucesso e redireciona
                    bootbox.dialog({
                        message: 'Dados validados, redirecionando ...',
                        centerVertical: true,
                        closeButton: false
                    });

                    // Redireciona para outra página após o sucesso
                    setTimeout(function () {
                        window.location.href = "index.php?page=linhaseparConf";
                    }, 1500); // Redireciona após 1.5 segundos
                }
            },
            error: function (jqXhr, textStatus, errorThrown) {
                // Mostrar detalhes do erro no console para diagnóstico
                console.log("Erro de requisição AJAX:");
                console.log("Status da resposta:", jqXhr.status);  // Exibe o código de status HTTP
                console.log("Texto do erro:", textStatus);  // Exibe o texto de erro do jQuery
                console.log("Mensagem de erro:", errorThrown);  // Exibe a mensagem de erro
                console.log("Resposta completa do servidor:", jqXhr.responseText);  // Exibe o conteúdo da resposta HTML (se houver)

                // Se o status não for 200, é muito provável que o erro seja no servidor
                if (jqXhr.status !== 200) {
                    lbl_resultado.text('Ocorreu um erro ao tentar processar sua requisição.').addClass('text-danger');
                }

                // Habilitar os botões novamente após o erro
                btnEntrar.removeAttr('disabled');
                btnLimpar.removeAttr('disabled');
            }
        });
    } else {
        // Se os campos não estiverem preenchidos, exibe mensagem de erro
        lbl_resultado.text('Por favor, preencha todos os campos obrigatórios.').addClass('text-danger');
    }
};

var carregadoca = function (v_nrocarga) {
    debugger;
    var div_doca = $("#div_doca");
    var doca = $("#doca");
    doca.empty(); // Remove todas as opções existentes
    doca.append($('<option>', {
        value: '',
        text: 'Selecione...' // Opcional: Adiciona uma opção inicial
    }));

    div_doca.removeClass('d-none');

    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: {
            action: 'CarregaDoca',
            'v_nrocarga': v_nrocarga
        },
        success: function (ret) {
            debugger;

            $.each(ret.itens, function (index, i) {
                doca.append($('<option>', {
                    value: i['NROBOX'],
                    text: `${i['NROBOX']} - ${i['DESCBOX']}`
                }));
            });
        },
        error: function (jqXhr, textStatus, errorThrown) {
            console.log(errorThrown);
        },
    });
};

var direcionaConferencia = function (v_codlinhasepar, transbordo) {
    // Com a linha de separação selecionada, direciona para a página de conferência da Linha
    $.ajax({
        url: "controller/carregamentocontroller.php",  // Caminho para o seu controller
        type: "POST",  // Método POST
        data: {
            action: 'ValidaLinhaSepar',  // Ação para validar a linha de separação
            'v_codlinhasepar': v_codlinhasepar  // Passando o código da linha de separação
        },
        success: function (ret) {
            // Verificando a resposta
            console.log("Resposta do servidor:", ret);

            if (ret.ret === 'SUCESSO') {
                // Exibe um diálogo de sucesso e redireciona
                bootbox.dialog({
                    message: 'Dados validados, redirecionando ...',
                    centerVertical: true,
                    closeButton: false
                });

                if (transbordo == 'S') {
                    // Redireciona para outra página após o sucesso
                    setTimeout(function () {
                        window.location.href = "index.php?page=linhaseparConfRealT";
                    }, 1500); // Redireciona após 1.5 segundos
                } else {
                    // Redireciona para outra página após o sucesso
                    setTimeout(function () {
                        window.location.href = "index.php?page=linhaseparConfReal";
                    }, 1500); // Redireciona após 1.5 segundos
                }

            } else {
                // Caso o servidor retorne um erro
                bootbox.dialog({
                    message: ret.message,
                    centerVertical: true,
                    closeButton: true
                });
            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            // Mostra o erro no console caso a requisição falhe
            console.log("Erro na requisição AJAX:", textStatus, errorThrown);
            bootbox.dialog({
                message: "Ocorreu um erro ao processar a requisição. Tente novamente mais tarde.",
                centerVertical: true,
                closeButton: true
            });
        }
    });
};

var resumoConferenciaReal = function (letra) {

    debugger;
    if (letra == '') {
        v_confletra.html('Volumes Letra');
        v_volumesLetraValor.html('');
        v_volumesLinhaValor.html('');
        v_letra.val('');
        v_codlinhasepar.val('');
        v_tipoconf.val('');
        v_ConfprogressoLinha.html('');
        v_codbarra.parent().addClass('d-none');
        v_apontadiverg.addClass('d-none');
        return;
    }

    v_apontadiverg = $("#btnShowModal");

    v_linhasepar = $("#confLinhaSepar"); // descrição da linha de separação
    v_confletra = $("#ConfLetra"); //Letra da vez
    v_volumesLetraValor = $("#ConfLetraValor");
    v_volumesLinhaValor = $("#ConfLinhaValor");

    v_ConfprogressoLinha = $("#ConfprogressoLinha");

    v_letra = $("#v_letra");
    v_codlinhasepar = $("#v_codlinhasepar");
    v_tipoconf = $("#v_tipoconf");

    v_select = $("#letra");


    v_seqetq = $("#v_seqetq");
    v_codbarra = $("#v_codbarra");

    lbl_resultado = $("#lbl_resultado");


    //Com os campos validados, fazemos o request para a pagina login001.php
    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: {
            action: 'ResumoConferenciaReal',
            'v_letra': letra
        },
        // beforeSend: function () {
        //     loadingBox = bootbox.dialog({
        //         message: 'carregando...',
        //         centerVertical: true,
        //         closeButton: false
        //     });
        // },
        success: function (ret) {

            // if (loadingBox) {
            //     loadingBox.modal('hide');
            // }

            console.log("Resposta do servidor:", ret); // Teste a resposta aqui!
            console.log(ret);  // Verifique a resposta no console
            debugger;


            if (ret.ret == 'LINHAFINALIZADA') {

                bootbox.dialog({ message: 'Linha finalizada, redirecionando ...', centerVertical: true, closeButton: false });
                window.location.href = "index.php?page=linhaseparConf";

            } else if (ret.ret == 'LETRAFINALIZADA') {

                bootbox.dialog({ message: 'Letra finalizada, redirecionando ...', centerVertical: true, closeButton: false });
                window.location.href = "index.php?page=linhaseparConfReal";

            } else {

                v_apontadiverg.removeClass('d-none');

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

                v_select.val(ret.itens.letra);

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

var voltacarga = function () {
    $.ajax({
        url: "controller/carregamentocontroller.php",  // Caminho para o seu controller
        type: "POST",  // Método POST
        data: {
            action: 'VoltaCarga',  // Ação para validar a linha de separação
        },
        success: function (ret) {
            // Verificando a resposta
            console.log("Resposta do servidor:", ret);

            if (ret.ret === 'SUCESSO') {
                // Exibe um diálogo de sucesso e redireciona
                bootbox.dialog({
                    message: 'Redirecionando ...',
                    centerVertical: true,
                    closeButton: false
                });

                // Redireciona para outra página após o sucesso
                setTimeout(function () {
                    window.location.href = "index.php?page=inicioconferencia";
                }, 1500); // Redireciona após 1.5 segundos
            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            // Mostra o erro no console caso a requisição falhe
            console.log("Erro na requisição AJAX:", textStatus, errorThrown);
            bootbox.dialog({
                message: "Ocorreu um erro ao processar a requisição. Tente novamente mais tarde.",
                centerVertical: true,
                closeButton: false
            });

            setTimeout(function () {
                window.location.href = "index.php";
            }, 1500); // Redireciona após 1.5 segundos
        }
    });

}

var voltaconferencia = function () {
    $.ajax({
        url: "controller/carregamentocontroller.php",  // Caminho para o seu controller
        type: "POST",  // Método POST
        data: {
            action: 'VoltaConferencia',  // Ação para validar a linha de separação
        },
        success: function (ret) {
            // Verificando a resposta
            console.log("Resposta do servidor:", ret);

            if (ret.ret === 'SUCESSO') {
                // Exibe um diálogo de sucesso e redireciona
                bootbox.dialog({
                    message: 'Redirecionando ...',
                    centerVertical: true,
                    closeButton: false
                });

                // Redireciona para outra página após o sucesso
                setTimeout(function () {
                    window.location.href = "index.php?page=linhaseparConf";
                }, 1500); // Redireciona após 1.5 segundos
            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            // Mostra o erro no console caso a requisição falhe
            console.log("Erro na requisição AJAX:", textStatus, errorThrown);
            bootbox.dialog({
                message: "Ocorreu um erro ao processar a requisição. Tente novamente mais tarde.",
                centerVertical: true,
                closeButton: false
            });

            setTimeout(function () {
                window.location.href = "index.php";
            }, 1500); // Redireciona após 1.5 segundos
        }
    });
}

// Inicia Tela de conferencia
// conferência da carga, momento onde a etiqueta é bipada pra prosseguir com a conferência.
var frmConferir = function () {
    var v_seqetq = $("#v_seqetq");
    var v_codbarra = $("#v_codbarra");
    var v_codlinhasepar = $("#v_codlinhasepar");
    var v_letra = $("#v_letra").val();
    var lbl_resultado = $("#lbl_resultado");

    debugger;

    $.ajax({
        url: "controller/validaetiquetacontroller.php",
        type: "POST",
        dataType: "json",  // Garante que a resposta seja interpretada como JSON
        data: { action: 'FrmConferir', 'v_seqetq': v_seqetq.val(), 'v_codlinhasepar': v_codlinhasepar.val(), 'v_codbarra': v_codbarra.val(), 'v_letra': v_letra },
        success: function (ret) {
            debugger;
            console.log("Resposta do servidor:", ret);

            // Verifica se a resposta tem os campos esperados
            if (!ret || typeof ret !== "object" || !ret.hasOwnProperty("sfx")) {
                console.error("Resposta inesperada do servidor:", ret);
                return;
            }

            var audio = new Audio('assets/sfx/' + ret.sfx + '.ogg');
            audio.play();

            if (ret.ret !== 'SUCESSO') {
                lbl_resultado.text(ret.msg);
                lbl_resultado.addClass('text-danger');

                if (ret.ret === 'ERROCODBARRA') {
                    v_seqetq.removeClass('is-invalid');
                    v_codbarra.parent().removeClass('d-none');
                    v_codbarra.addClass('is-invalid');
                    v_codbarra.val('');
                    v_codbarra.focus();
                } else {
                    v_seqetq.addClass('is-invalid');
                    v_codbarra.parent().addClass('d-none');
                    v_seqetq.val('');
                    v_seqetq.focus();
                }
            } else {

                v_seqetq.removeClass('is-invalid');
                v_codbarra.removeClass('is-invalid');
                lbl_resultado.removeClass('text-danger');
                lbl_resultado.text('');
                v_codbarra.parent().addClass('d-none');

                carregaletra();
                resumoConferenciaReal(v_letra);
                verificaStatus();
            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            debugger;
            console.error("Erro na requisição AJAX:", textStatus, errorThrown);
            console.log("Resposta do servidor:", jqXHR.responseText);
            // alert("Erro na comunicação com o servidor. Verifique o console.");
        }
    });
};

//Conferência Transbordo
var frmConferirT = function () {
    var v_seqetq = $("#v_seqetq");
    var v_codbarra = $("#v_codbarra");
    var v_codlinhasepar = $("#v_codlinhasepar");
    var v_letra = $("#v_letra").val();

    debugger;

    $.ajax({
        url: "controller/validaetiquetacontroller.php",
        type: "POST",
        dataType: "json",  // Garante que a resposta seja interpretada como JSON
        data: { action: 'FrmConferir', 'v_seqetq': v_seqetq.val(), 'v_codlinhasepar': v_codlinhasepar.val(), 'v_codbarra': v_codbarra.val(), 'v_letra': v_letra },
        success: function (ret) {
            debugger;
            console.log("Resposta do servidor:", ret);

            // Verifica se a resposta tem os campos esperados
            if (!ret || typeof ret !== "object" || !ret.hasOwnProperty("sfx")) {
                console.error("Resposta inesperada do servidor:", ret);
                return;
            }

            var audio = new Audio('assets/sfx/' + ret.sfx + '.ogg');
            audio.play();

            if (ret.ret !== 'SUCESSO') {
                lbl_resultado.text(ret.msg);
                lbl_resultado.addClass('text-danger');

                if (ret.ret === 'ERROCODBARRA') {
                    v_seqetq.removeClass('is-invalid');
                    v_codbarra.parent().removeClass('d-none');
                    v_codbarra.addClass('is-invalid');
                    v_codbarra.val('');
                    v_codbarra.focus();
                } else {
                    v_seqetq.addClass('is-invalid');
                    v_codbarra.parent().addClass('d-none');
                    v_seqetq.val('');
                    v_seqetq.focus();
                }
            } else {

                v_seqetq.removeClass('is-invalid');
                v_codbarra.removeClass('is-invalid');
                lbl_resultado.removeClass('text-danger');
                lbl_resultado.text('');
                v_codbarra.parent().addClass('d-none');

                resumoConferenciaRealT();
                verificaStatus();
            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            debugger;
            console.error("Erro na requisição AJAX:", textStatus, errorThrown);
            console.log("Resposta do servidor:", jqXHR.responseText);
            // alert("Erro na comunicação com o servidor. Verifique o console.");
        }
    });
};


var direcionaDivergencia = function () {

    var v_letra = $("#v_letra").val();

    $.ajax({
        url: "controller/carregamentocontroller.php",  // Caminho para o seu controller
        type: "POST",  // Método POST
        data: {
            action: 'DirecionaDivergencia',  // Ação para validar a linha de separação
            'v_letra': v_letra

        },
        success: function (ret) {
            // Verificando a resposta
            console.log("Resposta do servidor:", ret);

            if (ret.ret === 'SUCESSO') {

                if (ret.transbordo == 'S') {
                    // Exibe um diálogo de sucesso e redireciona
                    bootbox.dialog({
                        message: 'Redirecionando ...',
                        centerVertical: true,
                        closeButton: false
                    });

                    // Redireciona para outra página após o sucesso
                    setTimeout(function () {
                        window.location.href = "index.php?page=divergenciat";
                    }, 1500); // Redireciona após 1.5 segundos

                } else {
                    // Exibe um diálogo de sucesso e redireciona
                    bootbox.dialog({
                        message: 'Redirecionando ...',
                        centerVertical: true,
                        closeButton: false
                    });

                    // Redireciona para outra página após o sucesso
                    setTimeout(function () {
                        window.location.href = "index.php?page=divergencia";
                    }, 1500); // Redireciona após 1.5 segundos
                }

            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            // Mostra o erro no console caso a requisição falhe
            console.log("Erro na requisição AJAX:", textStatus, errorThrown);
            bootbox.dialog({
                message: "Ocorreu um erro ao processar a requisição. Tente novamente mais tarde.",
                centerVertical: true,
                closeButton: false
            });

            setTimeout(function () {
                window.location.href = "index.php?page=linhaseparConf";
            }, 1500);
        }
    });

};

var frmFinalizar = function () {

    debugger;
    lbl_resultado = $("#lbl_resultado");
    btnFinalizar = $("#btnFinalizar");

    var frmData = new FormData($("#frmFinalizar").get(0));

    console.log(frmData);

    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: frmData,
        contentType: false,
        processData: false,
        dataType: "json", // <- Isso garante que o retorno seja tratado como JSON
        beforeSend: function () {

            btnFinalizar.attr('disabled', 'disabled');

        },
        success: function (ret) {
            debugger;

            console.log("Resposta JSON:", ret); // Depuração para conferir o que está vindo

            if (ret.ret == 'ERRO') {

                btnFinalizar.removeAttr('disabled', 'disabled');
                lbl_resultado.addClass('text-danger');
                lbl_resultado.text(ret.msg);

            } else {

                lbl_resultado.text('');
                bootbox.dialog({
                    message: 'Divergência apontada, Redirecionando ...',
                    centerVertical: true,
                    closeButton: false
                });
                document.location.href = "index.php?page=bloqueio";
            }

        },
        error: function (jqXHR, textStatus, errorThrown) {
            debugger;
            console.error("Erro na requisição AJAX:", textStatus, errorThrown);
            console.log("Resposta do servidor:", jqXHR.responseText);
            // alert("Erro na comunicação com o servidor. Verifique o console.");
        }

    });

}

var frmFinalizarT = function () {

    debugger;
    lbl_resultado = $("#lbl_resultado");
    btnFinalizar = $("#btnFinalizar");

    var frmData = new FormData($("#frmFinalizar").get(0));

    console.log(frmData);

    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: frmData,
        contentType: false,
        processData: false,
        dataType: "json", // <- Isso garante que o retorno seja tratado como JSON
        beforeSend: function () {

            btnFinalizar.attr('disabled', 'disabled');

        },
        success: function (ret) {
            debugger;

            console.log("Resposta JSON:", ret); // Depuração para conferir o que está vindo

            if (ret.ret == 'ERRO') {

                btnFinalizar.removeAttr('disabled', 'disabled');
                lbl_resultado.addClass('text-danger');
                lbl_resultado.text(ret.msg);

            } else {

                lbl_resultado.text('');
                bootbox.dialog({
                    message: 'Divergência apontada, Redirecionando ...',
                    centerVertical: true,
                    closeButton: false
                });
                document.location.href = "index.php?page=bloqueio";

            }

        },
        error: function (jqXHR, textStatus, errorThrown) {
            debugger;
            console.error("Erro na requisição AJAX:", textStatus, errorThrown);
            console.log("Resposta do servidor:", jqXHR.responseText);
            // alert("Erro na comunicação com o servidor. Verifique o console.");
        }

    });

}

var finalizaCarga = function () {

    debugger;
    lbl_resultado = $("#lbl_resultado");
    btnFinalizar = $("#btnFinalizar");

    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: { action: 'FinalizaCarga' },
        dataType: "json", // <- Isso garante que o retorno seja tratado como JSON
        beforeSend: function () {

            btnFinalizar.attr('disabled', 'disabled');

        },
        success: function (ret) {
            debugger;

            console.log("Resposta JSON:", ret); // Depuração para conferir o que está vindo

            if (ret.ret == 'ERRO') {

                btnFinalizar.removeAttr('disabled', 'disabled');
                lbl_resultado.addClass('text-danger');
                lbl_resultado.text(ret.message);

            } else {

                lbl_resultado.text('');
                // Exibe um diálogo de sucesso e redireciona
                bootbox.dialog({
                    message: 'Carga foi finalizada com sucesso, encaminhamos um aviso para o setor responsável',
                    centerVertical: true,
                    closeButton: false
                });

                voltacarga();
            }

        },
        error: function (jqXHR, textStatus, errorThrown) {
            debugger;
            console.error("Erro na requisição AJAX:", textStatus, errorThrown);
            console.log("Resposta do servidor:", jqXHR.responseText);
            // alert("Erro na comunicação com o servidor. Verifique o console.");
        }

    });

}

var direcionaDivergencia = function () {

    var v_letra = $("#v_letra").val();

    $.ajax({
        url: "controller/carregamentocontroller.php",  // Caminho para o seu controller
        type: "POST",  // Método POST
        data: {
            action: 'DirecionaDivergencia',  // Ação para validar a linha de separação
            'v_letra': v_letra

        },
        success: function (ret) {
            // Verificando a resposta
            console.log("Resposta do servidor:", ret);

            if (ret.ret === 'SUCESSO') {


                // Exibe um diálogo de sucesso e redireciona
                bootbox.dialog({
                    message: 'Redirecionando ...',
                    centerVertical: true,
                    closeButton: false
                });

                // Redireciona para outra página após o sucesso
                setTimeout(function () {
                    window.location.href = "index.php?page=divergenciat";
                }, 1500); // Redireciona após 1.5 segundos

                //removidoessa parte de baixo pois a divergência será lançada por todos os itens faltantes da linha inteira.

                // if (ret.transbordo == 'S') {
                //     // Exibe um diálogo de sucesso e redireciona
                //     bootbox.dialog({
                //         message: 'Redirecionando ...',
                //         centerVertical: true,
                //         closeButton: false
                //     });

                //     // Redireciona para outra página após o sucesso
                //     setTimeout(function () {
                //         window.location.href = "index.php?page=divergenciat";
                //     }, 1500); // Redireciona após 1.5 segundos

                // } else {
                //     // Exibe um diálogo de sucesso e redireciona
                //     bootbox.dialog({
                //         message: 'Redirecionando ...',
                //         centerVertical: true,
                //         closeButton: false
                //     });

                //     // Redireciona para outra página após o sucesso
                //     setTimeout(function () {
                //         window.location.href = "index.php?page=divergenciat";
                //     }, 1500); // Redireciona após 1.5 segundos
                // }

            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            // Mostra o erro no console caso a requisição falhe
            console.log("Erro na requisição AJAX:", textStatus, errorThrown);
            bootbox.dialog({
                message: "Ocorreu um erro ao processar a requisição. Tente novamente mais tarde.",
                centerVertical: true,
                closeButton: false
            });

            setTimeout(function () {
                window.location.href = "index.php?page=linhaseparConf";
            }, 1500);
        }
    });

};

var direcionaListaItens = function (v_nrocarga, v_codprodutivo) {
    lbl_resultado = $("#lbl_resultado");
    $.ajax({
        url: "controller/carregamentocontroller.php",  // Caminho para o seu controller
        type: "POST",  // Método POST
        data: {
            action: 'DirecionaItensDiverg',  // Ação para direcionar para a página de itens
            'v_nrocarga': v_nrocarga,
            'v_codprodutivo': v_codprodutivo

        },
        success: function (ret) {
            // Verificando a resposta
            console.log("Resposta do servidor:", ret);

            if (ret.ret === 'SUCESSO') {

                bootbox.dialog({
                    message: 'Redirecionando ...',
                    centerVertical: true,
                    closeButton: false
                });

                // Redireciona para outra página após o sucesso
                setTimeout(function () {
                    window.location.href = "index.php?page=itensdiverg";
                }, 1500); // Redireciona após 1.5 segundos

            } else {

                lbl_resultado.addClass('text-danger');
                lbl_resultado.text(ret.msg);
            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            // Mostra o erro no console caso a requisição falhe
            console.log("Erro na requisição AJAX:", textStatus, errorThrown);
            bootbox.dialog({
                message: "Ocorreu um erro ao processar a requisição. Tente novamente mais tarde.",
                centerVertical: true,
                closeButton: false
            });
        }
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

var LiberaConferente = function (v_nrocarga, v_codprodutivo) {
    lbl_resultado = $("#lbl_resultado");
    btn_voltar = $("#btn_voltar");
    btn_liberar = $("#btn_liberar");
    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: {
            action: 'LiberaConferente',
            'v_nrocarga': v_nrocarga,
            'v_codprodutivo': v_codprodutivo
        },
        success: function (ret) {
            debugger;
            console.log(ret);

            if (ret.ret === 'SUCESSO') {

                bootbox.dialog({
                    message: 'o Conferente foi liberado',
                    centerVertical: true,
                    closeButton: true
                });


                btn_voltar.removeClass('d-none');
                btn_liberar.addClass('d-none');

            } else {

                lbl_resultado.addClass('text-danger');
                lbl_resultado.text(ret.msg);
            }


        },
        error: function (jqXHR, textStatus, errorThrown) {
            // Mostra o erro no console caso a requisição falhe
            console.log("Erro na requisição AJAX:", textStatus, errorThrown);
        }
    });
};

var direcionaListavolumes = function (v_nrocarga) {
    lbl_resultado = $("#lbl_resultado");
    $.ajax({
        url: "controller/carregamentocontroller.php",  // Caminho para o seu controller
        type: "POST",  // Método POST
        data: {
            action: 'DirecionaListavolumes',  // Ação para direcionar para a página de itens
            'v_nrocarga': v_nrocarga
        },
        success: function (ret) {
            // Verificando a resposta
            console.log("Resposta do servidor:", ret);

            if (ret.ret === 'SUCESSO') {

                bootbox.dialog({
                    message: 'Redirecionando ...',
                    centerVertical: true,
                    closeButton: false
                });

                // Redireciona para outra página após o sucesso
                setTimeout(function () {
                    window.location.href = "index.php?page=volumescarga";
                }, 1500); // Redireciona após 1.5 segundos

            } else {

                lbl_resultado.addClass('text-danger');
                lbl_resultado.text(ret.msg);
            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            // Mostra o erro no console caso a requisição falhe
            console.log("Erro na requisição AJAX:", textStatus, errorThrown);
            bootbox.dialog({
                message: "Ocorreu um erro ao processar a requisição. Tente novamente mais tarde.",
                centerVertical: true,
                closeButton: false
            });
        }
    });

};

function validaVolumePrevencao(codlinhasepar) {
    const input = $(`input[data-codlinhasepar="${codlinhasepar}"]`);
    const digitado = parseInt(input.val());
    const esperado = parseInt(input.data('volumeesperado'));
    const card = input.closest('.card-linha');

    if (!isNaN(digitado) && digitado === esperado) {
        card.removeClass('bg-danger').addClass('bg-success');
        var audio = new Audio('assets/sfx/success.ogg');
        audio.play();
    } else {
        card.removeClass('bg-success').addClass('bg-danger');
        var audio = new Audio('assets/sfx/erro1.ogg');
        audio.play();
    }
}

function enviarTodosVolumes() {
    let erro = false;
    let vazio = false;
    let dados = [];


    var frmData = new FormData($("#formfim").get(0));

    frmData.append("action", "FinalizaAuditoria");

    for (var pair of frmData.entries()) {
        console.log(pair[0] + ': ' + pair[1]);
    }

    console.log(Object.fromEntries(frmData.entries()));

    $('.card-linha').each(function () {
        const card = $(this);
        const codLinha = this.id.split('_')[1];
        const input = $(`#input_${codLinha}`);
        const volumeDigitado = input.val();
        const isValidado = card.hasClass('bg-success');

        if (volumeDigitado === "" || volumeDigitado === null) {
            vazio = true;
        }

        if (!isValidado) {
            erro = true;
        }

        dados.push({
            codlinha: codLinha,
            volume: volumeDigitado,
            estaverde: isValidado
        });
    });

    if (vazio) {
        $('#lbl_resultado').text("Preencha todos os volumes antes de finalizar!").css("color", "red");
        return;
    }

    if (erro) {
        $('#lbl_resultado').text("Existem linhas com volumes incorretos!").css("color", "red");
        return;
    }

    // Agora pode enviar
    $.ajax({
        url: "controller/carregamentocontroller.php",
        type: "POST",
        data: frmData,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (ret) {
            debugger;
            console.log(ret);

            if (ret.ret === 'SUCESSO') {

                bootbox.dialog({
                    message: 'Auditoria finalizada!',
                    centerVertical: true,
                    closeButton: false
                });

                setTimeout(function () {
                    window.location.href = "index.php?page=inicioPrevencaoCargas";
                }, 2500); // Redireciona após 2.5 segundos

            } else {

                $('#lbl_resultado').addClass('text-danger');
                $('#lbl_resultado').text(ret.msg);
            }


        },
        error: function (jqXHR, textStatus, errorThrown) {
            // Mostra o erro no console caso a requisição falhe
            console.log("Erro na requisição AJAX:", textStatus, errorThrown);
        }
    });
}