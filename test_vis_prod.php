<?php
require_once(__DIR__ . '/config/init_config.php');

try {
    $db = new PDO(DB_CONN_STR, DB_USER, DB_PASSWORD, DB_OPT);

    $nrocarga = 891957;
    $seqlote = 2;
    $nroquebra = 1;
    $usuario = '123';
    $senha = '123';

    $sql = "BEGIN " . DB_WEBSCHEMA . ".megag_pkg_confsepar.proc_libera_vis_prod(:p_nrocarga, :p_seqlote, :p_nroquebra, :p_usuario, :p_senha, :s_sfx, :s_ico, :s_tiporet, :s_msg); END;";

    $stmt = $db->prepare($sql);
    $stmt->bindValue(':p_nrocarga', $nrocarga, PDO::PARAM_INT);
    $stmt->bindValue(':p_seqlote', $seqlote, PDO::PARAM_INT);
    $stmt->bindValue(':p_nroquebra', $nroquebra, PDO::PARAM_INT);
    $stmt->bindValue(':p_usuario', $usuario, PDO::PARAM_STR);
    $stmt->bindValue(':p_senha', $senha, PDO::PARAM_STR);

    $sfx = str_repeat(' ', 50);
    $ico = str_repeat(' ', 50);
    $tiporet = str_repeat(' ', 5);
    $msg = str_repeat(' ', 4000);

    $stmt->bindParam(':s_sfx', $sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
    $stmt->bindParam(':s_ico', $ico, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
    $stmt->bindParam(':s_tiporet', $tiporet, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 5);
    $stmt->bindParam(':s_msg', $msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 4000);

    $stmt->execute();

    echo "Tiporet: $tiporet\n";
    echo "Msg: $msg\n";
} catch (Exception $e) {
    echo "ERRO PDO: " . $e->getMessage() . "\n";
}
