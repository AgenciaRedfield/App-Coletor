<div class="row mx-0 justify-content-md-center">
<?php include_once(__DIR__ . '/../includes/menucomlogout.php'); ?>
    <div class="col col-lg-4 col-md-8 col-sm-12 px-3">
        <br>
        <br>
        <h5 class="text-primary text-center">Lista de separação</h5>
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
        <div class="mt-3">
            <h6 class="bg-primary text-white p-2">Resumo de carga</h6>
            <div class="table-responsive" style="max-height: 450px; overflow-y: auto;">
                <table class="table table-bordered" id="tabelaCarga">
                    <thead class="table-primary" style="position: sticky; top: 0; z-index: 0;">
                        <tr>
                            <th>Linha de separação</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Os dados serão carregados aqui via AJAX -->
                    </tbody>
                </table>
            </div>
        </div>
        <span class="help-block" id="lbl_resultado"></span>
        <br>        
        <div class="row justify-content-center">
            <div class="col-6 col-md-6 text-center"> <!-- Centraliza o botão -->
                <a class="btn btn-primary" onclick="voltacarga()"><i class="bi bi-arrow-left"> Voltar</i></a>
            </div>
            <div class="col-6 col-md-6 text-center"> <!-- Centraliza o botão -->
                <a class="btn btn-success d-none" id="btn_finalizar" onclick="finalizaCarga()"><i class="bi bi-check-lg"> FInalizar Carga</i></a>
            </div>
        </div>
        <br>
        <br>
    </div>
</div>

<script>
    carregaLinhaSeparCarga(<?php echo $_SESSION['usuario']['codprodutivo']; ?>, '<?php echo $_SESSION['atividade']['transbordo']; ?>'); // Chama a função após o carregamento do DOM
    verificaStatus();
</script>