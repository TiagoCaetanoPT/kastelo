<?php

namespace Database\Seeders;

use App\Models\Aluno;
use App\Models\PagamentoMensal;
use App\Models\PedidoExperimental;
use App\Models\Presenca;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DojoDemoSeeder extends Seeder
{
    public function run(): void
    {
        $passwordPadrao = Hash::make('karate123');

        // =====================================================================
        // 1. PRATICANTES ATIVOS (DIVERSOS CENÁRIOS PARA TESTES CRM E TREINO)
        // =====================================================================
        $alunosDemo = [
            // Cenário A: Menor com Encarregado de Educação e mensalidades em dia
            [
                'nome'                   => 'Martim Silva Rodrigues',
                'genero'                 => 'Masculino',
                'data_nascimento'        => '2016-05-14',
                'num_identificacao'      => '15489231',
                'nif'                    => '289451230',
                'email'                  => 'martim.rodrigues@exemplo.pt',
                'telefone'               => '912345678',
                'encarregado'            => 'Ana Sofia Silva',
                'encarregado_parentesco' => 'Mãe',
                'encarregado_email'      => 'anasofia.silva@exemplo.pt',
                'encarregado_telefone'   => '912345678',
                'morada'                 => 'Rua Comissão de Iniciativa, nº 18, 2º Esq',
                'codigo_postal'          => '2410-098',
                'localidade'             => 'Leiria',
                'faturacao_diferente'    => false,
                'escalao'                => 'Jovem (7-13)',
                'polo'                   => 'Leiria Centro (Andrinos)',
                'graduacao'              => '8º Kyu - Cinto Amarelo',
                'mensalidade_valor'      => 30.00,
                'data_inicio_cobranca'   => now()->subMonths(2)->startOfMonth()->toDateString(),
                'isento_mensalidade'     => false,
                'seguro_estado'          => 'Ativo',
                'apto_exame'             => true,
                'notas'                  => 'Excelente evolução no Kata Heian Shodan.',
                'notas_tecnicas'         => 'Pronto para exame de cinto laranja na próxima época.',
                'notas_administrativas'  => 'Pagamento habitual por MBWay até dia 8.',
                'ativo'                  => true,
                'meses_pagos'            => [0, 1, 2], // Tudo pago
            ],

            // Cenário B: Menor com 3 meses de dívida acumulada (testar FIFO e alertas na chamada)
            [
                'nome'                   => 'Leonor Mendes Costa',
                'genero'                 => 'Feminino',
                'data_nascimento'        => '2015-09-22',
                'num_identificacao'      => '16234890',
                'nif'                    => '294120588',
                'email'                  => 'leonor.costa@exemplo.pt',
                'telefone'               => '963214587',
                'encarregado'            => 'Carlos Alberto Costa',
                'encarregado_parentesco' => 'Pai',
                'encarregado_email'      => 'carlos.costa@exemplo.pt',
                'encarregado_telefone'   => '963214587',
                'morada'                 => 'Avenida Marquês de Pombal, Lote 4, 1º Dto',
                'codigo_postal'          => '2410-152',
                'localidade'             => 'Leiria',
                'faturacao_diferente'    => false,
                'escalao'                => 'Jovem (7-13)',
                'polo'                   => 'Leiria Centro (Andrinos)',
                'graduacao'              => '7º Kyu - Cinto Laranja',
                'mensalidade_valor'      => 30.00,
                'data_inicio_cobranca'   => now()->subMonths(2)->startOfMonth()->toDateString(),
                'isento_mensalidade'     => false,
                'seguro_estado'          => 'Por Renovar',
                'apto_exame'             => false,
                'notas'                  => 'Alergia ligeira a pólen.',
                'notas_administrativas'  => 'Encarregado pediu para acertar as mensalidades em atraso no início do mês.',
                'ativo'                  => true,
                'meses_pagos'            => [], // 3 meses em dívida (90€)
            ],

            // Cenário C: Adulto Competição com faturação em nome de empresa e 1 mês em atraso
            [
                'nome'                   => 'Tiago Alexandre Ferreira',
                'genero'                 => 'Masculino',
                'data_nascimento'        => '1994-03-10',
                'num_identificacao'      => '14123987',
                'nif'                    => '234891022',
                'email'                  => 'tiago.ferreira@exemplo.pt',
                'telefone'               => '918765432',
                'morada'                 => 'Rua de Santo André, nº 42',
                'codigo_postal'          => '2405-018',
                'localidade'             => 'Maceira',
                'faturacao_diferente'    => true,
                'faturacao_nome'         => 'Ferreira & Soluções Digitais, Lda.',
                'faturacao_nif'          => '514892310',
                'faturacao_morada'       => 'Zona Industrial da Casal do Cego, Pavilhão 3',
                'faturacao_codigo_postal'=> '2415-315',
                'faturacao_localidade'   => 'Leiria',
                'escalao'                => 'Competição',
                'polo'                   => 'Polo Maceira',
                'graduacao'              => '1º Dan - Cinto Negro',
                'mensalidade_valor'      => 35.00,
                'data_inicio_cobranca'   => now()->subMonths(3)->startOfMonth()->toDateString(),
                'isento_mensalidade'     => false,
                'seguro_estado'          => 'Ativo',
                'apto_exame'             => false,
                'notas_tecnicas'         => 'Atleta federado Kumite -75kg. Treino específico às quintas.',
                'ativo'                  => true,
                'meses_pagos'            => [1, 2, 3], // Pagou os anteriores, deve apenas o mês corrente (35€)
            ],

            // Cenário D: Infantil Polo Maceira com 1 mês isento por atestado médico
            [
                'nome'                   => 'Sofia Beatriz Oliveira',
                'genero'                 => 'Feminino',
                'data_nascimento'        => '2020-11-03',
                'num_identificacao'      => '17894561',
                'nif'                    => '305129874',
                'email'                  => 'sofia.oliveira@exemplo.pt',
                'telefone'               => '934561298',
                'encarregado'            => 'Mariana Oliveira',
                'encarregado_parentesco' => 'Mãe',
                'encarregado_email'      => 'mariana.oliveira@exemplo.pt',
                'encarregado_telefone'   => '934561298',
                'morada'                 => 'Travessa da Escola Velha, nº 9',
                'codigo_postal'          => '2405-024',
                'localidade'             => 'Maceira',
                'faturacao_diferente'    => false,
                'escalao'                => 'Infantil (4-6)',
                'polo'                   => 'Polo Maceira',
                'graduacao'              => '9º Kyu - Cinto Branco/Amarelo',
                'mensalidade_valor'      => 25.00,
                'data_inicio_cobranca'   => now()->subMonths(2)->startOfMonth()->toDateString(),
                'isento_mensalidade'     => false,
                'seguro_estado'          => 'Ativo',
                'apto_exame'             => true,
                'ativo'                  => true,
                'meses_pagos'            => [0, 2],
                'meses_isentos'          => [1 => 'Atestado médico (fratura no braço)'],
            ],

            // Cenário E: Adulto Isento Permanente (ex: monitor auxiliar / bolsa social)
            [
                'nome'                   => 'Diogo Manuel Santos',
                'genero'                 => 'Masculino',
                'data_nascimento'        => '1999-07-19',
                'num_identificacao'      => '14987123',
                'nif'                    => '245678912',
                'email'                  => 'diogo.santos@exemplo.pt',
                'telefone'               => '915432198',
                'morada'                 => 'Rua Dr. José Jardim, nº 12, 3º B',
                'codigo_postal'          => '2400-165',
                'localidade'             => 'Leiria',
                'faturacao_diferente'    => false,
                'escalao'                => 'Adultos (+14)',
                'polo'                   => 'Leiria Centro (Andrinos)',
                'graduacao'              => '2º Kyu - Cinto Castanho',
                'mensalidade_valor'      => 35.00,
                'data_inicio_cobranca'   => now()->subMonths(4)->startOfMonth()->toDateString(),
                'isento_mensalidade'     => true,
                'seguro_estado'          => 'Ativo',
                'apto_exame'             => true,
                'notas_administrativas'  => 'Isento de mensalidade por apoio nos treinos infantis.',
                'ativo'                  => true,
                'meses_pagos'            => [],
            ],

            // Cenário F: Escolas / ATL com 4 meses em atraso (para testar isenção parcial + cobrança)
            [
                'nome'                   => 'Francisco Gabriel Almeida',
                'genero'                 => 'Masculino',
                'data_nascimento'        => '2017-02-28',
                'num_identificacao'      => '16789321',
                'nif'                    => '298745612',
                'email'                  => 'francisco.almeida@exemplo.pt',
                'telefone'               => '926789451',
                'encarregado'            => 'Patrícia Almeida',
                'encarregado_parentesco' => 'Mãe',
                'encarregado_email'      => 'patricia.almeida@exemplo.pt',
                'encarregado_telefone'   => '926789451',
                'morada'                 => 'Urbanização Quinta do Alçada, Lote 14',
                'codigo_postal'          => '2415-412',
                'localidade'             => 'Leiria',
                'faturacao_diferente'    => false,
                'escalao'                => 'Escolas / ATL',
                'polo'                   => 'Escolas / ATL',
                'graduacao'              => '10º Kyu - Cinto Branco',
                'mensalidade_valor'      => 20.00,
                'data_inicio_cobranca'   => now()->subMonths(3)->startOfMonth()->toDateString(),
                'isento_mensalidade'     => false,
                'seguro_estado'          => 'Por Renovar',
                'apto_exame'             => false,
                'ativo'                  => true,
                'meses_pagos'            => [], // 4 meses em atraso (80€)
            ],

            // Cenário G: Adulta em dia
            [
                'nome'                   => 'Inês Catarina Marques',
                'genero'                 => 'Feminino',
                'data_nascimento'        => '1988-12-09',
                'num_identificacao'      => '13456789',
                'nif'                    => '219876543',
                'email'                  => 'ines.marques@exemplo.pt',
                'telefone'               => '919876543',
                'morada'                 => 'Rua Capitão Mouzinho de Albuquerque, nº 55',
                'codigo_postal'          => '2400-194',
                'localidade'             => 'Leiria',
                'faturacao_diferente'    => false,
                'escalao'                => 'Adultos (+14)',
                'polo'                   => 'Leiria Centro (Andrinos)',
                'graduacao'              => '5º Kyu - Cinto Azul',
                'mensalidade_valor'      => 35.00,
                'data_inicio_cobranca'   => now()->subMonths(1)->startOfMonth()->toDateString(),
                'isento_mensalidade'     => false,
                'seguro_estado'          => 'Ativo',
                'apto_exame'             => true,
                'ativo'                  => true,
                'meses_pagos'            => [0, 1],
            ],

            // Cenário H: Ex-Aluno (Arquivo Inativo para testar reativação)
            [
                'nome'                   => 'Gonçalo Nuno Pereira',
                'genero'                 => 'Masculino',
                'data_nascimento'        => '2012-06-17',
                'num_identificacao'      => '15112233',
                'nif'                    => '276543210',
                'email'                  => 'goncalo.pereira@exemplo.pt',
                'telefone'               => '961122334',
                'encarregado'            => 'Rui Pereira',
                'encarregado_parentesco' => 'Pai',
                'encarregado_telefone'   => '961122334',
                'morada'                 => 'Rua da Carreira, nº 30',
                'codigo_postal'          => '2400-114',
                'localidade'             => 'Leiria',
                'escalao'                => 'Jovem (7-13)',
                'polo'                   => 'Leiria Centro (Andrinos)',
                'graduacao'              => '6º Kyu - Cinto Verde',
                'mensalidade_valor'      => 30.00,
                'data_inicio_cobranca'   => now()->subMonths(6)->startOfMonth()->toDateString(),
                'isento_mensalidade'     => false,
                'seguro_estado'          => 'Por Renovar',
                'apto_exame'             => false,
                'notas_administrativas'  => 'Inativo desde 15/06/2026 (mudança temporária de horário escolar).',
                'ativo'                  => false,
                'meses_pagos'            => [],
            ],
        ];

        foreach ($alunosDemo as $dados) {
            $mesesPagos = $dados['meses_pagos'] ?? [];
            $mesesIsentos = $dados['meses_isentos'] ?? [];
            unset($dados['meses_pagos'], $dados['meses_isentos']);

            // Cria ou reutiliza a conta de utilizador (Portal do Praticante)
            $user = User::firstOrCreate(
                ['email' => $dados['email']],
                [
                    'name'     => $dados['nome'],
                    'password' => $passwordPadrao,
                    'role'     => 'aluno',
                ]
            );

            $dados['user_id'] = $user->id;
            $aluno = Aluno::updateOrCreate(['email' => $dados['email']], $dados);

            // Regista pagamentos históricos
            foreach ($mesesPagos as $offsetMeses) {
                $dataRef = now()->subMonths($offsetMeses);
                PagamentoMensal::updateOrCreate(
                    [
                        'aluno_id' => $aluno->id,
                        'ano'      => (int) $dataRef->year,
                        'mes'      => (int) $dataRef->month,
                    ],
                    [
                        'valor'            => $aluno->mensalidade_valor,
                        'estado'           => 'Pago',
                        'metodo_pagamento' => $offsetMeses % 2 === 0 ? 'MBWay' : 'Numerário / Balcão',
                        'pago_em'          => $dataRef->copy()->day(5),
                    ]
                );
            }

            // Regista isenções pontuais (ex: atestado médico)
            foreach ($mesesIsentos as $offsetMeses => $motivo) {
                $dataRef = now()->subMonths($offsetMeses);
                PagamentoMensal::updateOrCreate(
                    [
                        'aluno_id' => $aluno->id,
                        'ano'      => (int) $dataRef->year,
                        'mes'      => (int) $dataRef->month,
                    ],
                    [
                        'valor'            => 0.00,
                        'estado'           => 'Isento',
                        'metodo_pagamento' => null,
                        'pago_em'          => $dataRef->copy()->day(10),
                        'observacoes'      => $motivo,
                    ]
                );
            }

            // Gera 4 registos de presenças recentes para os ativos
            if ($aluno->ativo) {
                for ($i = 1; $i <= 4; $i++) {
                    Presenca::updateOrCreate(
                        [
                            'aluno_id'    => $aluno->id,
                            'data_treino' => now()->subDays($i * 3)->toDateString(),
                        ],
                        [
                            'polo'   => $aluno->polo,
                            'estado' => ($i === 2 && $aluno->id % 2 === 0) ? 'Falta' : 'Presente',
                        ]
                    );
                }
            }
        }

        // =====================================================================
        // 2. LEADS DE AULAS EXPERIMENTAIS (PIPELINE DE CAPTAÇÃO)
        // =====================================================================
        $leadsDemo = [
            [
                'nome'     => 'Tomás Henriques Carvalho',
                'escalao'  => 'Jovem (7-13)',
                'telefone' => '914567890',
                'polo'     => 'Leiria Centro (Andrinos)',
                'mensagem' => 'Gostava de experimentar uma aula na próxima terça-feira às 18h30. Tem 9 anos.',
                'estado'   => 'Novo',
            ],
            [
                'nome'     => 'Beatriz Lopes Fernandes',
                'escalao'  => 'Adultos (+14)',
                'telefone' => '967890123',
                'polo'     => 'Polo Maceira',
                'mensagem' => 'Já pratiquei karaté Shotokan há alguns anos e queria retomar.',
                'estado'   => 'Contactado',
            ],
            [
                'nome'     => 'Matilde Sousa Ribeiro',
                'escalao'  => 'Infantil (4-6)',
                'telefone' => '931234567',
                'polo'     => 'Leiria Centro (Andrinos)',
                'mensagem' => 'Pedido para aula experimental de sábado de manhã.',
                'estado'   => 'Novo',
            ],
        ];

        foreach ($leadsDemo as $lead) {
            PedidoExperimental::firstOrCreate(
                ['telefone' => $lead['telefone'], 'nome' => $lead['nome']],
                $lead
            );
        }
    }
}