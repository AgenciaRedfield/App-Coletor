<div class="row mx-0 justify-content-md-center">
    <?php include_once(__DIR__ . '/../includes/menuprevencao.php'); ?>
    <div class="col col-lg-4 col-md-8 col-sm-12 px-3">
        <br>
        <br>
        <h5 class="text-primary text-center">Divergência da Carga <?php echo $_SESSION['atividade']['cargaDiverg']; ?></h5>
        <div class="form-group mb-2" id="">
            <span class="fs-3 fw-bold text-primary text-center">Clientes</span>
            <div id="clienteDiverg">

            </div>
        </div>
        <br>
        <div class="form-group mb-2" id="prodDiverg">
            <span class="fs-3 fw-bold text-primary text-center">Produtos do lote/quebra</span>
        </div>
        <br>
        <span class="help-block" id="lbl_resultado"></span>
        <div class="row">
            <div class="col col-12" id="btn_liberar">
                <button class="btn btn-success mt-2 col-12" onclick="LiberaConferente(<?php echo $_SESSION['atividade']['cargaDiverg']; ?>, <?php echo $_SESSION['atividade']['usuarioDiverg']; ?>)">
                    <i class="bi bi-check-lg"></i>&nbsp;&nbsp;Liberar Conferente </a>
                </button>
            </div>
            <div class="col col-12 d-none" id="btn_voltar">
                <button class="btn btn-primary mt-2 col-12" onclick="window.location.href = 'index.php?page=inicioPrevencaoDivergencias';">Voltar</button>
            </div>
        </div>
    </div>
</div>
<br>
<br>

<script>
    carregaItensDiverg(); // Chama a função após o carregamento do DOM
</script>