<script setup>
import { ref, computed } from 'vue';
import SearchableSelect from '@/Components/UI/SearchableSelect.vue';

const props = defineProps({
    alunos: { type: Array, default: () => [] },
    presencasHistorico: { type: Array, default: () => [] },
    polos: { type: Array, default: () => [] },
});

const mesesLabels = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];

// Filtros Globais
const anoSelecionado = ref(new Date().getFullYear());
const filtroPolo = ref('Todos');
const filtroEscalao = ref('Todos');

// Pesquisa & Ordenação de Alunos (Faltas / Assiduidade)
const pesquisaAluno = ref('');
const ordenacaoAlunos = ref('mais_faltas'); // 'mais_faltas' | 'menor_taxa' | 'mais_presencas' | 'nome'

// Aluno selecionado para análise individual
const alunoSelecionadoId = ref(props.alunos?.[0]?.id || null);
const mesDetalheAluno = ref(new Date().getMonth()); // 0..11

// Anos disponíveis nos registos
const anosDisponiveis = computed(() => {
    const anos = new Set([new Date().getFullYear()]);
    (props.presencasHistorico || []).forEach((p) => {
        if (p.data_treino) {
            anos.add(Number(String(p.data_treino).slice(0, 4)));
        }
    });
    return Array.from(anos).sort((a, b) => b - a);
});

// Mapa rápido de aluno_id -> dados do aluno
const mapaAlunos = computed(() => {
    const mapa = {};
    (props.alunos || []).forEach((a) => {
        mapa[a.id] = a;
    });
    return mapa;
});

// Polos ativos
const polosLista = computed(() => {
    if (props.polos && props.polos.length > 0) {
        return props.polos.filter((x) => x.ativo !== false).map((x) => x.nome);
    }
    const set = new Set((props.alunos || []).map((a) => a.polo).filter(Boolean));
    return Array.from(set);
});

// Escalões únicos existentes
const escaloesDisponiveis = computed(() => {
    const set = new Set((props.alunos || []).map((a) => a.escalao).filter(Boolean));
    return Array.from(set);
});

// Presenças filtradas por Ano, Polo e Escalão
const presencasFiltradas = computed(() => {
    return (props.presencasHistorico || []).filter((p) => {
        if (!p.data_treino) return false;
        const ano = Number(String(p.data_treino).slice(0, 4));
        if (ano !== Number(anoSelecionado.value)) return false;

        const aluno = mapaAlunos.value[p.aluno_id];
        const poloRegisto = p.polo || aluno?.polo;
        if (filtroPolo.value !== 'Todos' && poloRegisto !== filtroPolo.value) return false;
        if (filtroEscalao.value !== 'Todos' && aluno?.escalao !== filtroEscalao.value) return false;

        return true;
    });
});

// =========================================================================
// 1. MÉTRICAS GLOBAIS DO DOJO AO LONGO DO ANO (12 MESES)
// =========================================================================
const dadosMensaisDojo = computed(() => {
    const meses = mesesLabels.map((nome, idx) => ({
        mesIndex: idx,
        nome,
        presentes: 0,
        faltas: 0,
        datasUnicas: new Set(),
        alunosUnicos: new Set(),
    }));

    presencasFiltradas.value.forEach((p) => {
        const mesIdx = Number(String(p.data_treino).slice(5, 7)) - 1;
        if (mesIdx < 0 || mesIdx > 11) return;

        if (p.estado === 'Presente') {
            meses[mesIdx].presentes++;
            meses[mesIdx].alunosUnicos.add(p.aluno_id);
        } else {
            meses[mesIdx].faltas++;
        }
        meses[mesIdx].datasUnicas.add(String(p.data_treino).slice(0, 10));
    });

    const maxPresentes = Math.max(...meses.map((m) => m.presentes), 1);

    return meses.map((m) => {
        const numAulas = m.datasUnicas.size;
        return {
            ...m,
            numAulas,
            alunosAtivosMes: m.alunosUnicos.size,
            mediaPorAula: numAulas > 0 ? (m.presentes / numAulas).toFixed(1) : '0.0',
            alturaPct: Math.round((m.presentes / maxPresentes) * 100),
        };
    });
});

const kpisGlobaisAno = computed(() => {
    let totalPresencas = 0;
    let totalFaltas = 0;
    const datasTreino = new Set();

    presencasFiltradas.value.forEach((p) => {
        if (p.estado === 'Presente') totalPresencas++;
        else totalFaltas++;
        datasTreino.add(String(p.data_treino).slice(0, 10));
    });

    const totalAulas = datasTreino.size;
    const totalRegistos = totalPresencas + totalFaltas;

    return {
        totalPresencas,
        totalFaltas,
        totalAulas,
        mediaAlunosAula: totalAulas > 0 ? (totalPresencas / totalAulas).toFixed(1) : '0.0',
        taxaGlobal: totalRegistos > 0 ? Math.round((totalPresencas / totalRegistos) * 100) : 0,
    };
});

// =========================================================================
// 2. TABELA DE PESQUISA & ORDENAÇÃO POR FALTAS / ASSIDUIDADE
// =========================================================================
const estatisticasPorAluno = computed(() => {
    const stats = {};

    // Inicializa todos os alunos que correspondem aos filtros de Polo e Escalão
    (props.alunos || []).forEach((a) => {
        if (filtroPolo.value !== 'Todos' && a.polo !== filtroPolo.value) return;
        if (filtroEscalao.value !== 'Todos' && a.escalao !== filtroEscalao.value) return;

        stats[a.id] = {
            aluno: a,
            presentes: 0,
            faltas: 0,
            justificadas: 0,
            ultimaPresenca: null,
        };
    });

    // Agrega os registos do ano selecionado
    presencasFiltradas.value.forEach((p) => {
        const item = stats[p.aluno_id];
        if (!item) return;

        const dataStr = String(p.data_treino).slice(0, 10);
        if (p.estado === 'Presente') {
            item.presentes++;
            if (!item.ultimaPresenca || dataStr > item.ultimaPresenca) {
                item.ultimaPresenca = dataStr;
            }
        } else if (p.estado === 'Justificada') {
            item.justificadas++;
            item.faltas++;
        } else {
            item.faltas++;
        }
    });

    const termo = pesquisaAluno.value.trim().toLowerCase();

    const lista = Object.values(stats)
        .map((item) => {
            const total = item.presentes + item.faltas;
            const taxa = total > 0 ? Math.round((item.presentes / total) * 100) : 100;
            return {
                ...item,
                totalSessoes: total,
                taxa,
            };
        })
        .filter((item) => {
            if (!termo) return true;
            const a = item.aluno;
            return [a.nome, a.polo, a.escalao, a.graduacao, a.telefone]
                .filter(Boolean)
                .some((campo) => String(campo).toLowerCase().includes(termo));
        });

    return lista.sort((a, b) => {
        if (ordenacaoAlunos.value === 'mais_faltas') {
            return (b.faltas - a.faltas) || (a.taxa - b.taxa) || a.aluno.nome.localeCompare(b.aluno.nome);
        }
        if (ordenacaoAlunos.value === 'menor_taxa') {
            return (a.taxa - b.taxa) || (b.faltas - a.faltas) || a.aluno.nome.localeCompare(b.aluno.nome);
        }
        if (ordenacaoAlunos.value === 'mais_presencas') {
            return (b.presentes - a.presentes) || a.aluno.nome.localeCompare(b.aluno.nome);
        }
        return a.aluno.nome.localeCompare(b.aluno.nome);
    });
});

function selecionarAlunoParaGrafico(alunoId) {
    alunoSelecionadoId.value = alunoId;
    const el = document.getElementById('secao-raio-x-aluno');
    if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// =========================================================================
// 3. ANÁLISE INDIVIDUAL DO ALUNO (ANO, MÊS, SEMANA)
// =========================================================================
const alunoAtual = computed(() => {
    return (props.alunos || []).find((a) => a.id === alunoSelecionadoId.value) || props.alunos?.[0] || null;
});

const registosAluno = computed(() => {
    if (!alunoAtual.value) return [];
    return (props.presencasHistorico || []).filter((p) => p.aluno_id === alunoAtual.value.id);
});

function obterInicioSemana(dataStr) {
    const d = new Date(dataStr + 'T00:00:00');
    const dia = d.getDay();
    const diff = d.getDate() - dia + (dia === 0 ? -6 : 1);
    const seg = new Date(d.setDate(diff));
    return seg.toISOString().slice(0, 10);
}

const metricasIndividuais = computed(() => {
    const hoje = new Date();
    const hojeStr = hoje.toISOString().slice(0, 10);
    const semanaAtualInicio = obterInicioSemana(hojeStr);
    const anoAtual = Number(anoSelecionado.value);
    const mesEscolhido = Number(mesDetalheAluno.value);

    let aulasNoAno = 0;
    let faltasNoAno = 0;
    let aulasNoMes = 0;
    let aulasNaSemana = 0;

    registosAluno.value.forEach((p) => {
        if (!p.data_treino) return;
        const dStr = String(p.data_treino).slice(0, 10);
        const ano = Number(dStr.slice(0, 4));
        const mes = Number(dStr.slice(5, 7)) - 1;
        const isPresente = p.estado === 'Presente';

        if (ano === anoAtual) {
            if (isPresente) aulasNoAno++;
            else faltasNoAno++;

            if (mes === mesEscolhido && isPresente) {
                aulasNoMes++;
            }
        }

        if (isPresente && obterInicioSemana(dStr) === semanaAtualInicio) {
            aulasNaSemana++;
        }
    });

    const totalAno = aulasNoAno + faltasNoAno;
    const taxaAno = totalAno > 0 ? Math.round((aulasNoAno / totalAno) * 100) : 0;

    return {
        aulasNoAno,
        faltasNoAno,
        aulasNoMes,
        aulasNaSemana,
        taxaAno,
    };
});

const graficoMensalAluno = computed(() => {
    const meses = mesesLabels.map((nome, idx) => ({
        mesIndex: idx,
        nome,
        presentes: 0,
        faltas: 0,
    }));

    registosAluno.value.forEach((p) => {
        if (!p.data_treino) return;
        const ano = Number(String(p.data_treino).slice(0, 4));
        if (ano !== Number(anoSelecionado.value)) return;

        const mesIdx = Number(String(p.data_treino).slice(5, 7)) - 1;
        if (mesIdx >= 0 && mesIdx <= 11) {
            if (p.estado === 'Presente') meses[mesIdx].presentes++;
            else meses[mesIdx].faltas++;
        }
    });

    const maxVal = Math.max(...meses.map((m) => m.presentes + m.faltas), 1);

    return meses.map((m) => ({
        ...m,
        alturaPresente: Math.round((m.presentes / maxVal) * 100),
        alturaFalta: Math.round((m.faltas / maxVal) * 100),
    }));
});

const graficoSemanalAluno = computed(() => {
    const semanas = [];
    const hoje = new Date();

    for (let i = 7; i >= 0; i--) {
        const refDate = new Date(hoje);
        refDate.setDate(hoje.getDate() - i * 7);
        const inicioSem = obterInicioSemana(refDate.toISOString().slice(0, 10));
        const label = `${inicioSem.slice(8, 10)}/${inicioSem.slice(5, 7)}`;

        semanas.push({
            inicioSem,
            label,
            presentes: 0,
            faltas: 0,
        });
    }

    registosAluno.value.forEach((p) => {
        if (!p.data_treino) return;
        const inicio = obterInicioSemana(String(p.data_treino).slice(0, 10));
        const alvo = semanas.find((s) => s.inicioSem === inicio);
        if (alvo) {
            if (p.estado === 'Presente') alvo.presentes++;
            else alvo.faltas++;
        }
    });

    const maxSem = Math.max(...semanas.map((s) => s.presentes), 1);

    return semanas.map((s) => ({
        ...s,
        alturaPct: Math.round((s.presentes / maxSem) * 100),
    }));
});

const topAssiduos = computed(() => {
    const contagem = {};
    presencasFiltradas.value.forEach((p) => {
        if (p.estado === 'Presente') {
            contagem[p.aluno_id] = (contagem[p.aluno_id] || 0) + 1;
        }
    });

    return Object.entries(contagem)
        .map(([id, total]) => ({
            aluno: mapaAlunos.value[id],
            total,
        }))
        .filter((item) => item.aluno)
        .sort((a, b) => b.total - a.total)
        .slice(0, 5);
});
</script>

<template>
    <div class="space-y-6">
        <!-- BARRA DE FILTROS GLOBAIS -->
        <section class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h2 class="font-display font-bold text-lg text-obsidian">Métricas & Assiduidade</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Analise o volume de presenças nas aulas ao longo do ano, identifique faltas e consulte o histórico por atleta.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-medium text-gray-500 mb-1">Ano</label>
                        <select
                            v-model="anoSelecionado"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white text-xs font-normal text-obsidian focus:border-obsidian focus:outline-none"
                        >
                            <option v-for="ano in anosDisponiveis" :key="ano" :value="ano">{{ ano }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-gray-500 mb-1">Polo</label>
                        <select
                            v-model="filtroPolo"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white text-xs font-normal text-obsidian focus:border-obsidian focus:outline-none"
                        >
                            <option value="Todos">Todos os Polos</option>
                            <option v-for="polo in polosLista" :key="polo" :value="polo">{{ polo }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-gray-500 mb-1">Escalão</label>
                        <select
                            v-model="filtroEscalao"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white text-xs font-normal text-obsidian focus:border-obsidian focus:outline-none"
                        >
                            <option value="Todos">Todos os Escalões</option>
                            <option v-for="esc in escaloesDisponiveis" :key="esc" :value="esc">{{ esc }}</option>
                        </select>
                    </div>
                </div>
            </div>
        </section>

        <!-- SECÇÃO 1: VOLUME GLOBAL DE PRESENÇAS AO LONGO DO ANO -->
        <section class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            <div class="xl:col-span-2 bg-white p-5 sm:p-6 rounded-2xl border border-gray-200 shadow-xs space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-crimson">Visão Anual ({{ anoSelecionado }})</span>
                        <h3 class="font-display font-bold text-base sm:text-lg text-obsidian">
                            Alunos Presentes em Aulas por Mês
                        </h3>
                    </div>

                    <div class="flex items-center gap-4 text-right">
                        <div>
                            <p class="text-[10px] font-bold uppercase text-gray-400">Total Presenças</p>
                            <p class="font-display font-bold text-lg text-obsidian">{{ kpisGlobaisAno.totalPresencas }}</p>
                        </div>
                        <div class="h-7 w-px bg-gray-200"></div>
                        <div>
                            <p class="text-[10px] font-bold uppercase text-gray-400">Média / Aula</p>
                            <p class="font-display font-bold text-lg text-emerald-600">{{ kpisGlobaisAno.mediaAlunosAula }}</p>
                        </div>
                        <div class="h-7 w-px bg-gray-200"></div>
                        <div>
                            <p class="text-[10px] font-bold uppercase text-gray-400">Assiduidade</p>
                            <p class="font-display font-bold text-lg text-stoneGold">{{ kpisGlobaisAno.taxaGlobal }}%</p>
                        </div>
                    </div>
                </div>

                <!-- Gráfico de Barras Mensal (Dojo Global) -->
                <div class="pt-4">
                    <div class="h-52 flex items-end justify-between gap-2 sm:gap-3 border-b border-gray-200 pb-2 px-1">
                        <div
                            v-for="m in dadosMensaisDojo"
                            :key="m.mesIndex"
                            class="flex-1 flex flex-col items-center justify-end h-full group relative"
                        >
                            <!-- Tooltip no hover -->
                            <div class="opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none absolute -top-14 z-10 bg-obsidian text-white text-[10px] rounded-lg px-2.5 py-1.5 whitespace-nowrap shadow-lg">
                                <p class="font-bold">{{ m.nome }} {{ anoSelecionado }}</p>
                                <p>{{ m.presentes }} presenças • {{ m.numAulas }} aulas</p>
                                <p class="text-stoneGold">Média: {{ m.mediaPorAula }} alunos/aula</p>
                            </div>

                            <span class="text-[10px] font-semibold text-gray-600 mb-1">
                                {{ m.presentes > 0 ? m.presentes : '' }}
                            </span>

                            <div
                                :style="{ height: m.presentes > 0 ? Math.max(m.alturaPct, 6) + '%' : '4px' }"
                                :class="m.presentes > 0 ? 'bg-obsidian group-hover:bg-crimson' : 'bg-gray-100'"
                                class="w-full max-w-[34px] rounded-t-lg transition-all duration-300"
                            ></div>
                        </div>
                    </div>

                    <div class="flex justify-between gap-2 sm:gap-3 pt-2 px-1">
                        <div v-for="m in dadosMensaisDojo" :key="m.mesIndex" class="flex-1 text-center">
                            <span class="block text-[11px] font-semibold text-gray-600">{{ m.nome }}</span>
                            <span class="block text-[9px] text-gray-400">{{ m.numAulas }}a</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TOP 5 MAIS ASSÍDUOS -->
            <div class="bg-white p-5 sm:p-6 rounded-2xl border border-gray-200 shadow-xs flex flex-col justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-stoneGold">Destaques {{ anoSelecionado }}</span>
                    <h3 class="font-display font-bold text-base text-obsidian mb-4">Top 5 Mais Assíduos</h3>

                    <div v-if="!topAssiduos.length" class="py-10 text-center text-xs text-gray-400">
                        Sem registos de presença para este filtro.
                    </div>

                    <div v-else class="space-y-3">
                        <button
                            v-for="(item, idx) in topAssiduos"
                            :key="item.aluno.id"
                            type="button"
                            @click="selecionarAlunoParaGrafico(item.aluno.id)"
                            :class="alunoAtual?.id === item.aluno.id ? 'border-crimson bg-crimson/5' : 'border-gray-100 hover:bg-gray-50'"
                            class="w-full p-3 rounded-xl border flex items-center justify-between gap-3 text-left transition cursor-pointer"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span
                                    :class="idx === 0 ? 'bg-stoneGold text-obsidian' : 'bg-obsidian text-white'"
                                    class="w-6 h-6 rounded-lg flex items-center justify-center text-xs font-bold shrink-0"
                                >
                                    {{ idx + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <p class="font-bold text-xs text-obsidian truncate">{{ item.aluno.nome }}</p>
                                    <p class="text-[11px] text-gray-500 truncate">{{ item.aluno.polo }}</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold shrink-0">
                                {{ item.total }} aulas
                            </span>
                        </button>
                    </div>
                </div>

                <p class="text-[11px] text-gray-400 mt-4 pt-3 border-t border-gray-100">
                    Clique num atleta para abrir o gráfico detalhado abaixo.
                </p>
            </div>
        </section>

        <!-- SECÇÃO 2: PESQUISA & RANKING DE FALTAS / ASSIDUIDADE -->
        <section class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-gray-100 space-y-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-crimson">Controlo de Faltas ({{ anoSelecionado }})</span>
                    <h3 class="font-display font-bold text-base sm:text-lg text-obsidian">
                        Assiduidade & Faltas por Praticante
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Pesquise qualquer atleta ou ordene por quem tem mais faltas. Clique numa linha para ver os gráficos do aluno.
                    </p>
                </div>

                <!-- Barra de Pesquisa e Ordenação bem espaçada -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 pt-1">
                    <div class="sm:col-span-7">
                        <label class="block text-[11px] font-medium text-gray-500 mb-1">Pesquisar Aluno</label>
                        <div class="relative">
                            <input
                                v-model="pesquisaAluno"
                                type="text"
                                placeholder="Nome, polo ou escalão..."
                                class="w-full px-3.5 py-2 pr-8 rounded-xl border border-gray-300 bg-white text-xs font-normal text-obsidian focus:border-obsidian focus:outline-none"
                            />
                            <button
                                v-if="pesquisaAluno"
                                type="button"
                                @click="pesquisaAluno = ''"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-obsidian text-xs cursor-pointer"
                            >
                                ✕
                            </button>
                        </div>
                    </div>

                    <div class="sm:col-span-5">
                        <label class="block text-[11px] font-medium text-gray-500 mb-1">Ordenar por</label>
                        <select
                            v-model="ordenacaoAlunos"
                            class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white text-xs font-normal text-obsidian focus:border-obsidian focus:outline-none"
                        >
                            <option value="mais_faltas">Mais faltas (Maior → Menor)</option>
                            <option value="menor_taxa">Menor assiduidade (%)</option>
                            <option value="mais_presencas">Mais presenças (Maior → Menor)</option>
                            <option value="nome">Nome (A → Z)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto max-h-96 overflow-y-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="sticky top-0 bg-gray-50 border-b border-gray-200 text-gray-500 uppercase text-[10px] font-bold z-10">
                        <tr>
                            <th class="py-3 px-5">Praticante</th>
                            <th class="py-3 px-4">Polo & Escalão</th>
                            <th class="py-3 px-4 text-center">Presenças</th>
                            <th class="py-3 px-4 text-center">Faltas</th>
                            <th class="py-3 px-4 text-center">Taxa Assiduidade</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!estatisticasPorAluno.length">
                            <td colspan="6" class="py-8 text-center text-xs text-gray-500">
                                Nenhum aluno encontrado para os critérios de pesquisa selecionados.
                            </td>
                        </tr>
                        <tr
                            v-for="item in estatisticasPorAluno"
                            :key="item.aluno.id"
                            @click="selecionarAlunoParaGrafico(item.aluno.id)"
                            :class="alunoAtual?.id === item.aluno.id ? 'bg-obsidian/5' : 'hover:bg-gray-50/90'"
                            class="transition cursor-pointer"
                        >
                            <td class="py-3 px-5">
                                <p class="font-bold text-obsidian text-xs sm:text-sm">{{ item.aluno.nome }}</p>
                                <p class="text-[11px] text-gray-400">{{ item.aluno.graduacao }}</p>
                            </td>
                            <td class="py-3 px-4">
                                <p class="text-obsidian">{{ item.aluno.polo }}</p>
                                <p class="text-[11px] text-gray-500">{{ item.aluno.escalao }}</p>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-semibold">
                                    {{ item.presentes }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span
                                    :class="item.faltas >= 3
                                        ? 'bg-red-100 text-crimson font-bold'
                                        : item.faltas > 0
                                            ? 'bg-amber-50 text-amber-800 font-semibold'
                                            : 'bg-gray-100 text-gray-500'"
                                    class="px-2.5 py-1 rounded-lg"
                                >
                                    {{ item.faltas }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center gap-2">
                                    <div class="w-16 h-1.5 rounded-full bg-gray-200 overflow-hidden hidden sm:block">
                                        <div
                                            :style="{ width: item.taxa + '%' }"
                                            :class="item.taxa >= 75 ? 'bg-emerald-500' : item.taxa >= 50 ? 'bg-amber-500' : 'bg-crimson'"
                                            class="h-full rounded-full"
                                        ></div>
                                    </div>
                                    <span
                                        :class="item.taxa < 60 && item.totalSessoes > 0 ? 'text-crimson font-bold' : 'text-obsidian font-semibold'"
                                    >
                                        {{ item.taxa }}%
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- SECÇÃO 3: RAIO-X INDIVIDUAL DE ASSIDUIDADE (ANO, MÊS E SEMANA) -->
        <section id="secao-raio-x-aluno" class="bg-white p-5 sm:p-6 rounded-2xl border border-gray-200 shadow-xs space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-gray-100">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Análise Individual</span>
                    <h3 class="font-display font-bold text-lg text-obsidian">
                        Assiduidade por Praticante
                    </h3>
                </div>

                <!-- Seletor de Aluno & Mês -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 w-full md:w-auto">
                    <div class="min-w-[240px]">
                        <label class="block text-[11px] font-medium text-gray-500 mb-1">Praticante</label>
                        <SearchableSelect
                            v-model="alunoSelecionadoId"
                            :options="alunos"                            
                            placeholder="Nome do aluno"
                            :allow-empty="false"
                            
                        />
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-gray-500 mb-1">Mês em Análise</label>
                        <select
                            v-model="mesDetalheAluno"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white text-xs font-normal text-obsidian focus:border-obsidian focus:outline-none"
                        >
                            <option v-for="(nomeMes, idx) in mesesLabels" :key="idx" :value="idx">
                                {{ nomeMes }} {{ anoSelecionado }}
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <div v-if="!alunoAtual" class="py-10 text-center text-sm text-gray-500">
                Não existem praticantes disponíveis para análise.
            </div>

            <template v-else>
                <!-- 4 KPIs Temporais do Aluno (Ano, Mês, Semana, Taxa) -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-gray-50 border border-gray-200/70">
                        <p class="text-[11px] font-bold uppercase text-gray-400">Aulas no Ano ({{ anoSelecionado }})</p>
                        <p class="font-display font-bold text-2xl sm:text-3xl text-obsidian mt-1">
                            {{ metricasIndividuais.aulasNoAno }}
                        </p>
                        <p class="text-[11px] text-gray-500 mt-0.5">{{ metricasIndividuais.faltasNoAno }} falta(s) no ano</p>
                    </div>

                    <div class="p-4 rounded-2xl bg-gray-50 border border-gray-200/70">
                        <p class="text-[11px] font-bold uppercase text-gray-400">Aulas em {{ mesesLabels[mesDetalheAluno] }}</p>
                        <p class="font-display font-bold text-2xl sm:text-3xl text-crimson mt-1">
                            {{ metricasIndividuais.aulasNoMes }}
                        </p>
                        <p class="text-[11px] text-gray-500 mt-0.5">No mês selecionado</p>
                    </div>

                    <div class="p-4 rounded-2xl bg-gray-50 border border-gray-200/70">
                        <p class="text-[11px] font-bold uppercase text-gray-400">Aulas Esta Semana</p>
                        <p class="font-display font-bold text-2xl sm:text-3xl text-emerald-600 mt-1">
                            {{ metricasIndividuais.aulasNaSemana }}
                        </p>
                        <p class="text-[11px] text-gray-500 mt-0.5">Segunda a Domingo</p>
                    </div>

                    <div class="p-4 rounded-2xl bg-gray-50 border border-gray-200/70">
                        <p class="text-[11px] font-bold uppercase text-gray-400">Taxa de Assiduidade</p>
                        <p class="font-display font-bold text-2xl sm:text-3xl text-stoneGold mt-1">
                            {{ metricasIndividuais.taxaAno }}%
                        </p>
                        <p class="text-[11px] text-gray-500 mt-0.5">{{ alunoAtual.graduacao }}</p>
                    </div>
                </div>

                <!-- Dois Gráficos Lado a Lado: Evolução Mensal vs Últimas 8 Semanas -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-2">
                    <!-- Gráfico A: Evolução Mensal do Aluno -->
                    <div class="p-4 sm:p-5 rounded-2xl border border-gray-200/80 bg-offwhite/40">
                        <div class="flex items-center justify-between mb-4">
                            <h4 class="font-display font-bold text-sm text-obsidian">
                                Frequência Mensal ({{ anoSelecionado }})
                            </h4>
                            <div class="flex items-center gap-3 text-[11px] font-medium">
                                <span class="inline-flex items-center gap-1 text-emerald-700">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-emerald-600"></span> Presente
                                </span>
                                <span class="inline-flex items-center gap-1 text-crimson">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-red-300"></span> Falta
                                </span>
                            </div>
                        </div>

                        <div class="h-44 flex items-end justify-between gap-1.5 border-b border-gray-200 pb-2">
                            <div
                                v-for="m in graficoMensalAluno"
                                :key="m.mesIndex"
                                @click="mesDetalheAluno = m.mesIndex"
                                class="flex-1 flex flex-col items-center justify-end h-full cursor-pointer group"
                            >
                                <span class="text-[10px] font-semibold text-gray-700 mb-1">
                                    {{ m.presentes > 0 ? m.presentes : '' }}
                                </span>

                                <div class="w-full max-w-[24px] flex flex-col-reverse rounded-t-md overflow-hidden">
                                    <div
                                        v-if="m.presentes > 0"
                                        :style="{ height: Math.max(m.alturaPresente * 1.3, 8) + 'px' }"
                                        :class="mesDetalheAluno === m.mesIndex ? 'bg-obsidian' : 'bg-emerald-600 group-hover:bg-emerald-500'"
                                        class="w-full transition-all"
                                    ></div>
                                    <div
                                        v-if="m.faltas > 0"
                                        :style="{ height: Math.max(m.alturaFalta * 1.3, 4) + 'px' }"
                                        class="w-full bg-red-300"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-between gap-1.5 pt-2">
                            <span
                                v-for="m in graficoMensalAluno"
                                :key="m.mesIndex"
                                :class="mesDetalheAluno === m.mesIndex ? 'text-obsidian font-semibold underline' : 'text-gray-500'"
                                class="flex-1 text-center text-[10px]"
                            >
                                {{ m.nome }}
                            </span>
                        </div>
                    </div>

                    <!-- Gráfico B: Ritmo Semanal (Últimas 8 Semanas) -->
                    <div class="p-4 sm:p-5 rounded-2xl border border-gray-200/80 bg-offwhite/40">
                        <div class="flex items-center justify-between mb-4">
                            <h4 class="font-display font-bold text-sm text-obsidian">
                                Ritmo Semanal (Últimas 8 Semanas)
                            </h4>
                            <span class="text-[11px] text-gray-500">Treinos / semana</span>
                        </div>

                        <div class="h-44 flex items-end justify-between gap-2 border-b border-gray-200 pb-2">
                            <div
                                v-for="s in graficoSemanalAluno"
                                :key="s.inicioSem"
                                class="flex-1 flex flex-col items-center justify-end h-full group"
                            >
                                <span class="text-[10px] font-semibold text-gray-700 mb-1">
                                    {{ s.presentes > 0 ? s.presentes : '0' }}
                                </span>

                                <div
                                    :style="{ height: s.presentes > 0 ? Math.max(s.alturaPct, 10) + '%' : '4px' }"
                                    :class="s.presentes > 0 ? 'bg-crimson group-hover:bg-obsidian' : 'bg-gray-200'"
                                    class="w-full max-w-[28px] rounded-t-md transition-all"
                                ></div>
                            </div>
                        </div>

                        <div class="flex justify-between gap-2 pt-2">
                            <span
                                v-for="s in graficoSemanalAluno"
                                :key="s.inicioSem"
                                class="flex-1 text-center text-[10px] text-gray-500 font-normal"
                            >
                                {{ s.label }}
                            </span>
                        </div>
                    </div>
                </div>
            </template>
        </section>
    </div>
</template>