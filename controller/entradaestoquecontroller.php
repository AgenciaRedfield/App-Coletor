<?php
require_once(__DIR__ . '/../config/init_config.php');
require_once(__DIR__ . '/../model/entradaestoquemodel.php');

class EntradaEstoqueController
{
    private PDO $conn;
    private EntradaEstoqueModel $model;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
        $this->model = new EntradaEstoqueModel($conn);
        if (!isset($_SESSION)) {
            session_start();
        }
    }

    private function json(array $payload): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
        exit();
    }

    private function &sessao(): array
    {
        if (!isset($_SESSION['entradaestoque']) || !is_array($_SESSION['entradaestoque'])) {
            $_SESSION['entradaestoque'] = [];
        }

        return $_SESSION['entradaestoque'];
    }

    private function calcularResumo(array $sessao): array
    {
        $paletes = array_values($sessao['paletes'] ?? []);
        $totalCaixas = 0;
        $totalPeso = 0.0;
        $ultimoProduto = null;

        foreach ($paletes as $palete) {
            $totalCaixas += (int) ($palete['qtdCaixas'] ?? 0);
            $totalPeso += (float) ($palete['pesoTotalKg'] ?? 0);
            if (!empty($palete['produto'])) {
                $ultimoProduto = $palete['produto'];
            }
        }

        $cabecalho = $sessao['cabecalho'] ?? [];
        $pesoNota = (float) ($cabecalho['pesoNotaKg'] ?? 0);
        $tolerancia = (float) ($cabecalho['toleranciaKg'] ?? 0);
        $divergencia = round($totalPeso - $pesoNota, 3);
        $exigeAutorizacao = abs($divergencia) > $tolerancia;

        $paleteAtualNumero = (int) ($sessao['paleteAtual'] ?? 1);
        $paleteAtual = $sessao['paletes'][$paleteAtualNumero] ?? null;

        return [
            'paleteAtual' => $paleteAtualNumero,
            'produtoAtual' => $sessao['produtoAtual'] ?? null,
            'paleteAtualResumo' => $paleteAtual,
            'totalPaletes' => count($paletes),
            'totalCaixas' => $totalCaixas,
            'totalPesoKg' => round($totalPeso, 3),
            'pesoNotaKg' => round($pesoNota, 3),
            'divergenciaKg' => $divergencia,
            'toleranciaKg' => round($tolerancia, 3),
            'exigeAutorizacao' => $exigeAutorizacao,
            'autorizacao' => $sessao['autorizacao'] ?? null,
            'ajudantes' => $sessao['ajudantes'] ?? [],
            'cabecalho' => $cabecalho,
            'finalizado' => (bool) ($sessao['finalizado'] ?? false),
            'wmsEnviado' => (bool) ($sessao['wmsEnviado'] ?? false),
            'finalizadoEm' => $sessao['finalizadoEm'] ?? null,
        ];
    }

    public function IniciarFluxoMock(): void
    {
        $codigo = trim((string) ($_POST['codigo_recebimento'] ?? ''));
        if ($codigo === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Informe o identificador do recebimento.']);
        }

        $cabecalho = $this->model->obterRecebimentoMock($codigo);
        $sessao = [
            'cabecalho' => $cabecalho,
            'ajudantes' => [],
            'paleteAtual' => 1,
            'paletes' => [],
            'produtoAtual' => null,
            'pendenciaValidade' => null,
            'eventos' => [
                [
                    'dataHora' => date('d/m/Y H:i:s'),
                    'evento' => 'INICIO_RECEBIMENTO',
                    'observacao' => 'Recebimento mock iniciado',
                ]
            ],
            'iniciadoEm' => date('Y-m-d H:i:s'),
            'finalizado' => false,
            'wmsEnviado' => false,
            'autorizacao' => null,
        ];

        $_SESSION['entradaestoque'] = $sessao;

        $this->json([
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Recebimento iniciado com sucesso.',
            'redirect' => 'index.php?page=entradaestoqueajudantes',
            'cabecalho' => $cabecalho,
        ]);
    }

    public function ObterEstadoMock(): void
    {
        $sessao = $this->sessao();
        if (empty($sessao['cabecalho'])) {
            $this->json(['status' => 404, 'ret' => 'ERRO', 'msg' => 'Nenhum recebimento ativo na sessão.']);
        }

        $this->json([
            'status' => 200,
            'ret' => 'SUCESSO',
            'estado' => $this->calcularResumo($sessao),
            'pendenciaValidade' => $sessao['pendenciaValidade'] ?? null,
        ]);
    }

    public function ListarAjudantesMock(): void
    {
        $this->json([
            'status' => 200,
            'ret' => 'SUCESSO',
            'itens' => $this->model->listarAjudantesMock(),
            'selecionados' => $this->sessao()['ajudantes'] ?? [],
        ]);
    }

    public function SalvarAjudantesMock(): void
    {
        $ids = $_POST['ajudantes'] ?? [];
        if (!is_array($ids) || count($ids) === 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Selecione pelo menos um ajudante para continuar.']);
        }

        $catalogo = [];
        foreach ($this->model->listarAjudantesMock() as $ajudante) {
            $catalogo[(string) $ajudante['id']] = $ajudante;
        }

        $selecionados = [];
        foreach ($ids as $id) {
            $id = (string) $id;
            if (isset($catalogo[$id])) {
                $selecionados[] = $catalogo[$id];
            }
        }

        if (count($selecionados) === 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Nenhum ajudante válido foi selecionado.']);
        }

        $sessao = &$this->sessao();
        $sessao['ajudantes'] = $selecionados;
        $sessao['eventos'][] = [
            'dataHora' => date('d/m/Y H:i:s'),
            'evento' => 'SELECAO_AJUDANTES',
            'observacao' => count($selecionados) . ' ajudante(s) selecionado(s)',
        ];

        $this->json([
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Ajudantes salvos com sucesso.',
            'redirect' => 'index.php?page=receberentradaestoque',
        ]);
    }

    public function LerPulmaoMock(): void
    {
        $codigoPulmao = trim((string) ($_POST['codigo_pulmao'] ?? ''));
        if ($codigoPulmao === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Escaneie a etiqueta de pulmão para continuar.']);
        }

        $produto = $this->model->obterProdutoPorPulmaoMock($codigoPulmao);
        if (!$produto) {
            $this->json(['status' => 404, 'ret' => 'ERRO', 'msg' => 'Etiqueta de pulmão não encontrada na base mock.']);
        }

        $sessao = &$this->sessao();
        $paleteAtual = (int) ($sessao['paleteAtual'] ?? 1);
        $palete = $sessao['paletes'][$paleteAtual] ?? null;

        if ($palete && (int) ($palete['qtdCaixas'] ?? 0) > 0) {
            $produtoPalete = $palete['produto']['seqProduto'] ?? '';
            if ($produtoPalete !== '' && $produtoPalete !== $produto['seqProduto']) {
                $this->json([
                    'status' => 400,
                    'ret' => 'ERRO',
                    'msg' => 'Este palete já possui outro produto. Finalize ou avance para o próximo palete antes de trocar o pulmão.',
                ]);
            }
        }

        $sessao['produtoAtual'] = $produto;

        if (!isset($sessao['paletes'][$paleteAtual])) {
            $sessao['paletes'][$paleteAtual] = [
                'numero' => $paleteAtual,
                'produto' => $produto,
                'itens' => [],
                'qtdCaixas' => 0,
                'pesoTotalKg' => 0,
                'status' => 'EM_ANDAMENTO',
            ];
        } else {
            $sessao['paletes'][$paleteAtual]['produto'] = $produto;
        }

        $sessao['eventos'][] = [
            'dataHora' => date('d/m/Y H:i:s'),
            'evento' => 'LEITURA_PULMAO',
            'observacao' => $produto['codigoPulmao'] . ' - ' . $produto['descricao'],
        ];

        $this->json([
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Pulmão lido com sucesso.',
            'produto' => $produto,
            'estado' => $this->calcularResumo($sessao),
        ]);
    }

    public function LerGs1Mock(): void
    {
        $sessao = &$this->sessao();
        $produto = $sessao['produtoAtual'] ?? null;

        if (!$produto) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Leia primeiro a etiqueta de pulmão.']);
        }

        $gs1 = trim((string) ($_POST['codigo_gs1'] ?? ''));
        if ($gs1 === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Escaneie a etiqueta GS1-128.']);
        }

        $leitura = $this->model->obterLeituraGs1Mock($produto['codigoPulmao'], $gs1);
        if (!$leitura) {
            $this->json(['status' => 404, 'ret' => 'ERRO', 'msg' => 'GS1 não localizada na base mock.']);
        }

        $paleteAtual = (int) ($sessao['paleteAtual'] ?? 1);
        if (!isset($sessao['paletes'][$paleteAtual])) {
            $sessao['paletes'][$paleteAtual] = [
                'numero' => $paleteAtual,
                'produto' => $produto,
                'itens' => [],
                'qtdCaixas' => 0,
                'pesoTotalKg' => 0,
                'status' => 'EM_ANDAMENTO',
            ];
        }

        $palete = &$sessao['paletes'][$paleteAtual];
        $proximaQuantidade = (int) $palete['qtdCaixas'] + 1;
        if ($proximaQuantidade > (int) $produto['normaPadraoPalete']) {
            $this->json([
                'status' => 409,
                'ret' => 'LIMITE',
                'msg' => 'Norma padrão do palete ultrapassada. Avance para o próximo palete para continuar.',
                'bloquearInclusao' => true,
                'estado' => $this->calcularResumo($sessao),
            ]);
        }

        if (!empty($produto['validadeSeparada'])) {
            $sessao['pendenciaValidade'] = [
                'codigoGs1' => strtoupper($gs1),
                'pesoKg' => $leitura['pesoKg'],
                'embalagem' => $leitura['embalagem'],
            ];

            $this->json([
                'status' => 202,
                'ret' => 'VALIDADE',
                'msg' => 'Esta leitura requer validade em código separado. Escaneie a validade para concluir a caixa.',
                'pendenciaValidade' => $sessao['pendenciaValidade'],
                'estado' => $this->calcularResumo($sessao),
            ]);
        }

        $item = [
            'codigoGs1' => strtoupper($gs1),
            'pesoKg' => (float) $leitura['pesoKg'],
            'embalagem' => $leitura['embalagem'],
            'validade' => $leitura['validade'],
            'dataHora' => date('d/m/Y H:i:s'),
        ];

        $palete['itens'][] = $item;
        $palete['qtdCaixas'] = count($palete['itens']);
        $palete['pesoTotalKg'] = round(array_sum(array_column($palete['itens'], 'pesoKg')), 3);

        $sessao['eventos'][] = [
            'dataHora' => date('d/m/Y H:i:s'),
            'evento' => 'LEITURA_GS1',
            'observacao' => $gs1 . ' | Peso ' . number_format((float) $leitura['pesoKg'], 3, ',', '.'),
        ];

        $this->json([
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Caixa adicionada ao palete com sucesso.',
            'item' => $item,
            'estado' => $this->calcularResumo($sessao),
        ]);
    }

    public function RegistrarValidadeMock(): void
    {
        $sessao = &$this->sessao();
        $pendencia = $sessao['pendenciaValidade'] ?? null;
        $produto = $sessao['produtoAtual'] ?? null;

        if (!$pendencia || !$produto) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Não existe leitura pendente de validade.']);
        }

        $validade = trim((string) ($_POST['codigo_validade'] ?? ''));
        if ($validade === '') {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Informe ou escaneie a validade.']);
        }

        $paleteAtual = (int) ($sessao['paleteAtual'] ?? 1);
        $palete = &$sessao['paletes'][$paleteAtual];

        $proximaQuantidade = (int) $palete['qtdCaixas'] + 1;
        if ($proximaQuantidade > (int) $produto['normaPadraoPalete']) {
            $this->json([
                'status' => 409,
                'ret' => 'LIMITE',
                'msg' => 'Norma padrão do palete ultrapassada. Não foi possível concluir a caixa pendente.',
                'bloquearInclusao' => true,
                'estado' => $this->calcularResumo($sessao),
            ]);
        }

        $item = [
            'codigoGs1' => $pendencia['codigoGs1'],
            'pesoKg' => (float) $pendencia['pesoKg'],
            'embalagem' => $pendencia['embalagem'],
            'validade' => strtoupper($validade),
            'dataHora' => date('d/m/Y H:i:s'),
        ];

        $palete['itens'][] = $item;
        $palete['qtdCaixas'] = count($palete['itens']);
        $palete['pesoTotalKg'] = round(array_sum(array_column($palete['itens'], 'pesoKg')), 3);
        $sessao['pendenciaValidade'] = null;

        $sessao['eventos'][] = [
            'dataHora' => date('d/m/Y H:i:s'),
            'evento' => 'LEITURA_VALIDADE',
            'observacao' => 'Validade registrada para ' . $pendencia['codigoGs1'],
        ];

        $this->json([
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Validade registrada e caixa concluída.',
            'item' => $item,
            'estado' => $this->calcularResumo($sessao),
        ]);
    }

    public function ProximoPaleteMock(): void
    {
        $sessao = &$this->sessao();
        $paleteAtual = (int) ($sessao['paleteAtual'] ?? 1);
        $palete = $sessao['paletes'][$paleteAtual] ?? null;

        if (!$palete || (int) ($palete['qtdCaixas'] ?? 0) === 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Leia pelo menos uma caixa antes de avançar de palete.']);
        }

        $sessao['paletes'][$paleteAtual]['status'] = 'CONCLUIDO';
        $sessao['paleteAtual'] = $paleteAtual + 1;
        $sessao['produtoAtual'] = null;
        $sessao['pendenciaValidade'] = null;
        $sessao['eventos'][] = [
            'dataHora' => date('d/m/Y H:i:s'),
            'evento' => 'PROXIMO_PALETE',
            'observacao' => 'Palete ' . $paleteAtual . ' concluído',
        ];

        $this->json([
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Palete finalizado. Pronto para iniciar o próximo.',
            'estado' => $this->calcularResumo($sessao),
        ]);
    }

    public function ResumoFinalMock(): void
    {
        $sessao = $this->sessao();
        if (empty($sessao['cabecalho'])) {
            $this->json(['status' => 404, 'ret' => 'ERRO', 'msg' => 'Nenhum recebimento ativo.']);
        }

        $resumo = $this->calcularResumo($sessao);
        $this->json([
            'status' => 200,
            'ret' => 'SUCESSO',
            'resumo' => $resumo,
            'eventos' => array_values($sessao['eventos'] ?? []),
            'paletes' => array_values($sessao['paletes'] ?? []),
        ]);
    }

    public function AutorizarSupervisorMock(): void
    {
        $usuario = trim((string) ($_POST['usuario'] ?? ''));
        $senha = trim((string) ($_POST['senha'] ?? ''));
        $cred = $this->model->credenciaisSupervisorMock();

        if ($usuario !== $cred['usuario'] || $senha !== $cred['senha']) {
            $this->json(['status' => 401, 'ret' => 'ERRO', 'msg' => 'Usuário ou senha do supervisor inválidos.']);
        }

        $sessao = &$this->sessao();
        $sessao['autorizacao'] = [
            'nome' => $cred['nome'],
            'usuario' => $cred['usuario'],
            'dataHora' => date('d/m/Y H:i:s'),
        ];
        $sessao['eventos'][] = [
            'dataHora' => date('d/m/Y H:i:s'),
            'evento' => 'AUTORIZACAO_SUPERVISOR',
            'observacao' => 'Divergência autorizada pelo supervisor mock',
        ];

        $this->json([
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Supervisor autorizado com sucesso.',
            'resumo' => $this->calcularResumo($sessao),
        ]);
    }

    public function FinalizarRecebimentoMock(): void
    {
        $sessao = &$this->sessao();
        if (empty($sessao['cabecalho'])) {
            $this->json(['status' => 404, 'ret' => 'ERRO', 'msg' => 'Nenhum recebimento ativo para finalizar.']);
        }

        $resumo = $this->calcularResumo($sessao);
        if ($resumo['totalCaixas'] <= 0) {
            $this->json(['status' => 400, 'ret' => 'ERRO', 'msg' => 'Nenhuma caixa foi conferida.']);
        }

        if ($resumo['exigeAutorizacao'] && empty($resumo['autorizacao'])) {
            $this->json(['status' => 409, 'ret' => 'ERRO', 'msg' => 'É necessária autorização do supervisor para finalizar.']);
        }

        if (!empty($sessao['wmsEnviado'])) {
            $this->json([
                'status' => 200,
                'ret' => 'SUCESSO',
                'msg' => 'Recebimento já finalizado anteriormente e mantido no resumo final.',
                'resumo' => $this->calcularResumo($sessao),
                'eventos' => array_values($sessao['eventos'] ?? []),
                'paletes' => array_values($sessao['paletes'] ?? []),
            ]);
        }

        $sessao['finalizado'] = true;
        $sessao['wmsEnviado'] = true;
        $sessao['finalizadoEm'] = date('Y-m-d H:i:s');
        $sessao['eventos'][] = [
            'dataHora' => date('d/m/Y H:i:s'),
            'evento' => 'FINALIZACAO_RECEBIMENTO',
            'observacao' => 'Dados preparados para envio ao WMS',
        ];

        $this->json([
            'status' => 200,
            'ret' => 'SUCESSO',
            'msg' => 'Recebimento finalizado. Envio mock ao WMS concluído e resumo mantido na tela.',
            'resumo' => $this->calcularResumo($sessao),
            'eventos' => array_values($sessao['eventos'] ?? []),
            'paletes' => array_values($sessao['paletes'] ?? []),
        ]);
    }

    public function ExportarRelatorioMock(): void
    {
        $tipo = strtoupper(trim((string) ($_GET['tipo'] ?? 'SINTETICO')));
        $sessao = $this->sessao();
        if (empty($sessao['cabecalho'])) {
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Nenhum recebimento ativo.';
            exit();
        }

        $cabecalho = $sessao['cabecalho'];
        $nomeBase = 'entrada_estoque_' . strtolower($tipo) . '_' . preg_replace('/[^A-Z0-9\-]/i', '_', (string) $cabecalho['codigo']);

        if ($tipo === 'ANALITICO') {
            $dados = [];
            foreach (($sessao['eventos'] ?? []) as $evento) {
                $dados[] = [
                    'DATAHORA' => $evento['dataHora'] ?? '',
                    'EVENTO' => $evento['evento'] ?? '',
                    'OBSERVACAO' => $evento['observacao'] ?? '',
                ];
            }
        } else {
            $dados = [];
            foreach (($sessao['paletes'] ?? []) as $palete) {
                $dados[] = [
                    'PALETE' => $palete['numero'] ?? '',
                    'PRODUTO' => $palete['produto']['descricao'] ?? '',
                    'SEQPRODUTO' => $palete['produto']['seqProduto'] ?? '',
                    'CAIXAS' => $palete['qtdCaixas'] ?? 0,
                    'PESO_TOTAL_KG' => number_format((float) ($palete['pesoTotalKg'] ?? 0), 3, ',', '.'),
                    'AJUDANTES' => implode(', ', array_map(fn($a) => $a['nome'], $sessao['ajudantes'] ?? [])),
                ];
            }
        }

        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename={$nomeBase}.csv");

        $out = fopen('php://output', 'w');
        $cols = array_keys($dados[0] ?? ['INFO' => 'SEM_DADOS']);
        fputcsv($out, $cols, ';');
        foreach ($dados as $row) {
            $line = [];
            foreach ($cols as $c) {
                $line[] = $row[$c] ?? '';
            }
            fputcsv($out, $line, ';');
        }
        fclose($out);
        exit();
    }
}

if (isset($_POST['action'])) {
    $c = new EntradaEstoqueController($conn);

    if ($_POST['action'] === 'IniciarFluxoEntradaEstoqueMock') {
        $c->IniciarFluxoMock();
    }
    if ($_POST['action'] === 'ObterEstadoEntradaEstoqueMock') {
        $c->ObterEstadoMock();
    }
    if ($_POST['action'] === 'ListarAjudantesEntradaEstoqueMock') {
        $c->ListarAjudantesMock();
    }
    if ($_POST['action'] === 'SalvarAjudantesEntradaEstoqueMock') {
        $c->SalvarAjudantesMock();
    }
    if ($_POST['action'] === 'LerPulmaoEntradaEstoqueMock') {
        $c->LerPulmaoMock();
    }
    if ($_POST['action'] === 'LerGs1EntradaEstoqueMock') {
        $c->LerGs1Mock();
    }
    if ($_POST['action'] === 'RegistrarValidadeEntradaEstoqueMock') {
        $c->RegistrarValidadeMock();
    }
    if ($_POST['action'] === 'ProximoPaleteEntradaEstoqueMock') {
        $c->ProximoPaleteMock();
    }
    if ($_POST['action'] === 'ResumoFinalEntradaEstoqueMock') {
        $c->ResumoFinalMock();
    }
    if ($_POST['action'] === 'AutorizarSupervisorEntradaEstoqueMock') {
        $c->AutorizarSupervisorMock();
    }
    if ($_POST['action'] === 'FinalizarRecebimentoEntradaEstoqueMock') {
        $c->FinalizarRecebimentoMock();
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'ExportarRelatorioEntradaEstoqueMock') {
    $c = new EntradaEstoqueController($conn);
    $c->ExportarRelatorioMock();
}
