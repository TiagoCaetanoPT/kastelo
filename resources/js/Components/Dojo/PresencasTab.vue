<script setup>
import { ref, computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import SearchableSelect from '@/Components/UI/SearchableSelect.vue';

const props = defineProps({
    alunos: { type: Array, default: () => [] },
    polos: { type: Array, default: () => [] },
    planos: { type: Array, default: () => [] },
    presencasHistorico: { type: Array, default: () => [] },
});

const vistaAtiva = ref('marcar'); // 'marcar' | 'historico'
const mensagemFeedback = ref('');
const tipoFeedback = ref('success'); // 'success' | 'error'

// --- Estado do Modo Marcar / Editar Chamada ---
const hojeIso = new Date().toISOString().slice(0, 10);
const dataChamada = ref(hojeIso);
const poloChamadaId = ref(props.polos?.[0]?.id ?? '');
const escalaoChamada = ref('Todos');
const planoChamadaId = ref('');
const pesquisaAluno = ref('');
const apenasPendentes = ref(false);
const estadosMarcacao = ref({}); // { [alunoId]: 'Presente' | 'Falta' | 'Justificada' }

const formPresencas = useForm({
    data_treino: hojeIso,
    polo_id: props.polos?.[0]?.id ?? null,
    plano_treino_id: null,
    escalao: null,
    registos: [],
    presencas: {},
});

const alunosMap = computed(() => {
    const mapa = {};
    (props.alunos || []).forEach((a) => {
        mapa[a.id] = a;
    });
    return mapa;
});

const polosMap = computed(() => {
    const mapa = {};
    (props.polos || []).forEach((p) => {
        mapa[p.id] = p.nome;
    });
    return mapa;
});

const planosMap = computed(() => {
    const mapa = {};
    (props.planos || []).forEach((pl) => {
        mapa[pl.id] = pl;
    });
    return mapa;
});

function normalizarData(valor) {
    if (!valor) return '';
    return String(valor).slice(0, 10);
}

function obterIniciais(nome = '') {
    const partes = String(nome).trim().split(/\s+/).filter(Boolean);
    if (!partes.length) return '?';
    if (partes.length === 1) return partes[0].slice(0, 2).toUpperCase();
    return `${partes[0][0]}${partes[partes.length - 1][0]}`.toUpperCase();
}

function setFeedback(texto, tipo = 'success') {
    mensagemFeedback.value = texto;
    tipoFeedback.value = tipo;
}

function carregarPresencasExistentes() {
    const dataAlvo = normalizarData(dataChamada.value);
    const poloAlvo = poloChamadaId.value ? String(poloChamadaId.value) : '';
    const novoMapa = {};

    (props.presencasHistorico || []).forEach((reg) => {
        const mesmaData = normalizarData(reg.data_treino) === dataAlvo;
        const mesmoPolo = !poloAlvo || String(reg.polo_id ?? '') === poloAlvo;
        if (mesmaData && mesmoPolo && reg.aluno_id) {
            novoMapa[reg.aluno_id] = reg.estado || 'Presente';
        }
    });

    estadosMarcacao.value = novoMapa;
}

watch([dataChamada, poloChamadaId], carregarPresencasExistentes, { immediate: true });

const alunosVisiveis = computed(() => {
    const termo = pesquisaAluno.value.trim().toLowerCase();

    return (props.alunos || [])
        .filter((aluno) => {
            if (aluno.ativo === false) return false;

            const matchPolo =
                !poloChamadaId.value ||
                String(aluno.polo_id ?? '') === String(poloChamadaId.value);

            const matchEscalao =
                escalaoChamada.value === 'Todos' ||
                aluno.escalao === escalaoChamada.value;

            const matchPesquisa =
                !termo ||
                String(aluno.nome || '').toLowerCase().includes(termo) ||
                String(aluno.graduacao || '').toLowerCase().includes(termo);

            const estadoAtual = estadosMarcacao.value[aluno.id] || null;
            const matchPendente = !apenasPendentes.value || !estadoAtual;

            return matchPolo && matchEscalao && matchPesquisa && matchPendente;
        })
        .sort((a, b) => String(a.nome || '').localeCompare(String(b.nome || '')));
});

const resumoMarcacao = computed(() => {
    let presentes = 0;
    let faltas = 0;
    let justificadas = 0;
    let porMarcar = 0;

    alunosVisiveis.value.forEach((aluno) => {
        const estado = estadosMarcacao.value[aluno.id];
        if (estado === 'Presente') presentes++;
        else if (estado === 'Falta') faltas++;
        else if (estado === 'Justificada') justificadas++;
        else porMarcar++;
    });

    return {
        total: alunosVisiveis.value.length,
        presentes,
        faltas,
        justificadas,
        porMarcar,
    };
});

function definirEstado(alunoId, estado) {
    if (estadosMarcacao.value[alunoId] === estado) {
        const copia = { ...estadosMarcacao.value };
        delete copia[alunoId];
        estadosMarcacao.value = copia;
        return;
    }

    estadosMarcacao.value = {
        ...estadosMarcacao.value,
        [alunoId]: estado,
    };
}

function marcarTodosVisiveis(estado) {
    const copia = { ...estadosMarcacao.value };
    alunosVisiveis.value.forEach((aluno) => {
        copia[aluno.id] = estado;
    });
    estadosMarcacao.value = copia;
}

function limparMarcacaoVisivel() {
    const copia = { ...estadosMarcacao.value };
    alunosVisiveis.value.forEach((aluno) => {
        delete copia[aluno.id];
    });
    estadosMarcacao.value = copia;
}

function guardarChamada() {
    mensagemFeedback.value = '';
    formPresencas.clearErrors();

    const poloSelecionadoId = poloChamadaId.value ? Number(poloChamadaId.value) : null;
    const poloSelecionadoNome = poloSelecionadoId ? (polosMap.value[poloSelecionadoId] || '') : '';

    const registosLista = [];
    const mapaPresencas = {};

    Object.entries(estadosMarcacao.value).forEach(([alunoIdStr, estado]) => {
        if (!estado) return;
        const alunoId = Number(alunoIdStr);
        const alunoObj = alunosMap.value[alunoId];
        const poloIdFinal = poloSelecionadoId || (alunoObj?.polo_id ? Number(alunoObj.polo_id) : null);
        const poloNomeFinal = poloSelecionadoNome || polosMap.value[poloIdFinal] || alunoObj?.polo || '';

        mapaPresencas[alunoId] = estado;
        registosLista.push({
            aluno_id: alunoId,
            polo_id: poloIdFinal,
            polo: poloNomeFinal,
            estado,
        });
    });

    if (!registosLista.length) {
        setFeedback('Marque pelo menos uma presença antes de guardar.', 'error');
        return;
    }

    formPresencas.data_treino = dataChamada.value;
    formPresencas.polo_id = poloSelecionadoId;
    formPresencas.plano_treino_id = planoChamadaId.value ? Number(planoChamadaId.value) : null;
    formPresencas.escalao = escalaoChamada.value === 'Todos' ? null : escalaoChamada.value;
    formPresencas.registos = registosLista;
    formPresencas.presencas = mapaPresencas;

    formPresencas.post(route('presencas.save'), {
        preserveScroll: true,
        onSuccess: () => {
            setFeedback('Folha de chamada guardada com sucesso!', 'success');
        },
        onError: (erros) => {
            const primeiroErro = erros ? Object.values(erros)[0] : null;
            setFeedback(primeiroErro || 'Não foi possível guardar as presenças. Verifique os campos.', 'error');
        },
    });
}

// --- Estado do Histórico de Chamadas ---
const filtroData = ref('');
const filtroPolo = ref('Todos');
const filtroEscalao = ref('Todos');
const filtroPlanoId = ref('Todos');
const aulaSelecionada = ref(null);

const opcoesPlanosFiltro = computed(() => [
    { id: 'Todos', titulo: 'Todos os Planos', escalao: '', foco: '', duracao_min: null },
    { id: 'sem-plano', titulo: 'Sem plano associado', escalao: '', foco: '', duracao_min: null },
    ...(props.planos || []),
]);

const folhasChamada = computed(() => {
    const grupos = {};

    (props.presencasHistorico || []).forEach((reg) => {
        const data = normalizarData(reg.data_treino);
        const aluno = alunosMap.value[reg.aluno_id] || null;
        const poloNome =
            reg.polo ||
            polosMap.value[reg.polo_id] ||
            aluno?.polo ||
            'Polo não especificado';
        const escalaoNome = reg.escalao || aluno?.escalao || 'Todos';
        const planoId = reg.plano_treino_id ?? null;

        const chave = `${data}__${poloNome}__${planoId ?? 'sem-plano'}`;

        if (!grupos[chave]) {
            const planoObj = planoId ? planosMap.value[planoId] || null : null;
            grupos[chave] = {
                chave,
                data_treino: data,
                polo: poloNome,
                polo_id: reg.polo_id ?? null,
                escalao: escalaoNome,
                plano_treino_id: planoId,
                plano: planoObj,
                presentes: 0,
                faltas: 0,
                justificadas: 0,
                total: 0,
                registos: [],
            };
        }

        const estado = reg.estado || 'Presente';
        if (estado === 'Presente') grupos[chave].presentes++;
        else if (estado === 'Falta') grupos[chave].faltas++;
        else if (estado === 'Justificada') grupos[chave].justificadas++;

        grupos[chave].total++;
        grupos[chave].registos.push({
            id: reg.id ?? `${reg.aluno_id}-${data}`,
            aluno_id: reg.aluno_id,
            nome: aluno?.nome || `Praticante #${reg.aluno_id}`,
            foto_url: aluno?.foto_url || null,
            graduacao: aluno?.graduacao || '',
            escalao: aluno?.escalao || escalaoNome,
            estado,
        });
    });

    return Object.values(grupos).sort((a, b) => {
        if (a.data_treino !== b.data_treino) {
            return b.data_treino.localeCompare(a.data_treino);
        }
        return String(a.polo).localeCompare(String(b.polo));
    });
});

const folhasFiltradas = computed(() => {
    return folhasChamada.value.filter((f) => {
        const matchData = !filtroData.value || f.data_treino === filtroData.value;
        const matchPolo = filtroPolo.value === 'Todos' || f.polo === filtroPolo.value;
        const matchEscalao = filtroEscalao.value === 'Todos' || f.escalao === filtroEscalao.value;
        const matchPlano =
            filtroPlanoId.value === 'Todos' ||
            (filtroPlanoId.value === 'sem-plano' && !f.plano_treino_id) ||
            String(f.plano_treino_id) === String(filtroPlanoId.value);

        return matchData && matchPolo && matchEscalao && matchPlano;
    });
});

function abrirFolhaParaEdicao(folha) {
    dataChamada.value = folha.data_treino || hojeIso;
    if (folha.polo_id) {
        poloChamadaId.value = folha.polo_id;
    } else {
        const poloEncontrado = (props.polos || []).find((p) => p.nome === folha.polo);
        if (poloEncontrado) poloChamadaId.value = poloEncontrado.id;
    }
    escalaoChamada.value = folha.escalao && folha.escalao !== 'Todos' ? folha.escalao : 'Todos';
    planoChamadaId.value = folha.plano_treino_id ?? '';
    aulaSelecionada.value = null;
    vistaAtiva.value = 'marcar';
}

function limparFiltros() {
    filtroData.value = '';
    filtroPolo.value = 'Todos';
    filtroEscalao.value = 'Todos';
    filtroPlanoId.value = 'Todos';
}
</script>

<template>
    <section class="space-y-4">
        <!-- Feedback Local de Guardar / Erro -->
        <div
            v-if="mensagemFeedback || Object.keys(formPresencas.errors).length"
            :class="tipoFeedback === 'error' || Object.keys(formPresencas.errors).length
                ? 'bg-red-50 border-red-200 text-crimson'
                : 'bg-emerald-50 border-emerald-200 text-emerald-900'"
            class="px-4 py-3 rounded-2xl border text-xs font-semibold flex items-center justify-between gap-3"
        >
            <div>
                <p v-if="mensagemFeedback">{{ mensagemFeedback }}</p>
                <ul v-if="Object.keys(formPresencas.errors).length" class="list-disc list-inside space-y-0.5 mt-0.5">
                    <li v-for="(erro, campo) in formPresencas.errors" :key="campo">
                        {{ erro }}
                    </li>
                </ul>
            </div>
            <button
                type="button"
                @click="mensagemFeedback = ''; formPresencas.clearErrors()"
                class="font-bold opacity-70 hover:opacity-100 cursor-pointer"
            >
                ×
            </button>
        </div>

        <!-- Cabeçalho com Alternância Marcar Chamada / Histórico -->
        <div class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-block w-2 h-2 rounded-full bg-crimson"></span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-stoneGold">
                        Controlo de Tatami
                    </span>
                </div>
                <h2 class="font-display font-bold text-lg text-obsidian mt-0.5">
                    {{ vistaAtiva === 'marcar' ? 'Marcar Presenças da Aula' : 'Histórico de Chamadas & Planos Realizados' }}
                </h2>
                <p class="text-xs text-gray-500">
                    {{
                        vistaAtiva === 'marcar'
                            ? 'Selecione a sessão, marque presenças em poucos cliques e guarde a folha.'
                            : 'Consulte as folhas de presença registadas, o plano aplicado ou reabra uma chamada para editar.'
                    }}
                </p>
            </div>

            <div class="inline-flex p-1 rounded-xl bg-gray-100 border border-gray-200/70">
                <button
                    type="button"
                    @click="vistaAtiva = 'marcar'"
                    :class="vistaAtiva === 'marcar'
                        ? 'bg-obsidian text-white shadow-sm'
                        : 'text-gray-600 hover:text-obsidian'"
                    class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer"
                >
                    Marcar Chamada
                </button>
                <button
                    type="button"
                    @click="vistaAtiva = 'historico'"
                    :class="vistaAtiva === 'historico'
                        ? 'bg-obsidian text-white shadow-sm'
                        : 'text-gray-600 hover:text-obsidian'"
                    class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer"
                >
                    Histórico ({{ folhasChamada.length }})
                </button>
            </div>
        </div>

        <!-- MODO 1: MARCAR / EDITAR CHAMADA -->
        <template v-if="vistaAtiva === 'marcar'">
            <!-- Contexto da Aula -->
            <div class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Data da Aula</label>
                        <input
                            type="date"
                            v-model="dataChamada"
                            class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white text-xs text-obsidian focus:border-obsidian focus:outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Polo</label>
                        <select
                            v-model="poloChamadaId"
                            class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white text-xs text-obsidian focus:border-obsidian focus:outline-none"
                        >
                            <option value="">Todos os Polos</option>
                            <option v-for="p in polos" :key="p.id" :value="p.id">{{ p.nome }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Escalão</label>
                        <select
                            v-model="escalaoChamada"
                            class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white text-xs text-obsidian focus:border-obsidian focus:outline-none"
                        >
                            <option value="Todos">Todos os Escalões</option>
                            <option value="Infantil (4-6)">Infantil (4-6)</option>
                            <option value="Jovem (7-13)">Jovem (7-13)</option>
                            <option value="Adultos (+14)">Adultos (+14)</option>
                            <option value="Competição">Competição</option>
                            <option value="Escolas / ATL">Escolas / ATL</option>
                        </select>
                    </div>

                    <div>
                        <SearchableSelect
                            v-model="planoChamadaId"
                            :options="planos || []"
                            label="Plano Técnico da Aula"
                            placeholder="Opcional: escolher plano..."
                            :allow-empty="true"
                            empty-label="Sem plano associado"
                            :get-option-value="(pl) => pl.id"
                            :get-option-label="(pl) => pl.duracao_min ? `${pl.titulo} (${pl.escalao} • ${pl.duracao_min} min)` : pl.titulo"
                            :get-option-sublabel="(pl) => pl.escalao ? `${pl.escalao} • ${pl.foco}` : ''"
                            :get-option-badge="(pl) => pl.duracao_min ? `${pl.duracao_min} min` : ''"
                        />
                    </div>
                </div>

                <!-- Barra de Ações Rápidas & Resumo -->
                <div class="pt-3 border-t border-gray-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            type="text"
                            v-model="pesquisaAluno"
                            placeholder="Pesquisar praticante ou graduação..."
                            class="px-3.5 py-2 rounded-xl border border-gray-300 bg-white text-xs text-obsidian w-full sm:w-64 focus:border-obsidian focus:outline-none"
                        >

                        <button
                            type="button"
                            @click="apenasPendentes = !apenasPendentes"
                            :class="apenasPendentes
                                ? 'bg-stoneGold/20 border-stoneGold text-obsidian font-bold'
                                : 'bg-white border-gray-300 text-gray-600 hover:bg-gray-50'"
                            class="px-3 py-2 rounded-xl border text-xs transition cursor-pointer"
                        >
                            Por marcar ({{ resumoMarcacao.porMarcar }})
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="marcarTodosVisiveis('Presente')"
                            class="px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold transition cursor-pointer"
                        >
                            Marcar Todos Presentes
                        </button>
                        <button
                            type="button"
                            @click="limparMarcacaoVisivel"
                            class="px-3 py-2 rounded-xl bg-white hover:bg-gray-50 text-gray-600 border border-gray-300 text-xs transition cursor-pointer"
                        >
                            Limpar Seleção
                        </button>
                    </div>
                </div>

                <!-- Contadores ao Vivo -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                    <div class="px-3.5 py-2.5 rounded-xl bg-gray-50 border border-gray-200/70 flex items-center justify-between">
                        <span class="text-gray-500">Atletas na lista</span>
                        <span class="font-display font-bold text-obsidian">{{ resumoMarcacao.total }}</span>
                    </div>
                    <div class="px-3.5 py-2.5 rounded-xl bg-emerald-50/80 border border-emerald-200/70 flex items-center justify-between">
                        <span class="text-emerald-800">Presentes</span>
                        <span class="font-display font-bold text-emerald-900">{{ resumoMarcacao.presentes }}</span>
                    </div>
                    <div class="px-3.5 py-2.5 rounded-xl bg-red-50/80 border border-red-200/70 flex items-center justify-between">
                        <span class="text-crimson">Faltas</span>
                        <span class="font-display font-bold text-crimson">{{ resumoMarcacao.faltas }}</span>
                    </div>
                    <div class="px-3.5 py-2.5 rounded-xl bg-amber-50/80 border border-amber-200/70 flex items-center justify-between">
                        <span class="text-amber-800">Justificadas</span>
                        <span class="font-display font-bold text-amber-900">{{ resumoMarcacao.justificadas }}</span>
                    </div>
                </div>
            </div>

            <!-- Lista de Praticantes para Marcação Rápida -->
            <div v-if="!alunosVisiveis.length" class="bg-white p-10 rounded-2xl border border-gray-200/80 text-center text-xs text-gray-500">
                Nenhum praticante encontrado com os filtros atuais.
            </div>

            <div v-else class="bg-white rounded-2xl border border-gray-200/80 shadow-sm divide-y divide-gray-100 overflow-hidden">
                <div
                    v-for="aluno in alunosVisiveis"
                    :key="aluno.id"
                    class="px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-gray-50/70 transition"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-full overflow-hidden bg-obsidian text-stoneGold flex items-center justify-center shrink-0 border border-gray-200">
                            <img
                                v-if="aluno.foto_url"
                                :src="aluno.foto_url"
                                :alt="aluno.nome"
                                class="w-full h-full object-cover"
                                loading="lazy"
                            >
                            <span v-else class="font-display font-bold text-xs tracking-wide">
                                {{ obterIniciais(aluno.nome) }}
                            </span>
                        </div>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-display font-bold text-sm text-obsidian truncate">
                                    {{ aluno.nome }}
                                </span>
                                <span class="px-2 py-0.5 rounded-md bg-gray-100 text-gray-600 text-[11px] font-medium">
                                    {{ aluno.escalao }}
                                </span>
                                <span v-if="aluno.graduacao" class="text-[11px] text-stoneGold font-semibold">
                                    • {{ aluno.graduacao }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button
                            type="button"
                            @click="definirEstado(aluno.id, 'Presente')"
                            :class="estadosMarcacao[aluno.id] === 'Presente'
                                ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs'
                                : 'bg-white text-emerald-700 border-emerald-200 hover:bg-emerald-50'"
                            class="px-3 py-2 rounded-xl border text-xs font-bold transition cursor-pointer"
                        >
                            Presente
                        </button>

                        <button
                            type="button"
                            @click="definirEstado(aluno.id, 'Falta')"
                            :class="estadosMarcacao[aluno.id] === 'Falta'
                                ? 'bg-crimson text-white border-crimson shadow-xs'
                                : 'bg-white text-crimson border-red-200 hover:bg-red-50'"
                            class="px-3 py-2 rounded-xl border text-xs font-bold transition cursor-pointer"
                        >
                            Falta
                        </button>

                        <button
                            type="button"
                            @click="definirEstado(aluno.id, 'Justificada')"
                            :class="estadosMarcacao[aluno.id] === 'Justificada'
                                ? 'bg-amber-600 text-white border-amber-600 shadow-xs'
                                : 'bg-white text-amber-800 border-amber-200 hover:bg-amber-50'"
                            class="px-3 py-2 rounded-xl border text-xs font-bold transition cursor-pointer"
                        >
                            Justificada
                        </button>
                    </div>
                </div>
            </div>

            <!-- Barra Destacada de Guardar Chamada -->
            <div class="bg-obsidian text-white p-4 sm:px-6 rounded-2xl shadow-lg flex flex-wrap items-center justify-between gap-4">
                <div class="text-xs">
                    <span class="text-stoneGold font-bold uppercase tracking-wider">Resumo da folha:</span>
                    <span class="ml-2 font-semibold">{{ dataChamada }}</span>
                    <span class="text-gray-300 ml-2">
                        • {{ Object.keys(estadosMarcacao).length }} registo(s) marcado(s)
                    </span>
                </div>

                <button
                    type="button"
                    @click="guardarChamada"
                    :disabled="formPresencas.processing || !Object.keys(estadosMarcacao).length"
                    class="px-5 py-2.5 rounded-xl bg-crimson hover:bg-red-700 disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-bold transition cursor-pointer"
                >
                    {{ formPresencas.processing ? 'A guardar...' : 'Guardar Chamada' }}
                </button>
            </div>
        </template>

        <!-- MODO 2: HISTÓRICO DE CHAMADAS & PLANOS REALIZADOS -->
        <template v-else>
            <div class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display font-bold text-base text-obsidian">
                            Filtrar Folhas Registadas
                        </h3>
                        <p class="text-xs text-gray-500">
                            Pesquise por data, polo, escalão ou plano técnico aplicado.
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="limparFiltros"
                        class="px-3 py-1.5 rounded-xl border border-gray-300 hover:bg-gray-50 text-xs font-normal text-obsidian transition cursor-pointer"
                    >
                        Limpar Filtros
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Data</label>
                        <input
                            type="date"
                            v-model="filtroData"
                            class="w-full px-3.5 py-2 pr-8 rounded-xl border border-gray-300 bg-white text-xs font-normal text-obsidian focus:border-obsidian focus:outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Polo</label>
                        <select
                            v-model="filtroPolo"
                            class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white text-xs font-normal text-obsidian focus:border-obsidian focus:outline-none"
                        >
                            <option value="Todos">Todos os Polos</option>
                            <option v-for="p in polos" :key="p.id" :value="p.nome">{{ p.nome }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Escalão</label>
                        <select
                            v-model="filtroEscalao"
                            class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white text-xs font-normal text-obsidian focus:border-obsidian focus:outline-none"
                        >
                            <option value="Todos">Todos os Escalões</option>
                            <option value="Infantil (4-6)">Infantil (4-6)</option>
                            <option value="Jovem (7-13)">Jovem (7-13)</option>
                            <option value="Adultos (+14)">Adultos (+14)</option>
                            <option value="Competição">Competição</option>
                            <option value="Escolas / ATL">Escolas / ATL</option>
                        </select>
                    </div>

                    <div>
                        <SearchableSelect
                            v-model="filtroPlanoId"
                            :options="opcoesPlanosFiltro"
                            label="Plano Realizado"
                            placeholder="Escreva título, escalão ou foco..."
                            :allow-empty="false"
                            :get-option-value="(pl) => String(pl.id)"
                            :get-option-label="(pl) => pl.duracao_min ? `${pl.titulo} (${pl.escalao} • ${pl.duracao_min} min)` : pl.titulo"
                            :get-option-sublabel="(pl) => pl.escalao ? `${pl.escalao} • ${pl.foco}` : ''"
                            :get-option-badge="(pl) => pl.duracao_min ? `${pl.duracao_min} min` : ''"
                        />
                    </div>
                </div>
            </div>

            <div v-if="!folhasFiltradas.length" class="bg-white p-10 rounded-2xl border border-gray-200/80 text-center text-xs text-gray-500">
                Nenhuma folha de chamada encontrada para os critérios selecionados.
            </div>

            <div v-else class="space-y-3">
                <div
                    v-for="folha in folhasFiltradas"
                    :key="folha.chave"
                    class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4"
                >
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-obsidian text-white text-xs font-display font-bold">
                                {{ folha.data_treino }}
                            </span>
                            <span class="text-sm font-display font-bold text-obsidian">
                                {{ folha.polo }}
                            </span>
                            <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-600 text-[11px] font-semibold">
                                {{ folha.escalao }}
                            </span>
                        </div>

                        <div class="text-xs">
                            <span class="font-bold text-gray-500">Plano de Aula Realizado: </span>
                            <template v-if="folha.plano">
                                <span class="font-display font-bold text-crimson">
                                    {{ folha.plano.titulo }}
                                </span>
                                <span class="text-gray-500">
                                    ({{ folha.plano.foco }} • {{ folha.plano.duracao_min }} min)
                                </span>
                            </template>
                            <span v-else class="italic text-gray-400">
                                Nenhum plano técnico associado a esta chamada
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <span class="px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-800 text-xs font-bold">
                            Presentes: {{ folha.presentes }}
                        </span>
                        <span class="px-2.5 py-1.5 rounded-lg bg-red-50 text-crimson text-xs font-bold">
                            Faltas: {{ folha.faltas }}
                        </span>
                        <span class="px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-800 text-xs font-bold">
                            Justificadas: {{ folha.justificadas }}
                        </span>
                        <button
                            type="button"
                            @click="abrirFolhaParaEdicao(folha)"
                            class="px-3 py-2 rounded-xl border border-gray-300 hover:bg-gray-50 text-obsidian text-xs font-bold transition cursor-pointer"
                        >
                            Editar
                        </button>
                        <button
                            type="button"
                            @click="aulaSelecionada = folha"
                            class="px-3.5 py-2 rounded-xl bg-obsidian hover:bg-crimson text-white text-xs font-bold transition cursor-pointer"
                        >
                            Ver Detalhe
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <!-- Modal de Detalhe da Folha & Plano Realizado -->
        <div
            v-if="aulaSelecionada"
            @click.self="aulaSelecionada = null"
            class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4 overflow-y-auto"
        >
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl my-8 max-h-[90vh] overflow-y-auto space-y-5">
                <div class="flex items-start justify-between gap-4 pb-3 border-b border-gray-100">
                    <div>
                        <h3 class="font-display font-bold text-lg text-obsidian">
                            Folha de Chamada — {{ aulaSelecionada.data_treino }}
                        </h3>
                        <p class="text-xs text-gray-500">
                            {{ aulaSelecionada.polo }} • {{ aulaSelecionada.escalao }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="abrirFolhaParaEdicao(aulaSelecionada)"
                            class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-obsidian text-xs font-bold transition cursor-pointer"
                        >
                            Editar Chamada
                        </button>
                        <button
                            type="button"
                            @click="aulaSelecionada = null"
                            class="text-gray-400 hover:text-obsidian text-xl font-bold cursor-pointer"
                        >
                            ×
                        </button>
                    </div>
                </div>

                <!-- Plano Realizado -->
                <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 space-y-2 text-xs">
                    <div class="font-display font-bold text-sm text-obsidian">
                        Plano Técnico Realizado
                    </div>
                    <template v-if="aulaSelecionada.plano">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-crimson text-sm">{{ aulaSelecionada.plano.titulo }}</span>
                            <span class="px-2 py-0.5 rounded bg-obsidian text-stoneGold text-[10px] font-bold uppercase">
                                {{ aulaSelecionada.plano.foco }} • {{ aulaSelecionada.plano.duracao_min }} min
                            </span>
                        </div>
                        <p v-if="aulaSelecionada.plano.objetivo_principal" class="text-gray-700">
                            <strong>Objetivo:</strong> {{ aulaSelecionada.plano.objetivo_principal }}
                        </p>
                        <p v-if="aulaSelecionada.plano.conteudo" class="text-gray-600 whitespace-pre-line pt-1">
                            {{ aulaSelecionada.plano.conteudo }}
                        </p>
                    </template>
                    <p v-else class="italic text-gray-400">
                        Não foi associado qualquer plano técnico a esta folha de chamada.
                    </p>
                </div>

                <!-- Lista de Presenças -->
                <div class="space-y-2">
                    <h4 class="font-display font-bold text-sm text-obsidian">
                        Registo de Presenças ({{ aulaSelecionada.total }})
                    </h4>
                    <div class="divide-y divide-gray-100 border border-gray-100 rounded-xl overflow-hidden">
                        <div
                            v-for="r in aulaSelecionada.registos"
                            :key="r.id"
                            class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs bg-white"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-full overflow-hidden bg-obsidian text-stoneGold flex items-center justify-center shrink-0">
                                    <img
                                        v-if="r.foto_url"
                                        :src="r.foto_url"
                                        :alt="r.nome"
                                        class="w-full h-full object-cover"
                                        loading="lazy"
                                    >
                                    <span v-else class="font-display font-bold text-[10px]">
                                        {{ obterIniciais(r.nome) }}
                                    </span>
                                </div>

                                <div class="truncate">
                                    <span class="font-bold text-obsidian">{{ r.nome }}</span>
                                    <span v-if="r.graduacao" class="text-gray-400 ml-2">• {{ r.graduacao }}</span>
                                </div>
                            </div>

                            <span
                                :class="r.estado === 'Presente'
                                    ? 'bg-emerald-50 text-emerald-800'
                                    : r.estado === 'Falta'
                                        ? 'bg-red-50 text-crimson'
                                        : 'bg-amber-50 text-amber-800'"
                                class="px-2.5 py-0.5 rounded-md font-bold shrink-0"
                            >
                                {{ r.estado }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>