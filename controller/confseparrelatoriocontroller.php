<?php
require_once(__DIR__ . '/../config/init_config.php');
require_once(__DIR__ . '/../model/confseparrelatoriomodel.php');

class ConfseparRelatorioController
{
    private ConfseparRelatorioModel $model;

    public function __construct()
    {
        $this->model = new ConfseparRelatorioModel();
        if (!isset($_SESSION)) session_start();
    }

    private function getCargaSessao(): int
    {
        return (int)($_SESSION['confsepar']['nrocarga'] ?? 0);
    }

    public function ExportaSinteticoCsv()
    {
        $nrocarga = $this->getCargaSessao();
        if ($nrocarga <= 0) {
            http_response_code(400);
            echo "Carga não definida em sessão.";
            exit();
        }

        $data = $this->model->gerarSintetico($nrocarga);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="confsepar_sintetico_'.$nrocarga.'.csv"');

        $out = fopen('php://output', 'w');

        // BOM para Excel abrir UTF-8 correto
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

        // Seção 1: Produtos
        fputcsv($out, ['RELATORIO SINTETICO - PRODUTOS']);
        fputcsv($out, ['CARGA', $nrocarga]);
        fputcsv($out, []);
        fputcsv($out, ['CODPRODUTO','GTIN','DESCRICAO','QTD_CONFERIDA','QTD_CONTAGENS','CODPRODUTIVO','NOME']);

        foreach (($data['produtos'] ?? []) as $p) {
            fputcsv($out, [
                $p['codproduto'] ?? '',
                $p['gtin'] ?? '',
                $p['descricao'] ?? '',
                $p['qtd_itens'] ?? 0,
                $p['qtd_contagens'] ?? 0,
                $p['produtivo'] ?? '',
                $p['nome'] ?? ''
            ]);
        }

        // Seção 2: Autorizações
        fputcsv($out, []);
        fputcsv($out, []);
        fputcsv($out, ['RELATORIO SINTETICO - AUTORIZACOES DE TOLERANCIA']);
        fputcsv($out, ['DATA_HORA','CODPRODUTIVO','NOME','CODLINHASEPAR','PESO_SOLIC','PESO_CONF','CAIXAS_SOLIC','CAIXAS_CONF','MOTIVO']);

        foreach (($data['autorizacoes'] ?? []) as $a) {
            fputcsv($out, [
                $a['ts'] ?? '',
                $a['codprodutivo'] ?? '',
                $a['nome'] ?? '',
                $a['codlinhasepar'] ?? '',
                $a['peso_solic'] ?? '',
                $a['peso_conf'] ?? '',
                $a['caixas_solic'] ?? '',
                $a['caixas_conf'] ?? '',
                $a['motivo'] ?? ''
            ]);
        }

        fclose($out);
        exit();
    }

    public function ExportaAnaliticoCsv()
    {
        $nrocarga = $this->getCargaSessao();
        if ($nrocarga <= 0) {
            http_response_code(400);
            echo "Carga não definida em sessão.";
            exit();
        }

        $data = $this->model->gerarAnalitico($nrocarga);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="confsepar_analitico_'.$nrocarga.'.csv"');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

        fputcsv($out, ['RELATORIO ANALITICO']);
        fputcsv($out, ['CARGA', $nrocarga]);
        fputcsv($out, ['INICIO', $data['inicio'] ?? '']);
        fputcsv($out, ['FIM', $data['fim'] ?? '']);
        fputcsv($out, ['QTD_VOLUMES_CONFERIDOS', $data['qtd_volumes'] ?? 0]);
        fputcsv($out, []);

        // Produtivos
        fputcsv($out, ['PRODUTIVOS ENVOLVIDOS']);
        fputcsv($out, ['CODPRODUTIVO','NOME']);
        foreach (($data['produtivos'] ?? []) as $cod => $nome) {
            fputcsv($out, [$cod, $nome]);
        }

        fputcsv($out, []);
        fputcsv($out, ['TEMPO ENTRE ITENS']);
        fputcsv($out, ['DATA_HORA','CODPRODUTIVO','NOME','CODLINHASEPAR','CODPRODUTO','DESCRICAO','TEMPO_DESDE_ANTERIOR_SEG']);

        foreach (($data['tempos'] ?? []) as $t) {
            fputcsv($out, [
                $t['ts'] ?? '',
                $t['codprodutivo'] ?? '',
                $t['nome'] ?? '',
                $t['codlinhasepar'] ?? '',
                $t['codproduto'] ?? '',
                $t['descricao'] ?? '',
                $t['tempo_desde_anterior_seg'] ?? ''
            ]);
        }

        fputcsv($out, []);
        fputcsv($out, ['COMPARATIVO DE CONTAGENS (STUB - AGUARDANDO PKG)']);

        fclose($out);
        exit();
    }
}

$c = new ConfseparRelatorioController();

$action = $_GET['action'] ?? '';
if ($action === 'sintetico_csv') $c->ExportaSinteticoCsv();
if ($action === 'analitico_csv') $c->ExportaAnaliticoCsv();

http_response_code(400);
echo "Ação inválida.";
exit();
