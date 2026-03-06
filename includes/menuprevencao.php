<?php
$texto = $_SESSION['usuario']['nomecompleto'];
$palavras = explode(' ', $texto);  // Divide a string em palavras com base no espaço

$primeira_palavra = $palavras[0];  // A primeira palavra será o primeiro elemento do array
?>

<style>
    /* Estilo personalizado para os links do menu */
    .menu-link {
        font-size: 1.2rem;
        /* Fonte maior */
        text-decoration: none;
        /* Remove sublinhado */
        color: inherit;
        /* Mantém a cor padrão do Bootstrap */
    }

    .menu-link:hover {
        color: rgb(1, 4, 9);
        /* Cor azul no hover */
    }
</style>

<!-- Botão para abrir o menu -->
<nav class="navbar bg-primary">
    <div class="container-fluid">
        <button class="btn btn-light" type="button" data-bs-toggle="offcanvas" data-bs-target="#menuLateral">
            ☰ Menu
        </button>
        <span class="navbar-brand text-white ms-4">Olá, <?php echo $primeira_palavra;   ?> </span>
        <button class="btn btn-outline-light btn-sm ms-auto" onclick="window.location.href = 'index.php?page=logout001';">
            <i class="bi bi-box-arrow-right"></i>
        </button>
    </div>
</nav>

<!-- Menu lateral (offcanvas) -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="menuLateral">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title text-primary">Navegação</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <ul class="list-group list-group-flush">
            <li class="list-group-item text-primary"><a href="#" onclick="window.location.href = 'index.php?page=inicioPrevencaoCargas';" class="menu-link">Pendentes de Lacre</a></li>
            <li class="list-group-item text-primary"><a href="#" onclick="window.location.href = 'index.php?page=inicioPrevencaoDivergencias';" class="menu-link">Cargas Divergentes</a></li>
        </ul>
    </div>
</div>