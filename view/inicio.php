<?php
require_once(__DIR__ . '/../config/init_config.php');
include_once(__DIR__ . '/../includes/header.php');
include_once(__DIR__ . '/menu.php');
include_once(__DIR__ . '/../includes/footer.php');
if (!fnValidaSessao()) {
    session_unset();
    session_destroy();
    header("Location: ../index.php?page=menu");
    exit();
}
?>

<div class="container py-4">
  <div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-8 col-lg-4">

      <div class="text-center mb-3">
        <h4 class="fw-bold mb-1 text-primary">Menu Principal</h4>
        <div class="text-muted" style="font-size: 13px;">Selecione um módulo para continuar</div>
      </div>

      <div class="card shadow-sm border-0 mb-3 card-menu"
           onclick="window.location.href='index.php?page=inicioconferencia'"
           style="border-radius:12px; cursor:pointer;">
        <div class="card-body text-center py-4">
          <i class="bi bi-truck fs-1 mb-2 text-primary"></i>
          <div class="fw-semibold">Carregamento</div>
          <div class="text-muted" style="font-size:13px;">Entre com o número da carga</div>
        </div>
      </div>

      <div class="card shadow-sm border-0 mb-3 card-menu"
           onclick="window.location.href='index.php?page=inicioconfsepar'"
           style="border-radius:12px; cursor:pointer;">
        <div class="card-body text-center py-4">
          <i class="bi bi-upc-scan fs-1 mb-2 text-primary"></i>
          <div class="fw-semibold">Pesáveis (ConfSepara)</div>
          <div class="text-muted" style="font-size:13px;">Conferência • Divergência • Auditoria</div>
        </div>
      </div>

      <div class="card shadow-sm border-0 mb-3 card-menu"
           onclick="window.location.href='index.php?page=relatoriosgconfsepar'"
           style="border-radius:12px; cursor:pointer;">
        <div class="card-body text-center py-4">
          <i class="bi bi-shield-check fs-1 mb-2 text-primary"></i>
          <div class="fw-semibold">Relatórios</div>
          <div class="text-muted" style="font-size:13px;">Relatórios de conferência</div>
        </div>
      </div>

      <div class="card shadow-sm border-0 mb-3 card-menu"
           onclick="window.location.href='index.php?page=inicioentradaestoque'"
           style="border-radius:12px; cursor:pointer;">
        <div class="card-body text-center py-4">
          <i class="bi bi-box-seam fs-1 mb-2 text-primary"></i>
          <div class="fw-semibold">Entrada de Estoque</div>
          <div class="text-muted" style="font-size:13px;">Iniciar entrada de produtos</div>
        </div>
      </div>

    </div>
  </div>
</div>
