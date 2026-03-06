<div class="row mx-0 justify-content-md-center">
    <div class="col col-lg-4 col-md-8 col-sm-12 px-3">
        <br>
        <br>
        <h5 class="text-primary text-center">Lista de separação</h5>
        <style>
            .card-linha {
                border: 1px solid #dee2e6;
                border-radius: 0.5rem;
                padding: 0.75rem;
            }

            .linha-header {
                font-weight: 600;
                color: #333;
            }
        </style>
        <div class="mt-3">
            <h6 class="bg-primary text-white p-2 text-center">
                Resumo de carga <?php echo $_SESSION['atividade']['cargaPendente']; ?>
            </h6>

            <div id="listaSeparacoes" class="d-flex flex-column gap-2 mt-2">
                <!-- JS vai preencher aqui -->
            </div>
        </div>

        <form class="" id="formfim" autocomplete="off" enctype="multipart/form-data">
            <div class="form-group mb-2">
                <span class="fs-3">Divergências</span>
                <div class="form-group mb-2" id="itensDiverg"></div>
            </div>
            <div class="form-group mb-2">
                <span class="fs-3">Observações</span>
                <textarea id="v_obsdiverg" name="v_obsdiverg" class="form-control h-100" placeholder="Preencha as observações necessárias para complementar a justificativa da divergencia" rows="5"></textarea>
            </div>
        </form>

        <span class="help-block" id="lbl_resultado"></span>
        <br>
        <div class="row">
            <div class="col col-12" id="btn_liberar">
                <button class="btn btn-success mt-2 col-12" onclick="enviarTodosVolumes()">
                    <i class="bi bi-check-lg"></i>&nbsp;&nbsp;Finalizar Auditoria</a>
                </button>
            </div>
            <div class="col col-12" id="btn_voltar">
                <button class="btn btn-primary mt-2 col-12" onclick="window.location.href = 'index.php?page=inicioPrevencaoCargas';">Voltar</button>
            </div>
        </div>
        <br>
        <br>
    </div>
</div>

<script>
    carregaPendentesCarga(); // Chama a função após o carregamento do DOM
    listMotDiverg();
</script>