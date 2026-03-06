<div class="row mx-0 justify-content-md-center">
    <div class="col col-lg-4 col-md-8 col-sm-12 px-3">
        <br>
        <br>
        <h5 class="text-primary text-center">Divergência</h5>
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
        <form class="" id="frmFinalizar" autocomplete="off" enctype="multipart/form-data" >
            <div class="form-group mb-1 text-center">
                <span class="fs-5" id="lbl_nrocarga"></span><br>
                <span class="fs-5 fw-bold" id="lbl_carga"></span>
            </div>
            <div class="form-group mb-1 text-center">
                <span class="fs-4 text-primary text-center fw-bold" id="lbl_linha"></span>
            </div>
            <div class="px-3">
                <div class="form-group mb-2">

                    <div class="form-group mb-2" id="">
                        <span class="fs-3 text-primary">Divergência</span>
                        <div id="clienteDiverg">
                            
                        </div>
                    </div>

                    <div class="form-group mb-2" id="prodDiverg">
                        <span class="fs-3 text-primary">Produtos do lote/quebra</span>
                    </div>


                    <div class="form-group mb-2" id="itensDiverg">
                        
                    </div>
                    
                    

                    <div class="form-group mb-2">
                        <span class="fs-3 text-primary">Observações</span>
                        <textarea id="v_obsdiverg" name="v_obsdiverg" class="form-control h-100" placeholder="Preencha as observações necessárias para complementar a justificativa da divergencia" rows="5"></textarea>
                    </div>
                    <div class="form-group">
                        <input type="hidden" name="v_codlinhasepar" id="v_codlinhasepar">
                        <input type="hidden" name="v_acao" id="v_acao" value="frmFinalizar">
                        <span class="help-block" id="lbl_resultado"></span>
                    </div>
                    <div class="row">
                        <div class="col col-6">
                            <button type="submit" id="btnFinalizar" class="btn btn-danger mt-2 col-12">
                                <i class="bi bi-x"></i>&nbsp;&nbsp;FINALIZAR</a>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
        
    </div>
</div>

<script>
    carregaDivergenciaT(); // Chama a função após o carregamento do DOM
    $("#frmFinalizar").submit(function(){
        debugger;
        frmFinalizarT();
        return false;
    });
    
    carregaStatus();
</script>