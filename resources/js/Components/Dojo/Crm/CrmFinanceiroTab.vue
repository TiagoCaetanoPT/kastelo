<script setup>
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';
import ParceriasGestaoModal from '@/Components/Dojo/ParceriasGestaoModal.vue';

const props = defineProps({
    alunos: { type: Array, default: () => [] },
    polos: { type: Array, default: () => [] },
    parcerias: { type: Array, default: () => [] },
    kpis: { type: Object, required: true },
});

defineEmits(['abrir-aluno']);
const { mostrarFeedback } = useToast();

const pesquisaFinanceiro = ref(sessionStorage.getItem('kastelo_fin_pesquisa') || '');
const filtroPoloFinanceiro = ref(sessionStorage.getItem('kastelo_fin_polo') || 'Todos');
const apenasComDesconto = ref(false);
const modalParceriasAberto = ref(false);

// Estado da modal de isenção (substitui o prompt() nativo do browser)
const linhaParaIsentar = ref(null);
const motivoIsencao = ref('Atestado médico');
const motivosRapidos = ['Atestado médico', 'Ausência prolongada', 'Acordo de direção', 'Bolsa / Protocolo'];

// Chave da linha atualmente em processamento no backend
const chaveEmProcessamento = ref(null);

watch(pesquisaFinanceiro, (val) => sessionStorage.setItem('kastelo_fin_pesquisa', val));
watch(filtroPoloFinanceiro, (val) => sessionStorage.setItem('kastelo_fin_polo', val));

const parceriasAtivasCount = computed(() =>
    (props.parcerias || []).filter((p) => Boolean(p.ativo)).length
);

const listaDividasIndividuais = computed(() => {
    const linhas = [];

    (props.alunos || []).forEach((aluno) => {
        if (aluno.isento_mensalidade || !aluno.meses_pendentes?.length) return;

        const valorBase = Number(aluno.mensalidade_valor || 0);
        const valorEfetivo = aluno.mensalidade_final !== undefined && aluno.mensalidade_final !== null
            ? Number(aluno.mensalidade_final)
            : valorBase;
        const descontoPercent = Number(aluno.desconto_calculado ?? 0);

        aluno.meses_pendentes.forEach((item) => {
            linhas.push({
                chave: `${aluno.id}-${item.ano}-${item.mes}`,
                aluno,
                ano: item.ano,
                mes: item.mes,
                label: item.label,
                valor: valorEfetivo,
                valorBase,
                descontoPercent,
                totalMesesAluno: aluno.meses_pendentes.length,
            });
        });
    });

    return linhas.sort((a, b) => (a.ano - b.ano) || (a.mes - b.mes) || a.aluno.nome.localeCompare(b.aluno.nome));
});

const listaDividasFiltradas = computed(() => {
    const termo = pesquisaFinanceiro.value.toLowerCase().trim();

    return listaDividasIndividuais.value.filter((linha) => {
        const matchPolo = filtroPoloFinanceiro.value === 'Todos' || linha.aluno.polo === filtroPoloFinanceiro.value;
        const matchDesconto = !apenasComDesconto.value || linha.descontoPercent > 0;

        const matchTexto = !termo
            || linha.aluno.nome?.toLowerCase().includes(termo)
            || linha.aluno.nif?.includes(termo)
            || linha.aluno.faturacao_nif?.includes(termo)
            || linha.aluno.faturacao_nome?.toLowerCase().includes(termo)
            || linha.label?.includes(termo);

        return matchPolo && matchDesconto && matchTexto;
    });
});

const totalFiltradoValor = computed(() =>
    listaDividasFiltradas.value.reduce((acc, item) => acc + Number(item.valor || 0), 0)
);

const temFiltrosAtivos = computed(() =>
    Boolean(pesquisaFinanceiro.value.trim()) || filtroPoloFinanceiro.value !== 'Todos' || apenasComDesconto.value
);

function limparFiltros() {
    pesquisaFinanceiro.value = '';
    filtroPoloFinanceiro.value = 'Todos';
    apenasComDesconto.value = false;
}

function liquidarMesEspecifico(linha) {
    if (chaveEmProcessamento.value) return;
    chaveEmProcessamento.value = linha.chave;

    router.patch(route('alunos.mensalidade', linha.aluno.id), {
        ano: linha.ano,
        mes: linha.mes,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            mostrarFeedback(
                `Mensalidade ${linha.label} de ${linha.aluno.nome} liquidada (${linha.valor.toFixed(2)} €).`
            );
        },
        onFinish: () => {
            chaveEmProcessamento.value = null;
        },
    });
}

function abrirModalIsencao(linha) {
    linhaParaIsentar.value = linha;
    motivoIsencao.value = 'Atestado médico';
}

function fecharModalIsencao() {
    if (chaveEmProcessamento.value) return;
    linhaParaIsentar.value = null;
}

function confirmarIsencao() {
    const linha = linhaParaIsentar.value;
    if (!linha || chaveEmProcessamento.value) return;

    chaveEmProcessamento.value = linha.chave;

    router.patch(route('alunos.isentar-mes', linha.aluno.id), {
        ano: linha.ano,
        mes: linha.mes,
        observacoes: motivoIsencao.value.trim() || 'Isenção pontual',
    }, {
        preserveScroll: true,
        onSuccess: () => {
            mostrarFeedback(`Mensalidade ${linha.label} de ${linha.aluno.nome} isentada.`);
            linhaParaIsentar.value = null;
        },
        onFinish: () => {
            chaveEmProcessamento.value = null;
        },
    });
}
</script>

<template>
    <div class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
        <!-- Cabeçalho & Resumo Financeiro -->
        <div class="p-5 sm:p-6 border-b border-gray-100 space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-[0.18em] text-stoneGold">
                        Tesouraria & Protocolos
                    </span>
                    <h2 class="font-display font-bold text-xl text-obsidian mt-0.5">
                        Cobranças & Quotas em Dívida
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Cada linha representa uma mensalidade por liquidar já com descontos aplicados.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <button
                        type="button"
                        @click="modalParceriasAberto = true"
                        class="px-3.5 py-2 rounded-xl bg-obsidian hover:bg-zinc-800 text-white text-xs font-display font-bold transition cursor-pointer inline-flex items-center gap-2 shadow-2xs"
                    >
                        <span>Parcerias & Descontos</span>
                        <span class="px-2 py-0.5 rounded-md bg-white/15 text-stoneGold text-[10px]">
                            {{ parceriasAtivasCount }} ativas
                        </span>
                    </button>
                </div>
            </div>

            <!-- Cartões KPI -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200/70">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                        Cobrado este mês
                    </span>
                    <p class="font-display font-bold text-lg text-emerald-950 mt-0.5">
                        {{ Number(kpis.receitaCobrada || 0).toFixed(2) }} €
                    </p>
                </div>

                <div class="p-3.5 rounded-2xl bg-red-50/70 border border-red-200/70">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-crimson">
                        Total em dívida ({{ listaDividasIndividuais.length }} quotas)
                    </span>
                    <p class="font-display font-bold text-lg text-crimson mt-0.5">
                        {{ Number(kpis.receitaPendente || 0).toFixed(2) }} €
                    </p>
                </div>

                <div class="p-3.5 rounded-2xl bg-gray-50 border border-gray-200/80">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                        Seleção atual ({{ listaDividasFiltradas.length }} quotas)
                    </span>
                    <p class="font-display font-bold text-lg text-obsidian mt-0.5">
                        {{ totalFiltradoValor.toFixed(2) }} €
                    </p>
                </div>
            </div>

            <!-- Barra de Filtros -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <div class="relative flex-1">
                    <input
                        type="text"
                        v-model="pesquisaFinanceiro"
                        placeholder="Pesquisar por atleta, NIF, entidade ou mês (ex: 12/2026)..."
                        class="w-full pl-3.5 pr-8 py-2 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none text-xs"
                    />
                    <button
                        v-if="pesquisaFinanceiro"
                        type="button"
                        @click="pesquisaFinanceiro = ''"
                        title="Limpar pesquisa"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-obsidian text-sm font-bold cursor-pointer"
                    >
                        ×
                    </button>
                </div>

                <select
                    v-model="filtroPoloFinanceiro"
                    class="px-3.5 py-2 rounded-xl border border-gray-300 bg-white focus:border-obsidian focus:outline-none text-xs font-medium"
                >
                    <option value="Todos">Todos os Polos</option>
                    <option v-for="p in (polos || []).filter(x => x.ativo)" :key="p.id" :value="p.nome">
                        {{ p.nome }}
                    </option>
                </select>

                <button
                    type="button"
                    @click="apenasComDesconto = !apenasComDesconto"
                    :class="apenasComDesconto
                        ? 'bg-emerald-700 text-white border-emerald-700'
                        : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'"
                    class="px-3.5 py-2 rounded-xl border text-xs font-bold transition cursor-pointer shrink-0"
                >
                    Com desconto
                </button>

                <button
                    v-if="temFiltrosAtivos"
                    type="button"
                    @click="limparFiltros"
                    class="px-3 py-2 rounded-xl text-xs font-bold text-gray-500 hover:text-obsidian hover:bg-gray-100 transition cursor-pointer shrink-0"
                >
                    Limpar
                </button>
            </div>
        </div>

        <!-- Estados Vazios -->
        <div v-if="!listaDividasIndividuais.length" class="p-12 text-center space-y-1">
            <p class="text-sm font-bold text-emerald-800">✓ Todas as mensalidades estão regularizadas</p>
            <p class="text-xs text-gray-500">Não existem quotas pendentes neste momento.</p>
        </div>

        <div v-else-if="!listaDividasFiltradas.length" class="p-12 text-center space-y-3">
            <p class="text-sm text-gray-500">Nenhuma quota corresponde aos filtros selecionados.</p>
            <button
                type="button"
                @click="limparFiltros"
                class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-obsidian text-xs font-bold transition cursor-pointer"
            >
                Repor filtros
            </button>
        </div>

        <!-- Tabela de Quotas -->
        <div v-else class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-gray-500 uppercase text-[10px] font-bold tracking-wider">
                        <th class="py-3 px-4">Mês / Ano</th>
                        <th class="py-3 px-4">Praticante</th>
                        <th class="py-3 px-4">Dados Fiscais (NIF)</th>
                        <th class="py-3 px-4">Valor</th>
                        <th class="py-3 px-4 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr
                        v-for="linha in listaDividasFiltradas"
                        :key="linha.chave"
                        :class="chaveEmProcessamento === linha.chave ? 'bg-gray-50/70 opacity-75' : 'hover:bg-gray-50/90'"
                        class="transition"
                    >
                        <td class="py-3.5 px-4 align-middle">
                            <span class="px-2.5 py-1 rounded-lg bg-red-100 text-crimson font-display font-bold text-xs inline-block">
                                {{ linha.label }}
                            </span>
                        </td>

                        <td class="py-3.5 px-4 align-middle">
                            <button
                                type="button"
                                @click="$emit('abrir-aluno', linha.aluno.id)"
                                class="font-bold text-sm text-obsidian hover:text-crimson text-left cursor-pointer transition"
                            >
                                {{ linha.aluno.nome }}
                            </button>
                            <p class="text-[11px] text-gray-400 mt-0.5">
                                {{ linha.aluno.polo }}
                                <span v-if="linha.totalMesesAluno > 1" class="text-amber-700 font-semibold">
                                    • {{ linha.totalMesesAluno }} meses em atraso
                                </span>
                            </p>
                        </td>

                        <td class="py-3.5 px-4 text-gray-600 align-middle">
                            <span class="font-semibold text-obsidian">
                                {{ linha.aluno.faturacao_diferente ? (linha.aluno.faturacao_nif || '—') : (linha.aluno.nif || '—') }}
                            </span>
                            <span
                                v-if="linha.aluno.faturacao_diferente && linha.aluno.faturacao_nome"
                                class="block text-[11px] text-gray-400"
                            >
                                {{ linha.aluno.faturacao_nome }}
                            </span>
                        </td>

                        <td class="py-3.5 px-4 align-middle">
                            <div class="flex items-center gap-1.5">
                                <span class="font-display font-bold text-sm text-obsidian">
                                    {{ linha.valor.toFixed(2) }} €
                                </span>
                                <span
                                    v-if="linha.descontoPercent > 0"
                                    class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold"
                                >
                                    -{{ linha.descontoPercent.toFixed(0) }}%
                                </span>
                            </div>
                            <span v-if="linha.descontoPercent > 0" class="text-[10px] text-gray-400 line-through">
                                Base: {{ linha.valorBase.toFixed(2) }} €
                            </span>
                        </td>

                        <td class="py-3.5 px-4 text-right space-x-2 whitespace-nowrap align-middle">
                            <button
                                type="button"
                                :disabled="Boolean(chaveEmProcessamento)"
                                @click="abrirModalIsencao(linha)"
                                class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 disabled:opacity-50 text-blue-800 border border-blue-200 text-xs font-bold transition cursor-pointer"
                                title="Registar isenção da quota"
                            >
                                Isentar
                            </button>
                            <button
                                type="button"
                                :disabled="Boolean(chaveEmProcessamento)"
                                @click="liquidarMesEspecifico(linha)"
                                class="px-3.5 py-1.5 rounded-xl bg-crimson hover:bg-crimson-hover disabled:opacity-50 text-white text-xs font-bold shadow-2xs transition cursor-pointer"
                            >
                                {{ chaveEmProcessamento === linha.chave ? 'A liquidar...' : `Liquidar ${linha.label}` }}
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal de Confirmação de Isenção -->
        <div
            v-if="linhaParaIsentar"
            @click.self="fecharModalIsencao"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-obsidian/70 backdrop-blur-xs"
        >
            <div class="w-full max-w-md rounded-2xl bg-white text-obsidian shadow-2xl border border-gray-200 overflow-hidden text-xs">
                <div class="px-5 py-4 bg-obsidian text-white flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-stoneGold">Isenção de Quota</span>
                        <h3 class="font-display font-bold text-base">
                            {{ linhaParaIsentar.aluno.nome }} • {{ linhaParaIsentar.label }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        @click="fecharModalIsencao"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-white hover:bg-white/10 cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <div class="p-5 space-y-4">
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="m in motivosRapidos"
                            :key="m"
                            type="button"
                            @click="motivoIsencao = m"
                            :class="motivoIsencao === m
                                ? 'bg-obsidian text-white border-obsidian'
                                : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'"
                            class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold transition cursor-pointer"
                        >
                            {{ m }}
                        </button>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Motivo / Observações</label>
                        <input
                            v-model="motivoIsencao"
                            type="text"
                            class="w-full px-3.5 py-2 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none"
                            placeholder="Ex: Atestado médico"
                        />
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            :disabled="Boolean(chaveEmProcessamento)"
                            @click="fecharModalIsencao"
                            class="px-4 py-2 rounded-xl border border-gray-300 bg-white font-bold text-gray-600 hover:text-obsidian cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            :disabled="Boolean(chaveEmProcessamento)"
                            @click="confirmarIsencao"
                            class="px-4 py-2 rounded-xl bg-blue-700 hover:bg-blue-800 disabled:opacity-50 text-white font-bold transition cursor-pointer"
                        >
                            {{ chaveEmProcessamento ? 'A guardar...' : 'Confirmar Isenção' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <ParceriasGestaoModal
            :aberto="modalParceriasAberto"
            :parcerias="parcerias"
            @fechar="modalParceriasAberto = false"
        />
    </div>
</template>