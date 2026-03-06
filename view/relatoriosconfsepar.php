<?php if (!isset($_SESSION)) session_start(); ?>
<div class="container py-3" style="max-width:420px;">
  <h5 class="text-center mb-1">Confsepar - Relatórios</h5>

  <div class="text-center mb-3">
    <small>Carga: <b><?= htmlspecialchars($_SESSION['confsepar']['nrocarga'] ?? '') ?></b></small>
  </div>

  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
      <div class="fw-bold mb-2">Relatório Sintético</div>
      <div class="text-muted" style="font-size:13px;">
        Produtos conferidos, produtivo, contagens e tolerâncias autorizadas.
      </div>
      <div class="d-grid mt-3">
        <a class="btn btn-primary"
           href="controller/confseparrelatoriocontroller.php?action=sintetico_csv">
          Exportar CSV
        </a>
      </div>
    </div>
  </div>

  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
      <div class="fw-bold mb-2">Relatório Analítico</div>
      <div class="text-muted" style="font-size:13px;">
        Produtivos envolvidos, início/fim, tempos entre itens e volumes conferidos.
      </div>
      <div class="d-grid mt-3">
        <a class="btn btn-primary"
           href="controller/confseparrelatoriocontroller.php?action=analitico_csv">
          Exportar CSV
        </a>
      </div>
    </div>
  </div>

  <div class="d-grid mt-3">
    <button class="btn btn-secondary"
      onclick="window.location.href='index.php?page=letrasconfsepar'">Voltar</button>
  </div>
</div>
