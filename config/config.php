<?php

//Define as constantes
define('NOME_EMPRESA','MegaG Alimentos');
define('NOME_EMPRESA_REDUZ','MegaG');
define('UPLOADS_DIR','../uploads/');
define('APP_VERSAO','1.0.2');
define('APP_SIGLA','APP.COLETORV2');
//define('APP_NOME','Coletor MegaG');
define('APP_NOME','APP MegaG');

//Define algumas variaveis para todo o projeto
ini_set('display_errors', true);
error_reporting(E_ALL);
set_time_limit(0);
setlocale(LC_ALL, 'pt_BR', 'pt_BR.utf-8', 'pt_BR.utf-8', 'portuguese');
date_default_timezone_set('America/Sao_Paulo');