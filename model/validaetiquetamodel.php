<?php

// require_once('../config/functions.php');
require_once('../config/init_config.php');
class ValidaEtiquetaModel
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    
    public function ValidaEmCarregamento($v_nrocarga)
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
       
                " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_validaEmCarregamento(:v_nrocarga,:s_sfx,:s_ret,:s_msg);
            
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

    public function ValidaEtiqueta($v_nrocarga, $v_codlinhasepar, $v_seqetq, $v_codbarra, $v_codprodutivo, $v_letra)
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
       
                " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_validaEtiqueta(
                :v_nrocarga,
                :v_codlinhasepar,
                :v_seqetq,
                :v_codbarra,
                :v_codprodutivo,
                :v_letra,
                :s_sfx,
                :s_ret,
                :s_msg);
            
            end;");


            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->bindParam(':v_codlinhasepar', $v_codlinhasepar);
            $stmt->bindParam(':v_seqetq', $v_seqetq);
            $stmt->bindParam(':v_codbarra', $v_codbarra);
            $stmt->bindParam(':v_codprodutivo', $v_codprodutivo);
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

    public function ValidaEtiquetaLinha($v_nrocarga, $v_codlinhasepar, $v_seqetq, $v_codbarra, $v_codprodutivo, $v_letra)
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
       
                " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_validaEtiquetaLinha(
                :v_nrocarga,
                :v_codlinhasepar,
                :v_seqetq,
                :v_codbarra,
                :v_codprodutivo,
                :v_letra,
                :s_sfx,
                :s_ret,
                :s_msg);
            
            end;");


            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->bindParam(':v_codlinhasepar', $v_codlinhasepar);
            $stmt->bindParam(':v_seqetq', $v_seqetq);
            $stmt->bindParam(':v_codbarra', $v_codbarra);
            $stmt->bindParam(':v_codprodutivo', $v_codprodutivo);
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

    public function ValidaEtiquetaCodBarra($v_seqetq, $v_codbarra, $v_codprodutivo)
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
       
                " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_validaEtiquetaCodBarra(
                :v_seqetq,
                :v_codbarra,
                :v_codprodutivo,
                :s_sfx,
                :s_ret,
                :s_msg);
            
            end;");

            $stmt->bindParam(':v_seqetq', $v_seqetq);
            $stmt->bindParam(':v_codbarra', $v_codbarra);
            $stmt->bindParam(':v_codprodutivo', $v_codprodutivo);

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

    public function ValidaEtiquetaEanDun($v_nrocarga, $v_seqetq, $v_codbarra, $v_codprodutivo)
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

                    " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_validaEtiquetaEanDun(:v_nrocarga,:v_seqetq,:v_codbarra,:v_codprodutivo,:s_codbarra,:s_sfx,:s_ret,:s_msg);
                
                end;");

            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->bindParam(':v_codprodutivo', $v_codprodutivo);
            $stmt->bindParam(':v_seqetq', $v_seqetq);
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

    public function FrmConferir($v_nrocarga, $v_seqetq, $v_codlinhasepar, $v_codbarra, $v_codprodutivo, $v_letra)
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

                     " . DB_WEBSCHEMA . "." . DB_PKG_CARREGV2 . ".megag_proc_conferenciaetqV2(
                        :v_nrocarga,
                        :v_codprodutivo,
                        :v_seqetq,
                        :v_codbarra,
                        :v_codlinhasepar,
                        :v_letra,
                        :s_sfx,
                        :s_ret,
                        :s_msg);
                
                end;");

            $stmt->bindParam(':v_nrocarga', $v_nrocarga);
            $stmt->bindParam(':v_codprodutivo', $v_codprodutivo);
            $stmt->bindParam(':v_seqetq', $v_seqetq);
            $stmt->bindParam(':v_codbarra', $v_codbarra);
            $stmt->bindParam(':v_codlinhasepar', $v_codlinhasepar);
            $stmt->bindParam(':v_letra', $v_letra);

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
}
