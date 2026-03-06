<?php

//Importa arquivo de configuracoes
require_once('db_connect.php');
require_once('config.php');
require_once('functions.php');

// Verifica se a sessão já foi iniciada para evitar múltiplas chamadas
if (session_status() === PHP_SESSION_NONE) {
    session_name(md5(APP_SIGLA.$_SERVER['REMOTE_ADDR'].$_SERVER['HTTP_USER_AGENT']));
    session_start();
}


