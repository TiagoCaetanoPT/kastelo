<script setup>
import { ref, computed } from 'vue';
import SearchableSelect from '@/Components/UI/SearchableSelect.vue';

const props = defineProps({
    alunos: { type: Array, default: () => [] },
    polos: { type: Array, default: () => [] },
    planos: { type: Array, default: () => [] },
    presencasHistorico: { type: Array, default: () => [] },
});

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

// Agrupa os registos de presenças por data + polo + plano_treino_id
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

function limparFiltros() {
    filtroData.value = '';
    filtroPolo.value = 'Todos';
    filtroEscalao.value = 'Todos';
    filtroPlanoId.value = 'Todos';
}
</script>

<template>
    <section class="space-y-4">
        <!-- Filtros de Consulta -->
        <div class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-lg text-obsidian">
                        Histórico de Chamadas & Planos Realizados
                    </h2>
                    <p class="text-xs text-gray-500">
                        Consulte as folhas de presença registadas e verifique qual o plano técnico aplicado em cada aula.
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

        <!-- Lista de Folhas de Chamada -->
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
                        @click="aulaSelecionada = folha"
                        class="px-3.5 py-2 rounded-xl bg-obsidian hover:bg-crimson text-white text-xs font-bold transition cursor-pointer"
                    >
                        Ver Detalhe
                    </button>
                </div>
            </div>
        </div>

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
                    <button
                        type="button"
                        @click="aulaSelecionada = null"
                        class="text-gray-400 hover:text-obsidian text-xl font-bold cursor-pointer"
                    >
                        ×
                    </button>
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
                            <div>
                                <span class="font-bold text-obsidian">{{ r.nome }}</span>
                                <span v-if="r.graduacao" class="text-gray-400 ml-2">• {{ r.graduacao }}</span>
                            </div>
                            <span
                                :class="r.estado === 'Presente'
                                    ? 'bg-emerald-50 text-emerald-800'
                                    : r.estado === 'Falta'
                                        ? 'bg-red-50 text-crimson'
                                        : 'bg-amber-50 text-amber-800'"
                                class="px-2.5 py-0.5 rounded-md font-bold"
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