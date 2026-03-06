<?php

require_once('../config/init_config.php');

class LoginModel
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function validarProdutivo($codProdutivo)
    {
        $ip = fnIpAddr();
        $instanceId = '1';
        $commit = 'S';

        try {
            $stmt = $this->conn->prepare("
            DECLARE
                psstatuslog VARCHAR2(32);
                pstipo VARCHAR2(48);
                psmsg VARCHAR2(1000);
                psidsession VARCHAR2(32);
                pncodprodutivo VARCHAR2(32);
                pnnroempresa VARCHAR2(16);
                psnomereduzprodutivo VARCHAR2(64);
                psexigesenha VARCHAR2(1);
                psindpmtdebug VARCHAR2(1);
            BEGIN
                SELECT sys_context('userenv','sessionid') INTO psidsession FROM dual;
            
                " . DB_SCHEMA . ".pkg_geral_coletorwireless.sp_valida_produtivo(
                    :codProdutivo, :ip,'00-1A-2B-3C-4D-5E', psidsession, :instanceId, :commit, 
                    :pncodprodutivo, :pnnroempresa, :psnomereduzprodutivo, 
                    :psexigesenha, :psindpmtdebug, :psstatuslog, :pstipo, :psmsg
                );
            END;
        ");

            // Variáveis de saída
            $pncodprodutivo = '';
            $pnnroempresa = '';
            $psnomereduzprodutivo = '';
            $psexigesenha = '';
            $psindpmtdebug = '';
            $pstipo = '';
            $psstatuslog = '';
            $psmsg = '';

            // Bind dos parâmetros
            $stmt->bindParam(':codProdutivo', $codProdutivo, PDO::PARAM_STR);
            $stmt->bindParam(':ip', $ip, PDO::PARAM_STR);
            $stmt->bindParam(':instanceId', $instanceId, PDO::PARAM_STR);
            $stmt->bindParam(':commit', $commit, PDO::PARAM_STR);
            $stmt->bindParam(':pncodprodutivo', $pncodprodutivo, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':pnnroempresa', $pnnroempresa, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 16);
            $stmt->bindParam(':psnomereduzprodutivo', $psnomereduzprodutivo, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 64);
            $stmt->bindParam(':psexigesenha', $psexigesenha, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 1);
            $stmt->bindParam(':psindpmtdebug', $psindpmtdebug, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 1);
            $stmt->bindParam(':pstipo', $pstipo, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':psstatuslog', $psstatuslog, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':psmsg', $psmsg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 1000);

            $stmt->execute();

            if ($pstipo !== 'ERRO') {
                $pstipo = 'SUCESSO';
                $psmsg = 'Produtivo encontrado';
            }

            // Se não exige senha, cria a sessão direto
            if ($psexigesenha === 'N') {
                $_SESSION['sessao']['site'] = 'coletor_megag';
                $_SESSION['sessao']['logado'] = 'S';
                $_SESSION['sessao']['hash'] = password_hash($pncodprodutivo, PASSWORD_BCRYPT);
                $_SESSION['sessao']['ultimaAcao'] = time();

                $_SESSION['usuario']['codprodutivo'] = $pncodprodutivo;
                $_SESSION['usuario']['nroempresa'] = $pnnroempresa;
                $_SESSION['usuario']['nomeprodutivo'] = $psnomereduzprodutivo;
                $_SESSION['usuario']['exigesenha'] = $psexigesenha;

                return [
                    'status' => 200,
                    'message' => '#LOGIN001 Produtivo encontrado',
                    'logado' => 'S',
                    'color' => 'success',
                    'itens' => [
                        'pstipo' => 'SUCESSO',
                        'psmsg' => 'Produtivo encontrado',
                        'logado' => 'S'
                    ]
                ];
            }

            // Se exige senha, só salva as informações na sessão e define logado como 'N'
            $_SESSION['sessao']['site'] = 'coletor_megag';
            $_SESSION['sessao']['logado'] = 'N';
            $_SESSION['sessao']['hash'] = password_hash($pncodprodutivo, PASSWORD_BCRYPT);
            $_SESSION['sessao']['ultimaAcao'] = time();

            $_SESSION['usuario']['codprodutivo'] = $pncodprodutivo;
            $_SESSION['usuario']['nroempresa'] = $pnnroempresa;
            $_SESSION['usuario']['nomeprodutivo'] = $psnomereduzprodutivo;
            $_SESSION['usuario']['exigesenha'] = $psexigesenha;

            return [
                'status' => 200,
                'message' => '#LOGIN001 Produtivo encontrado',
                'logado' => 'N',
                'color' => 'success',
                'itens' => [
                    'pncodprodutivo' => $pncodprodutivo,
                    'pnnroempresa' => $pnnroempresa,
                    'psnomereduzprodutivo' => $psnomereduzprodutivo,
                    'psexigesenha' => $psexigesenha,
                    'psindpmtdebug' => $psindpmtdebug,
                    'pstipo' => $pstipo,
                    'psmsg' => $psmsg,
                    'logado' => 'N'
                ]
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'message' => 'Erro ao validar produtivo: ' . $e->getMessage(),
                'color' => 'danger'
            ];
        }
    }


    public function validarSenha($codProdutivo, $nroEmpresa, $senha)
    {
        $ehPrevencao = $this->ConsultaPrevencao($codProdutivo);

        if (empty($senha)) {
            return [
                'status' => 400,
                'message' => '#LOGIN001 #2 Preencha o campo SENHA',
                'color' => 'danger'
            ];
        }

        try {
            $stmt = $this->conn->prepare("
            DECLARE
                psstatuslog VARCHAR2(32);
                pstipo VARCHAR2(100);
                psmsg VARCHAR2(100);
            BEGIN
                " . DB_SCHEMA . ".pkg_geral_coletorwireless.sp_valida_senhaprodutivo(
                    :codProdutivo, :nroEmpresa, consinco.pkg_c5seguranca.Codificar(:senha), 
                    :psstatuslog, :pstipo, :psmsg
                );
            END;
        ");

            // Variáveis de saída
            $pstipo = '';
            $psstatuslog = '';
            $psmsg = '';

            $stmt->bindParam(':codProdutivo', $codProdutivo, PDO::PARAM_STR);
            $stmt->bindParam(':nroEmpresa', $nroEmpresa, PDO::PARAM_STR);
            $stmt->bindParam(':senha', $senha, PDO::PARAM_STR);
            $stmt->bindParam(':pstipo', $pstipo, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 100);
            $stmt->bindParam(':psstatuslog', $psstatuslog, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->bindParam(':psmsg', $psmsg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 100);

            $stmt->execute();

            // Se a senha for validada com sucesso, atualiza a sessão
            if ($pstipo !== 'ERRO') {
                $_SESSION['sessao']['logado'] = 'S';
                $_SESSION['sessao']['ultimaAcao'] = time();

                return [
                    'status' => 200,
                    'message' => '#LOGIN001 Produtivo encontrado',
                    'color' => 'success',
                    'itens' => [
                        'pstipo' => 'SUCESSO',
                        'psmsg' => 'Senha validada',
                        'prevencao' => $ehPrevencao
                    ]
                ];
            }

            return [
                'status' => 200,
                'message' => '#LOGIN001 Erro ao validar senha',
                'color' => 'danger',
                'itens' => [
                    'pstipo' => $pstipo,
                    'psmsg' => $psmsg,
                    'prevencao' => $ehPrevencao
                ]
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'message' => 'Erro ao validar senha: ' . $e->getMessage(),
                'color' => 'danger'
            ];
        }
    }

    public function ConsultaPrevencao($codProdutivo)
    {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM " . DB_WEBSCHEMA . ".megag_APP_UsuarioPrevencao xx WHERE xx.ativo = 1 AND xx.codprodutivo = :codProdutivo");
            $stmt->bindParam(':codProdutivo', $codProdutivo, PDO::PARAM_STR);
            $stmt->execute();

            // Verifica se existe algum resultado
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            // Retorna true se encontrar o registro, false se não encontrar
            return $result ? true : false;
        } catch (PDOException $e) {
            // Se houver erro na consulta, retorna false
            return false;
        }
    }

    public function ConsultaProdutivo($codprodutivo)
    {
        $stmt3 = $this->conn->prepare("select * from consinco.mlo_produtivo p where p.codprodutivo= :v_codprodutivo");

        $stmt3->bindParam(':v_codprodutivo', $codprodutivo);

        $stmt3->execute();

        $nomeCompleto = $stmt3->fetch(PDO::FETCH_ASSOC);

        if ($nomeCompleto) {
            $_SESSION['usuario']['nomecompleto'] = $nomeCompleto['PRODUTIVO'];
        }
    }
}
