<?php
session_name(md5(APP_SIGLA.$_SERVER['REMOTE_ADDR'].$_SERVER['HTTP_USER_AGENT']));
session_start();

if (fnValidaSessao()) {
    // Se a sessão não for válida, redireciona para a página de login
    header("Location: ../index.php");
    exit();
}

// Se chegou aqui, a sessão está válida
http_response_code(200); // Retorna um status OK
?>