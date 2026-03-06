<?php include_once(__DIR__ . '/../includes/menucomlogout.php'); ?>
<div class="container mt-4">
    <div class="row text-center mt-3 justify-content-md-center">
        <div class="col col-lg-4 col-md-8 col-sm-12 m-0">
            <h4 class="text-primary text-center fw-bold">FRETEIRO/ CARROS DA CASA</h4>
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
        </div>
        <h5 class="text-primary text-center fw-bold mt-3" id="confLinhaSepar"></h5>
        <div class="col col-lg-4 col-md-8 col-sm-12 m-0">
            <div class="row text-center mt-3">
                <div class="col-6">
                    <div class="card p-3">
                        <small class="text-muted" id="ConfLetra">Volumes Letra</small>
                        <h2 class="fw-bold" id="ConfLetraValor"></h2>
                    </div>
                </div>
                <div class="col-6">
                    <div class="card p-3">
                        <small class="text-muted">Volumes Linha</small>
                        <h2 class="fw-bold" id="ConfLinhaValor"></h2>
                    </div>
                </div>
            </div>
            <div class="card p-3 mt-3">
                <small class="text-muted text-center">Status</small>
                <div class="progress mt-2" style="height: 25px;" id="ConfprogressoLinha">
                </div>
            </div>
            <br>
            <div class="form-floating col-12">
                <!-- Select dinâmico -->
                <select id="letra" class="form-select" name="letra">
                    <!-- <option value="" selected>Selecione...</option> -->
                </select>
                <label for="letra">Letra</label>
            </div>
        </div>
    </div>
    <br>
    <div class="row justify-content-md-center">
        <div class="col col-lg-4 col-md-8 col-sm-12 m-0">
            <form id="frmConferir" autocomplete="off">
                <div class="form-floating d-none">
                    <input autofocus value="" class="form-control" id="v_seqetq" name="v_seqetq" placeholder="Nro.Etiqueta" required>
                    <label>Nro.Etiqueta</label>
                    <span class="help-block text-danger" id="lbl_seqetq"></span>
                </div>
                <div class="form-floating py-1 d-none">
                    <input type="number" value="" class="form-control" id="v_codbarra" name="v_codbarra" placeholder="Cód.Barras">
                    <label>Cód.Barras</label>
                    <span class="help-block text-danger" id="lbl_codbarra"></span>
                </div>
                <div class="form-group">
                    <span class="help-block" id="lbl_resultado"></span>
                </div>
                <br>
                <div class="row" id="frmConferir" autocomplete="off">
                    <input type="hidden" class="form-control" name="v_codlinhasepar" id="v_codlinhasepar" value="<?php echo $_SESSION['atividade']['codlinhasepar']; ?>">
                    <input type="hidden" class="form-control" name="v_tipoconf" id="v_tipoconf">
                    <input type="hidden" class="form-control" name="v_letra" id="v_letra">
                    <div class="col col-6">
                        <button type="reset" class="btn btn-primary col-12" id="btnLimpar">
                            <!-- <i class="bi bi-backspace"></i>&nbsp;&nbsp; -->
                            LIMPAR</button>
                    </div>
                    <div class="col col-6">
                        <button type="submit" class="btn btn-primary col-12" id="btnConferir">
                            <!-- <i class="bi bi-search"></i>&nbsp;&nbsp; -->
                            CONFERIR</button>
                    </div>
                    <!-- <div class="col col-4">
                        <a class="btn btn-secondary col-12" id="btnPularLetra">
                            PULAR</a>
                    </div> -->

                    <div class="col col-12">
                        <a class="btn btn-successcol-12" id="btnFimLinhaSepar" style="display: none;">
                            <!-- <i class="bi bi-check"></i>&nbsp;&nbsp; -->
                            FINALIZAR LINHA</a>
                    </div>
                </div>
            </form>
            <div class="d-grid gap-2 mt-4">
                <button id="btnShowModal" class="btn btn-danger d-none">Apontar divergência</button>
                <button class="btn btn-primary" onclick="voltaconferencia()">Voltar</button>
            </div>
            <br>
            <br>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="myModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Confirmação</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                As ações a seguir não serão desfeitas e só poderão ser concluídas no final da validação do setor responsável. Vamos gerar um registro com o seu usuário vinculando a linha de separação. Deseja prosseguir ou não?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Não</button>
                <button type="button" class="btn btn-primary" id="btnSim">Sim</button>
            </div>
        </div>
    </div>
</div>

<script>
    carregaletra();
    //resumoConferenciaReal(); // Chama a função após o carregamento do DOM

    $("#letra").change(function() {

        var letra = $('#letra').val();
        resumoConferenciaReal(letra);

    });

    $("#frmConferir").submit(function(e) {
        debugger;
        frmConferir();
        return false;
    });

    document.addEventListener("DOMContentLoaded", function() {
        const modalElement = document.getElementById('myModal');
        const modalInstance = new bootstrap.Modal(modalElement);

        // Abrir modal ao clicar no botão
        document.getElementById("btnShowModal").addEventListener("click", function() {
            modalInstance.show();
        });

        // Ao clicar no botão "Sim"
        document.getElementById("btnSim").addEventListener("click", function() {
            executarAcao();
            modalInstance.hide(); // Fecha o modal
        });

        function executarAcao() {

            direcionaDivergencia();

        }
    });
    verificaStatus();
</script>