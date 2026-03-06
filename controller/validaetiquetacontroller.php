<?php

require_once('../config/db_connect.php');
require_once('../model/validaetiquetamodel.php');

class ValidaEtiquetaController
{
    private $validaEtiquetaModel;

    public function __construct($conn)
    {
        $this->validaEtiquetaModel = new ValidaEtiquetaModel($conn);
    }

    private function retornaJson($dados)
    {
        header('Content-Type: application/json');
        echo json_encode($dados);
        exit();
    }


    // esse método é reponsável de realizar a validação da etiqueta e impedir que o processo pule alguma etapa na conferência da mesma

    public function FrmConferir()
    {
        $v_nrocarga = $_SESSION['atividade']['nrocarga'];
        $v_seqetq = filter_var($_POST['v_seqetq'], FILTER_SANITIZE_NUMBER_INT);
        $v_codlinhasepar = filter_var($_POST['v_codlinhasepar'], FILTER_UNSAFE_RAW);
        $v_codbarra = filter_var($_POST['v_codbarra'], FILTER_SANITIZE_NUMBER_INT);
        $v_codprodutivo = $_SESSION['usuario']['codprodutivo'];
        $v_letra = $_POST['v_letra'];

        //inica a linha de separação caso não esteja iniciado
        // $this->validaEtiquetaModel->iniciaLinha($v_nrocarga, $v_codlinhasepar, $v_letra);
        

        //primeira validação, valida o status da carga se a mesma ainda esta em carregamento
        $validaCarr = $this->validaEtiquetaModel->ValidaEmCarregamento($v_nrocarga);
        if ($validaCarr['ret'] == 'ERRO') {
            $this->retornaJson($validaCarr);
            return;
        }

        //faz as validações basicas da etiqueta, validando se a mesma foi cancelada, existe etc... 

        $validaEtiqueta = $this->validaEtiquetaModel->ValidaEtiqueta($v_nrocarga, $v_codlinhasepar, $v_seqetq, $v_codbarra, $v_codprodutivo, $v_letra);
        if ($validaEtiqueta['ret'] == 'ERRO') {
            $this->retornaJson($validaEtiqueta);
            return;
        }

        //validação das etiquetas para identificar caso esteja sendo conferida uma etiqueta fora da linha de conferencia atual 
        $validaEtiquetaLinha = $this->validaEtiquetaModel->ValidaEtiquetaLinha($v_nrocarga, $v_codlinhasepar, $v_seqetq, $v_codbarra, $v_codprodutivo, $v_letra);
        if ($validaEtiquetaLinha['ret'] == 'ERRO') {
            $this->retornaJson($validaEtiquetaLinha);
            return;
        }

        //Valida se o codigo de barra foi preenchido e solicita que seja enviado, no caso de algumas linhas de separação
        // não é necessário codigo de barras então ele avança o processo de conferência
        $validaEtiquetaCodBarra = $this->validaEtiquetaModel->ValidaEtiquetaCodBarra($v_seqetq, $v_codbarra, $v_codprodutivo);
        if ($validaEtiquetaCodBarra['ret'] == 'ERROCODBARRA') {
            $this->retornaJson($validaEtiquetaCodBarra);
            return;
        }

        //Valida Ean/DUN da etiqueta para prosseguir na conferência
        $validaEtiquetaEanDun = $this->validaEtiquetaModel->ValidaEtiquetaEanDun($v_nrocarga, $v_seqetq, $v_codbarra, $v_codprodutivo);
        if ($validaEtiquetaEanDun['ret'] == 'ERROCODBARRA') {
            $this->retornaJson($validaEtiquetaEanDun);
            return;
        }

        //agora sim, depois de todas as validações serem concluídas prosseguimos no processo de conferência
        $resultado = $this->validaEtiquetaModel->FrmConferir($v_nrocarga, $v_seqetq, $v_codlinhasepar, $v_codbarra, $v_codprodutivo, $v_letra);
        if ($resultado['ret'] == 'ERRO') {
            $this->retornaJson($resultado);
            return;
        }

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }
}

if (isset($_POST['action']) && $_POST['action'] == 'FrmConferir') {
    $controller = new ValidaEtiquetaController($conn);
    $controller->FrmConferir();
}
