<?php
require_once('config/init_config.php');

if (!fnValidaSessao()) {
    session_unset();
    session_destroy();
    header("Location:view/login.php");
    exit();
}

// Se estiver logado, roteia por ?page=
$page = isset($_GET['page']) && $_GET['page'] !== ''
    ? preg_replace('/[^a-zA-Z0-9_\-]/', '', $_GET['page'])
    : 'menu'; // <- default: MENU

include_once('includes/header.php');

$arquivo = __DIR__ . '/view/' . $page . '.php';
if (file_exists($arquivo)) {
    include_once($arquivo);
} else {
    include_once(__DIR__ . '/view/erro404.php');
}

include_once('includes/footer.php');
