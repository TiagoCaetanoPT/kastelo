<?php

namespace Database\Seeders;

use App\Models\PlanoTreino;
use Illuminate\Database\Seeder;

class PlanoTreinoSeeder extends Seeder
{
    public function run(): void
    {
        $planos = [
            // =====================================================================
            // INFANTIL (3-6 / 4-6 ANOS) — PSICOMOTRICIDADE & INICIAÇÃO LÚDICA
            // =====================================================================
            [
                'titulo' => 'Psicomotricidade & Equilíbrio no Tatami',
                'escalao' => 'Infantil (4-6)',
                'nivel_graduacao' => 'Branco (Iniciação)',
                'duracao_min' => 45,
                'intensidade' => 'Moderada',
                'foco' => 'Psicomotricidade',
                'objetivo_principal' => 'Desenvolver equilíbrio estático/dinâmico, lateralidade e escuta ativa através de jogos motores.',
                'material_necessario' => 'Tatami EVA, cones coloridos, arcos ou cordas baixas',
                'adaptacoes' => 'Crianças com 3-4 anos podem caminhar sobre a linha em vez de saltar; reforçar elogio imediato e regras simples.',
                'blocos' => [
                    ['fase' => 'Abertura & Rei-ho', 'duracao' => 5, 'intensidade' => 'Baixa', 'descricao' => 'Sentar em Seiza, postura das mãos, cumprimento e regra de ouro: ouvir com atenção e cuidar dos colegas.'],
                    ['fase' => 'Aquecimento / Psicomotricidade', 'duracao' => 15, 'intensidade' => 'Moderada', 'descricao' => 'Estação de animais no tatami (caranguejo, rã, cobra, urso), parar ao sinal sonoro e contornar cones.'],
                    ['fase' => 'Parte Principal', 'duracao' => 18, 'intensidade' => 'Moderada', 'descricao' => 'Postura base (Zenkutsu-dachi simplificado), bloqueio alto (Age-uke) e soco frontal (Oi-zuki) em jogos de alvo suave.'],
                    ['fase' => 'Retorno à Calma', 'duracao' => 7, 'intensidade' => 'Baixa', 'descricao' => 'Respiração da vela/flor, alongamentos lúdicos em roda, partilha de 1 coisa boa da aula e saudação final.'],
                ],
            ],
            [
                'titulo' => 'Coordenação Bilateral & Atenção em Jogo',
                'escalao' => 'Infantil (4-6)',
                'nivel_graduacao' => 'Branco a Amarelo',
                'duracao_min' => 45,
                'intensidade' => 'Moderada',
                'foco' => 'Psicomotricidade',
                'objetivo_principal' => 'Trabalhar coordenação esquerda/direita, reação a estímulos visuais/auditivos e autocontrolo.',
                'material_necessario' => 'Tatami EVA, bolas leves ou almofadas de treino',
                'adaptacoes' => 'Reduzir o número de estímulos simultâneos nos mais novos; aumentar a velocidade de transição nos mais velhos.',
                'blocos' => [
                    ['fase' => 'Abertura & Rei-ho', 'duracao' => 5, 'intensidade' => 'Baixa', 'descricao' => 'Alinhamento, saudação e apresentação do desafio do dia: controlar o corpo antes de agir.'],
                    ['fase' => 'Aquecimento / Psicomotricidade', 'duracao' => 12, 'intensidade' => 'Moderada', 'descricao' => 'Deslocamentos laterais e frontais com mudança de direção ao comando de cor/palma.'],
                    ['fase' => 'Parte Principal', 'duracao' => 21, 'intensidade' => 'Moderada', 'descricao' => 'Sequência simples: guarda alta, passo à frente, defesa baixa (Gedan-barai) e resposta controlada com Kiai.'],
                    ['fase' => 'Retorno à Calma', 'duracao' => 7, 'intensidade' => 'Baixa', 'descricao' => 'Deitados no tatami, relaxamento muscular progressivo e saudação de encerramento.'],
                ],
            ],
            [
                'titulo' => 'Primeiros Passos com Kata Taikyoku Shodan (Lúdico)',
                'escalao' => 'Infantil (4-6)',
                'nivel_graduacao' => 'Amarelo',
                'duracao_min' => 45,
                'intensidade' => 'Moderada',
                'foco' => 'Kata',
                'objetivo_principal' => 'Memorizar a direção dos primeiros movimentos e a sequência básica de defesa + ataque.',
                'material_necessario' => 'Tatami EVA, marcadores de direção no solo',
                'adaptacoes' => 'Dividir o percurso em metades para não sobrecarregar a memória de trabalho.',
                'blocos' => [
                    ['fase' => 'Abertura & Rei-ho', 'duracao' => 5, 'intensidade' => 'Baixa', 'descricao' => 'Saudação inicial e revisão da postura firme e respeitosa.'],
                    ['fase' => 'Aquecimento / Psicomotricidade', 'duracao' => 10, 'intensidade' => 'Moderada', 'descricao' => 'Aquecimento articular com rotações de ombros, ancas, joelhos e tornozelos.'],
                    ['fase' => 'Parte Principal', 'duracao' => 23, 'intensidade' => 'Moderada', 'descricao' => 'Exploração guiada dos primeiros passos de Taikyoku Shodan com contagem pausada e repetição em espelho.'],
                    ['fase' => 'Retorno à Calma', 'duracao' => 7, 'intensidade' => 'Baixa', 'descricao' => 'Alongamentos suaves, respiração calma e cumprimento final.'],
                ],
            ],

            // =====================================================================
            // JOVEM (7-13 ANOS) — FUNDAMENTOS SHOTOKAN/JKA, KATA & KUMITE
            // =====================================================================
            [
                'titulo' => 'Kihon em Deslocamento: Zenkutsu-dachi & Bases',
                'escalao' => 'Jovem (7-13)',
                'nivel_graduacao' => 'Branco a Verde',
                'duracao_min' => 60,
                'intensidade' => 'Moderada',
                'foco' => 'Kihon',
                'objetivo_principal' => 'Consolidar estabilidade em Zenkutsu-dachi, alinhamento do joelho e extensão limpa de Oi-zuki e Gyaku-zuki.',
                'material_necessario' => 'Tatami EVA, espelhos (se disponível)',
                'adaptacoes' => 'Iniciantes focam na altura e largura da base; cintos intermédios trabalham velocidade de retorno (Hikite) e encaixe da anca.',
                'blocos' => [
                    ['fase' => 'Abertura & Rei-ho', 'duracao' => 5, 'intensidade' => 'Baixa', 'descricao' => 'Saudação formal, revisão de postura e foco na precisão técnica.'],
                    ['fase' => 'Aquecimento', 'duracao' => 10, 'intensidade' => 'Moderada', 'descricao' => 'Mobilidade global, corrida leve no tatami, pranchas curtas e mobilidade coxo-femoral.'],
                    ['fase' => 'Kihon em Linha', 'duracao' => 25, 'intensidade' => 'Alta', 'descricao' => 'Zenkutsu-dachi avançando/recuando com Oi-zuki, Age-uke, Soto-uke e Gedan-barai; combinações de 2 técnicas.'],
                    ['fase' => 'Aplicação & Jogo Técnico', 'duracao' => 13, 'intensidade' => 'Moderada', 'descricao' => 'Trabalho a pares controlado (distância e timing sem contacto excessivo) e estafeta técnica.'],
                    ['fase' => 'Retorno à Calma', 'duracao' => 7, 'intensidade' => 'Baixa', 'descricao' => 'Alongamentos de isquiotibiais, adutores e flexores da anca, respiração e Mokuso.'],
                ],
            ],
            [
                'titulo' => 'Heian Shodan: Sequência, Ritmo e Bunkai Base',
                'escalao' => 'Jovem (7-13)',
                'nivel_graduacao' => 'Branco a Azul',
                'duracao_min' => 60,
                'intensidade' => 'Moderada',
                'foco' => 'Kata',
                'objetivo_principal' => 'Executar Heian Shodan com transições corretas, foco (Kime) e compreender o sentido prático de defesas e ataques.',
                'material_necessario' => 'Tatami EVA',
                'adaptacoes' => 'Cintos brancos/amarelos focam na sequência completa; cintos laranja/verde/azul trabalham transição rápida e Kiai.',
                'blocos' => [
                    ['fase' => 'Abertura & Rei-ho', 'duracao' => 5, 'intensidade' => 'Baixa', 'descricao' => 'Etiqueta do Dojo e foco mental para trabalho de Kata.'],
                    ['fase' => 'Aquecimento', 'duracao' => 10, 'intensidade' => 'Moderada', 'descricao' => 'Mobilidade de coluna, ombros e ancas + deslocamentos em base.'],
                    ['fase' => 'Construção de Heian Shodan', 'duracao' => 25, 'intensidade' => 'Moderada', 'descricao' => 'Prática por secções com correção de ângulos, pivôs e rotação da anca; repetições contínuas.'],
                    ['fase' => 'Bunkai Elementar a Pares', 'duracao' => 13, 'intensidade' => 'Moderada', 'descricao' => 'Leitura simples de defesa contra ataque frontal e saída de linha com controlo total.'],
                    ['fase' => 'Retorno à Calma', 'duracao' => 7, 'intensidade' => 'Baixa', 'descricao' => 'Alongamentos, respiração abdominal e saudação final.'],
                ],
            ],
            [
                'titulo' => 'Kihon Ippon Kumite: Distância, Guarda e Controlo',
                'escalao' => 'Jovem (7-13)',
                'nivel_graduacao' => 'Amarelo a Castanho',
                'duracao_min' => 60,
                'intensidade' => 'Alta',
                'foco' => 'Kumite',
                'objetivo_principal' => 'Desenvolver noção de Maai (distância), guarda ativa, reação rápida e controlo rigoroso sobre o parceiro.',
                'material_necessario' => 'Tatami EVA, luvas/protetores (se aplicável no escalão)',
                'adaptacoes' => 'Manter distância de segurança e paragem controlada antes do alvo; reforçar respeito mútuo constante.',
                'blocos' => [
                    ['fase' => 'Abertura & Rei-ho', 'duracao' => 5, 'intensidade' => 'Baixa', 'descricao' => 'Saudação e reforço das regras de segurança e controlo no treino a pares.'],
                    ['fase' => 'Aquecimento & Reatividade', 'duracao' => 12, 'intensidade' => 'Alta', 'descricao' => 'Jogo de pés (Kamae), fintas simples e exercícios de reação ao comando.'],
                    ['fase' => 'Kihon Ippon Kumite', 'duracao' => 25, 'intensidade' => 'Alta', 'descricao' => 'Ataques anunciados (Jodan/Chudan) com defesa, deslocamento e contra-ataque controlado; troca de papéis.'],
                    ['fase' => 'Situações Condicionadas', 'duracao' => 11, 'intensidade' => 'Moderada', 'descricao' => 'Troca curta de ataques/defesas com limite técnico e pausa para feedback.'],
                    ['fase' => 'Retorno à Calma', 'duracao' => 7, 'intensidade' => 'Baixa', 'descricao' => 'Descompressão, alongamentos e saudação final.'],
                ],
            ],
            [
                'titulo' => 'Heian Nidan & Yondan: Transições e Dinâmica',
                'escalao' => 'Jovem (7-13)',
                'nivel_graduacao' => 'Laranja a Castanho',
                'duracao_min' => 60,
                'intensidade' => 'Alta',
                'foco' => 'Kata',
                'objetivo_principal' => 'Aperfeiçoar mudanças de ritmo, técnicas de perna/mão integradas e expressividade técnica nos Katas intermédios.',
                'material_necessario' => 'Tatami EVA',
                'adaptacoes' => 'Dividir grupos por nível de domínio do Kata para evitar bloqueios técnicos.',
                'blocos' => [
                    ['fase' => 'Abertura & Rei-ho', 'duracao' => 5, 'intensidade' => 'Baixa', 'descricao' => 'Saudação e definição de metas técnicas da sessão.'],
                    ['fase' => 'Aquecimento Específico', 'duracao' => 10, 'intensidade' => 'Moderada', 'descricao' => 'Mobilidade de anca, equilíbrio unipodal e preparação para chutes/pivôs.'],
                    ['fase' => 'Trabalho Técnico de Kata', 'duracao' => 30, 'intensidade' => 'Alta', 'descricao' => 'Análise de pontos críticos (Kokutsu-dachi, transições, tempo de execução), repetição e avaliação entre pares.'],
                    ['fase' => 'Ronda Final de Apresentação', 'duracao' => 8, 'intensidade' => 'Moderada', 'descricao' => 'Execução em pequenos grupos com foco na postura e concentração.'],
                    ['fase' => 'Retorno à Calma', 'duracao' => 7, 'intensidade' => 'Baixa', 'descricao' => 'Alongamentos, respiração e saudação.'],
                ],
            ],

            // =====================================================================
            // ADULTOS (+14 ANOS) — TÉCNICA, CONDIÇÃO FÍSICA & DEFESA PESSOAL
            // =====================================================================
            [
                'titulo' => 'Karaté Adultos: Kihon, Condicionamento e Kime',
                'escalao' => 'Adultos (+14)',
                'nivel_graduacao' => 'Todos os Níveis (Iniciantes a Dan)',
                'duracao_min' => 60,
                'intensidade' => 'Alta',
                'foco' => 'Kihon',
                'objetivo_principal' => 'Promover força funcional, resistência e precisão mecânica nas técnicas fundamentais do Karaté Shotokan.',
                'material_necessario' => 'Tatami EVA, PAOs / escudos de impacto',
                'adaptacoes' => 'Iniciantes focam na postura e fluidez; graduados trabalham potência, velocidade de recuperação e combinações longas.',
                'blocos' => [
                    ['fase' => 'Abertura & Rei-ho', 'duracao' => 5, 'intensidade' => 'Baixa', 'descricao' => 'Saudação e enquadramento da sessão.'],
                    ['fase' => 'Aquecimento & Mobilidade', 'duracao' => 12, 'intensidade' => 'Moderada', 'descricao' => 'Mobilidade articular completa, ativação do core e aquecimento cardiovascular progressivo.'],
                    ['fase' => 'Kihon & Impacto em PAO', 'duracao' => 28, 'intensidade' => 'Alta', 'descricao' => 'Séries de bases e técnicas no tatami seguidas de combinações em PAO/escudo com foco em postura e respiração.'],
                    ['fase' => 'Condicionamento Técnico', 'duracao' => 8, 'intensidade' => 'Alta', 'descricao' => 'Bloco intervalado curto de golpes/deslocamentos com recuperação ativa.'],
                    ['fase' => 'Retorno à Calma', 'duracao' => 7, 'intensidade' => 'Baixa', 'descricao' => 'Alongamentos profundos, desaceleração cardíaca e saudação final.'],
                ],
            ],
            [
                'titulo' => 'Defesa Pessoal Aplicada, Distância e Controlo',
                'escalao' => 'Adultos (+14)',
                'nivel_graduacao' => 'Todos os Níveis',
                'duracao_min' => 60,
                'intensidade' => 'Moderada',
                'foco' => 'Kumite',
                'objetivo_principal' => 'Aplicar princípios de distância, saída de linha, bloqueio e resposta proporcional em cenários de defesa pessoal.',
                'material_necessario' => 'Tatami EVA, almofadas/PAOs',
                'adaptacoes' => 'Ajustar intensidade e complexidade conforme experiência prévia; priorizar sempre segurança e controlo.',
                'blocos' => [
                    ['fase' => 'Abertura & Rei-ho', 'duracao' => 5, 'intensidade' => 'Baixa', 'descricao' => 'Saudação e foco na prevenção, postura e controlo emocional.'],
                    ['fase' => 'Aquecimento & Mobilidade', 'duracao' => 10, 'intensidade' => 'Moderada', 'descricao' => 'Mobilidade articular e deslocamentos defensivos.'],
                    ['fase' => 'Princípios de Defesa Pessoal', 'duracao' => 30, 'intensidade' => 'Moderada', 'descricao' => 'Gestão de distância, libertação de pegas simples, desvio de linha de ataque e saída segura a pares.'],
                    ['fase' => 'Cenários Progressivos', 'duracao' => 8, 'intensidade' => 'Moderada', 'descricao' => 'Respostas curtas a estímulos variados mantendo calma e equilíbrio.'],
                    ['fase' => 'Retorno à Calma', 'duracao' => 7, 'intensidade' => 'Baixa', 'descricao' => 'Alongamentos, respiração controlada e saudação final.'],
                ],
            ],
            [
                'titulo' => 'Kata Clássico Shotokan & Bunkai Analítico',
                'escalao' => 'Adultos (+14)',
                'nivel_graduacao' => 'Laranja a Cinto Negro',
                'duracao_min' => 60,
                'intensidade' => 'Moderada',
                'foco' => 'Kata',
                'objetivo_principal' => 'Aprofundar estrutura, respiração, ritmo e aplicações táticas (Bunkai) de Kata do programa.',
                'material_necessario' => 'Tatami EVA',
                'adaptacoes' => 'Agrupar por nível de Kata (Heians vs. Tekki/Bassai-dai/Jion) quando necessário.',
                'blocos' => [
                    ['fase' => 'Abertura & Rei-ho', 'duracao' => 5, 'intensidade' => 'Baixa', 'descricao' => 'Saudação e enquadramento técnico.'],
                    ['fase' => 'Aquecimento', 'duracao' => 10, 'intensidade' => 'Moderada', 'descricao' => 'Mobilidade de ancas, coluna torácica e tornozelos.'],
                    ['fase' => 'Estudo Técnico do Kata', 'duracao' => 22, 'intensidade' => 'Moderada', 'descricao' => 'Análise de posturas, centros de gravidade e transições.'],
                    ['fase' => 'Bunkai & Aplicação', 'duracao' => 16, 'intensidade' => 'Moderada', 'descricao' => 'Tradução prática de sequências do Kata a pares com controlo.'],
                    ['fase' => 'Retorno à Calma', 'duracao' => 7, 'intensidade' => 'Baixa', 'descricao' => 'Alongamentos e saudação final.'],
                ],
            ],

            // =====================================================================
            // COMPETIÇÃO (KATA & KUMITE) — ALTA INTENSIDADE & ESTRATÉGIA
            // =====================================================================
            [
                'titulo' => 'Squad Kumite: Velocidade, Fintas e Pontuação',
                'escalao' => 'Competição',
                'nivel_graduacao' => 'Atletas em Preparação Competitiva',
                'duracao_min' => 90,
                'intensidade' => 'Alta',
                'foco' => 'Kumite',
                'objetivo_principal' => 'Potenciar explosividade inicial, leitura de intenção do adversário, fintas e gestão tática de combate.',
                'material_necessario' => 'Tatami EVA, luvas e proteções oficiais de competição, PAOs',
                'adaptacoes' => 'Ajustar duração dos assaltos e carga intervalada conforme fase do ciclo competitivo.',
                'blocos' => [
                    ['fase' => 'Ativação & Aquecimento Neuromuscular', 'duracao' => 18, 'intensidade' => 'Alta', 'descricao' => 'Mobilidade dinâmica, pliometria leve, acelerações curtas e trabalho de pés.'],
                    ['fase' => 'Técnica Específica de Kumite', 'duracao' => 22, 'intensidade' => 'Alta', 'descricao' => 'Kizami-zuki, Gyaku-zuki, deslocamentos curtos, contra-ataques (Deai/Sen-no-sen) e precisão.'],
                    ['fase' => 'Tática & Combate Condicionado', 'duracao' => 32, 'intensidade' => 'Alta', 'descricao' => 'Tarefas táticas (gestão de vantagem, pressão, saída de canto) e séries de combate com controlo.'],
                    ['fase' => 'Condicionamento Anaeróbio Específico', 'duracao' => 10, 'intensidade' => 'Alta', 'descricao' => 'Séries curtas de alta potência mimetizando esforços de combate.'],
                    ['fase' => 'Retorno à Calma & Análise', 'duracao' => 8, 'intensidade' => 'Baixa', 'descricao' => 'Recuperação ativa, alongamentos, pontos-chave da sessão e saudação.'],
                ],
            ],
            [
                'titulo' => 'Squad Kata: Potência, Precisão e Apresentação',
                'escalao' => 'Competição',
                'nivel_graduacao' => 'Atletas em Preparação Competitiva',
                'duracao_min' => 90,
                'intensidade' => 'Alta',
                'foco' => 'Kata',
                'objetivo_principal' => 'Maximizar explosividade, estabilidade em bases exigentes, ritmo interno e apresentação competitiva.',
                'material_necessario' => 'Tatami EVA',
                'adaptacoes' => 'Trabalhar Kata escolhido para prova com foco em consistência sob fadiga.',
                'blocos' => [
                    ['fase' => 'Aquecimento & Estabilidade', 'duracao' => 18, 'intensidade' => 'Moderada', 'descricao' => 'Mobilidade articular completa, estabilidade de anca/tornozelo e ativação explosiva.'],
                    ['fase' => 'Lapidação Técnica do Kata', 'duracao' => 32, 'intensidade' => 'Alta', 'descricao' => 'Ajuste milimétrico de posições, tempos, focos e transições.'],
                    ['fase' => 'Repetição Sob Fadiga Competitiva', 'duracao' => 25, 'intensidade' => 'Alta', 'descricao' => 'Execuções seguidas com intervalos curtos para manter qualidade técnica quando cansado.'],
                    ['fase' => 'Simulação de Apresentação', 'duracao' => 7, 'intensidade' => 'Alta', 'descricao' => 'Rotina completa de entrada, saudação, execução e saída.'],
                    ['fase' => 'Retorno à Calma', 'duracao' => 8, 'intensidade' => 'Baixa', 'descricao' => 'Alongamentos, respiração e feedback técnico.'],
                ],
            ],

            // =====================================================================
            // ESCOLAS / ATL — SESSÕES CURTAS (30 / 45 MIN)
            // =====================================================================
            [
                'titulo' => 'ATL & Escolas: Jogo, Atenção e Respeito (30 min)',
                'escalao' => 'Escolas / ATL',
                'nivel_graduacao' => 'Iniciação Escolar',
                'duracao_min' => 30,
                'intensidade' => 'Moderada',
                'foco' => 'Psicomotricidade',
                'objetivo_principal' => 'Proporcionar uma sessão dinâmica, segura e educativa focada em escuta, coordenação e cooperação.',
                'material_necessario' => 'Espaço amplo / tatami ou ginásio, cones, bolas leves',
                'adaptacoes' => 'Adaptar ritmo e regras conforme o número de alunos e espaço disponível na escola.',
                'blocos' => [
                    ['fase' => 'Abertura & Regras', 'duracao' => 4, 'intensidade' => 'Baixa', 'descricao' => 'Cumprimento, regras de segurança e objetivo da atividade.'],
                    ['fase' => 'Jogo de Ativação & Escuta', 'duracao' => 8, 'intensidade' => 'Moderada', 'descricao' => 'Dinâmica de grupo com comandos simples de atenção e reação.'],
                    ['fase' => 'Movimentos de Karaté em Jogo', 'duracao' => 13, 'intensidade' => 'Moderada', 'descricao' => 'Bases simples, bloqueios e golpes ao ar com controlo e respeito pelo espaço.'],
                    ['fase' => 'Regresso à Calma', 'duracao' => 5, 'intensidade' => 'Baixa', 'descricao' => 'Respiração, alongamentos leves e agradecimento final.'],
                ],
            ],
        ];

        foreach ($planos as $plano) {
            $conteudo = collect($plano['blocos'] ?? [])
                ->map(fn ($b, $i) => ($i + 1) . ". {$b['fase']} ({$b['duracao']} min): {$b['descricao']}")
                ->implode("\n");

            PlanoTreino::updateOrCreate(
                [
                    'titulo' => $plano['titulo'],
                    'escalao' => $plano['escalao'],
                ],
                [
                    'nivel_graduacao' => $plano['nivel_graduacao'],
                    'duracao_min' => $plano['duracao_min'],
                    'intensidade' => $plano['intensidade'],
                    'foco' => $plano['foco'],
                    'objetivo_principal' => $plano['objetivo_principal'],
                    'material_necessario' => $plano['material_necessario'],
                    'conteudo' => $conteudo,
                    'blocos' => $plano['blocos'],
                    'adaptacoes' => $plano['adaptacoes'],
                ]
            );
        }
    }
}