<?php if (!isset($_SESSION)) session_start(); ?>

<?php
// opcional: se veio nrocarga por GET (ex: vindo da tela Letras)
$nrocargaGet = (int)($_GET['nrocarga'] ?? 0);
?>

<div class="container py-3" style="max-width:820px;">
    <h5 class="text-center mb-1">Confsepar – Relatórios</h5>
    <div class="text-center mb-3">
        <small class="text-muted">Sintético e Analítico (CSV/PDF)</small>
    </div>

    <!-- Filtros -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-12 col-md-3">
                    <label class="form-label mb-1 fw-semibold">Nº Carga</label>
                    <input type="number" class="form-control" id="f_nrocarga"
                           value="<?= $nrocargaGet > 0 ? $nrocargaGet : '' ?>"
                           placeholder="Ex: 792514">
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label mb-1 fw-semibold">Data início</label>
                    <input type="date" class="form-control" id="f_dtini">
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label mb-1 fw-semibold">Data fim</label>
                    <input type="date" class="form-control" id="f_dtfim">
                </div>

                <div class="col-12 col-md-3">
                    <label class="form-label mb-1 fw-semibold">Produtivo</label>
                    <input type="text" class="form-control" id="f_produtivo" placeholder="Cod ou nome (stub)">
                </div>

                <div class="col-12 d-grid mt-2">
                    <button class="btn btn-primary" onclick="confsepar_buscarRelatorios()">Buscar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Lista -->
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div id="relStatus" class="text-muted mb-2" style="font-size:13px;">Informe filtros e clique em Buscar.</div>

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:90px;">Carga</th>
                            <th>Produtivo</th>
                            <th style="width:90px;">Início</th>
                            <th style="width:90px;">Fim</th>
                            <th style="width:90px;">Status</th>
                            <th style="width:140px;" class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="tbRelatorios">
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">Sem dados.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-grid mt-3">
                <button class="btn btn-secondary" onclick="window.location.href='index.php?page=letrasconfsepar'">Voltar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal formato -->
<div class="modal fade" id="modalExport" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title" id="modalExportTitle">Exportar</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2" style="font-size:13px;">
                    Escolha o formato de exportação.
                </div>

                <input type="hidden" id="exp_tipo" value="">
                <input type="hidden" id="exp_nrocarga" value="">

                <div class="d-flex gap-3">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="exp_formato" id="expCSV" value="CSV" checked>
                        <label class="form-check-label fw-semibold" for="expCSV">CSV</label>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="exp_formato" id="expPDF" value="PDF">
                        <label class="form-check-label fw-semibold" for="expPDF">PDF</label>
                    </div>
                </div>

                <div class="text-muted mt-2" style="font-size:12px;">
                    PDF (stub): geração simples via HTML (depois podemos trocar por lib/PKG se quiser).
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-primary" onclick="confsepar_confirmarExport()">Exportar</button>
            </div>
        </div>
    </div>
</div>

<script>
    function confsepar_buscarRelatorios() {
        $('#relStatus').text('Buscando...');
        $('#tbRelatorios').html('<tr><td colspan="6" class="text-center text-muted py-3">Carregando...</td></tr>');

        const payload = {
            action: 'ListaRelatoriosConfsepar',
            nrocarga: ($('#f_nrocarga').val() || '').trim(),
            dtini: ($('#f_dtini').val() || '').trim(),
            dtfim: ($('#f_dtfim').val() || '').trim(),
            produtivo: ($('#f_produtivo').val() || '').trim(),
        };

        $.post('controller/confseparcontroller.php', payload, function(resp) {
            try { if (typeof resp === 'string') resp = JSON.parse(resp); } catch (e) {}

            if (!resp || resp.status !== 200) {
                const msg = (resp && (resp.msg || resp.message)) ? (resp.msg || resp.message) : 'Erro ao buscar';
                $('#relStatus').text(msg);
                $('#tbRelatorios').html('<tr><td colspan="6" class="text-center text-danger py-3">' + msg + '</td></tr>');
                return;
            }

            const rows = resp.itens || [];
            $('#relStatus').text('Encontrados: ' + rows.length);

            if (rows.length === 0) {
                $('#tbRelatorios').html('<tr><td colspan="6" class="text-center text-muted py-3">Nenhum registro encontrado.</td></tr>');
                return;
            }

            let html = '';
            rows.forEach(r => {
                const nrocarga = r.NROCARGA ?? '';
                const prodNome = (r.PRODUTIVO_NOME || '');
                const prodCod  = (r.PRODUTIVO_COD ? `(${r.PRODUTIVO_COD})` : '');
                const dtini    = (r.DTINI || '');
                const dtfim    = (r.DTFIM || '');
                const status   = (r.STATUS || '');

                html += `
                    <tr>
                        <td><b>${nrocarga}</b></td>
                        <td>${prodNome} <span class="text-muted">${prodCod}</span></td>
                        <td>${dtini}</td>
                        <td>${dtfim}</td>
                        <td>${status}</td>
                        <td class="text-end">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary me-1"
                                    onclick="confsepar_abrirModalExport('SINTETICO','${nrocarga}')">
                                Sintético
                            </button>

                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary"
                                    onclick="confsepar_abrirModalExport('ANALITICO','${nrocarga}')">
                                Analítico
                            </button>
                        </td>
                    </tr>
                `;
            });

            $('#tbRelatorios').html(html);
        });
    }

    function confsepar_abrirModalExport(tipo, nrocarga) {
        $('#exp_tipo').val(tipo);
        $('#exp_nrocarga').val(nrocarga);

        const titulo = (tipo === 'SINTETICO') ? 'Exportar Relatório Sintético' : 'Exportar Relatório Analítico';
        $('#modalExportTitle').text(titulo + ' (Carga ' + nrocarga + ')');

        const modal = new bootstrap.Modal(document.getElementById('modalExport'));
        modal.show();
    }

    function confsepar_confirmarExport() {
        const tipo    = ($('#exp_tipo').val() || '').trim();
        const nrocarga = ($('#exp_nrocarga').val() || '').trim();
        const formato = $('input[name="exp_formato"]:checked').val();

        if (!tipo || !nrocarga) {
            alert('Dados inválidos para exportação.');
            return;
        }

        // URL do export (GET)
        const url = 'controller/confseparcontroller.php'
            + '?action=ExportaRelatorioConfsepar'
            + '&tipo=' + encodeURIComponent(tipo)
            + '&formato=' + encodeURIComponent(formato)
            + '&nrocarga=' + encodeURIComponent(nrocarga);

        // Fecha modal (melhor UX)
        try{
            const modalEl = document.getElementById('modalExport');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if(modal) modal.hide();
        }catch(e){}

        /**
         * IMPORTANTE (coletor/navegador):
         * Alguns ambientes bloqueiam popups. Então tentamos abrir nova aba.
         * Se bloquear, caímos no fallback: navegar na mesma aba (download direto).
         */
        const w = window.open(url, '_blank');
        if (!w || w.closed || typeof w.closed === 'undefined') {
            window.location.href = url;
        }
    }

    // Auto-busca quando vier carga na URL (ex: relatórios da carga atual)
    (function(){
        const n = ($('#f_nrocarga').val() || '').trim();
        if(n){
            confsepar_buscarRelatorios();
        }
    })();
</script>
