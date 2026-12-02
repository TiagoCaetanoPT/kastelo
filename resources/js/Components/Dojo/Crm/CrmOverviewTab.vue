<script setup>
import { router } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

defineProps({
    kpis: { type: Object, required: true },
    pedidos: { type: Array, default: () => [] },
    alunosSeguroAlerta: { type: Array, default: () => [] },
    alunosPendentes: { type: Array, default: () => [] },
});

const emit = defineEmits(['mudar-secao', 'abrir-aluno']);
const { mostrarFeedback } = useToast();

function converterLead(pedido) {
    router.post(route('pedidos.converter', pedido.id), {}, {
        preserveScroll: true,
        onSuccess: () => mostrarFeedback(`${pedido.nome} convertido em praticante ativo!`),
    });
}
</script>

<template>
    <div class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs">
                <span class="text-[11px] font-bold uppercase text-gray-400">Praticantes Ativos</span>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="font-display font-bold text-3xl text-obsidian">{{ kpis.totalAtivos }}</span>
                    <button @click="$emit('mudar-secao', 'praticantes')"
                        class="text-xs font-bold text-crimson hover:underline cursor-pointer">
                        Ver todos →
                    </button>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs">
                <span class="text-[11px] font-bold uppercase text-gray-400">Receita Cobrada (Mês)</span>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="font-display font-bold text-2xl text-emerald-700">{{ kpis.receitaCobrada.toFixed(2) }} €</span>
                    <span class="text-xs font-bold text-gray-500">{{ kpis.taxaCobranca }}%</span>
                </div>
                <div class="w-full bg-gray-100 h-1.5 rounded-full mt-2 overflow-hidden">
                    <div class="bg-emerald-600 h-full rounded-full" :style="{ width: `${kpis.taxaCobranca}%` }"></div>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs">
                <span class="text-[11px] font-bold uppercase text-gray-400">Quotas por Cobrar</span>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="font-display font-bold text-2xl text-amber-600">{{ kpis.receitaPendente.toFixed(2) }} €</span>
                    <span class="text-xs font-bold text-amber-700">{{ kpis.pendentesCount }} alunos</span>
                </div>
                <button @click="$emit('mudar-secao', 'financeiro')"
                    class="mt-2 text-xs font-bold text-obsidian hover:text-crimson underline cursor-pointer">
                    Gerir cobranças
                </button>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs">
                <span class="text-[11px] font-bold uppercase text-gray-400">Leads Aulas Experimentais</span>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="font-display font-bold text-3xl text-crimson">{{ kpis.totalLeads }}</span>
                    <button @click="$emit('mudar-secao', 'leads')"
                        class="text-xs font-bold text-obsidian hover:underline cursor-pointer">
                        Abrir funil →
                    </button>
                </div>
            </div>
        </div>

        <!-- Painel de Seguimento Prioritário -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Leads por Contactar -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-display font-bold text-sm text-obsidian">Novos Pedidos Experimentais (Leads)</h3>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-crimson/10 text-crimson">{{ pedidos.length }}</span>
                </div>
                <div v-if="!pedidos.length" class="p-6 text-center text-xs text-gray-500">
                    Sem pedidos pendentes de contacto.
                </div>
                <ul v-else class="divide-y divide-gray-100">
                    <li v-for="p in pedidos.slice(0, 5)" :key="p.id"
                        class="p-4 flex items-center justify-between gap-3">
                        <div>
                            <p class="font-bold text-sm text-obsidian">{{ p.nome }}</p>
                            <p class="text-xs text-gray-500">{{ p.telefone }} • {{ p.polo || 'Polo n/d' }} ({{ p.escalao || 'Escalão n/d' }})</p>
                        </div>
                        <button @click="converterLead(p)"
                            class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shrink-0 cursor-pointer">
                            Inscrever
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Alertas Administrativos -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-display font-bold text-sm text-obsidian">Alertas de Secretaria & Seguros</h3>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                        {{ alunosSeguroAlerta.length }} seguros
                    </span>
                </div>
                <div v-if="!alunosSeguroAlerta.length && !alunosPendentes.length"
                    class="p-6 text-center text-xs text-gray-500">
                    Tudo regularizado no dojo!
                </div>
                <ul v-else class="divide-y divide-gray-100">
                    <li v-for="a in alunosSeguroAlerta.slice(0, 5)" :key="a.id"
                        class="p-4 flex items-center justify-between gap-3">
                        <div>
                            <p class="font-bold text-sm text-obsidian">{{ a.nome }}</p>
                            <p class="text-xs text-amber-700 font-medium">Seguro FNK-P: {{ a.seguro_estado }}</p>
                        </div>
                        <button @click="$emit('abrir-aluno', a.id)"
                            class="px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-50 text-xs font-bold text-obsidian cursor-pointer">
                            Ficha 360º
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>