<script setup>
import { ref, computed, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    eventos: { type: Array, default: () => [] },
    alunos: { type: Array, default: () => [] },
    canTech: { type: Boolean, default: false },
});

const { mostrarFeedback } = useToast();

const eventoSelecionadoId = ref(props.eventos[0]?.id ?? null);
const pesquisaEvento = ref('');
const filtroTipoEvento = ref('todos');

const filtroEstadoConvocatoria = ref('todos'); // 'todos' | 'Confirmado' | 'Pendente' | 'Recusado'
const pesquisaConvocado = ref('');

const modalNovoEvento = ref(false);
const modalConvocar = ref(false);
const filtroSelecao = ref('Competição'); // 'todos' | 'Competição' | 'aptos'
const pesquisaCandidato = ref('');
const alunosSelecionados = ref([]);
const provasPadrao = ref(['Kata', 'Kumite']);
const enviandoConvocatoria = ref(false);

const eventosFiltrados = computed(() => {
    const termo = pesquisaEvento.value.trim().toLowerCase();
    return props.eventos.filter((ev) => {
        if (filtroTipoEvento.value !== 'todos' && ev.tipo !== filtroTipoEvento.value) {
            return false;
        }
        if (!termo) return true;
        return (
            String(ev.titulo || '').toLowerCase().includes(termo) ||
            String(ev.local || '').toLowerCase().includes(termo)
        );
    });
});

const eventoAtivo = computed(() =>
    props.eventos.find((e) => e.id === eventoSelecionadoId.value)
    || eventosFiltrados.value[0]
    || props.eventos[0]
    || null
);

watch(
    () => props.eventos,
    (novos) => {
        if (!novos?.length) {
            eventoSelecionadoId.value = null;
            return;
        }
        if (!novos.some((e) => e.id === eventoSelecionadoId.value)) {
            eventoSelecionadoId.value = novos[0].id;
        }
    }
);

const formEvento = useForm({
    titulo: '',
    tipo: 'Competição',
    data_inicio: '',
    data_fim: '',
    hora_concentracao: '08:30',
    local: '',
    data_limite_resposta: '',
    valor_inscricao: 0,
    descricao: '',
});

function criarEvento() {
    formEvento.post(route('eventos.store'), {
        preserveScroll: true,
        onSuccess: (page) => {
            const listaAtualizada = page?.props?.eventos || [];
            if (listaAtualizada.length) {
                const maisRecente = [...listaAtualizada].sort((a, b) => Number(b.id) - Number(a.id))[0];
                if (maisRecente?.id) {
                    eventoSelecionadoId.value = maisRecente.id;
                }
            }
            mostrarFeedback('Evento criado com sucesso!');
            modalNovoEvento.value = false;
            formEvento.reset();
        },
    });
}

const alunosDisponiveisParaConvocar = computed(() => {
    const jaConvocados = new Set((eventoAtivo.value?.convocatorias || []).map((c) => c.aluno_id));
    const termo = pesquisaCandidato.value.trim().toLowerCase();

    return props.alunos.filter((a) => {
        if (jaConvocados.has(a.id)) return false;
        if (filtroSelecao.value === 'Competição' && a.escalao !== 'Competição') return false;
        if (filtroSelecao.value === 'aptos' && !Boolean(a.apto_exame)) return false;

        if (!termo) return true;
        return (
            String(a.nome || '').toLowerCase().includes(termo) ||
            String(a.polo || '').toLowerCase().includes(termo) ||
            String(a.graduacao || '').toLowerCase().includes(termo) ||
            String(a.escalao_fnkp || '').toLowerCase().includes(termo)
        );
    });
});

const todosFiltradosSelecionados = computed(() => {
    const idsDisponiveis = alunosDisponiveisParaConvocar.value.map((a) => a.id);
    if (!idsDisponiveis.length) return false;
    const setSelecionados = new Set(alunosSelecionados.value);
    return idsDisponiveis.every((id) => setSelecionados.has(id));
});

function alternarSelecionarTodosFiltrados() {
    const idsDisponiveis = alunosDisponiveisParaConvocar.value.map((a) => a.id);
    if (todosFiltradosSelecionados.value) {
        const remover = new Set(idsDisponiveis);
        alunosSelecionados.value = alunosSelecionados.value.filter((id) => !remover.has(id));
    } else {
        alunosSelecionados.value = Array.from(new Set([...alunosSelecionados.value, ...idsDisponiveis]));
    }
}

function enviarConvocatorias() {
    if (!eventoAtivo.value || !alunosSelecionados.value.length || enviandoConvocatoria.value) return;

    const totalEnviados = alunosSelecionados.value.length;
    enviandoConvocatoria.value = true;

    router.post(
        route('eventos.convocar', eventoAtivo.value.id),
        {
            aluno_ids: alunosSelecionados.value,
            provas_padrao: eventoAtivo.value.tipo === 'Competição' ? provasPadrao.value : [],
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                mostrarFeedback(`${totalEnviados} atleta(s) convocado(s)!`);
                alunosSelecionados.value = [];
                pesquisaCandidato.value = '';
                modalConvocar.value = false;
            },
            onFinish: () => {
                enviandoConvocatoria.value = false;
            },
        }
    );
}

function atualizarLinha(conv, campo, valor, valorAnterior = null) {
    if (valorAnterior !== null && String(valor ?? '') === String(valorAnterior ?? '')) {
        return;
    }

    router.patch(
        route('convocatorias.update', conv.id),
        { [campo]: valor },
        {
            preserveScroll: true,
            onSuccess: () => mostrarFeedback('Atualizado!'),
        }
    );
}

function alternarEstadoEvento(evento, novoEstado) {
    router.put(
        route('eventos.update', evento.id),
        { estado: novoEstado },
        {
            preserveScroll: true,
            onSuccess: () => mostrarFeedback(`Evento marcado como ${novoEstado}.`),
        }
    );
}

const statsEvento = computed(() => {
    const lista = eventoAtivo.value?.convocatorias || [];
    return {
        total: lista.length,
        confirmados: lista.filter((c) => c.estado === 'Confirmado').length,
        pendentes: lista.filter((c) => c.estado === 'Pendente').length,
        recusados: lista.filter((c) => c.estado === 'Recusado').length,
    };
});

const convocatoriasFiltradas = computed(() => {
    const lista = eventoAtivo.value?.convocatorias || [];
    const termo = pesquisaConvocado.value.trim().toLowerCase();

    return lista.filter((c) => {
        if (filtroEstadoConvocatoria.value !== 'todos' && c.estado !== filtroEstadoConvocatoria.value) {
            return false;
        }
        if (!termo) return true;
        return (
            String(c.aluno?.nome || '').toLowerCase().includes(termo) ||
            String(c.aluno?.escalao_fnkp || '').toLowerCase().includes(termo) ||
            String(c.categoria_peso || '').toLowerCase().includes(termo) ||
            String(c.resultado_obtido || '').toLowerCase().includes(termo)
        );
    });
});

function formatarDataPt(dataStr) {
    if (!dataStr) return '—';
    const d = new Date(dataStr);
    return Number.isNaN(d.getTime()) ? String(dataStr) : d.toLocaleDateString('pt-PT');
}
</script>

<template>
    <div class="space-y-6">
        <!-- Barra Superior -->
        <div class="flex flex-wrap items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-2xl border border-gray-200 shadow-2xs">
            <div class="space-y-0.5">
                <div class="flex items-center gap-2">
                    <span class="text-[11px] text-gray-400 font-medium">
                        {{ eventos.length }} {{ eventos.length === 1 ? 'evento' : 'eventos' }}
                    </span>
                </div>
                <h2 class="font-display font-bold text-lg sm:text-xl text-obsidian tracking-tight">
                    Competições, Estágios & Convocatórias
                </h2>
            </div>

            <button
                type="button"
                @click="modalNovoEvento = true"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-xs transition cursor-pointer shadow-xs"
            >
                <span>+ Novo Evento / Convocatória</span>
            </button>
        </div>

        <!-- Estado Vazio -->
        <div v-if="!eventos.length" class="bg-white p-10 rounded-3xl border border-gray-200 text-center space-y-3 shadow-2xs">
            <div class="w-12 h-12 rounded-2xl bg-offwhite border border-gray-200 flex items-center justify-center mx-auto text-lg font-display font-bold text-obsidian">
                🥋
            </div>
            <p class="font-display font-bold text-base text-obsidian">Ainda não existem eventos criados</p>
            <p class="text-xs text-gray-500 max-w-md mx-auto">
                Crie uma competição, estágio, torneio interno ou exame para convocar atletas e recolher confirmações no portal.
            </p>
            <button
                type="button"
                @click="modalNovoEvento = true"
                class="mt-1 inline-flex items-center px-4 py-2 rounded-xl bg-obsidian hover:bg-crimson text-white text-xs font-bold transition cursor-pointer"
            >
                + Criar Primeiro Evento
            </button>
        </div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Lista Lateral de Eventos -->
            <div class="lg:col-span-4 bg-white p-3.5 rounded-2xl border border-gray-200 shadow-2xs space-y-3">
                <div class="space-y-2">
                    <input
                        v-model="pesquisaEvento"
                        type="search"
                        placeholder="Pesquisar evento ou pavilhão..."
                        aria-label="Pesquisar evento ou pavilhão"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 bg-offwhite/70 focus:bg-white focus:border-obsidian focus:ring-0 text-xs transition"
                    >
                    <select
                        v-model="filtroTipoEvento"
                        aria-label="Filtrar eventos por tipo"
                        class="w-full px-3 py-1.5 rounded-xl border border-gray-200 bg-white text-xs font-semibold text-gray-700 focus:border-obsidian focus:ring-0"
                    >
                        <option value="todos">Todos os tipos de evento</option>
                        <option value="Competição">Competições</option>
                        <option value="Estágio">Estágios</option>
                        <option value="Torneio Interno">Torneios Internos</option>
                        <option value="Exame">Exames</option>
                    </select>
                </div>

                <div class="space-y-2 max-h-[540px] overflow-y-auto pr-0.5">
                    <button
                        v-for="ev in eventosFiltrados"
                        :key="ev.id"
                        type="button"
                        @click="eventoSelecionadoId = ev.id"
                        :class="eventoAtivo?.id === ev.id
                            ? 'bg-obsidian text-white border-obsidian shadow-md'
                            : 'bg-white text-obsidian border-gray-200/90 hover:border-gray-300 hover:bg-offwhite/50'"
                        class="w-full text-left p-3.5 rounded-xl border transition cursor-pointer space-y-1.5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide"
                                :class="eventoAtivo?.id === ev.id ? 'bg-crimson text-white' : 'bg-gray-100 text-gray-700'"
                            >
                                {{ ev.tipo }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1 text-[10px] font-bold"
                                :class="ev.estado === 'Aberto'
                                    ? (eventoAtivo?.id === ev.id ? 'text-emerald-300' : 'text-emerald-600')
                                    : (eventoAtivo?.id === ev.id ? 'text-gray-300' : 'text-gray-400')"
                            >
                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                {{ ev.estado }}
                            </span>
                        </div>

                        <h3 class="font-display font-bold text-sm leading-snug line-clamp-2">
                            {{ ev.titulo }}
                        </h3>

                        <p class="text-[11px] truncate" :class="eventoAtivo?.id === ev.id ? 'text-gray-300' : 'text-gray-500'">
                            📅 {{ formatarDataPt(ev.data_inicio) }} • 📍 {{ ev.local }}
                        </p>

                        <div class="pt-1 flex items-center justify-between text-[10px]" :class="eventoAtivo?.id === ev.id ? 'text-gray-300' : 'text-gray-400'">
                            <span>{{ (ev.convocatorias || []).length }} convocados</span>
                            <span v-if="Number(ev.valor_inscricao) > 0" class="font-bold text-stoneGold">
                                {{ Number(ev.valor_inscricao).toFixed(2) }} €
                            </span>
                        </div>
                    </button>

                    <div v-if="!eventosFiltrados.length" class="p-6 text-center text-xs text-gray-500 bg-offwhite/60 rounded-xl border border-dashed border-gray-200">
                        Nenhum evento corresponde aos filtros selecionados.
                    </div>
                </div>
            </div>

            <!-- Detalhe e Gestão do Evento Selecionado -->
            <div v-if="eventoAtivo" class="lg:col-span-8 space-y-4">
                <div class="bg-white p-5 sm:p-6 rounded-2xl border border-gray-200 shadow-2xs space-y-5">
                    <!-- Cabeçalho do Evento -->
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-gray-100 pb-4">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-md bg-obsidian text-stoneGold text-[10px] font-bold uppercase tracking-wider">
                                    {{ eventoAtivo.tipo }}
                                </span>
                                <span
                                    v-if="Number(eventoAtivo.valor_inscricao) > 0"
                                    class="px-2.5 py-0.5 rounded-md bg-amber-100 text-amber-900 text-[10px] font-bold"
                                >
                                    Taxa: {{ Number(eventoAtivo.valor_inscricao).toFixed(2) }} €
                                </span>
                                <span
                                    v-if="eventoAtivo.data_limite_resposta"
                                    class="px-2.5 py-0.5 rounded-md bg-gray-100 text-gray-600 text-[10px] font-semibold"
                                >
                                    Limite resposta: {{ formatarDataPt(eventoAtivo.data_limite_resposta) }}
                                </span>
                            </div>

                            <h3 class="font-display font-bold text-xl text-obsidian pt-0.5">
                                {{ eventoAtivo.titulo }}
                            </h3>

                            <p class="text-xs text-gray-500 flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span>📅 {{ formatarDataPt(eventoAtivo.data_inicio) }}</span>
                                <span v-if="eventoAtivo.data_fim && eventoAtivo.data_fim !== eventoAtivo.data_inicio">
                                    a {{ formatarDataPt(eventoAtivo.data_fim) }}
                                </span>
                                <span v-if="eventoAtivo.hora_concentracao">• ⏰ {{ eventoAtivo.hora_concentracao }}</span>
                                <span>• 📍 {{ eventoAtivo.local }}</span>
                            </p>

                            <p v-if="eventoAtivo.descricao" class="text-xs text-gray-600 bg-offwhite px-3 py-2 rounded-xl border border-gray-200/70 mt-2">
                                {{ eventoAtivo.descricao }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button
                                type="button"
                                @click="alunosSelecionados = []; pesquisaCandidato = ''; modalConvocar = true"
                                class="px-3.5 py-2 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-bold text-xs transition cursor-pointer shadow-2xs"
                            >
                                + Convocar Atletas
                            </button>

                            <a
                                v-if="statsEvento.confirmados > 0"
                                :href="route('eventos.exportar-fnkp', eventoAtivo.id)"
                                class="inline-flex items-center gap-1 px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs transition shadow-2xs"
                            >
                                <span>↓ Excel FNK-P ({{ statsEvento.confirmados }})</span>
                            </a>

                            <select
                                :value="eventoAtivo.estado"
                                aria-label="Estado do evento"
                                @change="alternarEstadoEvento(eventoAtivo, $event.target.value)"
                                class="px-3 py-2 rounded-xl border border-gray-300 text-xs font-bold text-obsidian bg-white focus:border-obsidian focus:ring-0 cursor-pointer"
                            >
                                <option value="Aberto">Inscrições Abertas</option>
                                <option value="Fechado">Inscrições Fechadas</option>
                                <option value="Concluído">Evento Concluído</option>
                            </select>
                        </div>
                    </div>

                    <!-- KPIs de Resposta -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center text-xs">
                        <button
                            type="button"
                            @click="filtroEstadoConvocatoria = 'todos'"
                            :class="filtroEstadoConvocatoria === 'todos' ? 'ring-2 ring-obsidian' : ''"
                            class="p-2.5 rounded-xl bg-offwhite border border-gray-200 transition cursor-pointer"
                        >
                            <span class="block text-[10px] font-bold uppercase text-gray-400">Convocados</span>
                            <span class="font-display font-bold text-base text-obsidian">{{ statsEvento.total }}</span>
                        </button>

                        <button
                            type="button"
                            @click="filtroEstadoConvocatoria = filtroEstadoConvocatoria === 'Confirmado' ? 'todos' : 'Confirmado'"
                            :class="filtroEstadoConvocatoria === 'Confirmado' ? 'ring-2 ring-emerald-600' : ''"
                            class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 transition cursor-pointer"
                        >
                            <span class="block text-[10px] font-bold uppercase text-emerald-700">Confirmados</span>
                            <span class="font-display font-bold text-base text-emerald-800">{{ statsEvento.confirmados }}</span>
                        </button>

                        <button
                            type="button"
                            @click="filtroEstadoConvocatoria = filtroEstadoConvocatoria === 'Pendente' ? 'todos' : 'Pendente'"
                            :class="filtroEstadoConvocatoria === 'Pendente' ? 'ring-2 ring-amber-500' : ''"
                            class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 transition cursor-pointer"
                        >
                            <span class="block text-[10px] font-bold uppercase text-amber-700">Aguardar</span>
                            <span class="font-display font-bold text-base text-amber-800">{{ statsEvento.pendentes }}</span>
                        </button>

                        <button
                            type="button"
                            @click="filtroEstadoConvocatoria = filtroEstadoConvocatoria === 'Recusado' ? 'todos' : 'Recusado'"
                            :class="filtroEstadoConvocatoria === 'Recusado' ? 'ring-2 ring-crimson' : ''"
                            class="p-2.5 rounded-xl bg-red-50 border border-red-200 transition cursor-pointer"
                        >
                            <span class="block text-[10px] font-bold uppercase text-crimson">Recusados</span>
                            <span class="font-display font-bold text-base text-crimson">{{ statsEvento.recusados }}</span>
                        </button>
                    </div>

                    <!-- Barra de Filtro da Tabela de Convocados -->
                    <div v-if="eventoAtivo.convocatorias?.length" class="flex flex-wrap items-center justify-between gap-2.5 pt-1">
                        <input
                            v-model="pesquisaConvocado"
                            type="search"
                            placeholder="Filtrar atleta, escalão ou categoria..."
                            aria-label="Filtrar convocados"
                            class="flex-1 min-w-[200px] px-3 py-2 rounded-xl border border-gray-200 bg-offwhite/60 focus:bg-white focus:border-obsidian focus:ring-0 text-xs transition"
                        >

                        <div class="flex items-center gap-1.5 text-[11px]">
                            <button
                                v-for="est in [
                                    { key: 'todos', label: 'Todos' },
                                    { key: 'Confirmado', label: 'Confirmados' },
                                    { key: 'Pendente', label: 'Pendentes' },
                                    { key: 'Recusado', label: 'Recusados' },
                                ]"
                                :key="est.key"
                                type="button"
                                @click="filtroEstadoConvocatoria = est.key"
                                :class="filtroEstadoConvocatoria === est.key
                                    ? 'bg-obsidian text-white font-bold'
                                    : 'bg-gray-100 text-gray-600 hover:bg-gray-200 font-semibold'"
                                class="px-2.5 py-1.5 rounded-lg transition cursor-pointer"
                            >
                                {{ est.label }}
                            </button>
                        </div>
                    </div>

                    <!-- Sem Convocados -->
                    <div
                        v-if="!eventoAtivo.convocatorias?.length"
                        class="p-8 text-center rounded-2xl border border-dashed border-gray-200 bg-gray-50/70 text-xs text-gray-500 space-y-2"
                    >
                        <p class="font-semibold text-gray-700">Nenhum atleta convocado ainda.</p>
                        <p>Clique em <strong>+ Convocar Atletas</strong> para enviar a convocatória aos praticantes.</p>
                    </div>

                    <!-- Sem Resultados no Filtro -->
                    <div
                        v-else-if="!convocatoriasFiltradas.length"
                        class="p-6 text-center rounded-xl border border-gray-200 bg-gray-50 text-xs text-gray-500"
                    >
                        Nenhum atleta encontrado com o filtro atual.
                    </div>

                    <!-- Tabela de Convocados -->
                    <div v-else class="overflow-x-auto border border-gray-200 rounded-xl">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-50 border-b border-gray-200 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-3.5 py-2.5">Atleta / Escalão FNK-P</th>
                                    <th class="px-3.5 py-2.5">Estado</th>
                                    <th class="px-3.5 py-2.5">Peso / Cat.</th>
                                    <th class="px-3.5 py-2.5">Taxa</th>
                                    <th class="px-3.5 py-2.5">Resultado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="c in convocatoriasFiltradas" :key="c.id" class="hover:bg-offwhite/70 transition">
                                    <td class="px-3.5 py-2.5 align-top">
                                        <span class="font-bold text-obsidian block">{{ c.aluno?.nome }}</span>
                                        <span class="text-[11px] text-gray-500 block">
                                            {{ c.aluno?.escalao_fnkp }} • {{ c.aluno?.graduacao }}
                                            <span v-if="c.provas?.length"> • {{ c.provas.join(' + ') }}</span>
                                        </span>
                                        <span v-if="c.observacoes_atleta" class="inline-block mt-1 px-2 py-0.5 rounded bg-blue-50 text-blue-800 text-[10px] italic">
                                            "{{ c.observacoes_atleta }}"
                                        </span>
                                    </td>

                                    <td class="px-3.5 py-2.5 align-top">
                                        <select
                                            :value="c.estado"
                                            aria-label="Estado da convocatória"
                                            @change="atualizarLinha(c, 'estado', $event.target.value)"
                                            :class="{
                                                'bg-emerald-100 text-emerald-800': c.estado === 'Confirmado',
                                                'bg-amber-100 text-amber-900': c.estado === 'Pendente',
                                                'bg-red-100 text-crimson': c.estado === 'Recusado',
                                            }"
                                            class="px-2.5 py-1 rounded-lg font-bold text-[11px] border-0 cursor-pointer focus:ring-2 focus:ring-obsidian/20"
                                        >
                                            <option value="Pendente">Pendente</option>
                                            <option value="Confirmado">Confirmado</option>
                                            <option value="Recusado">Recusado</option>
                                        </select>
                                    </td>

                                    <td class="px-3.5 py-2.5 align-top space-y-1">
                                        <span v-if="c.peso_atual" class="block font-semibold text-obsidian">
                                            {{ Number(c.peso_atual).toFixed(1) }} kg
                                        </span>
                                        <input
                                            type="text"
                                            :value="c.categoria_peso || ''"
                                            aria-label="Categoria de peso"
                                            @blur="atualizarLinha(c, 'categoria_peso', $event.target.value, c.categoria_peso || '')"
                                            @keydown.enter.prevent="$event.target.blur()"
                                            placeholder="Ex: -55 kg"
                                            class="w-24 px-2 py-1 rounded-lg border border-gray-300 focus:border-obsidian focus:ring-0 text-[11px]"
                                        >
                                    </td>

                                    <td class="px-3.5 py-2.5 align-top">
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                            <input
                                                type="checkbox"
                                                :checked="Boolean(c.taxa_paga)"
                                                @change="atualizarLinha(c, 'taxa_paga', $event.target.checked)"
                                                class="rounded text-crimson focus:ring-crimson cursor-pointer"
                                            >
                                            <span
                                                :class="c.taxa_paga ? 'text-emerald-700 font-bold' : 'text-gray-400 font-medium'"
                                                class="text-[11px]"
                                            >
                                                {{ c.taxa_paga ? 'Paga' : 'Em falta' }}
                                            </span>
                                        </label>
                                    </td>

                                    <td class="px-3.5 py-2.5 align-top">
                                        <input
                                            type="text"
                                            :value="c.resultado_obtido || ''"
                                            aria-label="Resultado obtido"
                                            @blur="atualizarLinha(c, 'resultado_obtido', $event.target.value, c.resultado_obtido || '')"
                                            @keydown.enter.prevent="$event.target.blur()"
                                            placeholder="Ex: 1.º Lugar"
                                            class="w-28 px-2 py-1 rounded-lg border border-gray-300 focus:border-obsidian focus:ring-0 text-[11px]"
                                        >
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: NOVO EVENTO -->
        <div
            v-if="modalNovoEvento"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-obsidian/70 backdrop-blur-xs"
        >
            <form
                @submit.prevent="criarEvento"
                class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl border border-gray-200 space-y-4 text-xs max-h-[90vh] overflow-y-auto"
            >
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-crimson">Agenda Técnica</span>
                        <h3 class="font-display font-bold text-lg text-obsidian">Criar Competição / Estágio</h3>
                    </div>
                    <button
                        type="button"
                        @click="modalNovoEvento = false"
                        aria-label="Fechar modal"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:bg-gray-100 hover:text-obsidian font-bold transition cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-gray-700 mb-1">Título do Evento *</label>
                        <input
                            v-model="formEvento.titulo"
                            type="text"
                            required
                            placeholder="Ex: Campeonato Regional Centro-Norte"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:border-obsidian focus:ring-0"
                        >
                        <p v-if="formEvento.errors.titulo" class="text-crimson text-[11px] mt-1">{{ formEvento.errors.titulo }}</p>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Tipo *</label>
                        <select v-model="formEvento.tipo" class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white focus:border-obsidian focus:ring-0">
                            <option value="Competição">Competição</option>
                            <option value="Estágio">Estágio</option>
                            <option value="Torneio Interno">Torneio Interno</option>
                            <option value="Exame">Exame</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Data Início *</label>
                        <input
                            v-model="formEvento.data_inicio"
                            type="date"
                            required
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:border-obsidian focus:ring-0"
                        >
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Concentração</label>
                        <input
                            v-model="formEvento.hora_concentracao"
                            type="time"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:border-obsidian focus:ring-0"
                        >
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Taxa (€)</label>
                        <input
                            v-model="formEvento.valor_inscricao"
                            type="number"
                            step="0.5"
                            min="0"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:border-obsidian focus:ring-0"
                        >
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Local / Pavilhão *</label>
                        <input
                            v-model="formEvento.local"
                            type="text"
                            required
                            placeholder="Ex: Pavilhão Municipal da Maia"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:border-obsidian focus:ring-0"
                        >
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Prazo Confirmação</label>
                        <input
                            v-model="formEvento.data_limite_resposta"
                            type="date"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:border-obsidian focus:ring-0"
                        >
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 mb-1">Informações / Equipamento Obrigatório</label>
                    <textarea
                        v-model="formEvento.descricao"
                        rows="2"
                        placeholder="Ex: Levar cinto vermelho/azul, proteções WKF e licença desportiva..."
                        class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:border-obsidian focus:ring-0"
                    ></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                    <button
                        type="button"
                        @click="modalNovoEvento = false"
                        class="px-4 py-2 rounded-xl border border-gray-300 hover:bg-gray-50 font-bold text-gray-600 cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        :disabled="formEvento.processing"
                        class="px-4 py-2 rounded-xl bg-crimson hover:bg-crimson-hover disabled:opacity-50 text-white font-bold cursor-pointer"
                    >
                        {{ formEvento.processing ? 'A guardar...' : 'Guardar Evento' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- MODAL: CONVOCAR ATLETAS -->
        <div
            v-if="modalConvocar && eventoAtivo"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-obsidian/70 backdrop-blur-xs"
        >
            <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl border border-gray-200 space-y-4 text-xs max-h-[90vh] flex flex-col">
                <div class="flex items-start justify-between gap-3 border-b border-gray-100 pb-3">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-crimson">{{ eventoAtivo.tipo }}</span>
                        <h3 class="font-display font-bold text-lg text-obsidian">Convocar Atletas — {{ eventoAtivo.titulo }}</h3>
                    </div>
                    <button
                        type="button"
                        @click="modalConvocar = false"
                        aria-label="Fechar modal"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:bg-gray-100 hover:text-obsidian font-bold transition cursor-pointer shrink-0"
                    >
                        ✕
                    </button>
                </div>

                <div class="space-y-2.5 bg-offwhite p-3 rounded-xl border border-gray-200">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-gray-600">Turma / Filtro:</span>
                            <select
                                v-model="filtroSelecao"
                                aria-label="Filtrar atletas disponíveis para convocar"
                                class="px-2.5 py-1.5 rounded-lg border border-gray-300 bg-white font-semibold focus:border-obsidian focus:ring-0"
                            >
                                <option value="Competição">Turma Competição</option>
                                <option value="aptos">Aptos para Exame</option>
                                <option value="todos">Todos os Ativos</option>
                            </select>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <button
                                v-if="alunosSelecionados.length"
                                type="button"
                                @click="alunosSelecionados = []"
                                class="px-2.5 py-1.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 text-gray-600 font-bold cursor-pointer"
                            >
                                Limpar
                            </button>
                            <button
                                type="button"
                                @click="alternarSelecionarTodosFiltrados"
                                class="px-3 py-1.5 rounded-lg bg-obsidian hover:bg-crimson text-white font-bold transition cursor-pointer"
                            >
                                {{ todosFiltradosSelecionados ? 'Desmarcar Filtrados' : `Selecionar Todos (${alunosDisponiveisParaConvocar.length})` }}
                            </button>
                        </div>
                    </div>

                    <input
                        v-model="pesquisaCandidato"
                        type="search"
                        placeholder="Pesquisar atleta por nome, polo, cinto ou escalão FNK-P..."
                        aria-label="Pesquisar atleta para convocar"
                        class="w-full px-3 py-1.5 rounded-lg border border-gray-300 bg-white focus:border-obsidian focus:ring-0"
                    >

                    <div v-if="eventoAtivo.tipo === 'Competição'" class="flex flex-wrap items-center gap-3 pt-1 border-t border-gray-200/80">
                        <span class="font-bold text-gray-600">Provas padrão:</span>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer font-semibold text-obsidian">
                            <input type="checkbox" value="Kata" v-model="provasPadrao" class="rounded text-crimson focus:ring-crimson">
                            <span>Kata</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer font-semibold text-obsidian">
                            <input type="checkbox" value="Kumite" v-model="provasPadrao" class="rounded text-crimson focus:ring-crimson">
                            <span>Kumite</span>
                        </label>
                    </div>
                </div>

                <div class="max-h-60 overflow-y-auto divide-y divide-gray-100 border border-gray-200 rounded-xl flex-1">
                    <label
                        v-for="al in alunosDisponiveisParaConvocar"
                        :key="al.id"
                        class="flex items-center justify-between p-3 hover:bg-gray-50 cursor-pointer transition"
                    >
                        <div class="flex items-center gap-2.5 min-w-0">
                            <input
                                type="checkbox"
                                :value="al.id"
                                v-model="alunosSelecionados"
                                class="rounded text-crimson focus:ring-crimson shrink-0"
                            >
                            <div class="min-w-0">
                                <span class="font-bold text-obsidian block truncate">{{ al.nome }}</span>
                                <span class="text-[11px] text-gray-500 block truncate">
                                    {{ al.polo }} • {{ al.graduacao }} • FNK-P: {{ al.escalao_fnkp }}
                                </span>
                            </div>
                        </div>
                    </label>

                    <div v-if="!alunosDisponiveisParaConvocar.length" class="p-6 text-center text-gray-500">
                        Nenhum atleta disponível neste filtro (ou todos já foram convocados).
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-3 border-t border-gray-100">
                    <span class="text-[11px] font-semibold text-gray-500">
                        {{ alunosSelecionados.length }} {{ alunosSelecionados.length === 1 ? 'selecionado' : 'selecionados' }}
                    </span>
                    <div class="flex gap-2">
                        <button
                            type="button"
                            @click="modalConvocar = false"
                            class="px-4 py-2 rounded-xl border border-gray-300 hover:bg-gray-50 font-bold text-gray-600 cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            @click="enviarConvocatorias"
                            :disabled="!alunosSelecionados.length || enviandoConvocatoria"
                            class="px-4 py-2 rounded-xl bg-crimson hover:bg-crimson-hover disabled:opacity-50 text-white font-bold cursor-pointer"
                        >
                            {{ enviandoConvocatoria ? 'A enviar...' : `Enviar Convocatória (${alunosSelecionados.length})` }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>