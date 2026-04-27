<?php
require_once(__DIR__ . '/../config/db_connect.php');
require_once(__DIR__ . '/../model/confseparmodel.php');
require_once(__DIR__ . '/../config/confsepar_logger.php');

class ConfseparController
{
    private PDO $conn;
    private ConfseparModel $model;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
        $this->model = new ConfseparModel($conn);
        if (!isset($_SESSION))
            session_start();
    }

    private function json(array $payload): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
        exit();
    }

    /**
     * Exec da proc_le_mapa (etiqueta cliente) com OUTs adicionais
     */
    private function execProcLeMapa(string $plsql, array $bindIn = []): array
    {
        try {
            // OUT contexto
            $o_nrocarga = null;
            $o_seqlote = null;
            $o_nroquebra = null;
            $o_coddepositante = null;

            // OUT padrão
            $sfx = '';
            $ico = '';
            $tiporet = '';
            $msg = '';

            $stmt = $this->conn->prepare($plsql);

            // IN
            foreach ($bindIn as $k => $v) {
                if (is_int($v))
                    $stmt->bindValue($k, $v, PDO::PARAM_INT);
                else
                    $stmt->bindValue($k, (string) $v, PDO::PARAM_STR);
            }

            // OUT adicionais (NUMBER)
            $stmt->bindParam(':o_nrocarga', $o_nrocarga, PDO::PARAM_INT | PDO::PARAM_INPUT_OUTPUT);
            $stmt->bindParam(':o_seqlote', $o_seqlote, PDO::PARAM_INT | PDO::PARAM_INPUT_OUTPUT);
            $stmt->bindParam(':o_nroquebra', $o_nroquebra, PDO::PARAM_INT | PDO::PARAM_INPUT_OUTPUT);
            $stmt->bindParam(':o_coddepositante', $o_coddepositante, PDO::PARAM_INT | PDO::PARAM_INPUT_OUTPUT);

            // OUT padrão
            $stmt->bindParam(':s_sfx', $sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_ico', $ico, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_tiporet', $tiporet, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 5);
            $stmt->bindParam(':s_msg', $msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 2000);

            $stmt->execute();

            $ok = (strtoupper(trim($tiporet)) === 'S');

            return [
                'status' => $ok ? 200 : 400,
                'ret' => $ok ? 'SUCESSO' : 'ERRO',
                'tiporet' => $tiporet ?: ($ok ? 'S' : 'E'),
                'sfx' => $sfx ?: ($ok ? 'success' : 'error'),
                'ico' => $ico ?: ($ok ? 'success' : 'warning'),
                'msg' => $msg ?: ($ok ? 'OK' : 'Falha ao ler mapa'),

                // contexto retornado
                'mapa' => [
                    'nrocarga' => $o_nrocarga,
                    'seqlote' => $o_seqlote,
                    'nroquebra' => $o_nroquebra,
                    'coddepositante' => $o_coddepositante,
                ],
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'tiporet' => 'E',
                'sfx' => 'error',
                'ico' => 'danger',
                'msg' => $e->getMessage(),
            ];
        }
    }

    /**
     * Exec de procedure PL/SQL com OUT params padrão (s_sfx/s_ico/s_tiporet/s_msg)
     */
    private function execProcOut(string $plsql, array $bindIn = []): array
    {
        try {
            $sfx = '';
            $ico = '';
            $tiporet = '';
            $msg = '';

            $stmt = $this->conn->prepare($plsql);

            // IN
            foreach ($bindIn as $k => $v) {
                // $k deve vir com ":" (ex: :v_nrocarga)
                if (is_int($v)) {
                    $stmt->bindValue($k, $v, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($k, (string) $v, PDO::PARAM_STR);
                }
            }

            // OUT padrão
            $stmt->bindParam(':s_sfx', $sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_ico', $ico, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_tiporet', $tiporet, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 5);
            $stmt->bindParam(':s_msg', $msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 2000);

            $stmt->execute();

            $ok = (strtoupper(trim($tiporet)) === 'S');

            return [
                'status' => $ok ? 200 : 400,
                'ret' => $ok ? 'SUCESSO' : 'ERRO',
                'tiporet' => $tiporet ?: ($ok ? 'S' : 'E'),
                'sfx' => $sfx ?: ($ok ? 'success' : 'error'),
                'ico' => $ico ?: ($ok ? 'success' : 'warning'),
                'msg' => $msg ?: ($ok ? 'OK' : 'Falha ao executar procedure'),
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'tiporet' => 'E',
                'sfx' => 'error',
                'ico' => 'danger',
                'msg' => $e->getMessage(),
            ];
        }
    }

    /**
     * Executa function que retorna SYS_REFCURSOR
     * Observação: PDO_OCI suporta bind de cursor via PDO::PARAM_STMT em muitos ambientes.
     */
    private function fetchRefCursor(string $plsql, array $bindIn = []): array
    {
        try {
            $rc = null;

            $stmt = $this->conn->prepare($plsql);

            foreach ($bindIn as $k => $v) {
                if (is_int($v))
                    $stmt->bindValue($k, $v, PDO::PARAM_INT);
                else
                    $stmt->bindValue($k, (string) $v, PDO::PARAM_STR);
            }

            // Cursor OUT
            $stmt->bindParam(':rc', $rc, PDO::PARAM_STMT);
            $stmt->execute();

            // Executa cursor e coleta
            if ($rc instanceof PDOStatement) {
                $rc->execute();
                $rows = $rc->fetchAll(PDO::FETCH_ASSOC);
            } else {
                // fallback
                $rows = [];
            }

            return [
                'status' => 200,
                'ret' => 'SUCESSO',
                'qtd' => count($rows),
                'itens' => $rows,
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'msg' => $e->getMessage(),
            ];
        }
    }

    // ============================================================
    // ======== GS1 (Fornecedor) - Consulta e Conferência ====
    // ============================================================

    /**
     * Consulta GS1 (proc_consulta_gs1)
     * Depende do contexto salvo em $_SESSION['confsepar']['mapa']
     */
    public function ConsultaGs1Confsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        if (!isset($_SESSION))
            session_start();

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        if ($nrocarga <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida (carga não definida)']);
        }

        $mapa = $_SESSION['confsepar']['mapa'] ?? null;
        if (!is_array($mapa) || (int) ($mapa['nrocarga'] ?? 0) <= 0) {
            $this->json([
                'status' => 400,
                'ret' => 'ERRO',
                'msg' => 'Leia primeiro a etiqueta do cliente (mapa) para carregar o contexto (lote/quebra/depositante).'
            ]);
        }

        $gs1 = trim((string) ($_POST['gs1'] ?? ''));
        if ($gs1 === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'GS1 não informado']);
        }

        // garante que o contexto é da mesma carga da sessão
        $mapaCarga = (int) ($mapa['nrocarga'] ?? 0);
        if ($mapaCarga !== $nrocarga) {
            $this->json([
                'status' => 400,
                'ret' => 'ERRO',
                'msg' => 'Mapa em sessão pertence à carga ' . $mapaCarga . ', porém sua sessão está na carga ' . $nrocarga . '. Releia o mapa.'
            ]);
        }

        $seqlote = (int) ($mapa['seqlote'] ?? 0);
        $nroquebra = (int) ($mapa['nroquebra'] ?? 0);
        $coddepositante = (int) ($mapa['coddepositante'] ?? 0);

        if ($seqlote <= 0 || $nroquebra < 0 || $coddepositante <= 0) {
            $this->json([
                'status' => 400,
                'ret' => 'ERRO',
                'msg' => 'Contexto do mapa incompleto (seqlote/nroquebra/coddepositante). Releia o mapa.'
            ]);
        }

        $ret = $this->model->ConsultaGs1($nrocarga, $seqlote, $nroquebra, $coddepositante, $gs1);

        confsepar_log_event($nrocarga, 'CONSULTA_GS1', [
            'gs1' => $gs1,
            'seqlote' => $seqlote,
            'nroquebra' => $nroquebra,
            'coddepositante' => $coddepositante,
            'ret' => $ret['ret'] ?? '',
            'msg' => $ret['msg'] ?? '',
        ]);

        $this->json($ret);
    }

    public function ConsultaQrGs1Confsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        if (!isset($_SESSION))
            session_start();

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        if ($nrocarga <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida (carga não definida)']);
        }

        $codprodutivo = (int) ($_SESSION['usuario']['codprodutivo'] ?? 0);

        $seqcontroletq = (int) ($_POST['seqcontroletq'] ?? 0);
        $gs1 = trim((string) ($_POST['gs1'] ?? ''));
        $seqlote = (int) ($_POST['seqlote'] ?? 0);
        $nroquebra = (int) ($_POST['nroquebra'] ?? 0);

        if ($seqcontroletq <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Etiqueta Cliente inválida.']);
        }

        if ($gs1 === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Etiqueta GS1 não informada.']);
        }

        $ret = $this->model->ConsultaQrGs1($nrocarga, $seqlote, $nroquebra, $seqcontroletq, $gs1, $codprodutivo);

        confsepar_log_event($nrocarga, 'CONSULTA_QR_GS1', [
            'seqcontroletq' => $seqcontroletq,
            'gs1' => $gs1,
            'codprodutivo' => $codprodutivo,
            'ret' => $ret['ret'] ?? '',
            'msg' => $ret['msg'] ?? '',
        ]);

        $this->json($ret);
    }

    /**
     * Confere GS1 (proc_confere_gs1)
     * Valida GS1 + grava item (via proc_confere_item interno na PKG)
     */
    public function ConfereGs1Confsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        if (!isset($_SESSION))
            session_start();

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $codprodutivo = (int) ($_SESSION['usuario']['codprodutivo'] ?? 0);

        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Carga não definida na sessão (confsepar)']);
        }
        if ($codprodutivo <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida. Faça login novamente.']);
        }

        // letra = codlinhasepar string
        $letra = trim((string) ($_POST['letra'] ?? ''));
        if ($letra === '')
            $letra = trim((string) ($_POST['codlinhasepar'] ?? ''));
        if ($letra === '')
            $letra = trim((string) ($_SESSION['confsepar']['letra'] ?? ''));
        if ($letra === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Letra/Linha não informada']);
        }

        $mapa = $_SESSION['confsepar']['mapa'] ?? null;
        if (!is_array($mapa) || (int) ($mapa['nrocarga'] ?? 0) <= 0) {
            $this->json([
                'status' => 400,
                'ret' => 'ERRO',
                'msg' => 'Leia primeiro a etiqueta do cliente (mapa) para carregar o contexto (lote/quebra/depositante).'
            ]);
        }

        $mapaCarga = (int) ($mapa['nrocarga'] ?? 0);
        if ($mapaCarga !== $nrocarga) {
            $this->json([
                'status' => 400,
                'ret' => 'ERRO',
                'msg' => 'Mapa em sessão pertence à carga ' . $mapaCarga . ', porém sua sessão está na carga ' . $nrocarga . '. Releia o mapa.'
            ]);
        }

        $seqlote = (int) ($mapa['seqlote'] ?? 0);
        $nroquebra = (int) ($mapa['nroquebra'] ?? 0);
        $coddepositante = (int) ($mapa['coddepositante'] ?? 0);

        $gs1 = trim((string) ($_POST['gs1'] ?? ''));
        if ($gs1 === '') {
            // compat: se o front mandar "etiqueta" como antes
            $gs1 = trim((string) ($_POST['etiqueta'] ?? ''));
        }
        if ($gs1 === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Etiqueta GS1 não informada']);
        }

        /**
         * Normalização robusta de decimal pt-BR para evitar ORA-06502:
         * - aceita "2,485" e "2.485"
         * - aceita "1.234,567" (remove milhar e padroniza decimal)
         * - remove espaços/NBSP
         * - valida formato numérico
         * - envia como string com ponto e 3 casas: "2.485"
         */
        $rawPeso = $_POST['peso'] ?? null;
        $pesoStr = null;
        if ($rawPeso !== null) {
            $v = trim((string) $rawPeso);
            if ($v !== '') {
                $v = str_replace([" ", "\u{00A0}"], '', $v); // espaço normal e NBSP
                $v = str_replace('.', '', $v);              // remove separador de milhar
                $v = str_replace(',', '.', $v);             // decimal -> ponto

                if (preg_match('/^-?\d+(\.\d+)?$/', $v)) {
                    $pesoStr = number_format((float) $v, 3, '.', ''); // "2.485"
                }
            }
        }

        $rawQtd = $_POST['qtd'] ?? 0;
        $qtd = 0;
        if ($rawQtd !== null) {
            $q = trim((string) $rawQtd);
            if ($q !== '') {
                $q = preg_replace('/[^\d\-]/', '', $q); // remove qualquer lixo
                if ($q !== '' && $q !== '-') {
                    $qtd = (int) $q;
                }
            }
        }

        if ($pesoStr === null || (float) $pesoStr <= 0) {
            $this->json([
                'status' => 400,
                'ret' => 'ERRO',
                'msg' => 'Peso informado inválido',
                'debug' => [
                    'peso_raw' => $rawPeso,
                    'peso_norm' => $pesoStr
                ]
            ]);
        }
        if ($qtd <= 0)
            $qtd = 1;

        // IMPORTANTE: passe peso como STRING já normalizada ("2.485") para o Model
        $peso = $pesoStr;

        $resultado = $this->model->ConfereGs1(
            $nrocarga,
            $seqlote,
            $nroquebra,
            $coddepositante,
            $letra,
            $gs1,
            $codprodutivo,
            $peso, // string "2.485"
            $qtd
        );

        confsepar_log_event($nrocarga, 'CONFERE_GS1', [
            'letra' => $letra,
            'codlinhasepar' => (int) $letra,
            'gs1' => $gs1,
            'peso' => $peso,
            'qtd' => $qtd,
            'seqlote' => $seqlote,
            'nroquebra' => $nroquebra,
            'coddepositante' => $coddepositante,
            'ret' => $resultado['ret'] ?? '',
            'msg' => $resultado['msg'] ?? '',
        ]);

        $this->json($resultado);
    }

    // ============================================================
    // ===================== SEU CÓDIGO ORIGINAL ===================
    // ============================================================

    public function LeMapaConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        if (!isset($_SESSION))
            session_start();

        $nrocarga_sessao = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        if ($nrocarga_sessao <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida (carga não definida)']);
        }

        // IMPORTANTÍSSIMO: NÃO CASTAR PARA INT. TEM QUE SER STRING.
        $codmapa = trim((string) ($_POST['codmapa'] ?? ''));

        if ($codmapa === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Informe/escaneie a etiqueta do cliente (mapa).']);
        }

        $ret = $this->model->LeMapa($codmapa);

        // Se a PROC retornou sucesso, valida se a carga retornada bate com a carga da sessão
        if (isset($ret['tiporet']) && strtoupper((string) $ret['tiporet']) === 'S') {
            $o_nrocarga = (int) ($ret['o_nrocarga'] ?? 0);

            if ($o_nrocarga <= 0) {
                $ret['status'] = 400;
                $ret['ret'] = 'ERRO';
                $ret['tiporet'] = 'E';
                $ret['sfx'] = 'error';
                $ret['ico'] = 'danger';
                $ret['msg'] = 'Mapa OK, porém a PROC não retornou nrocarga.';
                $this->json($ret);
            }

            if ($o_nrocarga !== $nrocarga_sessao) {
                $ret['status'] = 400;
                $ret['ret'] = 'ERRO';
                $ret['tiporet'] = 'E';
                $ret['sfx'] = 'error';
                $ret['ico'] = 'danger';
                $ret['msg'] = 'Mapa pertence à carga ' . $o_nrocarga . ', porém sua sessão está na carga ' . $nrocarga_sessao . '.';
                $this->json($ret);
            }

            // Guarda o contexto do mapa na sessão (se você quiser usar depois)
            $_SESSION['confsepar']['mapa'] = [
                'codmapa' => $codmapa,
                'nrocarga' => (int) ($ret['o_nrocarga'] ?? 0),
                'seqlote' => (int) ($ret['o_seqlote'] ?? 0),
                'nroquebra' => (int) ($ret['o_nroquebra'] ?? 0),
                'coddepositante' => (int) ($ret['o_coddepositante'] ?? 0),
                'ts' => time()
            ];

            confsepar_log_event($nrocarga_sessao, 'LE_MAPA_OK', [
                'codmapa' => $codmapa,
                'nrocarga' => $ret['o_nrocarga'] ?? null,
                'seqlote' => $ret['o_seqlote'] ?? null,
                'nroquebra' => $ret['o_nroquebra'] ?? null,
                'coddepositante' => $ret['o_coddepositante'] ?? null,
            ]);
        } else {
            confsepar_log_event($nrocarga_sessao, 'LE_MAPA_ERRO', [
                'codmapa' => $codmapa,
                'ret' => $ret['ret'] ?? '',
                'msg' => $ret['msg'] ?? '',
            ]);
        }

        $this->json($ret);
    }

    public function PingPkg()
    {
        $this->json($this->model->PingPkg());
    }

    public function IniciaCargaConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $v_seqcontroletq = (int) ($_POST['v_seqcontroletq'] ?? 0);
        $v_nrocarga_manual = (int) ($_POST['v_nrocarga'] ?? 0);
        $v_seqlote_manual = (int) ($_POST['v_seqlote'] ?? 0);
        $v_nroquebra_manual = (int) ($_POST['v_nroquebra'] ?? 0);

        $v_codprodutivo = (int) ($_SESSION['usuario']['codprodutivo'] ?? 0);

        if ($v_seqcontroletq <= 0 && ($v_nrocarga_manual <= 0 || $v_seqlote_manual <= 0)) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Informe o QR Code da carga ou os Nros de Carga e Lote']);
        }

        if ($v_codprodutivo <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida. Faça login novamente.']);
        }

        if ($v_nrocarga_manual > 0) {
            $resultado = $this->model->IniciaCarga($v_nrocarga_manual, $v_codprodutivo);
            if (isset($resultado['status']) && $resultado['status'] == 200) {
                $resultado['v_nrocarga'] = $v_nrocarga_manual;
            } elseif (
                $v_seqcontroletq > 0
                && isset($resultado['msg'])
                && stripos((string) $resultado['msg'], 'encontrad') !== false
            ) {
                $resultado = $this->model->IniciaCargaPorQr($v_seqcontroletq, $v_codprodutivo);
            }
        } elseif ($v_seqcontroletq > 0) {
            $resultado = $this->model->IniciaCargaPorQr($v_seqcontroletq, $v_codprodutivo);
        } else {
            $resultado = $this->model->IniciaLote($v_nrocarga_manual, $v_seqlote_manual, $v_nroquebra_manual, $v_codprodutivo);
            if (isset($resultado['status']) && $resultado['status'] == 200) {
                $resultado['v_nrocarga'] = $v_nrocarga_manual;
            }
        }

        // erro de PKG/Oracle: SELECT INTO retornou mais de uma linha
        if (
            isset($resultado['status'])
            && (int) $resultado['status'] >= 500
            && isset($resultado['msg'])
            && stripos((string) $resultado['msg'], 'ORA-01422') !== false
        ) {
            confsepar_log_event($v_seqcontroletq > 0 ? $v_seqcontroletq : $v_nrocarga_manual, 'INICIO_CARGA_ERRO_ORA01422', [
                'seqcontroletq' => $v_seqcontroletq,
                'nrocarga_manual' => $v_nrocarga_manual,
                'seqlote_manual' => $v_seqlote_manual,
                'codprodutivo' => $v_codprodutivo,
                'msg' => (string) $resultado['msg'],
            ]);

            $resultado['status'] = 400;
            $resultado['ret'] = 'ERRO';
            $resultado['tiporet'] = 'E';
            $resultado['sfx'] = 'error';
            $resultado['ico'] = 'danger';
            $resultado['msg'] = 'Carga com inconsistência/duplicidade de dados (ORA-01422). Acione o TI/DBA com o número do QR.';
        }

        if (isset($resultado['tiporet']) && strtoupper($resultado['tiporet']) === 'S') {
            $nrocargaEncontrada = $resultado['v_nrocarga'] ?? 0;
            $_SESSION['confsepar']['nrocarga'] = $nrocargaEncontrada;
            $_SESSION['confsepar']['dt_inicio'] = time();

            // limpa contextos antigos de letra/scan
            unset($_SESSION['confsepar']['letra']);
            unset($_SESSION['confsepar']['codlinhasepar']);
            unset($_SESSION['confsepar']['dt_inicio_letra']);
            unset($_SESSION['confsepar']['scan']);
            unset($_SESSION['confsepar']['atual']);

            confsepar_log_event($nrocargaEncontrada, 'INICIO_CARGA_OK', [
                'origem' => 'inicioconfsepar',
                'qr' => $v_seqcontroletq,
                'nrocarga_manual' => $v_nrocarga_manual,
                'seqlote_manual' => $v_seqlote_manual
            ]);
        }

        $this->json($resultado);
    }

    /**
     * Lista letras/linhas (agora direto da fn_listquebraconf, sem JOIN no PHP)
     */
    public function ListaLetras()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);

        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Carga não definida na sessão (confsepar)']);
        }

        $ret = $this->model->ListaLinhasQuebraConf($nrocarga);

        $this->json($ret);
    }

    /**
     * Busca Lote específico por QR Code na listagem de letras
     */
    public function BuscaLotePorQrCode()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $qrCode = trim($_POST['qr_code'] ?? '');
        if (!$qrCode) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'QR Code não informado']);
        }

        $ret = $this->model->LeMapa($qrCode);

        if ($ret['status'] !== 200 || !isset($ret['o_seqlote']) || !isset($ret['o_nroquebra'])) {
            $this->json([
                'status' => 400,
                'ret' => 'ERRO',
                'msg' => 'Lote não encontrado ou inválido para este QR Code.'
            ]);
        }

        $this->json([
            'status' => 200,
            'seqlote' => $ret['o_seqlote'],
            'nroquebra' => $ret['o_nroquebra']
        ]);
    }

    public function InfoLoteConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $seqlote = (int) ($_POST['seqlote'] ?? 0);
        $nroquebra = (int) ($_POST['nroquebra'] ?? 0);

        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Carga não definida na sessão (confsepar)']);
        }

        if ($seqlote <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Seqlote inválido ou não informado']);
        }

        $ret = $this->model->InfoLoteQuebraConf($nrocarga, $seqlote, $nroquebra);

        $this->json($ret);
    }

    public function ListarProdutosLoteConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $seqlote = (int) ($_POST['seqlote'] ?? 0);
        $nroquebra = (int) ($_POST['nroquebra'] ?? 0);

        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Carga não definida na sessão (confsepar)']);
        }

        if ($seqlote <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Lote inválido ou não informado']);
        }

        $ret = $this->model->ListarProdutosLote($nrocarga, $seqlote, $nroquebra);

        $this->json($ret);
    }

    public function LiberaVisProdConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $seqlote = (int) ($_POST['seqlote'] ?? 0);
        $nroquebra = (int) ($_POST['nroquebra'] ?? 0);
        $usuario = trim($_POST['gestorUser'] ?? '');
        $senha = trim($_POST['gestorPass'] ?? '');

        if ($nrocarga <= 0 || $seqlote <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Carga ou Lote inválidos']);
        }

        if (empty($usuario) || empty($senha)) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Usuário e senha obrigatórios']);
        }

        $ret = $this->model->LiberaVisProd($nrocarga, $seqlote, $nroquebra, $usuario, $senha);

        $this->json($ret);
    }

    public function IniciaLetraConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $codprodutivo = (int) ($_SESSION['usuario']['codprodutivo'] ?? 0);

        $letra = trim((string) ($_POST['letra'] ?? ''));
        if ($letra === '') {
            $letra = trim((string) ($_POST['codlinhasepar'] ?? ''));
        }
        $seqlote = (int) ($_POST['seqlote'] ?? $_SESSION['confsepar']['seqlote'] ?? 0);
        $nroquebra = (int) ($_POST['nroquebra'] ?? $_SESSION['confsepar']['nroquebra'] ?? 0);

        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Carga não definida na sessão (confsepar)']);
        }

        if ($codprodutivo <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida. Faça login novamente.']);
        }

        if ($letra === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Informe a letra/linha']);
        }

        if ($seqlote <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Lote não informado']);
        }

        $resultado = $this->model->IniciaLetra($nrocarga, $letra, $codprodutivo, $seqlote, $nroquebra);

        if (isset($resultado['tiporet']) && strtoupper($resultado['tiporet']) === 'S') {
            $_SESSION['confsepar']['letra'] = $letra;
            $_SESSION['confsepar']['codlinhasepar'] = (int) $letra;
            $_SESSION['confsepar']['seqlote'] = $seqlote;
            $_SESSION['confsepar']['nroquebra'] = $nroquebra;
            $_SESSION['confsepar']['dt_inicio_letra'] = time();

            confsepar_log_event($nrocarga, 'INICIO_LETRA', [
                'letra' => $letra,
                'codlinhasepar' => (int) $letra,
                'seqlote' => $seqlote,
                'nroquebra' => $nroquebra
            ]);
        }

        $this->json($resultado);
    }

    public function IniciaLoteConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $codprodutivo = (int) ($_SESSION['usuario']['codprodutivo'] ?? 0);
        $seqlote = (int) ($_POST['seqlote'] ?? 0);
        $nroquebra = (int) ($_POST['nroquebra'] ?? 0);

        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Carga não definida na sessão (confsepar)']);
        }

        if ($codprodutivo <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida. Faça login novamente.']);
        }

        if ($seqlote <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Lote inválido ou não informado']);
        }

        $resultado = $this->model->IniciaLote($nrocarga, $seqlote, $nroquebra, $codprodutivo);

        if (isset($resultado['tiporet']) && strtoupper($resultado['tiporet']) === 'S') {
            $_SESSION['confsepar']['seqlote'] = $seqlote;
            $_SESSION['confsepar']['nroquebra'] = $nroquebra;
            $_SESSION['confsepar']['dt_inicio_lote'] = time();

            confsepar_log_event($nrocarga, 'INICIO_LOTE', [
                'seqlote' => $seqlote,
                'nroquebra' => $nroquebra
            ]);
        }

        $this->json($resultado);
    }

    public function ItemTelaConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        if (!isset($_SESSION))
            session_start();

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $codprodutivo = (int) ($_SESSION['usuario']['codprodutivo'] ?? 0);

        $etiqueta = trim((string) ($_POST['etiqueta'] ?? ''));
        $peso = $_POST['peso'] ?? null;
        $qtd = $_POST['qtd'] ?? null;

        // normaliza opcionais
        $pesoReal = null;
        if ($peso !== null && $peso !== '') {
            $pesoReal = (float) str_replace(',', '.', (string) $peso);
        }

        $qtdReal = null;
        if ($qtd !== null && $qtd !== '') {
            $qtdReal = (int) $qtd;
        }

        if ($nrocarga <= 0 || $codprodutivo <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida']);
        }

        if ($etiqueta === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Etiqueta não informada']);
        }

        $ret = $this->model->ItemTelaConfsepar($nrocarga, $etiqueta, $pesoReal, $qtdReal);

        confsepar_log_event($nrocarga, 'ITEM_TELA', [
            'etiqueta' => $etiqueta,
            'peso' => $pesoReal,
            'qtd' => $qtdReal,
            'ret' => $ret['ret'] ?? '',
            'msg' => $ret['msg'] ?? '',
        ]);

        $this->json($ret);
    }

    public function FinalizaLetraConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $codprodutivo = (int) ($_SESSION['usuario']['codprodutivo'] ?? 0);

        $letra = trim((string) ($_POST['letra'] ?? ''));
        if ($letra === '') {
            $letra = trim((string) ($_POST['codlinhasepar'] ?? ''));
        }
        if ($letra === '') {
            $letra = trim((string) ($_SESSION['confsepar']['letra'] ?? ''));
        }

        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Carga não definida na sessão (confsepar)']);
        }

        if ($codprodutivo <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida. Faça login novamente.']);
        }

        if ($letra === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Letra/linha não informada']);
        }

        $resultado = $this->model->FinalizaLetra($nrocarga, $letra, $codprodutivo);

        if (isset($resultado['tiporet']) && strtoupper($resultado['tiporet']) === 'S') {
            confsepar_log_event($nrocarga, 'FINALIZA_LETRA', [
                'letra' => $letra,
                'codlinhasepar' => (int) $letra
            ]);

            if (isset($_SESSION['confsepar']['letra']) && (string) $_SESSION['confsepar']['letra'] === (string) $letra) {
                unset($_SESSION['confsepar']['letra']);
                unset($_SESSION['confsepar']['codlinhasepar']);
                unset($_SESSION['confsepar']['dt_inicio_letra']);
                unset($_SESSION['confsepar']['scan']);
                unset($_SESSION['confsepar']['atual']);
            }
        }

        $this->json($resultado);
    }

    public function FinalizaLoteConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $codprodutivo = (string) ($_SESSION['usuario']['codprodutivo'] ?? '');
        $seqlote = (int) ($_POST['seqlote'] ?? 0);
        $nroquebra = (int) ($_POST['nroquebra'] ?? $_SESSION['confsepar']['mapa']['nroquebra'] ?? 0);
        $seqpontoimpressao = trim((string) ($_POST['seqpontoimpressao'] ?? ''));

        $usuarioGestor = trim((string) ($_POST['usuarioGestor'] ?? ''));
        $senhaGestor = trim((string) ($_POST['senhaGestor'] ?? ''));

        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Carga não definida na sessão (confsepar)']);
        }

        if (trim($codprodutivo) === '') {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida. Faça login novamente.']);
        }

        if ($seqlote <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Lote não informado']);
        }

        if ($seqpontoimpressao === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Selecione uma impressora para finalizar.']);
        }

        $resultado = $this->model->FinalizaLote($nrocarga, $seqlote, $nroquebra, $seqpontoimpressao, $codprodutivo, $usuarioGestor, $senhaGestor);

        if (isset($resultado['tiporet']) && strtoupper($resultado['tiporet']) === 'S') {
            confsepar_log_event($nrocarga, 'FINALIZA_LOTE', [
                'seqlote' => $seqlote,
                'codprodutivo' => $codprodutivo
            ]);

            // Pode limpar a sessão da letra se desejar
            unset($_SESSION['confsepar']['letra']);
            unset($_SESSION['confsepar']['codlinhasepar']);
            unset($_SESSION['confsepar']['dt_inicio_letra']);
            unset($_SESSION['confsepar']['scan']);
            unset($_SESSION['confsepar']['atual']);
        }

        $this->json($resultado);
    }

    public function FinalizaCargaConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $codprodutivo = (int) ($_SESSION['usuario']['codprodutivo'] ?? 0);

        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Carga não definida na sessão (confsepar)']);
        }

        if ($codprodutivo <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida. Faça login novamente.']);
        }

        $plsql = "
            BEGIN
                " . DB_WEBSCHEMA . ".megag_pkg_confsepar.proc_finaliza_carga(
                    :p_nrocarga,
                    :p_codprodutivo,
                    :s_sfx,
                    :s_ico,
                    :s_tiporet,
                    :s_msg
                );
            END;
        ";

        $resultado = $this->execProcOut($plsql, [
            ':p_nrocarga' => $nrocarga,
            ':p_codprodutivo' => $codprodutivo,
        ]);

        if (isset($resultado['tiporet']) && strtoupper($resultado['tiporet']) === 'S') {
            confsepar_log_event($nrocarga, 'FINALIZA_CARGA', [
                'status_final' => 'OK'
            ]);

            unset($_SESSION['confsepar']);
        }

        $this->json($resultado);
    }

    public function StatusCargaConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        if ($nrocarga <= 0) {
            $nrocarga = (int) ($_POST['nrocarga'] ?? 0);
        }

        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Informe uma carga válida']);
        }

        $plsql = "
            BEGIN
                :rc := " . DB_WEBSCHEMA . ".megag_pkg_confsepar.fn_status_carga(:p_nrocarga);
            END;
        ";

        $ret = $this->fetchRefCursor($plsql, [
            ':p_nrocarga' => $nrocarga
        ]);

        $this->json($ret);
    }

    public function CodbarConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        if (!isset($_SESSION))
            session_start();

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        if ($nrocarga <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida (carga não definida)']);
        }

        $ret = $this->model->Codbar($nrocarga);
        $this->json($ret);
    }

    public function ListaLetrasSessaoConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        if ($nrocarga <= 0) {
            $nrocarga = (int) ($_POST['nrocarga'] ?? 0);
        }

        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Informe uma carga válida']);
        }

        $plsql = "
            BEGIN
                :rc := " . DB_WEBSCHEMA . ".megag_pkg_confsepar.fn_lista_letras(:p_nrocarga);
            END;
        ";

        $ret = $this->fetchRefCursor($plsql, [
            ':p_nrocarga' => $nrocarga
        ]);

        $this->json($ret);
    }

    public function ConfereItemConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $codprodutivo = (int) ($_SESSION['usuario']['codprodutivo'] ?? 0);

        $letra = trim((string) ($_POST['letra'] ?? ''));
        if ($letra === '') {
            $letra = trim((string) ($_POST['codlinhasepar'] ?? ''));
        }
        if ($letra === '') {
            $letra = trim((string) ($_SESSION['confsepar']['letra'] ?? ''));
        }

        $etiqueta = trim((string) ($_POST['etiqueta'] ?? ''));

        $peso = (float) str_replace(',', '.', (string) ($_POST['peso'] ?? '0'));
        $qtd = (int) ($_POST['qtd'] ?? 0);
        $seqproduto = (int) ($_POST['seqproduto'] ?? 0);
        $descProduto = trim((string) ($_POST['desc_produto'] ?? $_POST['produto'] ?? ''));

        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Carga não definida na sessão (confsepar)']);
        }

        if ($codprodutivo <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida. Faça login novamente.']);
        }

        if ($letra === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Letra/Linha não informada']);
        }

        if ($etiqueta === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Etiqueta não informada']);
        }

        if ($peso <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Peso informado inválido']);
        }

        if ($qtd <= 0) {
            $qtd = 1;
        }

        $resultado = $this->model->ConfereItem($nrocarga, $letra, $etiqueta, $codprodutivo, $peso, $qtd, $seqproduto, $descProduto);

        confsepar_log_event($nrocarga, 'CONFERE_ITEM', [
            'letra' => $letra,
            'codlinhasepar' => (int) $letra,
            'etiqueta' => $etiqueta,
            'peso' => $peso,
            'qtd' => $qtd,
            'ret' => $resultado['ret'] ?? '',
            'msg' => $resultado['msg'] ?? '',
        ]);

        $this->json($resultado);
    }

    public function SetStatusLinha()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $codLinha = (int) ($_POST['codlinhasepar'] ?? 0);
        $status = strtoupper(trim($_POST['status'] ?? ''));

        if ($nrocarga <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida (carga não definida).']);
        }

        if ($codLinha <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Linha inválida']);
        }

        $permitidos = ['PENDENTE', 'EM_CONFERENCIA', 'CONFERIDO'];
        if (!in_array($status, $permitidos, true)) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Status inválido']);
        }

        if (!isset($_SESSION['confsepar']['statusLinhas'])) {
            $_SESSION['confsepar']['statusLinhas'] = [];
        }
        if (!isset($_SESSION['confsepar']['statusLinhas'][$nrocarga])) {
            $_SESSION['confsepar']['statusLinhas'][$nrocarga] = [];
        }

        $_SESSION['confsepar']['statusLinhas'][$nrocarga][$codLinha] = $status;

        $this->json([
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Status atualizado',
            'codlinhasepar' => $codLinha,
            'statusLinha' => $status
        ]);
    }

    public function GetProximoItem()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $codprodutivo = (int) ($_SESSION['usuario']['codprodutivo'] ?? 0);
        $codLinha = (int) ($_POST['codlinhasepar'] ?? 0);

        if ($nrocarga <= 0 || $codprodutivo <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida']);
        }

        if ($codLinha <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Linha inválida']);
        }

        $ret = [
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Próximo item carregado (stub).',
            'item' => [
                'codProduto' => '000000',
                'descProduto' => 'PRODUTO STUB (aguardando PKG)',
                'gtin' => '',
                'pesoSolicitado' => '0,000 KG',
                'caixasSolicitadas' => '0',
            ]
        ];

        $_SESSION['confsepar']['atual'] = [
            'codlinhasepar' => $codLinha,
            'codProduto' => $ret['item']['codProduto'],
            'gtin' => $ret['item']['gtin']
        ];

        $this->json($ret);
    }

    public function LeEtiquetaFornecedor()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $codprodutivo = (int) ($_SESSION['usuario']['codprodutivo'] ?? 0);
        $codLinha = (int) ($_POST['codlinhasepar'] ?? 0);

        $etiqueta = trim($_POST['etiqueta'] ?? '');
        $gtin = trim($_POST['gtin'] ?? '');
        $pesoKg = $_POST['pesoKg'] ?? '';
        $qtd = $_POST['qtd'] ?? '';

        if ($nrocarga <= 0 || $codprodutivo <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida']);
        }

        if ($codLinha <= 0 || $etiqueta === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Informe a etiqueta e a linha']);
        }

        $pesoConferidoFmt = ($pesoKg !== '' ? (number_format((float) $pesoKg, 3, ',', '.') . ' KG') : '--,-- KG');
        $caixasConferidasFmt = ($qtd !== '' ? (string) $qtd : '--');

        $ret = [
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Etiqueta validada (stub).',

            'gtin' => $gtin,
            'codProduto' => $gtin ? ('GTIN ' . $gtin) : '---',
            'descProduto' => 'Produto (stub) - preencher via PKG depois',
            'pesoConferido' => $pesoConferidoFmt,
            'caixasConferidas' => $caixasConferidasFmt,

            'pesoSolicitado' => '0,000 KG',
            'caixasSolicitadas' => '0',
        ];

        $_SESSION['confsepar']['scan'] = [
            'codlinhasepar' => $codLinha,
            'etiqueta' => $etiqueta,
            'gtin' => $gtin,
            'pesoKg' => $pesoKg,
            'qtd' => $qtd,
            'ts' => time()
        ];

        $this->json($ret);
    }

    public function FinalizaItem()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        $codprodutivo = (int) ($_SESSION['usuario']['codprodutivo'] ?? 0);
        $codLinha = (int) ($_POST['codlinhasepar'] ?? 0);

        if ($nrocarga <= 0 || $codprodutivo <= 0) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Sessão inválida']);
        }

        if ($codLinha <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Linha inválida']);
        }

        $scan = $_SESSION['confsepar']['scan'] ?? null;
        if (!$scan || (int) $scan['codlinhasepar'] !== $codLinha) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Nenhuma etiqueta validada para finalizar.']);
        }

        unset($_SESSION['confsepar']['scan']);

        $this->json([
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Item finalizado (stub).'
        ]);
    }

    public function LogEvento()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Carga não definida em sessão']);
        }

        $event = trim($_POST['event'] ?? '');
        $payloadRaw = $_POST['payload'] ?? '{}';
        $payload = json_decode($payloadRaw, true);
        if (!is_array($payload))
            $payload = ['raw' => $payloadRaw];

        if ($event === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Evento não informado']);
        }

        confsepar_log_event($nrocarga, $event, $payload);

        $this->json(['status' => 200, 'ret' => 'SUCESSO', 'msg' => 'Log ok']);
    }

    public function ListaRelatorios()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_POST['nrocarga'] ?? 0);
        $dtini = trim($_POST['dtini'] ?? '');
        $dtfim = trim($_POST['dtfim'] ?? '');
        $produtivo = trim($_POST['produtivo'] ?? '');

        $fake = [
            [
                'NROCARGA' => $nrocarga > 0 ? $nrocarga : 792514,
                'PRODUTIVO_COD' => $_SESSION['usuario']['codprodutivo'] ?? 0,
                'PRODUTIVO_NOME' => $_SESSION['usuario']['nomeprodutivo'] ?? 'TI MEGAG',
                'DTINI' => $dtini ?: date('Y-m-d 08:00'),
                'DTFIM' => $dtfim ?: date('Y-m-d 10:30'),
                'STATUS' => 'FINALIZADA'
            ],
        ];

        if ($nrocarga <= 0) {
            $fake[] = [
                'NROCARGA' => 792515,
                'PRODUTIVO_COD' => 1751,
                'PRODUTIVO_NOME' => 'PRODUTIVO TESTE',
                'DTINI' => date('Y-m-d 11:00'),
                'DTFIM' => date('Y-m-d 12:05'),
                'STATUS' => 'FINALIZADA'
            ];
        }

        $this->json(['status' => 200, 'ret' => 'SUCESSO', 'itens' => $fake]);
    }

    public function ExportaRelatorio()
    {
        $tipo = strtoupper(trim($_GET['tipo'] ?? ''));
        $formato = strtoupper(trim($_GET['formato'] ?? 'CSV'));
        $nrocarga = (int) ($_GET['nrocarga'] ?? 0);

        if ($nrocarga <= 0 || !in_array($tipo, ['SINTETICO', 'ANALITICO'], true)) {
            header('Content-Type: text/plain; charset=utf-8');
            echo "Parâmetros inválidos.";
            exit();
        }

        if ($tipo === 'SINTETICO') {
            $dados = [
                ['PRODUTO' => '100200', 'DESCRICAO' => 'CARNE MOIDA', 'QTD_CONFERIDA' => 2, 'PESO_TOTAL_KG' => 5.200, 'PRODUTIVO' => '1751 - PRODUTIVO TESTE'],
                ['PRODUTO' => '100201', 'DESCRICAO' => 'FRANGO', 'QTD_CONFERIDA' => 1, 'PESO_TOTAL_KG' => 1.300, 'PRODUTIVO' => '1751 - PRODUTIVO TESTE'],
            ];
        } else {
            $dados = [
                ['DATAHORA' => date('Y-m-d H:i:s'), 'EVENTO' => 'INICIO_CONFERENCIA', 'PRODUTO' => '-', 'PESO' => '-', 'CAIXAS' => '-', 'OBS' => 'Carga ' . $nrocarga],
                ['DATAHORA' => date('Y-m-d H:i:s'), 'EVENTO' => 'ITEM_CONFERIDO', 'PRODUTO' => '100200', 'PESO' => '1.300', 'CAIXAS' => '1', 'OBS' => 'GS1-128 OK'],
                ['DATAHORA' => date('Y-m-d H:i:s'), 'EVENTO' => 'AUTORIZACAO_TOL', 'PRODUTO' => '100200', 'PESO' => '1.500', 'CAIXAS' => '1', 'OBS' => 'Senha validada (stub)'],
                ['DATAHORA' => date('Y-m-d H:i:s'), 'EVENTO' => 'FIM_CONFERENCIA', 'PRODUTO' => '-', 'PESO' => '-', 'CAIXAS' => '-', 'OBS' => 'Finalizado'],
            ];
        }

        $nomeBase = "confsepar_{$tipo}_carga_{$nrocarga}_" . date('Ymd_His');

        if ($formato === 'CSV') {
            header('Content-Type: text/csv; charset=utf-8');
            header("Content-Disposition: attachment; filename={$nomeBase}.csv");

            $out = fopen('php://output', 'w');

            $cols = array_keys($dados[0] ?? ['INFO' => 'SEM_DADOS']);
            fputcsv($out, $cols, ';');

            foreach ($dados as $row) {
                $line = [];
                foreach ($cols as $c)
                    $line[] = $row[$c] ?? '';
                fputcsv($out, $line, ';');
            }

            fclose($out);
            exit();
        }

        header('Content-Type: text/html; charset=utf-8');
        header("Content-Disposition: attachment; filename={$nomeBase}.html");

        echo "<html><head><meta charset='utf-8'><title>{$nomeBase}</title>
        <style>
          body{font-family:Arial, sans-serif; font-size:12px;}
          h2{margin:0 0 6px 0;}
          .meta{color:#555; margin-bottom:10px;}
          table{border-collapse:collapse; width:100%;}
          th,td{border:1px solid #ccc; padding:6px; text-align:left;}
          th{background:#f3f3f3;}
        </style>
        </head><body>";

        echo "<h2>Relatório {$tipo} – Carga {$nrocarga}</h2>";
        echo "<div class='meta'>Gerado em " . date('d/m/Y H:i:s') . "</div>";

        if (!empty($dados)) {
            $cols = array_keys($dados[0]);
            echo "<table><thead><tr>";
            foreach ($cols as $c)
                echo "<th>" . htmlspecialchars($c) . "</th>";
            echo "</tr></thead><tbody>";

            foreach ($dados as $row) {
                echo "<tr>";
                foreach ($cols as $c)
                    echo "<td>" . htmlspecialchars((string) ($row[$c] ?? '')) . "</td>";
                echo "</tr>";
            }

            echo "</tbody></table>";
        } else {
            echo "<p>Sem dados.</p>";
        }

        echo "</body></html>";
        exit();
    }

    public function ListarPrintersConfsepar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Requisição inválida']);
        }

        $nrocarga = (int) ($_SESSION['confsepar']['nrocarga'] ?? 0);
        if ($nrocarga <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Sessão inválida (carga não definida)']);
        }

        $ret = $this->model->ListarPrinters($nrocarga);
        $this->json($ret);
    }
}

// =================== ROTAS ===================

// Rotas (POST)
if (isset($_POST['action'])) {
    $c = new ConfseparController($conn);

    if ($_POST['action'] === 'PingPkgConfsepar')
        $c->PingPkg();

    if ($_POST['action'] === 'IniciaCargaConfsepar')
        $c->IniciaCargaConfsepar();

    // LISTA letras/linhas (fn_listquebraconf)
    if ($_POST['action'] === 'ListaLetrasConfsepar')
        $c->ListaLetras();

    if ($_POST['action'] === 'InfoLoteConfsepar')
        $c->InfoLoteConfsepar();

    if ($_POST['action'] === 'ListarProdutosLoteConfsepar')
        $c->ListarProdutosLoteConfsepar();

    if ($_POST['action'] === 'LiberaVisProdConfsepar')
        $c->LiberaVisProdConfsepar();

    // INICIA E MOSTRA OS ITENS DA LETRA E APÓS ISSO FINALIZA letra
    if ($_POST['action'] === 'IniciaLetraConfsepar')
        $c->IniciaLetraConfsepar();
    if ($_POST['action'] === 'BuscaLotePorQrCode')
        $c->BuscaLotePorQrCode();

    if ($_POST['action'] === 'IniciaLoteConfsepar')
        $c->IniciaLoteConfsepar();

    // LEITURA de etiqueta cliente (MAPA) no lotemTelaConfsepar')
    if ($_POST['action'] === 'ItemTelaConfsepar')
        $c->ItemTelaConfsepar();
    if ($_POST['action'] === 'FinalizaLetraConfsepar')
        $c->FinalizaLetraConfsepar();
    if ($_POST['action'] === 'FinalizaLoteConfsepar')
        $c->FinalizaLoteConfsepar();

    // FINALIZA carga
    if ($_POST['action'] === 'FinalizaCargaConfsepar')
        $c->FinalizaCargaConfsepar();

    // STATUS / LISTAS via REFCURSOR
    if ($_POST['action'] === 'StatusCargaConfsepar')
        $c->StatusCargaConfsepar();
    if ($_POST['action'] === 'CodbarConfsepar')
        $c->CodbarConfsepar();
    if ($_POST['action'] === 'LeMapaConfsepar')
        $c->LeMapaConfsepar();
    if ($_POST['action'] === 'ListaLetrasSessaoConfsepar')
        $c->ListaLetrasSessaoConfsepar();

    // Confere item (proc_confere_item)
    if ($_POST['action'] === 'ConfereItemConfsepar')
        $c->ConfereItemConfsepar();

    // ===== NOVO: GS1 fornecedor =====
    if ($_POST['action'] === 'ConsultaGs1Confsepar')
        $c->ConsultaGs1Confsepar();
    if ($_POST['action'] === 'ConsultaQrGs1Confsepar')
        $c->ConsultaQrGs1Confsepar();
    if ($_POST['action'] === 'ConfereGs1Confsepar')
        $c->ConfereGs1Confsepar();

    // Relatórios (stub por enquanto)
    if ($_POST['action'] === 'ListaRelatoriosConfsepar')
        $c->ListaRelatorios();

    // Rotas antigas / stubs (mantidas)
    if ($_POST['action'] === 'SetStatusLinhaConfsepar')
        $c->SetStatusLinha();
    if ($_POST['action'] === 'GetProximoItemConfsepar')
        $c->GetProximoItem();
    if ($_POST['action'] === 'LeEtiquetaFornecedorConfsepar')
        $c->LeEtiquetaFornecedor();
    if ($_POST['action'] === 'FinalizaItemConfsepar')
        $c->FinalizaItem();
    if ($_POST['action'] === 'LogEventoConfsepar')
        $c->LogEvento();
    if ($_POST['action'] === 'ListarPrintersConfsepar')
        $c->ListarPrintersConfsepar();
}

// Export via GET (abre nova aba)
if (isset($_GET['action']) && $_GET['action'] === 'ExportaRelatorioConfsepar') {
    $c = new ConfseparController($conn);
    $c->ExportaRelatorio();
}
