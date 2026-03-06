<?php

require_once('../config/db_connect.php');
require_once('../model/carregamentomodel.php');

class CarregamentoController
{
    private $carregamentoModel;

    public function __construct($conn)
    {
        $this->carregamentoModel = new CarregamentoModel($conn);
    }


    // Inicio

    public function CarregaDoca()
    {
        $v_nrocarga = addslashes(htmlspecialchars($_POST['v_nrocarga']));

        $empresa = $this->carregamentoModel->ConsultaEmpresa($v_nrocarga);

        $resultado = [];

        if ($empresa === null || $empresa === 0) {

            $resultado = [
                'status' => 200,
                'ret' => 'ERRO',
                'msg' => 'Nenhum empresa cadasrada para essa carga verifique!',
                'qtd' => 0
            ];
        } else {

            $resultado = $this->carregamentoModel->CarregaDoca($empresa);
        }

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function ValidarCargaVeiculo()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_nrocarga = addslashes(htmlspecialchars($_POST['v_nrocarga']));
        $v_placaveiculo = addslashes(htmlspecialchars($_POST['v_placaveiculo']));
        $v_placaveiculo = ($v_placaveiculo == '') ? '0' : $v_placaveiculo;
        $v_codprodutivo = $_SESSION['usuario']['codprodutivo'];
        $v_doca = addslashes(htmlspecialchars($_POST['v_doca']));

        if (isset($v_doca) && !empty($v_doca)) {
            $controleCarga = $this->carregamentoModel->AdicionaControleCarga($v_nrocarga, $v_doca);
            if ($controleCarga['ret'] == 'ERRO') {
                header('Content-Type: application/json');
                echo json_encode($controleCarga);
                exit();
            }
        }

        $controle = $this->carregamentoModel->VerificaControleCarga($v_nrocarga);
        if ($controle['ret'] == 'NAOPOSSUI') {
            header('Content-Type: application/json');
            echo json_encode($controle);
            exit();
        }

        $this->carregamentoModel->VerificaStatus($v_codprodutivo);

        $resultado = $this->carregamentoModel->ValidarCargaVeiculo($v_nrocarga, $v_placaveiculo, $v_codprodutivo);

        $transbordo = $this->carregamentoModel->VerificaTransbordo($v_nrocarga);
        if ($transbordo['ret'] == 'ERRO') {
            header('Content-Type: application/json');
            echo json_encode($transbordo);
            exit();
        }

        header('Content-Type: application/json');
        $r = json_encode($resultado);
        echo $r;
        exit();
    }

    public function CarregaLinhaSeparCarga()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_nrocarga = $_SESSION['atividade']['nrocarga'];

        $resultado = $this->carregamentoModel->CarregaLinhaSeparCarga($v_nrocarga);

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function ValidaLinhaSepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $alteraTipoCarregamento = $this->carregamentoModel->TipoCarregamentoALtera();

        if ($alteraTipoCarregamento['ret'] == 'SUCESSO') {

            $v_codprodutivo = $_SESSION['usuario']['codprodutivo'];
            $v_nrocarga = $_SESSION['atividade']['nrocarga'];
            $v_codLinhaSepar = addslashes(htmlspecialchars($_POST['v_codlinhasepar']));

            $resultado = $this->carregamentoModel->ValidaLinhaSepar($v_codprodutivo, $v_nrocarga, $v_codLinhaSepar);

            header('Content-Type: application/json');
            echo json_encode($resultado);
            exit();
        } else {
            $ret = ['status' => 400, 'ret' => 'ERRO', 'sfx' => '', 'message' => 'erro na alteração do tipo Carregamento'];
            echo json_encode($ret);
        }
    }

    public function CarregaLetra()
    {
        $v_nrocarga = $_SESSION['atividade']['nrocarga'];
        $v_codLinhaSepar = $_SESSION['atividade']['codlinhasepar'];

        $resultado = $this->carregamentoModel->CarregaLetra($v_nrocarga, $v_codLinhaSepar);

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function ResumoConferenciaReal()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        if (!isset($_POST['v_letra'])) {
            echo json_encode(['status' => 400, 'message' => 'erro, não foi selecionado a letra', 'color' => 'danger']);
            exit();
        }


        $v_codprodutivo = $_SESSION['usuario']['codprodutivo'];
        $v_nrocarga = $_SESSION['atividade']['nrocarga'];
        $v_codLinhaSepar = $_SESSION['atividade']['codlinhasepar'];
        $v_letra = $_POST['v_letra'];

        $resultado = $this->carregamentoModel->ResumoConferenciaReal($v_codprodutivo, $v_nrocarga, $v_codLinhaSepar, $v_letra);

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function ResumoConferenciaRealT()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_codprodutivo = $_SESSION['usuario']['codprodutivo'];
        $v_nrocarga = $_SESSION['atividade']['nrocarga'];
        $v_codLinhaSepar = $_SESSION['atividade']['codlinhasepar'];

        $resultado = $this->carregamentoModel->ResumoConferenciaRealT($v_codprodutivo, $v_nrocarga, $v_codLinhaSepar);

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function VoltaCarga()
    {
        unset($_SESSION['atividade']['nrocarga']);

        $resultado = [
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Carga completamente carregada'
        ];

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function VoltaConferencia()
    {
        unset($_SESSION['atividade']['codlinhasepar']);

        $resultado = [
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Carga completamente carregada'
        ];

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function DirecionaDivergencia()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_nrocarga = $_SESSION['atividade']['nrocarga'];
        $v_letra = $_POST['v_letra'];
        $_SESSION['atividade']['letra'] = $v_letra;

        if (isset($_SESSION['atividade']['transbordo'])) {
            $transbordo = $this->carregamentoModel->VerificaTransbordo($v_nrocarga);
            if ($transbordo['ret'] == 'ERRO') {
                header('Content-Type: application/json');
                echo json_encode($transbordo);
                exit();
            }
        }

        $resultado = [
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Transbordo verificado',
            'transbordo' => $_SESSION['atividade']['transbordo']
        ];

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function CarregaDivergencia()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_codprodutivo = $_SESSION['usuario']['codprodutivo'];
        $v_nrocarga = $_SESSION['atividade']['nrocarga'];
        $v_codLinhaSepar = $_SESSION['atividade']['codlinhasepar'];
        $v_letra = $_SESSION['atividade']['letra'];

        if (isset($_SESSION['atividade']['transbordo'])) {
            $transbordo = $this->carregamentoModel->VerificaTransbordo($v_nrocarga);
            if ($transbordo['ret'] == 'ERRO') {
                header('Content-Type: application/json');
                echo json_encode($transbordo);
                exit();
            }
        }

        $att = [];

        $resultado = $this->carregamentoModel->CarregaDivergenciaT($v_nrocarga, $v_codprodutivo, $v_codLinhaSepar);

        if (isset($resultado['itens']['clientes']) || count($resultado['itens']['clientes']) > 0) {
            foreach ($resultado['itens']['clientes'] as $p) {
                $att = $this->carregamentoModel->AtualizaLinha($p['NROCARGA'], $v_codprodutivo, $p['CODLINHASEPAR'], $p['LETRA']);
            }
        } else {
            header('Content-Type: application/json');
            echo json_encode(['status' => 400, 'ret' => 'ERRO', 'message' => 'não possui divergências', 'color' => 'danger']);
            exit();
        }

        // removido essa parte abaixo pois o lançamento de divergência será sempre feito da linha inteira de uma vez.
        // 

        // if ($_SESSION['atividade']['transbordo'] == 'S') {
        //     $resultado = $this->carregamentoModel->CarregaDivergenciaT($v_nrocarga, $v_codprodutivo, $v_codLinhaSepar);

        //     if (isset($resultado['itens']['clientes']) || count($resultado['itens']['clientes']) > 0) {
        //         foreach ($resultado['itens']['clientes'] as $p) {
        //             $att = $this->carregamentoModel->AtualizaLinha($p['NROCARGA'], $v_codprodutivo, $p['CODLINHASEPAR'], $p['LETRA']);
        //         }
        //     } else {
        //         header('Content-Type: application/json');
        //         echo json_encode(['status' => 400, 'ret' => 'ERRO', 'message' => 'não possui divergências', 'color' => 'danger']);
        //         exit();
        //     }
        // } else {
        //     $resultado = $this->carregamentoModel->CarregaDivergencia($v_nrocarga, $v_codprodutivo, $v_codLinhaSepar, $v_letra);
        //     if (isset($resultado['itens']['clientes']) || count($resultado['itens']['clientes']) > 0) {
        //         foreach ($resultado['itens']['clientes'] as $p) {
        //             $att =  $this->carregamentoModel->AtualizaLinha($p['NROCARGA'], $v_codprodutivo, $p['CODLINHASEPAR'], $p['LETRA']);
        //         }
        //     } else {
        //         header('Content-Type: application/json');
        //         echo json_encode(['status' => 400, 'ret' => 'ERRO', 'message' => 'não possui divergências', 'color' => 'danger']);
        //         exit();
        //     }
        // }


        // caso dê algum erro na atualização do registro       
        if (isset($att) && count($att) > 0 && $att['ret'] == 'ERRO') {
            header('Content-Type: application/json');
            echo json_encode($att);
            exit();
        }

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function Cadastradivergencia()
    {
        //Valida se foram preenchidos os itens em divergencia
        if (!isset($_POST['v_itemdiverg'])) {

            $ret = ['status' => 400, 'msg' => 'Preencha os itens em divergencia', 'ret' => 'ERRO'];
            echo json_encode($ret);
            exit();
        }

        //Valida os itens em divergencia
        $itensDiverg = array();
        if (isset($_POST['v_itemdiverg'])) {

            //Adiciona os motivos ja tratados dentro de um array
            foreach ($_POST['v_itemdiverg'] as $i) {

                array_push($itensDiverg, filter_var($i, FILTER_UNSAFE_RAW));
            }
        }

        $valor = $_POST['v_obsdiverg'] ?? null;

        $v_obsdiverg = '';

        if (is_null($valor) || trim($valor) === '') {

            $ret = ['status' => 400, 'msg' => 'Preencha uma observação de divergência', 'ret' => 'ERRO'];
            echo json_encode($ret);
            exit();
        } else {
            $v_obsdiverg = filter_var($valor, FILTER_UNSAFE_RAW);
        }

        $v_nrocarga = $_SESSION['atividade']['nrocarga'];
        // $v_nrodoca = $_SESSION['atividade']['nrodoca'];
        $v_codlinhasepar = (isset($_POST['v_codlinhasepar'])) ? filter_var($_POST['v_codlinhasepar'], FILTER_UNSAFE_RAW) : '';

        $v_codprodutivo = $_SESSION['usuario']['codprodutivo'];

        $retornos = [];

        // Grava todas as pendências no banco
        foreach ($itensDiverg as $i) {
            $retornos[] = $this->carregamentoModel->Cadastradivergencia($v_nrocarga, $i, $v_obsdiverg, $v_codprodutivo, $v_codlinhasepar);
        }

        // Conta quantos registros tiveram erro e quantos tiveram sucesso
        $total = count($retornos);
        $erros = count(array_filter($retornos, fn($ret) => $ret['status'] !== 200));
        $sucessos = $total - $erros; // O restante são sucessos

        // Verifica os casos
        if ($erros === $total) {
            $result = ['status' => 400, 'msg' => $retornos[0]['msg'], 'ret' => $retornos[0]['ret'], 'pendencias' => 'houveram ' + $erros + 'não concluídos'];
        } elseif ($sucessos === $total) {
            $result = ['status' => 200, 'msg' => $retornos[0]['msg'], 'ret' => $retornos[0]['ret'], 'pendencias' => 'não houve nenhuma pendência'];
        } else {
            $result = ['status' => 400, 'msg' => $retornos[0]['msg'], 'ret' => $retornos[0]['ret'], 'pendencias' => 'houveram ' + $erros + 'não concluídos'];
        }

        echo json_encode($result);
        exit();
    }

    public function FinalizaCarga()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_nrocarga = $_SESSION['atividade']['nrocarga'];

        $finalizado = $this->carregamentoModel->VerificaLinhaSeparPendente($v_nrocarga);

        if ($finalizado['ret'] == 'SUCESSO') {
            $resultado = $this->carregamentoModel->FinalizaCarga($v_nrocarga);
            header('Content-Type: application/json');
            echo json_encode($resultado);
            exit();
        } else {
            header('Content-Type: application/json');
            echo json_encode($finalizado);
            exit();
        }
    }

    public function VerificaStatus()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_codprodutivo = $_SESSION['usuario']['codprodutivo'];

        $status = $this->carregamentoModel->VerificaStatus($v_codprodutivo);


        header('Content-Type: application/json');
        echo json_encode($status);
        exit();
    }

    // Prevenção

    public function CarregaDivergenciaPrevencao()
    {

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $resultado = $this->carregamentoModel->CarregaDivergenciaPrevencao();

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function DirecionaItensDiverg()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_nrocarga = $_POST['v_nrocarga'] ?? null;
        $v_codprodutivo = $_POST['v_codprodutivo'] ?? null;

        $v_usuarioLogado = $_SESSION['usuario']['codprodutivo'];
        $v_tipo = 'diverg';

        if (empty(trim($v_nrocarga))) {
            return [
                'status' => 400,
                'ret' => 'ERRO',
                'msg' => 'Número da carga inválido'
            ];
        }

        $_SESSION['atividade']['cargaDiverg'] = $v_nrocarga;
        $_SESSION['atividade']['usuarioDiverg'] = $v_codprodutivo;


        $resultado = $this->carregamentoModel->ValidaConfPrevencao($v_nrocarga,$v_usuarioLogado,$v_tipo);

        // $resultado = [
        //     'status' => 200,
        //     'ret' => 'SUCESSO',
        //     'msg' => 'Sucesso'
        // ];

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function CarregaItensDiverg()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_nrocarga = $_SESSION['atividade']['cargaDiverg'];
        $v_codprodutivo =$_SESSION['atividade']['usuarioDiverg'];

        if (empty(trim($v_nrocarga))) {
            return [
                'status' => 400,
                'ret' => 'ERRO',
                'msg' => 'Número da carga inválido'
            ];
        }

        $produtos = $this->carregamentoModel->CarregaItensDiverg($v_nrocarga,$v_codprodutivo);
        $clientes = $this->carregamentoModel->CarregaClienteDiverg($v_nrocarga,$v_codprodutivo);

        $ret['itens'] = array('produtos' => $produtos, 'clientes' => $clientes);

        $resultado  = ['status' => 200, 'ret' => 'sucesso', 'itens' => $ret['itens']];


        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function LiberaConferente()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_nrocarga = $_POST['v_nrocarga'] ?? '';
        $v_codprodutivo = $_POST['v_codprodutivo'] ?? '';
        $v_codprodutivoPrevencao = $_SESSION['usuario']['codprodutivo'];

        if (empty(trim($v_nrocarga))) {
            return [
                'status' => 400,
                'ret' => 'ERRO',
                'msg' => 'Número da carga inválido'
            ];
        }

        $resultado  = $this->carregamentoModel->LiberaConferente($v_nrocarga, $v_codprodutivo, $v_codprodutivoPrevencao);

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function CarregaPendentesPrevencao()
    {

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $resultado = $this->carregamentoModel->CarregaPendentesPrevencao();

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function DirecionaListavolumes()
    {
        

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_codprodutivo = $_SESSION['usuario']['codprodutivo'];
        $v_nrocarga = $_POST['v_nrocarga'] ?? null;
        $v_tipo = 'lacre';

        if (empty(trim($v_nrocarga))) {
            return [
                'status' => 400,
                'ret' => 'ERRO',
                'msg' => 'Número da carga inválido'
            ];
        }

        $_SESSION['atividade']['cargaPendente'] = $v_nrocarga;

        $resultado = $this->carregamentoModel->ValidaConfPrevencao($v_nrocarga,$v_codprodutivo,$v_tipo);

        // $resultado = [
        //     'status' => 200,
        //     'ret' => 'SUCESSO',
        //     'msg' => 'Sucesso'
        // ];

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function CarregaPendentesCarga()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_nrocarga = $_SESSION['atividade']['cargaPendente'];

        $resultado = $this->carregamentoModel->CarregaPendentesCarga($v_nrocarga);

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function FinalizaAuditoria()
    {
        $v_nrocarga = $_SESSION['atividade']['cargaPendente'];
        $v_codprodutivo = $_SESSION['usuario']['codprodutivo']; //produtivo do colaborador da prevenção, logado.
        $v_nomereduz = $_SESSION['usuario']['nomeprodutivo'];

        //Valida os itens em divergencia
        $itensDiverg = array();
        if (isset($_POST['v_itemdiverg'])) {

            //Adiciona os motivos ja tratados dentro de um array
            foreach ($_POST['v_itemdiverg'] as $i) {

                array_push($itensDiverg, filter_var($i, FILTER_UNSAFE_RAW));
            }

            $valor = $_POST['v_obsdiverg'] ?? null;

            $v_obsdiverg = '';

            if (is_null($valor) || trim($valor) === '') {

                $ret = ['status' => 400, 'msg' => 'Preencha uma observação de divergência', 'ret' => 'ERRO'];
                echo json_encode($ret);
                exit();
            } else {
                $v_obsdiverg = filter_var($valor, FILTER_UNSAFE_RAW);
            }

            foreach ($itensDiverg as $i) {
                $retornos[] = $this->carregamentoModel->CadastradivergenciaPrevencao($v_nrocarga, $i, $v_obsdiverg,$v_nomereduz);
            }

            
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        

        if (empty(trim($v_nrocarga))) {
            return [
                'status' => 400,
                'ret' => 'ERRO',
                'msg' => 'Número da carga inválido'
            ];
        }

        $resultado  = $this->carregamentoModel->FinalizaAuditoria($v_nrocarga, $v_codprodutivo);

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }

    public function ListMotDiverg()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_nrocarga = $_SESSION['atividade']['cargaPendente'];

        $resultado  = $this->carregamentoModel->ListMotDiverg($v_nrocarga);

        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit();
    }
}

if (isset($_POST['action']) && $_POST['action'] == 'CarregaDoca') {
    $controller = new CarregamentoController($conn);
    $controller->CarregaDoca();
}


if (isset($_POST['action']) && $_POST['action'] == 'ValidarCargaVeiculo') {
    $controller = new CarregamentoController($conn);
    $controller->ValidarCargaVeiculo();
}

if (isset($_POST['action']) && $_POST['action'] == 'CarregaLinhaSeparCarga') {
    $controller = new CarregamentoController($conn);
    $controller->CarregaLinhaSeparCarga();
}

if (isset($_POST['action']) && $_POST['action'] == 'ValidaLinhaSepar') {
    $controller = new CarregamentoController($conn);
    $controller->ValidaLinhaSepar();
}

if (isset($_POST['action']) && $_POST['action'] == 'ResumoConferenciaReal') {
    $controller = new CarregamentoController($conn);
    $controller->ResumoConferenciaReal();
}

if (isset($_POST['action']) && $_POST['action'] == 'ResumoConferenciaRealT') {
    $controller = new CarregamentoController($conn);
    $controller->ResumoConferenciaRealT();
}

if (isset($_POST['action']) && $_POST['action'] == 'VoltaCarga') {
    $controller = new CarregamentoController($conn);
    $controller->VoltaCarga();
}

if (isset($_POST['action']) && $_POST['action'] == 'VoltaConferencia') {
    $controller = new CarregamentoController($conn);
    $controller->VoltaConferencia();
}

if (isset($_POST['action']) && $_POST['action'] == 'CarregaLetra') {
    $controller = new CarregamentoController($conn);
    $controller->CarregaLetra();
}

if (isset($_POST['action']) && $_POST['action'] == 'DirecionaDivergencia') {
    $controller = new CarregamentoController($conn);
    $controller->DirecionaDivergencia();
}

if (isset($_POST['action']) && $_POST['action'] == 'CarregaDivergencia') {
    $controller = new CarregamentoController($conn);
    $controller->CarregaDivergencia();
}

if (isset($_POST['v_acao']) && $_POST['v_acao'] == 'frmFinalizar') {
    $controller = new CarregamentoController($conn);
    $controller->Cadastradivergencia();
}

if (isset($_POST['action']) && $_POST['action'] == 'FinalizaCarga') {
    $controller = new CarregamentoController($conn);
    $controller->FinalizaCarga();
}

if (isset($_POST['action']) && $_POST['action'] == 'VerificaStatus') {
    $controller = new CarregamentoController($conn);
    $controller->VerificaStatus();
}

if (isset($_POST['action']) && $_POST['action'] == 'CarregaDivergenciaPrevencao') {
    $controller = new CarregamentoController($conn);
    $controller->CarregaDivergenciaPrevencao();
}

if (isset($_POST['action']) && $_POST['action'] == 'DirecionaItensDiverg') {
    $controller = new CarregamentoController($conn);
    $controller->DirecionaItensDiverg();
}

if (isset($_POST['action']) && $_POST['action'] == 'CarregaItensDiverg') {
    $controller = new CarregamentoController($conn);
    $controller->CarregaItensDiverg();
}

if (isset($_POST['action']) && $_POST['action'] == 'LiberaConferente') {
    $controller = new CarregamentoController($conn);
    $controller->LiberaConferente();
}

if (isset($_POST['action']) && $_POST['action'] == 'CarregaPendentesPrevencao') {
    $controller = new CarregamentoController($conn);
    $controller->CarregaPendentesPrevencao();
}

if (isset($_POST['action']) && $_POST['action'] == 'DirecionaListavolumes') {
    $controller = new CarregamentoController($conn);
    $controller->DirecionaListavolumes();
}

if (isset($_POST['action']) && $_POST['action'] == 'CarregaPendentesCarga') {
    $controller = new CarregamentoController($conn);
    $controller->CarregaPendentesCarga();
}

if (isset($_POST['action']) && $_POST['action'] == 'FinalizaAuditoria') {
    $controller = new CarregamentoController($conn);
    $controller->FinalizaAuditoria();
}

if (isset($_POST['action']) && $_POST['action'] == 'ListMotDiverg') {
    $controller = new CarregamentoController($conn);
    $controller->ListMotDiverg();
}
