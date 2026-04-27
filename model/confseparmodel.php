<?php
require_once(__DIR__ . '/../config/init_config.php');

class ConfseparModel
{
    private PDO $conn;

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    /**
     * PROVA que o sistema está executando PL/SQL e usando o schema/pkg esperado.
     * Retorna: schema.pkg + sessionid do Oracle
     */
    public function PingPkg(): array
    {
        try {
            $pkg = DB_WEBSCHEMA . '.megag_pkg_confsepar';

            $stmt = $this->conn->prepare("
                declare
                    v_sessionid varchar2(32);
                begin
                    select sys_context('userenv','sessionid') into v_sessionid from dual;
                    :out_msg := 'OK|PKG={$pkg}|SID='||v_sessionid;
                end;
            ");

            $out = '';
            $stmt->bindParam(':out_msg', $out, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 4000);
            $stmt->execute();

            return ['status' => 200, 'ret' => 'SUCESSO', 'msg' => $out];
        } catch (PDOException $e) {
            return ['status' => 500, 'ret' => 'ERRO', 'msg' => $e->getMessage()];
        }
    }

    /**
     * Helper: executa um SYS_REFCURSOR e retorna rows.
     * IMPORTANTE: PDO_OCI usa bindParam(..., PDO::PARAM_STMT) e o cursor executa separadamente.
     */
    private function fetchRefCursor(string $plsql, array $binds = [], string $cursorName = ':v_rc'): array
    {
        try {
            $stmt = $this->conn->prepare($plsql);

            // binds de entrada
            foreach ($binds as $k => $v) {
                // $k já deve vir com ":" (ex: ":p_nrocarga")
                if (is_int($v)) {
                    $stmt->bindValue($k, $v, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($k, $v, PDO::PARAM_STR);
                }
            }

            // cursor
            $rc = null;
            $stmt->bindParam($cursorName, $rc, PDO::PARAM_STMT);

            $stmt->execute();

            if (!$rc) {
                return ['status' => 500, 'ret' => 'ERRO', 'msg' => 'RefCursor não retornou handle (rc null).'];
            }

            $rc->execute();
            $rows = $rc->fetchAll(PDO::FETCH_ASSOC);

            return [
                'status' => 200,
                'ret' => 'SUCESSO',
                'qtd' => count($rows),
                'itens' => $rows
            ];
        } catch (PDOException $e) {
            return ['status' => 500, 'ret' => 'ERRO', 'msg' => $e->getMessage()];
        }
    }

    /**
     * Inicia/valida carga para conferência através do OR Code.
     */
    public function IniciaCargaPorQr(int $seqcontroletq, int $codprodutivo): array
    {
        try {
            $sqlQr = "
                            select distinct a.nrocarga
                            from consinco.mlo_cargaecontroletq a
                            where a.seqcontroletq = :seqcontroletq
            ";
            $stmtQr = $this->conn->prepare($sqlQr);
            $stmtQr->bindValue(':seqcontroletq', $seqcontroletq, PDO::PARAM_INT);
            $stmtQr->execute();

            $row = $stmtQr->fetch(PDO::FETCH_ASSOC);
            $nrocarga = $row['NROCARGA'] ?? $row['nrocarga'] ?? null;

            if (!$nrocarga) {
                return [
                    'status' => 400,
                    'ret' => 'ERRO',
                    'tiporet' => 'E',
                    'sfx' => 'error',
                    'ico' => 'warning',
                    'msg' => 'QR Code não encontrado ou inválido.'
                ];
            }

            // Chama a proc original repassando a carga encontrada + retorna o nrocarga na resposta
            $retorno = $this->IniciaCarga((int) $nrocarga, $codprodutivo);
            if (isset($retorno['status']) && $retorno['status'] == 200) {
                $retorno['v_nrocarga'] = (int) $nrocarga;
            }
            return $retorno;

        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'tiporet' => 'E',
                'sfx' => 'error',
                'ico' => 'danger',
                'msg' => $e->getMessage()
            ];
        }
    }

    /**
     * Inicia/valida carga para conferência.
     */
    public function IniciaCarga(int $nrocarga, int $codprodutivo): array
    {
        try {
            $sfx = '';
            $ico = '';
            $tiporet = '';
            $msg = '';

            $sql = "
            BEGIN
                " . DB_WEBSCHEMA . ".megag_pkg_confsepar.proc_inicia_carga(
                    :v_nrocarga,
                    :v_codprodutivo,
                    :s_sfx,
                    :s_ico,
                    :s_tiporet,
                    :s_msg
                );
            END;
        ";

            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':v_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->bindValue(':v_codprodutivo', $codprodutivo, PDO::PARAM_INT);

            $stmt->bindParam(':s_sfx', $sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_ico', $ico, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_tiporet', $tiporet, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 5);
            $stmt->bindParam(':s_msg', $msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 2000);

            $stmt->execute();

            if (strtoupper(trim($tiporet)) === 'S') {
                return [
                    'status' => 200,
                    'ret' => 'SUCESSO',
                    'tiporet' => $tiporet,
                    'sfx' => $sfx,
                    'ico' => $ico,
                    'msg' => $msg
                ];
            }

            return [
                'status' => 400,
                'ret' => 'ERRO',
                'tiporet' => $tiporet ?: 'E',
                'sfx' => $sfx ?: 'error',
                'ico' => $ico ?: 'danger',
                'msg' => $msg ?: 'Falha ao iniciar carga'
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'tiporet' => 'E',
                'sfx' => 'error',
                'ico' => 'danger',
                'msg' => $e->getMessage()
            ];
        }
    }

    /**
     * Inicia lote para conferência.
     */
    public function IniciaLote(int $nrocarga, int $seqlote, int $nroquebra, int $codprodutivo): array
    {
        try {
            $sfx = '';
            $ico = '';
            $tiporet = '';
            $msg = '';

            $sql = "
            BEGIN
                " . DB_WEBSCHEMA . ".megag_pkg_confsepar.proc_inicia_lotequebra(
                    :v_nrocarga,
                    :v_seqlote,
                    :v_nroquebra,
                    :v_codprodutivo,
                    :s_sfx,
                    :s_ico,
                    :s_tiporet,
                    :s_msg
                );
            END;
        ";

            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':v_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->bindValue(':v_seqlote', $seqlote, PDO::PARAM_INT);
            $stmt->bindValue(':v_nroquebra', $nroquebra, PDO::PARAM_INT);
            $stmt->bindValue(':v_codprodutivo', $codprodutivo, PDO::PARAM_INT);

            $stmt->bindParam(':s_sfx', $sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_ico', $ico, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_tiporet', $tiporet, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 5);
            $stmt->bindParam(':s_msg', $msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 2000);

            $stmt->execute();

            if (strtoupper(trim($tiporet)) === 'S') {
                return [
                    'status' => 200,
                    'ret' => 'SUCESSO',
                    'tiporet' => $tiporet,
                    'sfx' => $sfx,
                    'ico' => $ico,
                    'msg' => $msg
                ];
            }

            return [
                'status' => 400,
                'ret' => 'ERRO',
                'tiporet' => $tiporet ?: 'E',
                'sfx' => $sfx ?: 'error',
                'ico' => $ico ?: 'danger',
                'msg' => $msg ?: 'Falha ao iniciar carga'
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'tiporet' => 'E',
                'sfx' => 'error',
                'ico' => 'danger',
                'msg' => $e->getMessage()
            ];
        }
    }

    public function ItemTelaConfsepar(int $nrocarga, string $etiqueta, ?float $pesoReal = null, ?int $qtdReal = null): array
    {
        return [
            'status' => 410,
            'ret' => 'ERRO',
            'msg' => 'fn_item_tela não existe na SPEC atual. Use proc_leitura_qr_gs1 no fluxo de QR + GS1.'
        ];
        /*
        try {
            // fn_item_tela retorna SYS_REFCURSOR
            $plsql = "
            BEGIN
                :rc := " . DB_WEBSCHEMA . ".megag_pkg_confsepar.fn_item_tela(
                    :p_nrocarga,
                    :p_etiqueta,
                    :p_peso_real,
                    :p_qtd_real
                );
            END;
        ";

            $stmt = $this->conn->prepare($plsql);

            $rc = null;

            $stmt->bindValue(':p_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->bindValue(':p_etiqueta', (string) $etiqueta, PDO::PARAM_STR);

            // parâmetros opcionais (podem ser null)
            if ($pesoReal === null) {
                $stmt->bindValue(':p_peso_real', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':p_peso_real', (float) $pesoReal, PDO::PARAM_STR);
            }

            if ($qtdReal === null) {
                $stmt->bindValue(':p_qtd_real', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':p_qtd_real', (int) $qtdReal, PDO::PARAM_INT);
            }

            $stmt->bindParam(':rc', $rc, PDO::PARAM_STMT);
            $stmt->execute();

            $rows = [];
            if ($rc instanceof PDOStatement) {
                $rc->execute();
                $rows = $rc->fetchAll(PDO::FETCH_ASSOC);
            }

            $item = $rows[0] ?? null;

            return [
                'status' => 200,
                'ret' => 'SUCESSO',
                'qtd' => count($rows),
                'item' => $item,
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'msg' => $e->getMessage(),
            ];
        }
        */
    }

    /**
     * FINALIZA A CARGA (proc_finaliza_carga)
     */
    public function FinalizaCarga(int $nrocarga, int $codprodutivo): array
    {
        try {
            $sfx = '';
            $ico = '';
            $tiporet = '';
            $msg = '';

            $sql = "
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

            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':p_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->bindValue(':p_codprodutivo', $codprodutivo, PDO::PARAM_INT);

            $stmt->bindParam(':s_sfx', $sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_ico', $ico, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_tiporet', $tiporet, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 5);
            $stmt->bindParam(':s_msg', $msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 2000);

            $stmt->execute();

            if (strtoupper(trim($tiporet)) === 'S') {
                return [
                    'status' => 200,
                    'ret' => 'SUCESSO',
                    'tiporet' => $tiporet,
                    'sfx' => $sfx,
                    'ico' => $ico,
                    'msg' => $msg
                ];
            }

            return [
                'status' => 400,
                'ret' => 'ERRO',
                'tiporet' => $tiporet ?: 'E',
                'sfx' => $sfx ?: 'error',
                'ico' => $ico ?: 'warning',
                'msg' => $msg ?: 'Falha ao finalizar carga'
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'tiporet' => 'E',
                'sfx' => 'error',
                'ico' => 'danger',
                'msg' => $e->getMessage()
            ];
        }
    }

    /**
     * Lista linhas/letras (fn_listquebraconf) - AGORA SEM JOIN (como seu gestor pediu).
     * A function já retorna STATUS, STATUSCONF, LETRA etc.
     */
    public function ListaLinhasQuebraConf(int $nrocarga): array
    {
        try {
            $sql = "
                    SELECT *
                    FROM TABLE(" . DB_WEBSCHEMA . ".megag_pkg_confsepar.fn_listcargalotequebra(:p_nrocarga))
                    ORDER BY ordem asc
                    ";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':p_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->execute();

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'status' => 200,
                'ret' => 'SUCESSO',
                'qtd' => count($rows),
                'itens' => $rows
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'msg' => $e->getMessage()
            ];
        }
    }

    /**
     * Consulta informações do lote (peso solicitado, qtd caixas) usando fn_listquebraconflote
     */
    public function InfoLoteQuebraConf(int $nrocarga, int $seqlote, int $nroquebra): array
    {
        try {
            $sql = "
                    SELECT *
                    FROM TABLE(" . DB_WEBSCHEMA . ".megag_pkg_confsepar.fn_listcargalotequebra(:p_nrocarga))
                    WHERE seqlote = :p_seqlote AND nroquebra = :p_nroquebra
                    ";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':p_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->bindValue(':p_seqlote', $seqlote, PDO::PARAM_INT);
            $stmt->bindValue(':p_nroquebra', $nroquebra, PDO::PARAM_INT);
            $stmt->execute();

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'status' => 200,
                'ret' => 'SUCESSO',
                'item' => isset($rows[0]) ? $rows[0] : null
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'msg' => $e->getMessage()
            ];
        }
    }

    /**
     * Inicia a conferência de uma letra (proc_inicia_letra)
     */
    public function IniciaLetra(int $nrocarga, string $letra, int $codprodutivo, int $seqlote, int $nroquebra): array
    {
        try {
            $sfx = '';
            $ico = '';
            $tiporet = '';
            $msg = '';

            $sql = "
                BEGIN
                    " . DB_WEBSCHEMA . ".megag_pkg_confsepar.proc_inicia_lotequebra(
                        :v_nrocarga,
                        :v_seqlote,
                        :v_nroquebra,
                        :v_codprodutivo,
                        :s_sfx,
                        :s_ico,
                        :s_tiporet,
                        :s_msg
                    );
                END;
            ";

            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':v_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->bindValue(':v_seqlote', $seqlote, PDO::PARAM_INT);
            $stmt->bindValue(':v_nroquebra', $nroquebra, PDO::PARAM_INT);
            $stmt->bindValue(':v_codprodutivo', $codprodutivo, PDO::PARAM_INT);

            $stmt->bindParam(':s_sfx', $sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_ico', $ico, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_tiporet', $tiporet, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 5);
            $stmt->bindParam(':s_msg', $msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 2000);

            $stmt->execute();

            if (strtoupper(trim($tiporet)) === 'S') {
                return [
                    'status' => 200,
                    'ret' => 'SUCESSO',
                    'tiporet' => $tiporet,
                    'sfx' => $sfx,
                    'ico' => $ico,
                    'msg' => $msg
                ];
            }

            return [
                'status' => 400,
                'ret' => 'ERRO',
                'tiporet' => $tiporet ?: 'E',
                'sfx' => $sfx ?: 'error',
                'ico' => $ico ?: 'warning',
                'msg' => $msg ?: 'Falha ao iniciar letra'
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'tiporet' => 'E',
                'sfx' => 'error',
                'ico' => 'danger',
                'msg' => $e->getMessage()
            ];
        }
    }

    /**
     * FINALIZA A LETRA (proc_finaliza_letra)
     */
    public function FinalizaLetra(int $nrocarga, string $letra, int $codprodutivo): array
    {
        return [
            'status' => 410,
            'ret' => 'ERRO',
            'tiporet' => 'E',
            'sfx' => 'error',
            'ico' => 'warning',
            'msg' => 'proc_finaliza_letra não existe na SPEC atual. Use FinalizaLoteConfsepar/proc_finaliza_lotequebra.'
        ];
    }

    /**
     * Lista pontos de impressão (impressoras) disponíveis para a carga.
     */
    public function ListarPrinters(int $nrocarga): array
    {
        try {
            $sql = "
                select e.*
                from consinco.megag_vw_cad_impressorawms e
                where e.nroempresa = (select x.nroempresa from consinco.mrl_cargaexped x where x.nrocarga = :nrocarga and rownum = 1)
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->execute();

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'status' => 200,
                'ret' => 'SUCESSO',
                'nrocarga_used' => $nrocarga,
                'itens' => $rows
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'msg' => $e->getMessage()
            ];
        }
    }

    /**
     * FINALIZA O LOTE (proc_finaliza_lote)
     */
    public function FinalizaLote(int $nrocarga, int $seqlote, int $nroquebra, string $seqpontoimpressao, string $codprodutivo, string $usuario = '', string $senha = ''): array
    {
        try {
            $indrequersenha = '';
            $sfx = '';
            $ico = '';
            $tiporet = '';
            $msg = '';

            $sql = "
                BEGIN
                    " . DB_WEBSCHEMA . ".megag_pkg_confsepar.proc_finaliza_lotequebra(
                        :v_nrocarga,
                        :v_seqlote,
                        :v_nroquebra,
                        :v_seqpontoimpressao,
                        :v_codprodutivo,
                        :v_usuario,
                        :v_senha,
                        :s_indrequersenha,
                        :s_sfx,
                        :s_ico,
                        :s_tiporet,
                        :s_msg
                    );
                END;
            ";

            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':v_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->bindValue(':v_seqlote', $seqlote, PDO::PARAM_INT);
            $stmt->bindValue(':v_nroquebra', $nroquebra, PDO::PARAM_INT);
            $stmt->bindValue(':v_seqpontoimpressao', $seqpontoimpressao, PDO::PARAM_STR);
            $stmt->bindValue(':v_codprodutivo', $codprodutivo, PDO::PARAM_STR);
            $stmt->bindValue(':v_usuario', $usuario, PDO::PARAM_STR);
            $stmt->bindValue(':v_senha', $senha, PDO::PARAM_STR);

            $stmt->bindParam(':s_indrequersenha', $indrequersenha, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':s_sfx', $sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':s_ico', $ico, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':s_tiporet', $tiporet, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':s_msg', $msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 4000);

            $stmt->execute();

            if (strtoupper(trim($tiporet)) === 'S') {
                return [
                    'status' => 200,
                    'ret' => 'SUCESSO',
                    'tiporet' => $tiporet,
                    'indrequersenha' => $indrequersenha,
                    'sfx' => $sfx,
                    'ico' => $ico,
                    'msg' => $msg
                ];
            }

            return [
                'status' => 400,
                'ret' => 'ERRO',
                'tiporet' => $tiporet ?: 'E',
                'indrequersenha' => $indrequersenha,
                'sfx' => $sfx ?: 'error',
                'ico' => $ico ?: 'warning',
                'msg' => $msg ?: 'Falha ao finalizar lote'
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'tiporet' => 'E',
                'sfx' => 'error',
                'ico' => 'danger',
                'msg' => $e->getMessage()
            ];
        }
    }

    /**
     * Confere (registra) um item/etiqueta. (proc_confere_item)
     * OBS: sua PKG agora pode retornar warning (fora tolerância) como tiporet='E' e sfx='warning'
     */
    public function ConfereItem(
        int $nrocarga,
        string $letra,
        string $etiqueta,
        int $codprodutivo,
        float $pesoInformado,
        int $qtdInformada,
        ?int $seqproduto = null,
        ?string $descProduto = null
    ): array {
        try {
            if ($seqproduto === null || $seqproduto <= 0) {
                return [
                    'status' => 400,
                    'ret' => 'ERRO',
                    'tiporet' => 'E',
                    'sfx' => 'error',
                    'ico' => 'warning',
                    'msg' => 'Produto não informado para proc_confere_item.'
                ];
            }

            $sfx = '';
            $ico = '';
            $tiporet = '';
            $msg = '';

            $sql = "
                BEGIN
                    " . DB_WEBSCHEMA . ".megag_pkg_confsepar.proc_confere_item(
                        :v_nrocarga,
                        :v_letra,
                        :v_etiqueta,
                        :v_codprodutivo,
                        :v_peso_informado,
                        :v_qtd_informada,
                        :v_seqproduto,
                        :v_desc_produto,
                        :s_sfx,
                        :s_ico,
                        :s_tiporet,
                        :s_msg
                    );
                END;
            ";

            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':v_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->bindValue(':v_letra', $letra, PDO::PARAM_STR);
            $stmt->bindValue(':v_etiqueta', $etiqueta, PDO::PARAM_STR);
            $stmt->bindValue(':v_codprodutivo', $codprodutivo, PDO::PARAM_INT);

            $stmt->bindValue(':v_peso_informado', number_format($pesoInformado, 3, '.', ''), PDO::PARAM_STR);
            $stmt->bindValue(':v_qtd_informada', $qtdInformada, PDO::PARAM_INT);
            $stmt->bindValue(':v_seqproduto', $seqproduto, PDO::PARAM_INT);
            $stmt->bindValue(':v_desc_produto', (string) ($descProduto ?? ''), PDO::PARAM_STR);

            $stmt->bindParam(':s_sfx', $sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_ico', $ico, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_tiporet', $tiporet, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 5);
            $stmt->bindParam(':s_msg', $msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 2000);

            $stmt->execute();

            if (strtoupper(trim($tiporet)) === 'S') {
                return [
                    'status' => 200,
                    'ret' => 'SUCESSO',
                    'tiporet' => $tiporet,
                    'sfx' => $sfx,
                    'ico' => $ico,
                    'msg' => $msg
                ];
            }

            // Aqui é importante: fora tolerância => tiporet E, mas sfx/ico vem como warning
            return [
                'status' => 400,
                'ret' => 'ERRO',
                'tiporet' => $tiporet ?: 'E',
                'sfx' => $sfx ?: 'error',
                'ico' => $ico ?: 'warning',
                'msg' => $msg ?: 'Falha ao conferir item'
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'tiporet' => 'E',
                'sfx' => 'error',
                'ico' => 'danger',
                'msg' => $e->getMessage()
            ];
        }
    }

    /**
     * STATUS DA CARGA (fn_status_carga) - SYS_REFCURSOR
     */
    public function StatusCarga(int $nrocarga): array
    {
        $plsql = "
            BEGIN
                :v_rc := " . DB_WEBSCHEMA . ".megag_pkg_confsepar.fn_status_carga(:p_nrocarga);
            END;
        ";

        return $this->fetchRefCursor($plsql, [
            ':p_nrocarga' => $nrocarga
        ], ':v_rc');
    }

    /**
     * Retorna codigos de barra (codmapa) válidos para a carga (fn_codbar) - SYS_REFCURSOR
     */
    public function Codbar(int $nrocarga): array
    {
        return [
            'status' => 410,
            'ret' => 'ERRO',
            'msg' => 'fn_codbar não existe na SPEC atual.'
        ];
    }

    /**
     * Valida QR/Etiqueta do Cliente junto com a GS1 do Fornecedor.
     */
    public function ConsultaQrGs1(
        int $nrocarga,
        int $seqlote,
        int $nroquebra,
        int $seqcontroletq,
        string $gs1,
        string $codprodutivo
    ): array {
        try {
            $sfx = '';
            $ico = '';
            $tiporet = '';
            $msg = '';

            $sql = "
                BEGIN
                    " . DB_WEBSCHEMA . ".megag_pkg_confsepar.proc_leitura_qr_gs1(
                        p_nrocarga      => :p_nrocarga,
                        p_seqlote       => :p_seqlote,
                        p_nroquebra     => :p_nroquebra,
                        p_seqcontroletq => :p_seqcontroletq,
                        p_gs1           => :p_gs1,
                        p_codprodutivo  => :p_codprodutivo,
                        s_sfx           => :s_sfx,
                        s_ico           => :s_ico,
                        s_tiporet       => :s_tiporet,
                        s_msg           => :s_msg
                    );
                END;
            ";

            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':p_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->bindValue(':p_seqlote', $seqlote, PDO::PARAM_INT);
            $stmt->bindValue(':p_nroquebra', $nroquebra, PDO::PARAM_INT);
            $stmt->bindValue(':p_seqcontroletq', $seqcontroletq, PDO::PARAM_INT);
            $gs1 = trim((string) $gs1);
            $stmt->bindParam(':p_gs1', $gs1, PDO::PARAM_STR, 4000);
            $stmt->bindValue(':p_codprodutivo', $codprodutivo, PDO::PARAM_STR);

            $stmt->bindParam(':s_sfx', $sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':s_ico', $ico, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':s_tiporet', $tiporet, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':s_msg', $msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 4000);

            $stmt->execute();

            $ok = (strtoupper(trim($tiporet)) === 'S');

            return [
                'status' => $ok ? 200 : 400,
                'ret' => $ok ? 'SUCESSO' : 'ERRO',
                'tiporet' => $tiporet ?: ($ok ? 'S' : 'E'),
                'sfx' => $sfx ?: ($ok ? 'success' : 'error'),
                'ico' => $ico ?: ($ok ? 'success' : 'warning'),
                'msg' => $msg ?: ($ok ? 'OK' : 'Falha ao consultar etiqueta'),
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'tiporet' => 'E',
                'sfx' => 'error',
                'ico' => 'danger',
                'msg' => $e->getMessage()
            ];
        }
    }

    /**
     * Lê/valida o MAPA (etiqueta do cliente) usando proc_le_mapa.
     * Retorna contexto: nrocarga/seqlote/nroquebra/coddepositante + msg padrão.
     */
    public function LeMapa(string $codmapa): array
    {
        try {
            $sqlMapa = "
                SELECT 
                    a.nrocarga,
                    a.seqlote,
                    a.nroquebra,
                    a.qtdembalagem as QTD_CAIXAS,
                    nvl(fe.pesoliquido, 0) as PESO_LIQUIDO,
                    (nvl(fe.pesoliquido, 0) * nvl(a.qtdembalagem, 1)) as PESO_TOTAL,
                    p.desccompleta as DESC_PRODUTO,
                    p.seqproduto as SEQPRODUTO
                FROM consinco.mlo_cargaecontroletq a
                LEFT JOIN consinco.map_produto p ON p.seqproduto = a.seqproduto
                LEFT JOIN consinco.map_famembalagem fe ON fe.seqfamilia = p.seqfamilia AND fe.qtdembalagem = a.qtdembalagem
                WHERE a.seqcontroletq = :seqcontroletq
            ";
            $stmtMapa = $this->conn->prepare($sqlMapa);

            $codmapa = trim((string) $codmapa);
            $stmtMapa->bindValue(':seqcontroletq', $codmapa, PDO::PARAM_INT);
            $stmtMapa->execute();
            $mapaData = $stmtMapa->fetch(PDO::FETCH_ASSOC);

            if ($mapaData) {
                return [
                    'status' => 200,
                    'ret' => 'SUCESSO',
                    'tiporet' => 'S',
                    'sfx' => 'success',
                    'ico' => 'success',
                    'msg' => 'Etiqueta lida com sucesso',

                    // OUTs passados pro backend
                    'o_nrocarga' => (int) $mapaData['NROCARGA'],
                    'o_seqlote' => (int) $mapaData['SEQLOTE'],
                    'o_nroquebra' => (int) $mapaData['NROQUEBRA'],
                    'o_coddepositante' => 0,
                    'dados_etiqueta' => $mapaData
                ];
            } else {
                return [
                    'status' => 400,
                    'ret' => 'ERRO',
                    'tiporet' => 'E',
                    'sfx' => 'error',
                    'ico' => 'warning',
                    'msg' => 'Etiqueta não identificada pela carga'
                ];
            }
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'tiporet' => 'E',
                'sfx' => 'error',
                'ico' => 'danger',
                'msg' => $e->getMessage()
            ];
        }
    }

    /**
     * LISTA DE LETRAS DA SESSÃO (fn_lista_letras) - SYS_REFCURSOR
     */
    public function ListaLetrasSessao(int $nrocarga): array
    {
        $plsql = "
            BEGIN
                :v_rc := " . DB_WEBSCHEMA . ".megag_pkg_confsepar.fn_lista_letras(:p_nrocarga);
            END;
        ";

        return $this->fetchRefCursor($plsql, [
            ':p_nrocarga' => $nrocarga
        ], ':v_rc');
    }

    /**
     * Consulta GS1-128 (proc_consulta_gs1)
     * Retorna: DUN/SEQPRODUTO/QTDs/CODDEPOSSEPAR + msg padrão
     */
    public function ConsultaGs1(
        int $nrocarga,
        int $seqlote,
        int $nroquebra,
        int $coddepositante,
        string $gs1
    ): array {
        try {
            $sfx = '';
            $ico = '';
            $tiporet = '';
            $msg = '';

            // OUTs
            $o_dun = '';
            $o_peso_kg = '';
            $o_seqproduto = '';
            $o_qtd_solic = '';
            $o_qtd_sep = '';
            $o_qtd_emb = '';
            $o_coddepossepar = '';

            $sql = "
                BEGIN
                    " . DB_WEBSCHEMA . ".megag_pkg_confsepar.proc_consulta_gs1(
                        :p_nrocarga,
                        :p_seqlote,
                        :p_nroquebra,
                        :p_coddepositante,
                        :p_gs1,
                        :o_dun,
                        :o_peso_kg,
                        :o_seqproduto,
                        :o_qtd_solic,
                        :o_qtd_sep,
                        :o_qtd_emb,
                        :o_coddepossepar,
                        :s_sfx,
                        :s_ico,
                        :s_tiporet,
                        :s_msg
                    );
                END;
            ";

            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':p_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->bindValue(':p_seqlote', $seqlote, PDO::PARAM_INT);
            $stmt->bindValue(':p_nroquebra', $nroquebra, PDO::PARAM_INT);
            $stmt->bindValue(':p_coddepositante', $coddepositante, PDO::PARAM_INT);

            // IMPORTANTÍSSIMO: GS1 é grande -> bind com tamanho grande para evitar ORA-03131
            $gs1 = trim((string) $gs1);
            $stmt->bindParam(':p_gs1', $gs1, PDO::PARAM_STR, 4000);

            // OUTs (use string p/ evitar dor com OCI)
            $stmt->bindParam(':o_dun', $o_dun, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':o_peso_kg', $o_peso_kg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':o_seqproduto', $o_seqproduto, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':o_qtd_solic', $o_qtd_solic, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':o_qtd_sep', $o_qtd_sep, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':o_qtd_emb', $o_qtd_emb, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':o_coddepossepar', $o_coddepossepar, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);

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
                'msg' => $msg ?: ($ok ? 'OK' : 'Falha ao consultar GS1'),

                'gs1' => [
                    'dun' => ($o_dun !== '' ? (string) $o_dun : null),
                    'peso_kg' => ($o_peso_kg !== '' ? (float) $o_peso_kg : null),
                    'seqproduto' => ($o_seqproduto !== '' ? (int) $o_seqproduto : null),
                    'qtd_solic' => ($o_qtd_solic !== '' ? (float) $o_qtd_solic : null),
                    'qtd_sep' => ($o_qtd_sep !== '' ? (float) $o_qtd_sep : null),
                    'qtd_emb' => ($o_qtd_emb !== '' ? (float) $o_qtd_emb : null),
                    'coddepossepar' => ($o_coddepossepar !== '' ? (string) $o_coddepossepar : null),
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
     * Confere GS1-128 (proc_confere_gs1)
     * Observação: grava o GS1 completo como etiqueta.
     */
    public function ConfereGs1(
        int $nrocarga,
        int $seqlote,
        int $nroquebra,
        int $coddepositante,
        string $letra,
        string $gs1,
        int $codprodutivo,
        float $pesoInformado,
        int $qtdInformada
    ): array {
        try {
            $sfx = '';
            $ico = '';
            $tiporet = '';
            $msg = '';

            $sql = "
                BEGIN
                    " . DB_WEBSCHEMA . ".megag_pkg_confsepar.proc_confere_gs1(
                        :p_nrocarga,
                        :p_seqlote,
                        :p_nroquebra,
                        :p_coddepositante,
                        :p_letra,
                        :p_gs1,
                        :p_codprodutivo,
                        :p_peso_informado,
                        :p_qtd_informada,
                        :s_sfx,
                        :s_ico,
                        :s_tiporet,
                        :s_msg
                    );
                END;
            ";

            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':p_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->bindValue(':p_seqlote', $seqlote, PDO::PARAM_INT);
            $stmt->bindValue(':p_nroquebra', $nroquebra, PDO::PARAM_INT);
            $stmt->bindValue(':p_coddepositante', $coddepositante, PDO::PARAM_INT);

            $stmt->bindValue(':p_letra', (string) $letra, PDO::PARAM_STR);

            // IMPORTANTÍSSIMO: GS1 é grande -> bind com tamanho grande para evitar ORA-03131
            $gs1 = trim((string) $gs1);
            $stmt->bindParam(':p_gs1', $gs1, PDO::PARAM_STR, 4000);

            $stmt->bindValue(':p_codprodutivo', $codprodutivo, PDO::PARAM_INT);

            $stmt->bindValue(':p_peso_informado', number_format($pesoInformado, 3, '.', ''), PDO::PARAM_STR);
            $stmt->bindValue(':p_qtd_informada', (int) $qtdInformada, PDO::PARAM_INT);

            $stmt->bindParam(':s_sfx', $sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_ico', $ico, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 20);
            $stmt->bindParam(':s_tiporet', $tiporet, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 5);
            $stmt->bindParam(':s_msg', $msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 2000);

            $stmt->execute();

            $ok = (strtoupper(trim($tiporet)) === 'S');

            if ($ok) {
                return [
                    'status' => 200,
                    'ret' => 'SUCESSO',
                    'tiporet' => $tiporet,
                    'sfx' => $sfx,
                    'ico' => $ico,
                    'msg' => $msg
                ];
            }

            return [
                'status' => 400,
                'ret' => 'ERRO',
                'tiporet' => $tiporet ?: 'E',
                'sfx' => $sfx ?: 'error',
                'ico' => $ico ?: 'warning',
                'msg' => $msg ?: 'Falha ao conferir GS1'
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
     * Retorna a lista de produtos (itens) a conferir no Lote/Quebra.
     * Replica a regra exata da antiga fn_listquebraconflote, com join para descricao,
     * garantindo que a tela possa exibir o progresso individual dos produtos.
     */
    public function ListarProdutosLote(int $nrocarga, int $seqlote, int $nroquebra): array
    {
        try {
            $sql = "
                SELECT *
                FROM TABLE(" . DB_WEBSCHEMA . ".megag_pkg_confsepar.fn_listcargalotequebra_list(:p_nrocarga, :p_seqlote, :p_nroquebra))
                ORDER BY seqproduto ASC
            ";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':p_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->bindValue(':p_seqlote', $seqlote, PDO::PARAM_INT);
            $stmt->bindValue(':p_nroquebra', $nroquebra, PDO::PARAM_INT);
            $stmt->execute();

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'status' => 200,
                'ret' => 'SUCESSO',
                'itens' => $rows
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'msg' => $e->getMessage()
            ];
        }
    }

    public function LiberaVisProd(int $nrocarga, int $seqlote, int $nroquebra, string $usuario, string $senha): array
    {
        try {
            $sql = "BEGIN " . DB_WEBSCHEMA . ".megag_pkg_confsepar.proc_libera_vis_prod(:p_nrocarga, :p_seqlote, :p_nroquebra, :p_usuario, :p_senha, :s_sfx, :s_ico, :s_tiporet, :s_msg); END;";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':p_nrocarga', $nrocarga, PDO::PARAM_INT);
            $stmt->bindValue(':p_seqlote', $seqlote, PDO::PARAM_INT);
            $stmt->bindValue(':p_nroquebra', $nroquebra, PDO::PARAM_INT);
            $stmt->bindValue(':p_usuario', $usuario, PDO::PARAM_STR);
            $stmt->bindValue(':p_senha', $senha, PDO::PARAM_STR);

            $sfx = '';
            $ico = '';
            $tiporet = '';
            $msg = '';

            $stmt->bindParam(':s_sfx', $sfx, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':s_ico', $ico, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
            $stmt->bindParam(':s_tiporet', $tiporet, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 5);
            $stmt->bindParam(':s_msg', $msg, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 4000);

            $stmt->execute();

            $tiporet = $tiporet ?: 'E';
            $sfx = $sfx ?: 'error';
            $ico = $ico ?: 'warning';
            $msg = $msg ?: 'Falha na verificação de permissão';

            return [
                'status' => strtoupper(trim((string) $tiporet)) === 'S' ? 200 : 400,
                'ret' => strtoupper(trim((string) $tiporet)) === 'S' ? 'SUCESSO' : 'ERRO',
                'tiporet' => trim((string) $tiporet),
                'sfx' => trim((string) $sfx),
                'ico' => trim((string) $ico),
                'msg' => trim((string) $msg)
            ];
        } catch (PDOException $e) {
            return [
                'status' => 500,
                'ret' => 'ERRO',
                'tiporet' => 'E',
                'sfx' => 'error',
                'ico' => 'danger',
                'msg' => 'PDO: ' . $e->getMessage()
            ];
        }
    }
}
