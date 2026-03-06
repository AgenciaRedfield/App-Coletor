<?php

if(!fnValidaSessao()){

	header("Location: index.php");
	exit();
	
}

try{

    $v_codprodutivo = '';
    $v_nroempresa = '';
    $v_commit = 'S';
    $pstipo = '';
    $psmsg = '';

    $stmt = $conn->prepare("
    declare
    pstipo varchar2(48);
    psmsg varchar2(1000);

    begin
    
        consinco.pkg_geral_coletorwireless.sp_retornalogin(:v_codprodutivo,:v_nroempresa,:v_commit,:pstipo,:psmsg);
                            
    end;");
   
    $stmt->bindParam(':v_codprodutivo',$_SESSION['usuario']['pncodprodutivo']);
    $stmt->bindParam(':v_nroempresa',$_SESSION['usuario']['pnnroempresa']);
    $stmt->bindParam(':v_commit',$v_commit);
    
    $stmt->bindParam(':pstipo',$pstipo,PDO::PARAM_STR|PDO::PARAM_INPUT_OUTPUT, 254);
    $stmt->bindParam(':psmsg',$psmsg,PDO::PARAM_STR|PDO::PARAM_INPUT_OUTPUT, 254);

    $stmt->fetch(PDO::FETCH_BOUND);

    $stmt->execute();

    if($pstipo != 'ERRO'){

        $pstipo = 'SUCESSO';
        $psmsg = 'Produtivo encontrado';

        session_unset();
        session_destroy();

        echo '<script>location.href = "index.php";</script>';

    }
    
    

}catch(PDOException $e){

    echo ($e->getMessage());

}