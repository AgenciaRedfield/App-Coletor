<?php
require_once(__DIR__ . '/config/init_config.php');

try {
    $nrocarga = 891960;
    $seqlote = 1;
    $nroquebra = 1;

    // Acessa conexao local para nao depender da variavel do db_connect
    $db = new PDO(DB_CONN_STR, DB_USER, DB_PASSWORD, DB_OPT);

    $sql = "
      with cte_cargas as (
        select 
               e.nrocarga,
               e.seqlote,
               e.nroquebra,
               ls.codlinhasepar,
               e.seqproduto,
               sum(e.qtdembalagem) qtdpedida,
               t.pesoinicial,
               t.pesofinal,
               t.toleranciapesomenor,
               t.toleranciapesomaior
        from consinco.mlo_cargaecontroletq e 
        inner join consinco.mlo_cargaepalete p on p.nrocarga = e.nrocarga and 
                                                  p.seqlote = e.seqlote and 
                                                  p.nroquebra = e.nroquebra
        inner join consinco.mlo_linhaseparacao ls on ls.codlinhasepar = p.tiplote and 
                                                     ls.nroempresa = e.nroempresa
        inner join consinco.mlo_linhasepartoleranciapeso t on t.codlinhasepar = ls.codlinhasepar and 
                                                              t.nroempresa = e.nroempresa
        where e.nrocarga = :p_nrocarga and e.seqlote = :p_seqlote and e.nroquebra = :p_nroquebra
        group by e.nrocarga, e.seqlote, e.nroquebra, e.seqproduto, ls.codlinhasepar, ls.desclinhasepar, t.pesoinicial, t.pesofinal, t.toleranciapesomenor, t.toleranciapesomaior
        having nvl(sum(e.qtdembalagem),0) between t.pesoinicial and t.pesofinal
      
      ), cte_qtdconf as (
      
        select a.nrocarga,
               a.seqlote,
               a.nroquebra,
               a.seqproduto,
               count(distinct a.seqcontroletq) qtdetqtotal,
               count(distinct aa.seqcontroletq) qtdetqconf,
               sum(aa.qtdconferida) qtdconferida
        from consinco.mlo_cargaecontroletq a 
        left join " . DB_WEBSCHEMA . ".megag_confsepar_etqconf aa on aa.seqcontroletq = a.seqcontroletq
        where a.nrocarga = :p_nrocarga and a.seqlote = :p_seqlote and a.nroquebra = :p_nroquebra
        group by a.nrocarga, a.seqlote, a.nroquebra, a.seqproduto
      
      )
      select a.nrocarga,
             a.seqlote,
             a.nroquebra,
             a.codlinhasepar,
             a.seqproduto,
             mp.desccompleta as descproduto,
             c.qtdetqtotal,
             c.qtdetqconf,
             a.qtdpedida,
             nvl(c.qtdconferida,0) qtdconferida,
             (a.qtdpedida-((a.qtdpedida/100)*a.toleranciapesomenor)) qtdatendmin,
             (a.qtdpedida+((a.qtdpedida/100)*a.toleranciapesomaior)) qtdatendmax
      from cte_cargas a
      left join cte_qtdconf c on c.nrocarga = a.nrocarga and
                                 c.seqlote = a.seqlote and
                                 c.nroquebra = a.nroquebra and
                                 c.seqproduto = a.seqproduto
      left join consinco.map_produto mp on mp.seqproduto = a.seqproduto
    ";

    $stmt = $db->prepare($sql);
    $stmt->bindValue(':p_nrocarga', $nrocarga, PDO::PARAM_INT);
    $stmt->bindValue(':p_seqlote', $seqlote, PDO::PARAM_INT);
    $stmt->bindValue(':p_nroquebra', $nroquebra, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}
