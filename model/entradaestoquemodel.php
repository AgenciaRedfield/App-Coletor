<?php

class EntradaEstoqueModel
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    public function listarAjudantesMock(): array
    {
        return [
            ['id' => 101, 'nome' => 'Carlos Silva', 'apelido' => 'Carlão', 'matricula' => 'A101'],
            ['id' => 102, 'nome' => 'João Pedro', 'apelido' => 'JP', 'matricula' => 'A102'],
            ['id' => 103, 'nome' => 'Marcos Lima', 'apelido' => 'Marcão', 'matricula' => 'A103'],
            ['id' => 104, 'nome' => 'Rafael Souza', 'apelido' => 'Rafa', 'matricula' => 'A104'],
            ['id' => 105, 'nome' => 'Diego Alves', 'apelido' => 'Diego', 'matricula' => 'A105'],
        ];
    }

    public function obterRecebimentoMock(string $codigo): array
    {
        $codigo = strtoupper(trim($codigo));

        $cadastros = [
            '1001' => [
                'codigo' => '1001',
                'nota' => 'NF 84521',
                'fornecedor' => 'Frigorífico Estrela do Sul',
                'pesoNotaKg' => 18.45,
                'toleranciaKg' => 0.80,
                'observacao' => 'Carga refrigerada recebida no turno da manhã',
            ],
            '1002' => [
                'codigo' => '1002',
                'nota' => 'NF 84577',
                'fornecedor' => 'Agropecuária Vale Verde',
                'pesoNotaKg' => 12.30,
                'toleranciaKg' => 0.50,
                'observacao' => 'Produto com leitura de validade separada',
            ],
            '9999' => [
                'codigo' => '9999',
                'nota' => 'NF TESTE 9999',
                'fornecedor' => 'Fornecedor Mock Divergência',
                'pesoNotaKg' => 25.00,
                'toleranciaKg' => 0.30,
                'observacao' => 'Cenário preparado para exigir autorização do supervisor',
            ],
        ];

        if (isset($cadastros[$codigo])) {
            return $cadastros[$codigo];
        }

        return [
            'codigo' => $codigo !== '' ? $codigo : 'MOCK-001',
            'nota' => 'NF MOCK ' . str_pad((string) rand(1, 9999), 4, '0', STR_PAD_LEFT),
            'fornecedor' => 'Fornecedor Mock de Pesáveis',
            'pesoNotaKg' => 15.00,
            'toleranciaKg' => 0.75,
            'observacao' => 'Recebimento gerado automaticamente para homologação',
        ];
    }

    public function obterProdutoPorPulmaoMock(string $codigo): ?array
    {
        $codigo = strtoupper(trim($codigo));

        $produtos = [
            'PULM001' => [
                'codigoPulmao' => 'PULM001',
                'seqProduto' => '100200',
                'descricao' => 'Contra Filé Bovino Resfriado',
                'embalagemPadrao' => 'Caixa Térmica',
                'normaPadraoPalete' => 4,
                'validadeSeparada' => false,
            ],
            'PULM002' => [
                'codigoPulmao' => 'PULM002',
                'seqProduto' => '100310',
                'descricao' => 'Coxa e Sobrecoxa Congelada',
                'embalagemPadrao' => 'Caixa Master',
                'normaPadraoPalete' => 3,
                'validadeSeparada' => true,
            ],
            'PULM003' => [
                'codigoPulmao' => 'PULM003',
                'seqProduto' => '100415',
                'descricao' => 'Linguiça Toscana Resfriada',
                'embalagemPadrao' => 'Caixa Plástica',
                'normaPadraoPalete' => 5,
                'validadeSeparada' => false,
            ],
        ];

        return $produtos[$codigo] ?? null;
    }

    public function obterLeituraGs1Mock(string $codigoPulmao, string $gs1): ?array
    {
        $codigoPulmao = strtoupper(trim($codigoPulmao));
        $gs1 = strtoupper(trim($gs1));

        $leituras = [
            'PULM001' => [
                'GS1CF001' => ['pesoKg' => 4.25, 'embalagem' => 'Caixa Térmica', 'validade' => '12/04/2026'],
                'GS1CF002' => ['pesoKg' => 4.60, 'embalagem' => 'Caixa Térmica', 'validade' => '13/04/2026'],
                'GS1CF003' => ['pesoKg' => 4.90, 'embalagem' => 'Caixa Térmica', 'validade' => '13/04/2026'],
                'GS1CF004' => ['pesoKg' => 4.35, 'embalagem' => 'Caixa Térmica', 'validade' => '14/04/2026'],
            ],
            'PULM002' => [
                'GS1CX001' => ['pesoKg' => 3.85, 'embalagem' => 'Caixa Master', 'validade' => null],
                'GS1CX002' => ['pesoKg' => 3.90, 'embalagem' => 'Caixa Master', 'validade' => null],
                'GS1CX003' => ['pesoKg' => 4.05, 'embalagem' => 'Caixa Master', 'validade' => null],
            ],
            'PULM003' => [
                'GS1LG001' => ['pesoKg' => 2.10, 'embalagem' => 'Caixa Plástica', 'validade' => '18/04/2026'],
                'GS1LG002' => ['pesoKg' => 2.25, 'embalagem' => 'Caixa Plástica', 'validade' => '19/04/2026'],
                'GS1LG003' => ['pesoKg' => 2.05, 'embalagem' => 'Caixa Plástica', 'validade' => '20/04/2026'],
            ],
        ];

        if (isset($leituras[$codigoPulmao][$gs1])) {
            return $leituras[$codigoPulmao][$gs1];
        }

        if (!str_starts_with($gs1, 'GS1')) {
            return null;
        }

        return [
            'pesoKg' => 3.50,
            'embalagem' => 'Caixa Mock',
            'validade' => str_contains($codigoPulmao, '002') ? null : date('d/m/Y', strtotime('+10 days')),
        ];
    }

    public function credenciaisSupervisorMock(): array
    {
        return [
            'usuario' => 'supervisor',
            'senha' => '123456',
            'nome' => 'Supervisor Mock',
        ];
    }
}
