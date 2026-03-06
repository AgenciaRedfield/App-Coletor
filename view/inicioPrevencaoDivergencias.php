<div class="row mx-0 justify-content-md-center">
    <?php include_once(__DIR__ . '/../includes/menuprevencao.php'); ?>
    <div class="col col-lg-4 col-md-8 col-sm-12 px-3">
        <br>
        <style>
            .progress {
                height: 8px;
            }

            #loading-container {
                display: none;
                margin-top: 20px;
                max-width: 500px;
                margin-left: auto;
                margin-right: auto;
            }
        </style>
        <!-- LOADING BAR + BOTÃO -->
        <div id="loading-container" class="d-flex align-items-center gap-2" style="display: none;  max-width: 500px;">
            <button class="btn btn-sm btn-outline-primary" onclick="location.reload()"><i class="bi bi-arrow-clockwise"></i></button>
            <div class="flex-grow-1">
                <div class="progress">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                        role="progressbar" style="width: 0%;" id="loading-progress"></div>
                </div>
            </div>
        </div>
        <br>
        <h5 class="text-primary text-center">Cargas com DIvergência</h5>
        <div class="mt-3">
            <h6 class="bg-primary text-white p-2">Resumo de carga</h6>
            <div class="table-responsive" style="max-height: 450px; overflow-y: auto;">
                <table class="table table-bordered" id="tabelaCarga">
                    <thead class="table-primary" style="position: sticky; top: 0; z-index: 0;">
                        <tr>
                            <th>Carga</th>
                            <th>Doca</th>
                            <th>Conferente</th>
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
        <br>
        <br>
    </div>
</div>

<script>
    carregaDivergenciaPrevencao(); // Chama a função após o carregamento do DOM
    function startLoadingBar(duration) {
        const container = document.getElementById('loading-container');
        const progress = document.getElementById('loading-progress');

        if (!container || !progress) {
            console.error('Elemento não encontrado');
            return;
        }

        container.style.display = 'flex';
        progress.style.width = '0%';

        const startTime = performance.now();

        function update() {
            const now = performance.now();
            const elapsed = now - startTime;
            const percent = Math.min((elapsed / duration) * 100, 100);
            progress.style.width = percent + '%';

            if (elapsed < duration) {
                requestAnimationFrame(update);
            } else {
                location.reload(); // Recarrega a página ao final dos 30s
            }
        }

        requestAnimationFrame(update);
    }

    // Inicia imediatamente a barra com duração de 30 segundos
    window.addEventListener('DOMContentLoaded', () => {
        startLoadingBar(30000); // 30000 ms = 30 segundos
    });
</script>