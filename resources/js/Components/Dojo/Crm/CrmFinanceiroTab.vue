<script setup>
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    alunos: { type: Array, default: () => [] },
    polos: { type: Array, default: () => [] },
    kpis: { type: Object, required: true },
});

defineEmits(['abrir-aluno']);
const { mostrarFeedback } = useToast();

const pesquisaFinanceiro = ref(sessionStorage.getItem('kastelo_fin_pesquisa') || '');
const filtroPoloFinanceiro = ref(sessionStorage.getItem('kastelo_fin_polo') || 'Todos');

watch(pesquisaFinanceiro, (val) => sessionStorage.setItem('kastelo_fin_pesquisa', val));
watch(filtroPoloFinanceiro, (val) => sessionStorage.setItem('kastelo_fin_polo', val));

const listaDividasIndividuais = computed(() => {
    const linhas = [];

    props.alunos.forEach((aluno) => {
        if (aluno.isento_mensalidade || !aluno.meses_pendentes?.length) return;

        aluno.meses_pendentes.forEach((item) => {
            linhas.push({
                chave: `${aluno.id}-${item.ano}-${item.mes}`,
                aluno,
                ano: item.ano,
                mes: item.mes,
                label: item.label,
                valor: Number(aluno.mensalidade_valor || 0),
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

        const matchTexto = !termo
            || linha.aluno.nome?.toLowerCase().includes(termo)
            || linha.aluno.nif?.includes(termo)
            || linha.aluno.faturacao_nif?.includes(termo)
            || linha.aluno.faturacao_nome?.toLowerCase().includes(termo)
            || linha.label?.includes(termo);

        return matchPolo && matchTexto;
    });
});

function liquidarMesEspecifico(linha) {
    router.patch(route('alunos.mensalidade', linha.aluno.id), {
        ano: linha.ano,
        mes: linha.mes,
    }, {
        preserveScroll: true,
        onSuccess: () => mostrarFeedback(`Mensalidade ${linha.label} de ${linha.aluno.nome} liquidada!`),
    });
}

function isentarMesEspecifico(linha) {
    const motivo = prompt(
        `Motivo da isenção/perdão para ${linha.aluno.nome} (${linha.label}):`,
        'Atestado médico'
    );

    if (motivo === null) return;

    router.patch(route('alunos.isentar-mes', linha.aluno.id), {
        ano: linha.ano,
        mes: linha.mes,
        observacoes: motivo.trim() || 'Isenção pontual',
    }, {
        preserveScroll: true,
        onSuccess: () => mostrarFeedback(`Mensalidade ${linha.label} de ${linha.aluno.nome} isentada!`),
    });
}
</script>

<template>
    <div class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-gray-100 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-lg text-obsidian">Cobranças & Quotas em Dívida</h2>
                    <p class="text-xs text-gray-500">Cada linha corresponde a uma mensalidade individual por liquidar.</p>
                </div>
                <div class="flex flex-wrap gap-2 text-xs font-bold">
                    <span class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800">
                        Cobrado este mês: {{ kpis.receitaCobrada.toFixed(2) }} €
                    </span>
                    <span class="px-3 py-1.5 rounded-xl bg-red-50 text-crimson">
                        Total em dívida ({{ listaDividasIndividuais.length }} quotas): {{ kpis.receitaPendente.toFixed(2) }} €
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input type="text" v-model="pesquisaFinanceiro"
                    placeholder="Pesquisar por atleta, NIF, entidade ou mês (ex: 09/2026)..."
                    class="sm:col-span-2 px-3.5 py-2 rounded-xl border border-gray-300 text-xs">
                <select v-model="filtroPoloFinanceiro" class="px-3 py-2 rounded-xl border border-gray-300 text-xs">
                    <option value="Todos">Todos os Polos</option>
                    <option v-for="p in polos.filter(x => x.ativo)" :key="p.id" :value="p.nome">{{ p.nome }}</option>
                </select>
            </div>
        </div>

        <div v-if="!listaDividasIndividuais.length" class="p-10 text-center text-sm text-gray-500">
            ✓ Todas as mensalidades estão regularizadas! Não existem dívidas pendentes.
        </div>

        <div v-else-if="!listaDividasFiltradas.length" class="p-10 text-center text-sm text-gray-500">
            Nenhuma dívida encontrada para os filtros pesquisados.
        </div>

        <div v-else class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-gray-500 uppercase text-[10px] font-bold">
                        <th class="py-3 px-4">Mês / Ano</th>
                        <th class="py-3 px-4">Praticante</th>
                        <th class="py-3 px-4">Dados Fiscais (NIF)</th>
                        <th class="py-3 px-4">Valor</th>
                        <th class="py-3 px-4 text-right">Ação</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="linha in listaDividasFiltradas" :key="linha.chave"
                        class="hover:bg-gray-50/90 transition">
                        <td class="py-3.5 px-4">
                            <span class="px-2.5 py-1 rounded-lg bg-red-100 text-crimson font-display font-bold text-xs">
                                {{ linha.label }}
                            </span>
                        </td>

                        <td class="py-3.5 px-4">
                            <button @click="$emit('abrir-aluno', linha.aluno.id)"
                                class="font-bold text-sm text-obsidian hover:text-crimson text-left cursor-pointer">
                                {{ linha.aluno.nome }}
                            </button>
                            <p class="text-[11px] text-gray-400">
                                {{ linha.aluno.polo }}
                                <span v-if="linha.totalMesesAluno > 1" class="text-amber-700 font-semibold">
                                    • {{ linha.totalMesesAluno }} meses em atraso
                                </span>
                            </p>
                        </td>

                        <td class="py-3.5 px-4 text-gray-600">
                            <span class="font-semibold text-obsidian">
                                {{ linha.aluno.faturacao_diferente ? (linha.aluno.faturacao_nif || '—') : (linha.aluno.nif || '—') }}
                            </span>
                            <span v-if="linha.aluno.faturacao_diferente && linha.aluno.faturacao_nome"
                                class="block text-[11px] text-gray-400">
                                {{ linha.aluno.faturacao_nome }}
                            </span>
                        </td>

                        <td class="py-3.5 px-4 font-display font-bold text-sm text-obsidian">
                            {{ linha.valor.toFixed(2) }} €
                        </td>

                        <td class="py-3.5 px-4 text-right space-x-2 whitespace-nowrap">
                            <button @click="isentarMesEspecifico(linha)"
                                class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 text-xs font-bold transition cursor-pointer"
                                title="Perdoar mensalidade (ex: atestado médico)">
                                Isentar
                            </button>
                            <button @click="liquidarMesEspecifico(linha)"
                                class="px-3.5 py-1.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white text-xs font-bold shadow-2xs transition cursor-pointer">
                                Liquidar {{ linha.label }}
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>