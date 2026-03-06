<?php

//Importa o arquivo de config padrao
require_once('../config/init_config.php');

// //Inicia a sessao atual para pegar os dados salvos
// session_name(md5(APP_SIGLA.$_SERVER['REMOTE_ADDR'].$_SERVER['HTTP_USER_AGENT']));
// session_start();

//Valida a sessao atual e redireciona paga a pagina 
if (fnValidaSessao()) {

  header("Location: ../inicio.php");
  exit();
}

?>

<!doctype html>
<html lang="pt-br">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="">
  <title><?php echo APP_NOME; ?> - Login</title>
  <link href="../assets/css/bootstrap/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/icons/bootstrap-icons.css">
  <link rel="stylesheet" href="../assets/css/estilo.css">
  <link rel="icon" type="image/x-icon" href="../assets/img/favicon.webp">
</head>

<body>
  <header>
  </header>
  <style>
    #div_login {
      height: 100vh;
      /* border: 1px solid black; */
      position: relative;
      overflow: hidden;
      background: rgba(255, 255, 255, 0.95);
      /* fundo levemente branco */
    }

    #div_login::before {
      content: "";
      position: absolute;
      top: -50%;
      left: -30%;
      width: 200%;
      height: 200%;
      background: url('../assets/img/logo_megag_flat.png') no-repeat left center;
      background-size: 80%;
      opacity: 0.1;
      pointer-events: none;
      z-index: 0;
    }

    #frmLogin {
      margin-top: 50%;
      position: relative;
      z-index: 1;
    }

    /* #div_login {
      height: 100vh;
      border: 1px solid black;
    } */

    /* #frmLogin {
      margin-top: 30%;
    } */
  </style>
  <div class="row mx-0 justify-content-md-center">
    <div class="col col-lg-4 col-md-8 col-sm-12" id="div_login">
      <form class="px-3" id="frmLogin" autocomplete="off">
        <div class="text-center py-2 row">
          <span class="fs-1 fw-bold text-primary">APP CONFERÊNCIA</span>
        </div>
        <div class="form-floating mb-3">
          <input type="number" required inputmode="numeric" class="form-control custom-input" placeholder="Produtivo"
            name="v_codprodutivo" id="v_codprodutivo" autofocus autocomplete="off">
          <label>Produtivo</label>
          <span class="help-block text-danger" id="lbl_produtivo"></span>
        </div>
        <div class="form-floating mb-3 d-none">
          <input type="password" class="form-control custom-input" placeholder="Senha" name="v_senha" id="v_senha"
            autocomplete="off">
          <label>Senha</label>
          <span class="help-block text-danger" id="lbl_senha"></span>
        </div>
        <div class="row" id="frmConferir" autocomplete="off">
          <div class="col col-6">
            <input type="hidden" class="form-control" name="v_nroempresa" id="v_nroempresa">
            <button type="reset" class="btn btn-primary col-12" id="btnLimpar"><i
                class="bi bi-backspace"></i>&nbsp;&nbsp;LIMPAR</button>
          </div>
          <div class="col col-6">
            <button type="submit" class="btn btn-primary col-12" id="btnEntrar"><i
                class="bi bi-lock"></i>&nbsp;&nbsp;ENTRAR</button>
          </div>
        </div>
      </form>
    </div>
  </div>
  <!--inicio::Page Custom Javascript(used by this page)-->
  <script src="../assets/js/bootstrap/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/jquery/jquery-3.6.1.min.js"></script>
  <script src="../assets/js/bootbox/bootbox.min.js"></script>
  <script src="../assets/ajax/login001.js?v=<?= time() ?>"></script>
  <!--fim::Page Custom Javascript-->
</body>

</html>