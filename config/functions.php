<?php

//Funcao para verificar se sessao existe e esta valendo
function fnValidaSessao(){

    if(!isset($_SESSION['sessao']['logado']) || $_SESSION['sessao']['logado'] == 'N' || !isset($_SESSION['sessao']['site']) || $_SESSION['sessao']['site'] <> 'coletor_megag'){
    
        return false;
    
    }else{
    
        return true;
    
    }

}

function fnIpAddr(){

    if (!empty($_SERVER['HTTP_CLIENT_IP'])){

        $ip = $_SERVER['HTTP_CLIENT_IP'];

    }elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
     
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    
    }else {
    
        $ip = $_SERVER['REMOTE_ADDR'];
    
    }

    return $ip;

}

function fnRandText($tamanho = 24) {
    return substr(str_shuffle(str_repeat($x='0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($tamanho/strlen($x)) )),1,$tamanho);
}

function fnLogErro($logTxt){

    //Gera um id unico para o log
    $logId = uniqid();

    //Concatena o log com uma quebra de linha
    $log = '<h2>Data/Hora: '.date('d-m-Y H:i').' ID: '.$logId.' IP: '.fnIpAddr().'</h2><p><pre>'.$logTxt.'</pre><hr>';
    
    //Abre e grava o arquivo
    $arqLog = __DIR__ .'\logs\\'.date('Ymd').'_erro_'.sha1(date('Y-m-d')).'.html';
    file_put_contents($arqLog, $log, FILE_APPEND);

    if(DB_DEBUG==1){

        return '#ERRO GERAL ID: '.$logId.' '.$logTxt;

    }else{

        return '#ERRO GERAL ID: '.$logId.' '.$logId;

    }

}