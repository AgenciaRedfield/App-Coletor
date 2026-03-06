<?php
$texto = $_SESSION['usuario']['nomecompleto'] ?? '';
$palavras = explode(' ', $texto);
$primeira_palavra = $palavras[0] ?? 'Usuário';
?>

<header class="app-top-bar d-flex align-items-center shadow-sm">
    <div class="app-bar-brand flex-grow-1 fw-bold fs-5 text-truncate" style="color: #ffffff;">
        Olá, <?php echo $primeira_palavra; ?>
    </div>

    <button class="btn btn-logout-app ms-auto" onclick="window.location.href = 'index.php?page=logout001';"
        title="Sair">
        <i class="bi bi-box-arrow-right fs-4"></i>
    </button>
</header>