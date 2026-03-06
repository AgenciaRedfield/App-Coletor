<div class="row mx-0 justify-content-md-center">
    <div class="col col-lg-4 col-md-8 col-sm-12 px-3">
        <br>
        <br>
        <h5 class="text-primary text-center">Bloqueio</h5>
        <div class="card p-3 text-center">
            <div class="d-flex justify-content-between">
                <div>
                    <small class="text-muted">Número de carga</small>
                    <p class="mb-0"><?php echo $_SESSION['atividade']['nrocarga']; ?> </p>
                </div>
                <div>
                    <small class="text-muted">Produtivo</small>
                    <p class="mb-0"><?php echo $_SESSION['usuario']['nomecompleto']; ?></p>
                </div>
                <div>
                    <small class="text-muted">Status</small>
                    <p class="mb-0" id="v_statusConferencia"></p>
                </div>
            </div>
        </div>
        <br>
        <br>
        <form id="frmLiberacao" autocomplete="off">
            <div class="px-3">
                <!-- <input type="hidden" name="v_codlinhasepar" id="v_codlinhasepar">
            <input type="hidden" name="v_acao" id="v_acao" value="frmFinalizar"> -->
                <div class="row justify-content-center">
                    <div class="col-6 col-md-6 text-center"> <!-- Centraliza o botão -->
                        <button type="button" class="btn btn-primary" id="btnEntrar" onclick="solicitarLiberacao()">Solicitar Liberação</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
    carregaStatus();
</script>