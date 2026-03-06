<div class="row mx-0 justify-content-md-center">
<?php include_once(__DIR__ . '/../includes/menucomlogout.php'); ?>
    <div class="col col-lg-4 col-md-8 col-sm-12 px-3">
        <br>
        <br>
        <br>
        <form id="frmCarregamento" autocomplete="off">
            <div class="text-center py-2 row px-3">
                <div><span class="fs-1 fw-bold text-primary">Carregamento</span></div>
            </div>
            <div class="px-3">
                <div class="form-floating mb-3">
                    <input required value="" inputmode="numeric" class="form-control custom-input" id="v_nrocarga" name="v_nrocarga" placeholder="Nro.Carga" autofocus autocomplete="off">
                    <label>Informe o Número da Carga</label>
                    <span class="help-block text-danger" id="lbl_nrocarga"></span>
                </div>
                <br>
                <div class="form-floating col-12 d-none" id="div_doca">
                    <!-- Select dinâmico -->
                    <select id="doca" class="form-select" name="doca">
                        <!-- <option value="" selected>Selecione...</option> -->
                    </select>
                    <label for="doca">Doca</label>
                </div>
                <div class="form-group mb-2">
                    <span class="help-block" id="lbl_resultado"></span>
                </div>
                <br>
                <div class="row justify-content-center">
                    <div class="col-6 col-md-6 text-center"> <!-- Centraliza o botão -->
                        <button type="button" class="btn btn-primary" id="btnEntrar" onclick="frmCarregamento()">Iniciar Carga</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>