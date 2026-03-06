<?php
require_once(__DIR__ . '/../config/confsepar_logger.php');

class ConfseparRelatorioModel
{
    /**
     * Monta relatório sintético a partir do log
     */
    public function gerarSintetico(int $nrocarga): array
    {
        $events = confsepar_log_read($nrocarga);

        // Agrupar itens finalizados por produto
        $produtos = []; // chave: codproduto|gtin
        $autorizacoes = []; // lista de autorizações

        foreach ($events as $e) {
            $ev = $e['event'] ?? '';
            $p  = $e['payload'] ?? [];

            if ($ev === 'FINALIZOU_ITEM') {
                $key = ($p['codproduto'] ?? '0') . '|' . ($p['gtin'] ?? '');
                if (!isset($produtos[$key])) {
                    $produtos[$key] = [
                        'codproduto' => $p['codproduto'] ?? '',
                        'gtin'       => $p['gtin'] ?? '',
                        'descricao'  => $p['descricao'] ?? '',
                        'qtd_itens'  => 0,
                        'qtd_contagens' => 0,
                        'produtivo'  => $e['codprodutivo'] ?? '',
                        'nome'       => $e['nome'] ?? ''
                    ];
                }
                $produtos[$key]['qtd_itens']++;
                $produtos[$key]['qtd_contagens']++; // stub: 1 contagem por finalização
            }

            if ($ev === 'AUTORIZACAO_TOLERANCIA') {
                $autorizacoes[] = [
                    'ts'          => $e['ts'] ?? '',
                    'codprodutivo'=> $e['codprodutivo'] ?? '',
                    'nome'        => $e['nome'] ?? '',
                    'codlinhasepar'=> $p['codlinhasepar'] ?? '',
                    'peso_solic'  => $p['peso_solic'] ?? '',
                    'peso_conf'   => $p['peso_conf'] ?? '',
                    'caixas_solic'=> $p['caixas_solic'] ?? '',
                    'caixas_conf' => $p['caixas_conf'] ?? '',
                    'motivo'      => $p['motivo'] ?? ''
                ];
            }
        }

        return [
            'produtos' => array_values($produtos),
            'autorizacoes' => $autorizacoes
        ];
    }

    /**
     * Monta relatório analítico a partir do log
     */
    public function gerarAnalitico(int $nrocarga): array
    {
        $events = confsepar_log_read($nrocarga);

        $inicio = null;
        $fim = null;

        $finalizacoes = []; // para calcular tempo entre itens
        $produtivos = []; // acompanhamento

        foreach ($events as $e) {
            $ev = $e['event'] ?? '';
            $epoch = (int)($e['epoch'] ?? 0);

            if ($ev === 'INICIO_CARGA') {
                if ($inicio === null || $epoch < $inicio) $inicio = $epoch;
            }
            if ($ev === 'FINALIZOU_ITEM') {
                $finalizacoes[] = $e;
                $fim = $epoch; // último item finalizado
            }

            $codp = $e['codprodutivo'] ?? '';
            $nome = $e['nome'] ?? '';
            if ($codp !== '') {
                $produtivos[$codp] = $nome;
            }
        }

        // Ordena finalizações por tempo
        usort($finalizacoes, fn($a,$b)=> ($a['epoch'] ?? 0) <=> ($b['epoch'] ?? 0));

        $tempos = [];
        $prev = null;
        foreach ($finalizacoes as $f) {
            $t = (int)($f['epoch'] ?? 0);
            $delta = ($prev === null) ? null : ($t - $prev);
            $prev = $t;

            $p = $f['payload'] ?? [];
            $tempos[] = [
                'ts' => $f['ts'] ?? '',
                'codprodutivo' => $f['codprodutivo'] ?? '',
                'nome' => $f['nome'] ?? '',
                'codlinhasepar' => $p['codlinhasepar'] ?? '',
                'codproduto' => $p['codproduto'] ?? '',
                'descricao' => $p['descricao'] ?? '',
                'tempo_desde_anterior_seg' => $delta
            ];
        }

        // volumes conferidos (stub): quantidade de FINALIZOU_ITEM
        $qtdVolumes = count($finalizacoes);

        return [
            'produtivos' => $produtivos,
            'inicio' => $inicio ? date('Y-m-d H:i:s', $inicio) : '',
            'fim' => $fim ? date('Y-m-d H:i:s', $fim) : '',
            'qtd_volumes' => $qtdVolumes,
            'tempos' => $tempos,
            'comparativo_contagens' => [] // stub (quando PKG existir)
        ];
    }
}
