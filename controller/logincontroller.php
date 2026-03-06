<?php
require_once('../config/db_connect.php');
require_once('../model/loginmodel.php');

class LoginController {
    private $loginModel;

    public function __construct($conn) {
        $this->loginModel = new LoginModel($conn);
    }

    public function validarProdutivo() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 400, 'message' => 'Requisição inválida', 'color' => 'danger']);
            exit();
        }

        $v_acao = filter_var($_POST['v_acao'], FILTER_UNSAFE_RAW);

        if ($v_acao == 'produtivo') {
            $v_codprodutivo = htmlspecialchars($_POST['v_codprodutivo']);
            $resultado = $this->loginModel->ValidarProdutivo($v_codprodutivo);

            header('Content-Type: application/json');
            echo json_encode($resultado);
            exit();
        } elseif ($v_acao == 'senha') {
            $v_codprodutivo = htmlspecialchars($_POST['v_codprodutivo']);
            $v_nroempresa = htmlspecialchars($_POST['v_nroempresa']);
            $v_senha = htmlspecialchars($_POST['v_senha']);

            $resultado = $this->loginModel->ValidarSenha($v_codprodutivo, $v_nroempresa, $v_senha);
            $this->loginModel->ConsultaProdutivo($v_codprodutivo);

            header('Content-Type: application/json');
            echo json_encode($resultado);
            exit();
        } else {
            echo json_encode(['status' => 400, 'message' => 'Ação inválida', 'color' => 'danger']);
            exit();
        }
    }
}

// Verifica se a requisição veio via AJAX e instância a controller
if (isset($_POST['action']) && $_POST['action'] == 'validarProdutivo') {
    $controller = new LoginController($conn);
    $controller->validarProdutivo();
}
