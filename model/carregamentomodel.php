<?php

// require_once('../config/functions.php');
require_once('../config/init_config.php');
class CarregamentoModel
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Inicio

    public function VerificaControleCarga($v_nrocarga)
    {
        try {
            $stmt = $this->conn->prepare("
                SELECT COUNT(*) AS registro 
                FROM " . DB_WEBSCHEMA . ".megag_CarregamentoCargaDoca c 
                WHERE c.nrocarga = :v_nrocarga
            ");

            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->execute();

            $s_ret = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($s_ret && $s_ret['REGISTRO'] > 0) {
                $ret = ['status' => 200, 'ret' => 'POSSUI', 'msg' => 'Possui registro'];
            } else {
                $ret = ['status' => 200, 'ret' => 'NAOPOSSUI', 'msg' => 'Por favor preencha a doca!'];
            }

            return $ret;
        } catch (PDOException $e) {
            echo $e->getMessage();
        }
    }
    public function ConsultaEmpresa($v_nrocarga)
    {

        try {
            $stmt = $this->conn->prepare("select q.nroempresa from " . DB_SCHEMA . ".mrl_cargaexped q where q.nrocarga= :v_nrocarga");
            $stmt->bindValue(':v_nrocarga', $v_nrocarga);

            $stmt->execute();

            $ret = $stmt->fetch(PDO::FETCH_ASSOC);

            return $ret['NROEMPRESA'];
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function CarregaDoca($v_empresa)
    {

        try {
            $stmt = $this->conn->prepare("Select * from " . DB_SCHEMA . ".mlo_box b where  b.nroempresa=:v_empresa order BY b.nrobox");
            $stmt->bindValue(':v_empresa', (int)$v_empresa, PDO::PARAM_INT);

            $stmt->execute();

            $r = $stmt->fetchall(PDO::FETCH_ASSOC);


            if ($r === false) {
                $ret = [
                    'status' => 200,
                    'ret' => 'FINALIZADA',
                    'msg' => 'Nenhuma doca para essa empresa Cadastrada',
                    'qtd' => 0
                ];
            } else {
                $ret = [
                    'status' => 200,
                    'ret' => 'SUCESSO',
                    'itens' => $r
                ];
            }

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function AdicionaControleCarga($v_nrocarga, $v_doca)
    {
        try {

            $s_sfx = '';
            $s_ret = '';
            $s_msg = '';

            $stmt = $this->conn->prepare("
            declare
            s_sfx varchar2(48);
            s_ret varchar2(48);
            s_msg varchar2(1000);
            
            begin
    
                " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_AdicionaControleCarga(:v_nrocarga,:v_doca,:s_sfx,:s_ret,:s_msg);
            
            end;");


            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->bindParam(':v_doca', $v_doca);

            $stmt->bindParam(':s_sfx', $s_sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_ret', $s_ret, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_msg', $s_msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 254);

            $stmt->fetch(PDO::FETCH_BOUND);

            $stmt->execute();

            $_SESSION['atividade']['nrodoca'] = $v_doca;

            $ret = ['status' => 200, 'ret' => $s_ret, 'sfx' => $s_sfx, 'msg' => $s_msg];
            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    // Função chama a package para validar a carga do veículo
    public function ValidarCargaVeiculo($v_nrocarga, $v_placaveiculo, $v_codprodutivo)
    {

        try {

            $s_sfx = '';
            $s_ret = '';
            $s_msg = '';
            $s_nrodoca = '';

            $stmt = $this->conn->prepare("
            declare
            s_nrodoca varchar2(8);
            s_sfx varchar2(48);
            s_ret varchar2(48);
            s_msg varchar2(1000);
            v_idsession varchar2(32);
            
            begin
    
                select sys_context('userenv','sessionid') into v_idsession from dual;
    
                " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_validacargaveiculo(:v_nrocarga,:v_placaveiculo,:v_codprodutivo,v_idsession,:s_nrodoca,:s_sfx,:s_ret,:s_msg);
            
            end;");


            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->bindParam(':v_placaveiculo', $v_placaveiculo);
            $stmt->bindParam(':v_codprodutivo', $v_codprodutivo);

            $stmt->bindParam(':s_nrodoca', $s_nrodoca, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_sfx', $s_sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_ret', $s_ret, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_msg', $s_msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 254);

            $stmt->fetch(PDO::FETCH_BOUND);

            $stmt->execute();

            $_SESSION['atividade']['dtainicio'] = time();
            $_SESSION['atividade']['descricao'] = 'carregamento';
            $_SESSION['atividade']['pagina'] = 'carregamento002.php';
            $_SESSION['atividade']['nrocarga'] = $v_nrocarga;
            $_SESSION['atividade']['nrodoca'] = $s_nrodoca;

            $ret = ['status' => 200, 'ret' => $s_ret, 'sfx' => $s_sfx, 'msg' => $s_msg];
            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function VerificaTransbordo($v_nrocarga)
    {

        try {

            $stmt = $this->conn->prepare("
                    select  nvl(max(t.indtransptransbordo),'N')  as indtransptransbordo
                    from " . DB_SCHEMA . ".mrl_cargaexped c
                    left join " . DB_SCHEMA . ".mlo_cargaexped cl on cl.nrocarga = c.nrocarga and cl.nroempresa = c.nroempresa      
                    left join " . DB_SCHEMA . ".mad_transportador t on t.seqtransportador = c.seqtransportador
                    where c.nrocarga = :v_nrocarga
                    ");


            $stmt->bindParam(':v_nrocarga', $v_nrocarga);

            $stmt->execute();

            $s_ret = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($s_ret) {

                $_SESSION['atividade']['dtainicio'] = time();
                $_SESSION['atividade']['descricao'] = 'carregamento';
                $_SESSION['atividade']['pagina'] = 'linhaseparConf.php';
                $_SESSION['atividade']['nrocarga'] = $v_nrocarga;
                $_SESSION['atividade']['transbordo'] = $s_ret['INDTRANSPTRANSBORDO'];

                $ret = ['status' => 200, 'ret' => 'SUCESSO', 'message' => 'Validado!'];
            } else {
                $ret = ['status' => 400, 'ret' => 'ERRO', 'message' => 'erro inesperado da carga por favor acione o TI!'];
            }

            return $ret;
            exit();
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function VerificaLinhaSeparPendente($v_nrocarga)
    {

        try {

            $stmt = $this->conn->prepare("
                    select count(*) as QTDTOTAL, 
                        SUM(CASE WHEN cl.status = 'F' THEN 1 ELSE 0 END) as FINALIZADAS 
                        FROM
                        " . DB_SCHEMA . ".megag_cargaexpcarreglinhaletra cl
                        WHERE
                        cl.nrocarga = :v_nrocarga
                    ");


            $stmt->bindParam(':v_nrocarga', $v_nrocarga);

            $stmt->execute();

            $s_ret = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($s_ret['QTDTOTAL'] == $s_ret['FINALIZADAS']) {
                $ret = ['status' => 200, 'ret' => 'SUCESSO', 'message' => 'CARGA FINALIZADA'];
            } else {
                $ret = ['status' => 400, 'ret' => 'ERRO', 'message' => 'Carga ainda não finalizada, ainda tem ' . $s_ret['FINALIZADAS'] . ' pendentes'];
            }

            return $ret;
            exit();
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function FinalizaCarga($v_nrocarga)
    {

        try {

            $s_sfx = '';
            $s_ret = '';
            $s_msg = '';

            $stmt = $this->conn->prepare("
                declare
                s_codbarra varchar2(48);
                s_sfx varchar2(48);
                s_ret varchar2(48);
                s_msg varchar2(1000);
                
                begin

                    " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_FinalizaCarga(:v_nrocarga,:s_sfx,:s_ret,:s_msg);
                
                end;");

            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->bindParam(':s_sfx', $s_sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_ret', $s_ret, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_msg', $s_msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 254);

            $stmt->fetch(PDO::FETCH_BOUND);

            $stmt->execute();

            $ret = ['status' => 200, 'ret' => $s_ret, 'sfx' => $s_sfx, 'msg' => $s_msg];

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function CarregaLinhaSeparCarga_old($v_nrocarga)
    {

        try {

            $stmt = $this->conn->prepare(
                "SELECT
                    c.DESCLINHASEPAR,
                    cl.nrocarga,
                    cl.codlinhasepar,
                    CASE
                        WHEN COUNT(DISTINCT cl.status) = 1 AND MAX(cl.status) = 'C' THEN 'A'
                        WHEN COUNT(DISTINCT cl.status) = 1 AND MAX(cl.status) = 'F' THEN 'F'
                        WHEN COUNT(DISTINCT cl.status) > 1 AND 
                            MAX(CASE WHEN cl.status = 'F' THEN 1 ELSE 0 END) = 1 
                            AND MAX(CASE WHEN cl.status = 'C' THEN 1 ELSE 0 END) = 1 THEN 'E'
                        ELSE 'A'
                    END AS status
                FROM
                    " . DB_SCHEMA . ".megag_cargaexpcarreglinhaletra cl
                INNER JOIN
                    " . DB_SCHEMA . ".mlo_linhaseparacao c 
                    ON c.nroempresa = 2 
                    AND c.codlinhasepar = cl.codlinhasepar
                WHERE
                    cl.nrocarga = :v_nrocarga
                GROUP BY
                    c.DESCLINHASEPAR, cl.nrocarga, cl.codlinhasepar"
            );


            $stmt->bindParam(':v_nrocarga', $v_nrocarga);

            $stmt->execute();

            $s_ret = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $_SESSION['atividade']['dtainicio'] = time();
            $_SESSION['atividade']['descricao'] = 'carregamento';
            $_SESSION['atividade']['pagina'] = 'linhaseparConf.php';

            $ret = ['status' => 200, 'ret' => 'SUCESSO', 'items' => $s_ret];
            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function CarregaLinhaSeparCarga($v_nrocarga)
    {

        try {

            $stmt = $this->conn->prepare(
                "with linhaseparstatus as(
                    SELECT
                        c.DESCLINHASEPAR,
                        cl.nrocarga,
                        cl.codlinhasepar,
                        CASE
                            WHEN COUNT(DISTINCT cl.status) = 1 AND MAX(cl.status) = 'C' THEN 'A'
                            WHEN COUNT(DISTINCT cl.status) = 1 AND MAX(cl.status) = 'F' THEN 'F'
                            WHEN COUNT(DISTINCT cl.status) = 1 AND MAX(cl.status) = 'D' THEN 'D'
                            WHEN COUNT(DISTINCT cl.status) > 1 AND 
                                MAX(CASE WHEN cl.status = 'D' THEN 1 ELSE 0 END) = 1 THEN 'D'
                            WHEN COUNT(DISTINCT cl.status) > 1 AND 
                                MAX(CASE WHEN cl.status = 'F' THEN 1 ELSE 0 END) = 1 
                                AND MAX(CASE WHEN cl.status = 'C' THEN 1 ELSE 0 END) = 1 THEN 'E'
                            ELSE 'A'
                        END AS status
                    FROM
                        " . DB_SCHEMA . ".megag_cargaexpcarreglinhaletra cl
                    INNER JOIN
                        " . DB_SCHEMA . ".mlo_linhaseparacao c 
                        ON c.nroempresa = 2 
                        AND c.codlinhasepar = cl.codlinhasepar
                    WHERE
                        cl.nrocarga = :v_nrocarga
                    GROUP BY
                        c.DESCLINHASEPAR, cl.nrocarga, cl.codlinhasepar
                        )select 
                        ls.DESCLINHASEPAR,
                        ls.nrocarga,
                        ls.codlinhasepar,
                        CASE
                            WHEN ls.status = 'D' THEN 'D'
                            WHEN ls.status = 'A' AND (select COUNT(ab.codprodutivo) from " . DB_SCHEMA . ".megag_cargaexpcarreg ab where ab.nrocarga = ls.nrocarga and ab.codlinhasepar=ls.codlinhasepar) = 0 THEN 'A'
                            WHEN ls.status = 'A' AND (select COUNT(ab.codprodutivo) from " . DB_SCHEMA . ".megag_cargaexpcarreg ab where ab.nrocarga = ls.nrocarga and ab.codlinhasepar=ls.codlinhasepar) > 0  THEN 'E'
                            WHEN ls.status = 'F' AND (select COUNT(ab.codprodutivo) from " . DB_SCHEMA . ".megag_cargaexpcarreg ab where ab.nrocarga = ls.nrocarga and ab.codlinhasepar=ls.codlinhasepar) > 0  THEN 'F'
                            ELSE ls.status
                        END AS statussepar,
                        nvl((select MAX(ab.codprodutivo) from " . DB_SCHEMA . ".megag_cargaexpcarreg ab where ab.nrocarga = ls.nrocarga and ab.codlinhasepar=ls.codlinhasepar),0) as codprodutivo
                        from 
                        linhaseparstatus ls"
            );


            $stmt->bindParam(':v_nrocarga', $v_nrocarga);

            $stmt->execute();

            $s_ret = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $_SESSION['atividade']['dtainicio'] = time();
            $_SESSION['atividade']['descricao'] = 'carregamento';
            $_SESSION['atividade']['pagina'] = 'linhaseparConf.php';

            $ret = ['status' => 200, 'ret' => 'SUCESSO', 'items' => $s_ret];
            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function TipoCarregamentoALtera()
    {
        $s_sfx = '';
        $s_ret = '';
        $s_msg = '';
        $v_nrocarga = $_SESSION['atividade']['nrocarga'];
        $v_tipocarreg = 'L';

        try {

            $stmt = $this->conn->prepare("declare
                        begin

                            " . DB_SCHEMA . "." . DB_PKG_CARREG . ".megag_proc_alttipocarreg(:v_nrocarga,:v_tipocarreg,:s_sfx,:s_ret,:s_msg);

                        end;");

            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->bindParam(':v_tipocarreg', $v_tipocarreg);

            $stmt->bindParam(':s_sfx', $s_sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_ret', $s_ret, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_msg', $s_msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 254);

            $stmt->fetch(PDO::FETCH_BOUND);

            $stmt->execute();

            $ret = ['status' => 200, 'ret' => $s_ret, 'sfx' => $s_sfx, 'msg' => $s_msg];

            return $ret;

            exit();
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function ValidaLinhaSepar($v_codprodutivo, $v_nrocarga, $v_codLinhaSepar)
    {

        try {

            $stmt = $this->conn->prepare("
                    SELECT
                        COUNT(*) AS quantidade_conferencia
                        FROM
                        " . DB_SCHEMA . ".megag_cargaexpcarreglinhaletra cl
                        WHERE
                        cl.nrocarga = :v_nrocarga
                        AND cl.codlinhasepar = :v_codLinhaSepar
                        AND EXISTS (
                            SELECT 1
                            FROM " . DB_SCHEMA . ".megag_cargaexpcarreg cr
                            WHERE
                                cr.nrocarga = cl.nrocarga
                                AND cr.codlinhasepar = cl.codlinhasepar
                                AND cr.codprodutivo !=  :v_codprodutivo)
                    ");


            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->bindParam(':v_codLinhaSepar', $v_codLinhaSepar);
            $stmt->bindParam(':v_codprodutivo', $v_codprodutivo);

            $stmt->execute();

            $s_ret = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($s_ret['QUANTIDADE_CONFERENCIA'] == 0) {

                $_SESSION['atividade']['dtainicio'] = time();
                $_SESSION['atividade']['descricao'] = 'carregamento';
                $_SESSION['atividade']['pagina'] = 'linhaseparConf.php';
                $_SESSION['atividade']['nrocarga'] = $v_nrocarga;
                $_SESSION['atividade']['codlinhasepar'] = $v_codLinhaSepar;

                $ret = ['status' => 200, 'ret' => 'SUCESSO', 'message' => 'Validado!'];
            } else {
                $ret = ['status' => 400, 'ret' => 'erro', 'message' => 'não pode conferir uma linha que esta em conferência por outra pessoa!'];
            }

            return $ret;
            exit();
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function CarregaLetra($v_nrocarga, $v_codLinhaSepar)
    {

        try {
            $stmt = $this->conn->prepare("select * from " . DB_SCHEMA . ".megag_cargaexpcarreglinhaletra cl where cl.nrocarga = :v_nrocarga and cl.codlinhasepar = :v_codLinhaSepar and cl.status='C'");
            $stmt->bindValue(':v_nrocarga', $v_nrocarga);
            $stmt->bindValue(':v_codLinhaSepar', $v_codLinhaSepar);

            $stmt->execute();

            $r = $stmt->fetchall(PDO::FETCH_ASSOC);


            if ($r === false) {
                $ret = [
                    'status' => 200,
                    'ret' => 'FINALIZADA',
                    'msg' => 'Carga completamente carregada',
                    'qtd' => 0
                ];
                $_SESSION['atividade']['pagina'] = 'linhaseparConfReal.php';
            } else {
                $ret = [
                    'status' => 200,
                    'ret' => 'SUCESSO',
                    'itens' => $r
                ];
            }

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function ResumoConferenciaRealT($v_codprodutivo, $v_nrocarga, $v_codLinhaSepar)
    {

        try {

            $stmt = $this->conn->prepare(
                "
                    select
                        (select sum(aa.pendentes) from table(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_listaentregascargav2(:v_nrocarga,'P',:v_codprodutivo,:v_codLinhaSepar)) aa) pendenteslinha,
                        (select sum(aa.volumes) from table(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_listaentregascargav2(:v_nrocarga,'T',:v_codprodutivo,:v_codLinhaSepar)) aa) totallinha,
                        (select sum(aa.pendentes)
                        from table(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_listaentregascargav2(:v_nrocarga, 'P', :v_codprodutivo, :v_codLinhaSepar)) aa
                        where aa.letra = (
                                select cc.letra
                                from table(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_listaentregascargav2(:v_nrocarga, 'P', :v_codprodutivo, :v_codLinhaSepar))cc 
                                where rownum = 1
                            )
                        ) pendenteslinhaletra,
                        (select sum(aa.volumes)
                        from table(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_listaentregascargav2(:v_nrocarga, 'T', :v_codprodutivo, :v_codLinhaSepar)) aa
                        where aa.letra = (
                                select cc.letra
                                from table(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_listaentregascargav2(:v_nrocarga, 'P', :v_codprodutivo, :v_codLinhaSepar)) cc
                                where rownum = 1
                            )
                        ) totallinhaletra,
                        nvl(cl.tipoconf,'C') tipoconf,
                        ce.tipocarreg tipocarreg,
                        pd.codlinhasepar,
                        pd.linhasepar,
                        (select cc.letra from table(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_listaentregascargav2(:v_nrocarga,'P',:v_codprodutivo,:v_codLinhaSepar))cc where rownum = 1)  letra
                    from " . DB_SCHEMA . ".mrl_cargaexped cexp
                    inner join " . DB_SCHEMA . ".megag_cargaexp ce on ce.nrocarga = cexp.nrocarga and ce.nroempresa = cexp.nroempresa
                    inner join (select * from " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_listaentregascargav2(:v_nrocarga,'T',:v_codprodutivo,:v_codLinhaSepar)cc where rownum = 1) pd on 1=1
                    left join " . DB_SCHEMA . ".megag_cargaexpcarreglinhaletra cl on cl.nrocarga = cexp.nrocarga and cl.codlinhasepar = pd.codlinhasepar and cl.letra = pd.letra 
                    where cexp.nrocarga = :v_nrocarga"
            );


            $stmt->bindValue(':v_codprodutivo', $v_codprodutivo);
            $stmt->bindValue(':v_nrocarga', $v_nrocarga);
            $stmt->bindValue(':v_codLinhaSepar', $v_codLinhaSepar);

            $stmt->execute();

            $r = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($r === false || $r['PENDENTESLINHA'] == 0) {
                $ret = [
                    'status' => 200,
                    'ret' => 'LINHAFINALIZADA',
                    'msg' => 'Linha completamente carregada',
                    'qtd' => 0
                ];
                $_SESSION['atividade']['pagina'] = 'linhaseparConfReal.php';
            } else {
                $ret = [
                    'status' => 200,
                    'ret' => 'SUCESSO',
                    'itens' => [
                        'pendenteslinha' => $r['PENDENTESLINHA'] ?? 0,
                        'totallinha' => $r['TOTALLINHA'] ?? 0,
                        'pendenteslinhaletra' => $r['PENDENTESLINHALETRA'] ?? 0,
                        'totallinhaletra' => $r['TOTALLINHALETRA'] ?? 0, // Corrigido
                        'codlinhasepar' => $r['CODLINHASEPAR'] ?? '',
                        'linhasepar' => $r['LINHASEPAR'] ?? '',
                        'letra' => $r['LETRA'] ?? '',
                        'tipoconf' => $r['TIPOCONF'] ?? '',
                        'tipocarreg' => $r['TIPOCARREG'] ?? ''
                    ]
                ];
            }

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function ResumoConferenciaReal($v_codprodutivo, $v_nrocarga, $v_codLinhaSepar, $v_letra)
    {

        try {

            $stmt = $this->conn->prepare(
                "
                    select
                        nvl((select sum(aa.pendentes) from table(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_listaentregascargav2(:v_nrocarga,'P',:v_codprodutivo,:v_codLinhaSepar)) aa),0) pendenteslinha,
                        (select sum(aa.volumes) from table(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_listaentregascargav2(:v_nrocarga,'T',:v_codprodutivo,:v_codLinhaSepar)) aa) totallinha,
                        nvl((select sum(aa.pendentes)
                        from table(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_listaentregascargav2(:v_nrocarga, 'P', :v_codprodutivo, :v_codLinhaSepar)) aa
                        where aa.letra = :v_letra
                        ),0) pendenteslinhaletra,
                        (select sum(aa.volumes)
                        from table(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_listaentregascargav2(:v_nrocarga, 'T', :v_codprodutivo, :v_codLinhaSepar)) aa
                        where aa.letra = :v_letra
                        ) totallinhaletra,
                        nvl(cl.tipoconf,'C') tipoconf,
                        ce.tipocarreg tipocarreg,
                        pd.codlinhasepar,
                        pd.linhasepar
                    from " . DB_SCHEMA . ".mrl_cargaexped cexp
                    inner join " . DB_SCHEMA . ".megag_cargaexp ce on ce.nrocarga = cexp.nrocarga and ce.nroempresa = cexp.nroempresa
                    inner join (select * from " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_listaentregascargav2(:v_nrocarga,'T',:v_codprodutivo,:v_codLinhaSepar)cc where rownum = 1) pd on 1=1
                    left join " . DB_SCHEMA . ".megag_cargaexpcarreglinhaletra cl on cl.nrocarga = cexp.nrocarga and cl.codlinhasepar = pd.codlinhasepar and cl.letra = pd.letra 
                    where cexp.nrocarga = :v_nrocarga"
            );


            $stmt->bindValue(':v_codprodutivo', $v_codprodutivo);
            $stmt->bindValue(':v_nrocarga', $v_nrocarga);
            $stmt->bindValue(':v_codLinhaSepar', $v_codLinhaSepar);
            $stmt->bindValue(':v_letra', $v_letra);

            $stmt->execute();

            $r = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($r === false || $r['PENDENTESLINHA'] == 0) {
                $ret = [
                    'status' => 200,
                    'ret' => 'LINHAFINALIZADA',
                    'msg' => 'Linha completamente carregada',
                    'qtd' => 0
                ];
                $_SESSION['atividade']['pagina'] = 'linhaseparConfReal.php';
            } else if ($r['PENDENTESLINHA'] > 0 && $r['PENDENTESLINHALETRA'] == 0) {
                $ret = [
                    'status' => 200,
                    'ret' => 'LETRAFINALIZADA',
                    'msg' => 'Letra completamente carregada',
                    'qtd' => 0
                ];
                $_SESSION['atividade']['pagina'] = 'linhaseparConfReal.php';
            } else {
                $ret = [
                    'status' => 200,
                    'ret' => 'SUCESSO',
                    'itens' => [
                        'pendenteslinha' => $r['PENDENTESLINHA'] ?? 0,
                        'totallinha' => $r['TOTALLINHA'] ?? 0,
                        'pendenteslinhaletra' => $r['PENDENTESLINHALETRA'] ?? 0,
                        'totallinhaletra' => $r['TOTALLINHALETRA'] ?? 0, // Corrigido
                        'codlinhasepar' => $r['CODLINHASEPAR'] ?? '',
                        'linhasepar' => $r['LINHASEPAR'] ?? '',
                        'letra' => $v_letra,
                        'tipoconf' => $r['TIPOCONF'] ?? '',
                        'tipocarreg' => $r['TIPOCARREG'] ?? ''
                    ]
                ];
            }

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function FrmConferir_old($v_nrocarga, $v_seqetq, $v_codlinhasepar, $v_codbarra, $v_codprodutivo)
    {

        try {

            $s_codbarra = '';
            $s_sfx = '';
            $s_ret = '';
            $s_msg = '';

            $stmt = $this->conn->prepare("
                declare
                s_codbarra varchar2(48);
                s_sfx varchar2(48);
                s_ret varchar2(48);
                s_msg varchar2(1000);
                
                begin

                    " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_conferenciaetq(:v_nrocarga,:v_codprodutivo,:v_seqetq,:v_codbarra,:v_codlinhasepar,:s_codbarra,:s_sfx,:s_ret,:s_msg);
                
                end;");

            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->bindParam(':v_codprodutivo', $v_codprodutivo);
            $stmt->bindParam(':v_seqetq', $v_seqetq);
            $stmt->bindParam(':v_codlinhasepar', $v_codlinhasepar);
            $stmt->bindParam(':v_codbarra', $v_codbarra);

            $stmt->bindParam(':s_codbarra', $s_codbarra, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_sfx', $s_sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_ret', $s_ret, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_msg', $s_msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 254);

            $stmt->fetch(PDO::FETCH_BOUND);

            $stmt->execute();

            $ret = ['status' => 200, 'ret' => $s_ret, 'sfx' => $s_sfx, 'msg' => $s_msg];

            return $ret;

            exit();
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function CarregaDivergencia($v_nrocarga, $v_codprodutivo, $v_codLinhaSepar, $v_letra)
    {
        $div = array();
        $mot = array();

        try {

            $stmt = $this->conn->prepare("select a.* from table(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_resumodivergcargav2(:v_nrocarga,:v_codprodutivo,:v_codLinhaSepar,:v_letra)) a");


            $stmt->bindParam(':v_codprodutivo', $v_codprodutivo);
            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->bindParam(':v_codLinhaSepar', $v_codLinhaSepar);
            $stmt->bindParam(':v_letra', $v_letra);

            $stmt->execute();

            $r = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $listMot = array();
            $listDiv = array();

            foreach ($r as $p) {

                if (!in_array($p['CHAVE'], $listDiv)) {

                    $div[$p['CHAVE']] = array('carga' => $p['CARGA'], 'chave' => $p['CHAVE'], 'cliente' => $p['CLIENTE'], 'codlinhasepar' => $p['CODLINHASEPAR'], 'conferidos' => $p['CONFERIDOS'], 'dtaseparacao' => $p['DTASEPARACAO'], 'embalagem' => $p['EMBALAGEM'], 'letra' => $p['LETRA'], 'linhasepar' => $p['LINHASEPAR'], 'nrocarga' => $p['NROCARGA'], 'nroquebra' => $p['NROQUEBRA'], 'produto' => $p['PRODUTO'], 'qtddiverg' => $p['QTDDIVERG'], 'qtdembalagem' => $p['QTDEMBALAGEM'], 'qtdseparado' => $p['QTDSEPARADO'], 'separador' => $p['SEPARADOR'], 'seqetq' => $p['SEQETQ'], 'seqlote' => $p['SEQLOTE'], 'seqpessoa' => $p['SEQPESSOA'], 'seqpessoaend' => $p['SEQPESSOAEND'], 'seqproduto' => $p['SEQPRODUTO'], 'tipoitem' => $p['TIPOITEM'], 'volumes' => $p['VOLUMES']);
                    array_push($listDiv, $p['CHAVE']);
                }

                if (!in_array($p['CODMOTIVO'], $listMot)) {

                    $mot[$p['MOTIVO']] = array('motivo' => $p['MOTIVO'], 'codmotivo' => $p['CODMOTIVO']);
                    array_push($listMot, $p['CODMOTIVO']);
                }
            }

            $stmt2 = $this->conn->prepare("SELECT distinct a.nrocarga,a.carga,a.codlinhasepar,a.seqpessoa,a.Cliente,a.Letra,a.seqlote,a.nroquebra  FROM TABLE(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_resumodivergcargav2(:v_nrocarga,:v_codprodutivo,:v_codLinhaSepar,:v_letra)) a where a.Codmotivo=1");

            $stmt2->bindParam(':v_codprodutivo', $v_codprodutivo);
            $stmt2->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt2->bindParam(':v_codLinhaSepar', $v_codLinhaSepar);
            $stmt2->bindParam(':v_letra', $v_letra);

            $stmt2->execute();

            $r2 = $stmt2->fetchAll(PDO::FETCH_ASSOC);

            $ret['itens'] = array('motivos' => $mot, 'divergencias' => $div, 'clientes' => $r2);

            $ret = ['status' => 200, 'ret' => 'sucesso', 'itens' => $ret['itens']];

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function CarregaDivergenciaT($v_nrocarga, $v_codprodutivo, $v_codLinhaSepar)
    {

        $div = array();
        $mot = array();

        try {

            $stmt = $this->conn->prepare("SELECT * FROM TABLE(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_resumodivergcargav2Total(:v_nrocarga, :v_codprodutivo, :v_codLinhaSepar))");

            $stmt->bindParam(':v_codprodutivo', $v_codprodutivo);
            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->bindParam(':v_codLinhaSepar', $v_codLinhaSepar);

            $stmt->execute();

            $r = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $listMot = array();
            $listDiv = array();


            foreach ($r as $p) {

                if (!in_array($p['CHAVE'], $listDiv)) {

                    $div[$p['CHAVE']] = array('carga' => $p['CARGA'], 'chave' => $p['CHAVE'], 'cliente' => $p['CLIENTE'], 'codlinhasepar' => $p['CODLINHASEPAR'], 'conferidos' => $p['CONFERIDOS'], 'dtaseparacao' => $p['DTASEPARACAO'], 'embalagem' => $p['EMBALAGEM'], 'letra' => $p['LETRA'], 'linhasepar' => $p['LINHASEPAR'], 'nrocarga' => $p['NROCARGA'], 'nroquebra' => $p['NROQUEBRA'], 'produto' => $p['PRODUTO'], 'qtddiverg' => $p['QTDDIVERG'], 'qtdembalagem' => $p['QTDEMBALAGEM'], 'qtdseparado' => $p['QTDSEPARADO'], 'separador' => $p['SEPARADOR'], 'seqetq' => $p['SEQETQ'], 'seqlote' => $p['SEQLOTE'], 'seqpessoa' => $p['SEQPESSOA'], 'seqpessoaend' => $p['SEQPESSOAEND'], 'seqproduto' => $p['SEQPRODUTO'], 'tipoitem' => $p['TIPOITEM'], 'volumes' => $p['VOLUMES']);
                    array_push($listDiv, $p['CHAVE']);
                }

                if (!in_array($p['CODMOTIVO'], $listMot)) {

                    $mot[$p['MOTIVO']] = array('motivo' => $p['MOTIVO'], 'codmotivo' => $p['CODMOTIVO']);
                    array_push($listMot, $p['CODMOTIVO']);
                }
            }

            $stmt2 = $this->conn->prepare("SELECT distinct a.nrocarga,a.carga,a.codlinhasepar,a.seqpessoa,a.Cliente,a.Letra,a.seqlote,a.nroquebra  FROM TABLE(" . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_fn_resumodivergcargav2Total(:v_nrocarga, :v_codprodutivo, :v_codLinhaSepar)) a where a.Codmotivo=1");

            $stmt2->bindParam(':v_codprodutivo', $v_codprodutivo);
            $stmt2->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt2->bindParam(':v_codLinhaSepar', $v_codLinhaSepar);

            $stmt2->execute();

            $r2 = $stmt2->fetchAll(PDO::FETCH_ASSOC);

            $ret['itens'] = array('motivos' => $mot, 'divergencias' => $div, 'clientes' => $r2);

            $ret = ['status' => 200, 'ret' => 'sucesso', 'itens' => $ret['itens']];

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function AtualizaLinha($v_nrocarga, $v_codprodutivo, $v_codLinhaSepar, $v_letra)
    {

        try {

            $s_sfx = '';
            $s_ret = '';
            $s_msg = '';

            $stmt = $this->conn->prepare("declare
                        begin

                            " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_atualizadivergencia(:v_nrocarga,:v_codprodutivo,:v_codLinhaSepar,:v_letra,:s_sfx,:s_ret,:s_msg);

                        end;");


            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->bindParam(':v_codprodutivo', $v_codprodutivo);
            $stmt->bindParam(':v_codLinhaSepar', $v_codLinhaSepar);
            $stmt->bindParam(':v_letra', $v_letra);

            $stmt->bindParam(':s_sfx', $s_sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_ret', $s_ret, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_msg', $s_msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 254);

            $stmt->fetch(PDO::FETCH_BOUND);

            $stmt->execute();

            $ret = ['status' => 200, 'ret' => $s_ret, 'sfx' => $s_sfx, 'msg' => $s_msg];

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function Cadastradivergencia($v_nrocarga, $i, $v_obsdiverg, $v_codprodutivo, $v_codlinhasepar)
    {
        try {

            $s_sfx = '';
            $s_ret = '';
            $s_msg = '';

            $stmt = $this->conn->prepare("declare
                s_sfx varchar2(48);
                s_ret varchar2(48);
                s_msg varchar2(1000);
                
                begin

                    " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_cadastradivergencia(
                        :v_nrocarga,
                        :v_motivodiverg,
                        :v_obsdiverg,
                        :v_codprodutivo,
                        :v_codlinhasepar,
                        :s_sfx,
                        :s_ret,
                        :s_msg);
                
                end;");

            $stmt->bindValue(':v_nrocarga', $v_nrocarga);
            $stmt->bindValue(':v_motivodiverg', $i);
            $stmt->bindValue(':v_obsdiverg', $v_obsdiverg);
            $stmt->bindValue(':v_codprodutivo', $v_codprodutivo);
            $stmt->bindValue(':v_codlinhasepar', $v_codlinhasepar);

            $stmt->bindParam(':s_sfx', $s_sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_ret', $s_ret, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_msg', $s_msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 254);

            $stmt->fetch(PDO::FETCH_BOUND);

            $stmt->execute();

            $ret = ['status' => 200, 'ret' => $s_ret, 'sfx' => $s_sfx, 'msg' => $s_msg];

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function VerificaStatus($v_codprodutivo)
    {

        try {

            $s_sfx = '';
            $s_ret = '';
            $s_msg = '';

            $stmt = $this->conn->prepare("declare
                s_sfx varchar2(48);
                s_ret varchar2(48);
                s_msg varchar2(1000);
                
                begin

                    " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_StatusConferente(
                        :v_codprodutivo,
                        :s_sfx,
                        :s_ret,
                        :s_msg);
                end;");

            $stmt->bindValue(':v_codprodutivo', $v_codprodutivo);

            $stmt->bindParam(':s_sfx', $s_sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_ret', $s_ret, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_msg', $s_msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 254);

            $stmt->fetch(PDO::FETCH_BOUND);

            $stmt->execute();

            $ret = ['status' => 200, 'ret' => $s_ret, 'sfx' => $s_sfx, 'msg' => $s_msg];

            $_SESSION['atividade']['usuariostatus'] = $s_ret;
            $_SESSION['atividade']['usuariostatusdescricao'] = $s_msg;

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function  CarregaDivergenciaPrevencao()
    {

        try {

            $stmt = $this->conn->prepare("select
                    cc.nrocarga as Carga,
                    cd.nrodoca as Doca,
                    p.nomereduz as Conferente,
                    p.codprodutivo  
                    from " . DB_SCHEMA . ".megag_cargaexp cc 
                    inner join " . DB_WEBSCHEMA . ".megag_CarregamentoCargaDoca cd on cd.nrocarga=cc.nrocarga
                    left join " . DB_WEBSCHEMA . ".megag_CarregamentoDivergenciaBloqueio cb on cb.nrocarga = cd.nrocarga
                    left join " . DB_SCHEMA . ".mlo_produtivo p on p.codprodutivo = cb.codprodutivo
                    where cd.statuscarreg='D' and cb.Status='B'
            ");

            $stmt->execute();

            $s_ret = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $ret = ['status' => 200, 'ret' => 'SUCESSO', 'items' => $s_ret];

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function  CarregaItensDiverg($v_nrocarga,$v_codprodutivo)
    {

        try {

            $stmt = $this->conn->prepare("select 
                    dvg.nrocarga,
                    dvg.Codlinhasepar,
                    dvg.Letra,
                    mt.Motivo,
                    dvg.seqlote,
                    dvg.Nroquebra,
                    dvg.qtddiverg,
                    dvg.seqpessoa,
                    cli.fantasia cliente,
                    p.seqproduto,
                    p.desccompleta produto,    
                    fe.embalagem||'-'||fe.qtdembalagem embalagem,
                    fe.qtdembalagem qtdembalagem,
                    1||' x '||fe.embalagem||'-'||fe.qtdembalagem qtdseparado
                    from " . DB_SCHEMA . ".megag_cargaexpdiverg dvg 
                    inner join " . DB_SCHEMA . ".map_produto p on p.seqproduto = dvg.seqproduto
                    inner join " . DB_SCHEMA . ".map_familia f on f.seqfamilia = p.seqfamilia
                    inner join " . DB_SCHEMA . ".map_famembalagem fe on fe.seqfamilia = p.seqfamilia and fe.qtdembalagem = dvg.qtdembalagem
                    inner join " . DB_SCHEMA . ".ge_pessoa cli on cli.seqpessoa = dvg.seqpessoa
                    inner join " . DB_SCHEMA . ".megag_motdivergcarga mt on mt.codmotivo=dvg.codmotivo
                    where dvg.nrocarga = :v_nrocarga and dvg.codlinhasepar not in (
                                        select bb.codlinhasepar from " . DB_WEBSCHEMA . ".megag_CarregamentoDivergenciaBloqueio bb where  bb.nrocarga = :v_nrocarga and bb.codprodutivo=:v_codprodutivo and bb.status = 'L')
                    order by dvg.Letra
            ");

            $stmt->bindValue(':v_nrocarga', $v_nrocarga);
            $stmt->bindValue(':v_codprodutivo',$v_codprodutivo);

            $stmt->execute();

            $s_ret = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // $ret = ['items' => $s_ret];

            return $s_ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function  CarregaClienteDiverg($v_nrocarga,$v_codprodutivo)
    {

        try {

            $stmt = $this->conn->prepare("select 
                        dvg.nrocarga,
                        dvg.Codlinhasepar,
                        dvg.Letra,
                        dvg.seqpessoa,
                        dvg.seqlote,
                        dvg.Nroquebra,
                        cli.fantasia cliente
                        from " . DB_SCHEMA . ".megag_cargaexpdiverg dvg 
                        inner join " . DB_SCHEMA . ".map_produto p on p.seqproduto = dvg.seqproduto
                        inner join " . DB_SCHEMA . ".map_familia f on f.seqfamilia = p.seqfamilia
                        inner join " . DB_SCHEMA . ".map_famembalagem fe on fe.seqfamilia = p.seqfamilia and fe.qtdembalagem = dvg.qtdembalagem
                        inner join " . DB_SCHEMA . ".ge_pessoa cli on cli.seqpessoa = dvg.seqpessoa
                        inner join " . DB_SCHEMA . ".megag_motdivergcarga mt on mt.codmotivo=dvg.codmotivo
                        where dvg.nrocarga = :v_nrocarga and dvg.codlinhasepar not in (
                                        select bb.codlinhasepar from " . DB_WEBSCHEMA . ".megag_CarregamentoDivergenciaBloqueio bb where  bb.nrocarga = :v_nrocarga and bb.codprodutivo=:v_codprodutivo and bb.status = 'L')
                        group by 
                        dvg.nrocarga,
                        dvg.Codlinhasepar,
                        dvg.Letra,
                        dvg.seqpessoa,
                        dvg.seqlote,
                        dvg.Nroquebra,
                        cli.fantasia
                        order by dvg.Letra
            ");

            $stmt->bindValue(':v_nrocarga', $v_nrocarga);
            $stmt->bindValue(':v_codprodutivo', $v_codprodutivo);

            $stmt->execute();

            $s_ret = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return $s_ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function LiberaConferente($v_nrocarga, $v_codprodutivo, $v_codprodutivoPrevencao)
    {

        try {

            $s_sfx = '';
            $s_ret = '';
            $s_msg = '';

            $stmt = $this->conn->prepare("declare
                s_sfx varchar2(48);
                s_ret varchar2(48);
                s_msg varchar2(1000);
                
                begin

                    " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_LiberaConferente(
                        :v_nrocarga,
                        :v_codprodutivo,
                        :v_codprodutivoPrevencao,
                        :s_sfx,
                        :s_ret,
                        :s_msg);
                end;");

            $stmt->bindValue(':v_nrocarga', $v_nrocarga);
            $stmt->bindValue(':v_codprodutivo', $v_codprodutivo);
            $stmt->bindValue(':v_codprodutivoPrevencao', $v_codprodutivoPrevencao);

            $stmt->bindParam(':s_sfx', $s_sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_ret', $s_ret, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_msg', $s_msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 254);

            $stmt->fetch(PDO::FETCH_BOUND);

            $stmt->execute();

            $ret = ['status' => 200, 'ret' => $s_ret, 'sfx' => $s_sfx, 'msg' => $s_msg];

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function  CarregaPendentesPrevencao()
    {

        try {

            $stmt = $this->conn->prepare("select
                    cc.nrocarga as Carga,
                    cd.nrodoca as Doca,
                    p.nomereduz as Conferente,
                    p.codprodutivo  
                    from " . DB_SCHEMA . ".megag_cargaexp cc 
                    inner join " . DB_WEBSCHEMA . ".megag_CarregamentoCargaDoca cd on cd.nrocarga=cc.nrocarga
                    left join " . DB_SCHEMA . ".mlo_produtivo p on p.codprodutivo = cc.codprodutivo
                    where cd.statuscarreg='A'
            ");

            $stmt->execute();

            $s_ret = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $ret = ['status' => 200, 'ret' => 'SUCESSO', 'items' => $s_ret];

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function CarregaPendentesCarga($v_nrocarga)
    {

        try {

            $stmt = $this->conn->prepare(
                "select v.nrocarga as NROCARGA,
                        v.Codlinhasepar as CODLINHASEPAR,
                        v.linhasepar as DESCLINHASEPAR,
                        sum(v.volumes) as VOLUMES
                    from table(" . DB_SCHEMA . "." . DB_PKG_CARREG . ".megag_fn_listaentregascarga(:v_nrocarga,'T',0)) v
                    group by v.nrocarga,v.Codlinhasepar,v.linhasepar
                    order by v.codlinhasepar"
            );


            $stmt->bindParam(':v_nrocarga', $v_nrocarga);

            $stmt->execute();

            $s_ret = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $ret = ['status' => 200, 'ret' => 'SUCESSO', 'items' => $s_ret];
            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function FinalizaAuditoria($v_nrocarga, $v_codprodutivo)
    {

        try {

            $s_sfx = '';
            $s_ret = '';
            $s_msg = '';

            $stmt = $this->conn->prepare("declare
                s_sfx varchar2(48);
                s_ret varchar2(48);
                s_msg varchar2(1000);
                
                begin

                    " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_FinalizaAuditoria(
                        :v_nrocarga,
                        :v_codprodutivo,
                        :s_sfx,
                        :s_ret,
                        :s_msg);
                end;");

            $stmt->bindValue(':v_nrocarga', $v_nrocarga);
            $stmt->bindValue(':v_codprodutivo', $v_codprodutivo);

            $stmt->bindParam(':s_sfx', $s_sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_ret', $s_ret, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_msg', $s_msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 254);

            $stmt->fetch(PDO::FETCH_BOUND);

            $stmt->execute();

            $ret = ['status' => 200, 'ret' => $s_ret, 'sfx' => $s_sfx, 'msg' => $s_msg];

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }


    public function ListMotDiverg($v_nrocarga)
    {

        try {

            $stmt = $this->conn->prepare(
                "select 
                    c.nrocarga,
                    c.descricao carga,
                    a.codmotivo,
                    a.motivo,
                    cc.statuscarreg
                from " . DB_SCHEMA . ".megag_motdivergcarga a 
                inner join " . DB_SCHEMA . ".mrl_cargaexped c on c.nrocarga = :v_nrocarga
                inner join " . DB_SCHEMA . ".megag_cargaexp cc on cc.nrocarga = c.nrocarga
                where a.status = 'A' 
                order by a.motivo asc"
            );


            $stmt->bindParam(':v_nrocarga', $v_nrocarga);

            $stmt->execute();

            $s_ret = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $ret = ['status' => 200, 'ret' => 'SUCESSO', 'items' => $s_ret];
            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function CadastradivergenciaPrevencao($v_nrocarga, $i, $v_obsdiverg,$v_nomereduz)
    {
        try {

            $s_sfx = '';
            $s_ret = '';
            $s_msg = '';

            $stmt = $this->conn->prepare("                
                insert into consinco.megag_cargaexpdiverg(
                        nrocarga, 
                        codlinhasepar, 
                        letra, 
                        seqlote, 
                        nroquebra, 
                        seqpessoa, 
                        seqpessoaend, 
                        seqproduto, 
                        qtdembalagem, 
                        qtddiverg, 
                        seqetq, 
                        codmotivo, 
                        observacao, 
                        usuassinatura, 
                        dtaassinatura
                        )values(
                        :v_nrocarga, 
                        null, 
                        null,  
                        null, 
                        null, 
                        null, 
                        null, 
                        null, 
                        null, 
                        null, 
                        null, 
                        :v_motivodiverg, 
                        :v_obsdiverg, 
                        :v_nomereduz, 
                        SYSDATE
                        )");

            $stmt->bindValue(':v_nrocarga', $v_nrocarga);
            $stmt->bindValue(':v_motivodiverg', $i);
            $stmt->bindValue(':v_obsdiverg', $v_obsdiverg);
            $stmt->bindValue(':v_nomereduz', $v_nomereduz);

            $stmt->fetch(PDO::FETCH_BOUND);

            $stmt->execute();

            $ret = ['status' => 200, 'ret' => $s_ret, 'sfx' => $s_sfx, 'msg' => $s_msg];

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }

    public function ValidaConfPrevencao($v_nrocarga,$v_codprodutivo,$v_tipo)
    {

        try {

            $s_sfx = '';
            $s_ret = '';
            $s_msg = '';

            $stmt = $this->conn->prepare("declare
                s_sfx varchar2(48);
                s_ret varchar2(48);
                s_msg varchar2(1000);
                
                begin

                    " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_ControlePrevencao(
                        :v_nrocarga,
                        :v_codprodutivo,
                        :v_tipo,

                        :s_sfx,
                        :s_ret,
                        :s_msg);
                end;");

            $stmt->bindValue(':v_nrocarga', $v_nrocarga);
            $stmt->bindValue(':v_codprodutivo', $v_codprodutivo);
            $stmt->bindValue(':v_tipo', $v_tipo);

            $stmt->bindParam(':s_sfx', $s_sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_ret', $s_ret, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':s_msg', $s_msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 254);

            $stmt->fetch(PDO::FETCH_BOUND);

            $stmt->execute();

            $ret = ['status' => 200, 'ret' => $s_ret, 'sfx' => $s_sfx, 'msg' => $s_msg];

            return $ret;
        } catch (PDOException $e) {

            echo ($e->getMessage());
        }
    }
}
