<script setup>
import { ref, computed, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    alunos: { type: Array, default: () => [] },
    polos: { type: Array, default: () => [] },
    presencasDia: { type: Object, default: () => ({}) },
    planos: { type: Array, default: () => [] },
    sessoesTreino: { type: Array, default: () => [] },
    dataFiltro: { type: String, default: () => new Date().toLocaleDateString('en-CA') },
});

function formatarDataIso(valor) {
    if (typeof valor === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(valor.slice(0, 10))) {
        return valor.slice(0, 10);
    }
    return new Date().toLocaleDateString('en-CA');
}

const hojeIso = new Date().toLocaleDateString('en-CA');
const dataTreino = ref(formatarDataIso(props.dataFiltro));
const filtroPolo = ref('Todos');
const filtroEscalao = ref('Todos');
const planoTreinoId = ref('');
const pesquisaPlano = ref('');
const dropdownPlanoAberto = ref(false);
const estadosLocal = ref({});
const feedbackMsg = ref('');
const feedbackTipo = ref('success');

function setFeedback(msg, tipo = 'success') {
    feedbackMsg.value = msg;
    feedbackTipo.value = tipo;
}

watch(
    () => props.dataFiltro,
    (novaData) => {
        if (novaData) {
            dataTreino.value = formatarDataIso(novaData);
        }
    }
);

watch(
    () => [props.alunos, props.presencasDia],
    ([listaAlunos, mapaPresencas]) => {
        const novoMapa = {};
        (listaAlunos || []).forEach((a) => {
            novoMapa[a.id] = mapaPresencas?.[a.id] || estadosLocal.value[a.id] || 'Presente';
        });
        estadosLocal.value = novoMapa;
    },
    { immediate: true, deep: true }
);

watch(
    [dataTreino, filtroPolo, filtroEscalao, () => props.sessoesTreino],
    () => {
        const encontrada = (props.sessoesTreino || []).find(
            (s) =>
                formatarDataIso(s.data_treino) === dataTreino.value &&
                (filtroPolo.value === 'Todos' || s.polo === filtroPolo.value) &&
                (filtroEscalao.value === 'Todos' || s.escalao === filtroEscalao.value)
        );
        planoTreinoId.value = encontrada?.plano_treino_id ? String(encontrada.plano_treino_id) : '';
    },
    { immediate: true }
);

// Sincroniza o texto do campo pesquisável quando o ID do plano muda
watch(
    () => [planoTreinoId.value, props.planos],
    ([novoId]) => {
        if (!novoId) {
            pesquisaPlano.value = '';
            return;
        }
        const encontrado = (props.planos || []).find((p) => Number(p.id) === Number(novoId));
        if (encontrado) {
            pesquisaPlano.value = `${encontrado.titulo} (${encontrado.escalao} • ${encontrado.duracao_min} min)`;
        }
    },
    { immediate: true }
);

const planosFiltrados = computed(() => {
    const lista = props.planos || [];
    const termo = pesquisaPlano.value.trim().toLowerCase();

    if (!termo) return lista;

    // Se o texto no input corresponde exatamente ao plano já selecionado, mostra toda a lista ao abrir
    const sel = planoSelecionado.value;
    if (sel && pesquisaPlano.value === `${sel.titulo} (${sel.escalao} • ${sel.duracao_min} min)`) {
        return lista;
    }

    return lista.filter((pl) => {
        const texto = [
            pl.titulo,
            pl.escalao,
            pl.foco,
            pl.objetivo_principal,
            pl.objetivo_pedagogico,
            pl.intensidade,
            pl.duracao_min ? `${pl.duracao_min} min` : '',
        ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase();

        return texto.includes(termo);
    });
});

const planoSelecionado = computed(
    () => (props.planos || []).find((p) => Number(p.id) === Number(planoTreinoId.value)) || null
);

function selecionarPlano(plano) {
    planoTreinoId.value = String(plano.id);
    pesquisaPlano.value = `${plano.titulo} (${plano.escalao} • ${plano.duracao_min} min)`;
    dropdownPlanoAberto.value = false;
}

function limparPlanoSelecionado() {
    planoTreinoId.value = '';
    pesquisaPlano.value = '';
    dropdownPlanoAberto.value = true;
}

function fecharDropdownComAtraso() {
    setTimeout(() => {
        dropdownPlanoAberto.value = false;
    }, 150);
}

function mudarDataTreino() {
    dataTreino.value = formatarDataIso(dataTreino.value);
    if (dataTreino.value > hojeIso) {
        dataTreino.value = hojeIso;
    }

    router.get(
        route('dashboard'),
        { data: dataTreino.value },
        {
            preserveState: true,
            preserveScroll: true,
            only: ['presencasDia', 'sessoesMes', 'sessoesTreino', 'planos', 'dataFiltro'],
        }
    );
}

const alunosFiltrados = computed(() => {
    return (props.alunos || []).filter((a) => {
        const poloNome = a.poloRelacao?.nome || a.polo;
        const matchPolo = filtroPolo.value === 'Todos' || poloNome === filtroPolo.value;
        const matchEscalao = filtroEscalao.value === 'Todos' || a.escalao === filtroEscalao.value;
        return matchPolo && matchEscalao;
    });
});

const resumoChamada = computed(() => {
    let presentes = 0;
    let faltas = 0;
    let justificadas = 0;
    let emAtraso = 0;

    alunosFiltrados.value.forEach((a) => {
        const est = estadosLocal.value[a.id] || 'Presente';
        if (est === 'Presente') presentes++;
        else if (est === 'Falta') faltas++;
        else if (est === 'Justificada') justificadas++;

        if (a.mensalidade_estado === 'Pendente') emAtraso++;
    });

    return { presentes, faltas, justificadas, emAtraso };
});

function marcarTodosComo(estado) {
    alunosFiltrados.value.forEach((a) => {
        estadosLocal.value[a.id] = estado;
    });
}

const formPresencas = useForm({
    data_treino: '',
    plano_treino_id: null,
    registos: [],
});

function gravarChamada() {
    feedbackMsg.value = '';
    const dataLimpa = formatarDataIso(dataTreino.value);
    dataTreino.value = dataLimpa;

    if (dataLimpa > hojeIso) {
        setFeedback('Não é possível registar presenças em datas futuras.', 'error');
        return;
    }

    if (!alunosFiltrados.value.length) {
        setFeedback('Não há praticantes visíveis para gravar a chamada.', 'error');
        return;
    }

    formPresencas.data_treino = dataLimpa;
    formPresencas.plano_treino_id = planoTreinoId.value ? Number(planoTreinoId.value) : null;
    formPresencas.registos = alunosFiltrados.value.map((a) => ({
        aluno_id: a.id,
        polo_id: a.polo_id ?? null,
        polo: a.poloRelacao?.nome || a.polo || null,
        estado: estadosLocal.value[a.id] || 'Presente',
    }));

    formPresencas.post(route('presencas.save'), {
        preserveScroll: true,
        onSuccess: () => {
            setFeedback('Folha de chamada e plano técnico gravados com sucesso!', 'success');
        },
        onError: (errors) => {
            const primeiroErro = Object.values(errors || {})[0];
            setFeedback(primeiroErro || 'Erro ao gravar a folha de chamada.', 'error');
        },
    });
}
</script>

<template>
    <section class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-gray-100 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-lg text-obsidian">Folha de Chamada & Assiduidade</h2>
                    <p class="text-xs text-gray-500">
                        Registe as presenças do treino e pesquise o plano técnico correspondente.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="marcarTodosComo('Presente')"
                        class="px-3 py-2 rounded-xl border border-gray-300 hover:bg-gray-50 text-xs font-bold text-obsidian transition cursor-pointer">
                        ✓ Todos Presentes
                    </button>
                    <button type="button" @click="gravarChamada" :disabled="formPresencas.processing"
                        class="px-4 py-2 rounded-xl bg-crimson hover:bg-crimson-hover disabled:opacity-50 text-white text-xs font-display font-bold shadow-xs transition cursor-pointer">
                        {{ formPresencas.processing ? 'A gravar...' : 'Gravar Chamada' }}
                    </button>
                </div>
            </div>

            <div v-if="feedbackMsg" :class="feedbackTipo === 'success'
                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                : 'bg-red-50 border-red-200 text-crimson'" class="p-3 rounded-xl border text-xs font-bold">
                {{ feedbackMsg }}
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Data do Treino</label>
                    <input type="date" v-model="dataTreino" :max="hojeIso" @change="mudarDataTreino"
                        class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs font-semibold text-obsidian">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Polo</label>
                    <select v-model="filtroPolo"
                        class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs font-semibold text-obsidian">
                        <option value="Todos">Todos os Polos</option>
                        <option v-for="p in (polos || []).filter((item) => item.ativo !== false)" :key="p.id"
                            :value="p.nome">
                            {{ p.nome }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Escalão</label>
                    <select v-model="filtroEscalao"
                        class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs font-semibold text-obsidian">
                        <option value="Todos">Todos os Escalões</option>
                        <option value="Infantil (4-6)">Infantil (4-6)</option>
                        <option value="Jovem (7-13)">Jovem (7-13)</option>
                        <option value="Adultos (+14)">Adultos (+14)</option>
                        <option value="Competição">Competição</option>
                        <option value="Escolas / ATL">Escolas / ATL</option>
                    </select>
                </div>

                <!-- Seletor Pesquisável de Plano Técnico -->
                <div class="relative">
                    <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">
                        Plano Técnico Associado
                    </label>

                    <div class="relative flex items-center">
                        <input type="text" v-model="pesquisaPlano" @focus="dropdownPlanoAberto = true"
                            @input="dropdownPlanoAberto = true; if (!pesquisaPlano.trim()) planoTreinoId = ''"
                            @blur="fecharDropdownComAtraso" placeholder="Escreva para filtrar planos..."
                            class="w-full px-3 py-2 pr-8 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-obsidian focus:border-obsidian focus:outline-none">

                        <button v-if="pesquisaPlano || planoTreinoId" type="button"
                            @mousedown.prevent="limparPlanoSelecionado" title="Limpar plano selecionado"
                            class="absolute right-2.5 text-gray-400 hover:text-crimson text-xs font-bold cursor-pointer">
                            ✕
                        </button>
                    </div>

                    <div v-if="dropdownPlanoAberto"
                        class="absolute z-30 mt-1 w-full max-h-60 overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-lg divide-y divide-gray-100">
                        <button type="button" @mousedown.prevent="limparPlanoSelecionado"
                            class="w-full px-3.5 py-2 text-left text-xs text-gray-500 hover:bg-gray-50 cursor-pointer">
                            — Sem plano associado —
                        </button>

                        <div v-if="!planosFiltrados.length" class="px-3.5 py-3 text-xs text-gray-400 text-center">
                            Nenhum plano corresponde a "{{ pesquisaPlano }}".
                        </div>

                        <button v-for="pl in planosFiltrados" :key="pl.id" type="button"
                            @mousedown.prevent="selecionarPlano(pl)"
                            :class="Number(planoTreinoId) === Number(pl.id) ? 'bg-crimson/10' : 'hover:bg-gray-50'"
                            class="w-full px-3.5 py-2.5 text-left transition cursor-pointer flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-display font-bold text-xs text-obsidian truncate">
                                    {{ pl.titulo }}
                                </p>
                                <p class="text-[11px] text-gray-500 truncate">
                                    {{ pl.escalao }} • {{ pl.foco }}
                                </p>
                            </div>
                            <span class="px-2 py-0.5 rounded bg-gray-100 text-obsidian text-[10px] font-bold shrink-0">
                                {{ pl.duracao_min }} min
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Resumo em Tempo Real -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px] font-bold">
                <div class="flex flex-wrap gap-1.5">
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800">
                        Presentes: {{ resumoChamada.presentes }}
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-red-50 text-crimson">
                        Faltas: {{ resumoChamada.faltas }}
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800">
                        Justificadas: {{ resumoChamada.justificadas }}
                    </span>
                    <span v-if="resumoChamada.emAtraso > 0" class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-900">
                        ⚠ {{ resumoChamada.emAtraso }} c/ atraso
                    </span>
                </div>
                <span class="text-gray-400 font-semibold">
                    Total visível: {{ alunosFiltrados.length }}
                </span>
            </div>

            <!-- Pré-visualização do Plano Técnico (Estruturado ou Texto) -->
            <div v-if="planoSelecionado" class="p-4 rounded-xl bg-gray-50 border border-gray-200 text-xs space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-display font-bold text-sm text-obsidian">{{ planoSelecionado.titulo }}</span>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span v-if="planoSelecionado.intensidade"
                            class="px-2 py-0.5 rounded bg-gray-200 text-obsidian text-[10px] font-bold uppercase">
                            Intensidade: {{ planoSelecionado.intensidade }}
                        </span>
                        <span class="px-2 py-0.5 rounded bg-obsidian text-stoneGold text-[10px] font-bold uppercase">
                            {{ planoSelecionado.foco }} • {{ planoSelecionado.duracao_min }} min
                        </span>
                    </div>
                </div>

                <p v-if="planoSelecionado.objetivo_principal || planoSelecionado.objetivo_pedagogico"
                    class="text-gray-700">
                    <strong class="text-obsidian">Objetivo:</strong>
                    {{ planoSelecionado.objetivo_principal || planoSelecionado.objetivo_pedagogico }}
                </p>

                <!-- Blocos Estruturados (se o plano tiver blocos cronológicos) -->
                <div v-if="Array.isArray(planoSelecionado.blocos) && planoSelecionado.blocos.length"
                    class="grid grid-cols-1 md:grid-cols-2 gap-2 pt-1">
                    <div v-for="(bloco, idx) in planoSelecionado.blocos" :key="idx"
                        class="p-2.5 rounded-lg bg-white border border-gray-200 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-obsidian">{{ bloco.fase || bloco.titulo || `Bloco ${idx + 1}`
                                }}</span>
                            <span v-if="bloco.duracao" class="text-[10px] font-bold text-crimson">{{ bloco.duracao }}
                                min</span>
                        </div>
                        <p class="text-gray-600 whitespace-pre-line">{{ bloco.descricao || bloco.conteudo }}</p>
                    </div>
                </div>

                <!-- Conteúdo em Texto (fallback) -->
                <p v-else-if="planoSelecionado.conteudo" class="text-gray-600 whitespace-pre-line">
                    {{ planoSelecionado.conteudo }}
                </p>
            </div>
        </div>

        <div v-if="!alunosFiltrados.length" class="p-10 text-center text-sm text-gray-500">
            Nenhum praticante encontrado para os filtros selecionados.
        </div>

        <div v-else class="divide-y divide-gray-100">
            <div v-for="aluno in alunosFiltrados" :key="aluno.id"
                :class="{ 'bg-red-50/40': aluno.mensalidade_estado === 'Pendente' }"
                class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-gray-50/80 transition">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-display font-bold text-sm text-obsidian">{{ aluno.nome }}</span>
                        <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-600 text-[11px] font-semibold">
                            {{ aluno.graduacaoRelacao?.nome || aluno.graduacao }}
                        </span>
                        <span class="text-xs text-gray-400">
                            • {{ aluno.poloRelacao?.nome || aluno.polo }} ({{ aluno.escalao }})
                        </span>
                    </div>

                    <div v-if="aluno.mensalidade_estado === 'Pendente'">
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-red-100 text-crimson border border-red-200 text-[11px] font-bold">
                            ⚠ Mensalidade pendente ({{ aluno.meses_em_atraso || 1 }} {{ (aluno.meses_em_atraso || 1) ===
                            1 ? 'mês' : 'meses' }}) — Encaminhar à secretaria
                        </span>
                    </div>
                </div>

                <div class="inline-flex rounded-xl bg-gray-100 p-1 self-start sm:self-center shrink-0">
                    <button type="button" @click="estadosLocal[aluno.id] = 'Presente'" :class="estadosLocal[aluno.id] === 'Presente'
                        ? 'bg-emerald-600 text-white shadow-2xs'
                        : 'text-gray-600 hover:text-obsidian'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
                        Presente
                    </button>
                    <button type="button" @click="estadosLocal[aluno.id] = 'Falta'" :class="estadosLocal[aluno.id] === 'Falta'
                        ? 'bg-crimson text-white shadow-2xs'
                        : 'text-gray-600 hover:text-obsidian'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
                        Falta
                    </button>
                    <button type="button" @click="estadosLocal[aluno.id] = 'Justificada'" :class="estadosLocal[aluno.id] === 'Justificada'
                        ? 'bg-amber-500 text-white shadow-2xs'
                        : 'text-gray-600 hover:text-obsidian'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
                        Justificada
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>