var frmLogin = function () {

  //Valida os campos e legendas
  v_codprodutivo = $("#v_codprodutivo");
  lbl_produtivo = $("#lbl_produtivo");

  v_senha = $("#v_senha");
  lbl_senha = $("#lbl_senha");

  v_nroempresa = $("#v_nroempresa");

  btnEntrar = $("#btnEntrar");
  btnLimpar = $("#btnLimpar");
  btnConsinco = $("#btnConsinco");

  v_codprodutivo.attr('disabled');
  v_senha.attr('disabled');

  //Valido se a senha esta preenchida para verificar se sera necessario verificar o produtivo ou a senha
  if (v_senha.parent().hasClass('d-none')) {
    
    //Com os campos validados, fazemos o request para a pagina login001.php
    $.ajax({
      // url: "../assets/ajax/login001.php",
      url: "../controller/logincontroller.php",
      type: "POST",
      data: {
        action: "validarProdutivo",
        'v_acao': 'produtivo',
        'v_codprodutivo': v_codprodutivo.val()
      },
      beforeSend: function () {

        btnEntrar.attr('disabled', 'disabled');
        btnLimpar.attr('disabled', 'disabled');
        btnConsinco.attr('disabled', 'disabled');

      },
      success: function (ret) {

        btnEntrar.removeAttr('disabled');
        btnLimpar.removeAttr('disabled');
        btnConsinco.removeAttr('disabled');

        if (ret.itens.pstipo == 'ERRO') {

          audio = new Audio('../assets/sfx/error.ogg');
          audio.play();

          v_codprodutivo.addClass('is-invalid');
          lbl_produtivo.text(ret.itens.psmsg);
          lbl_produtivo.attr('disabled', '');

          v_codprodutivo.focus();


        } else {

          if (ret.itens.logado == 'N') {

            v_codprodutivo.removeClass('is-invalid');
            v_codprodutivo.addClass('is-valid');
            lbl_produtivo.text('');
            lbl_produtivo.attr('disabled', 'disabled');
            v_codprodutivo.attr('disabled', 'disabled');

            audio = new Audio('../assets/sfx/success.ogg');
            audio.play();

            v_senha.parent().removeClass('d-none');
            v_senha.focus();

            v_nroempresa.val(ret.itens.pnnroempresa);

          } else {

            window.location.href = "../index.php";

          }

        }

      },
      error: function(jqXhr, textStatus, errorThrown) {
        console.log(errorThrown);
      },
    });

  } else {

    

    //Com os campos validados, fazemos o request para a pagina login001.php
    $.ajax({
      // url: "../assets/ajax/login001.php",
      url: "../controller/logincontroller.php",
      type: "POST",
      data: {
        action: "validarProdutivo",
        'v_acao': 'senha',
        'v_codprodutivo': v_codprodutivo.val(),
        'v_senha': v_senha.val(),
        'v_nroempresa': v_nroempresa.val()
      },
      beforeSend: function () {
        lbl_produtivo.attr('disabled', 'disabled');
        btnEntrar.attr('disabled', 'disabled');
        btnLimpar.attr('disabled', 'disabled');
      },
      success: function (ret) {
        
        if (ret.itens.pstipo == 'ERRO') {

          audio = new Audio('../assets/sfx/error.ogg');
          audio.play();

          v_senha.addClass('is-invalid');
          lbl_senha.text(ret.itens.psmsg);
          btnEntrar.removeAttr('disabled');
          btnLimpar.removeAttr('disabled');

          v_senha.focus();


        } else if(ret.itens.prevencao) {

          v_senha.removeClass('is-invalid');
          v_senha.addClass('is-valid');
          lbl_senha.text('');
          v_senha.attr('disabled', 'disabled');

          audio = new Audio('../assets/sfx/success.ogg');
          audio.play();

          bootbox.dialog({ message: 'Login realizado com sucesso .... redirecionando ', centerVertical: true, closeButton: false });
          window.location.href = "../index.php?page=inicioPrevencaoCargas";


        }else{
          v_senha.removeClass('is-invalid');
          v_senha.addClass('is-valid');
          lbl_senha.text('');
          v_senha.attr('disabled', 'disabled');

          audio = new Audio('../assets/sfx/success.ogg');
          audio.play();

          bootbox.dialog({ message: 'Login realizado com sucesso .... redirecionando ', centerVertical: true, closeButton: false });
          // Após login, sempre cair no MENU. O usuário escolhe o módulo.
          window.location.href = "../index.php?page=menu";
        }

      },
      error: function(jqXhr, textStatus, errorThrown) {
        console.log(errorThrown);
      },
    });

  }

};

jQuery(document).ready(function () {

  //Previne o SUBMIT do formulario
  $("#frmLogin").submit(function (e) {
    frmLogin();
    return false;
  });

  //Botao para limparto formulario
  $("#btnLimpar").click(function () {
    document.location.reload(true);
  });

});
