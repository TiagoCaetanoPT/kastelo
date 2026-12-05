<script setup>
import { router } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

defineProps({
    kpis: { type: Object, required: true },
    pedidos: { type: Array, default: () => [] },
    alunosSeguroAlerta: { type: Array, default: () => [] },
    alunosPendentes: { type: Array, default: () => [] },
    alunosTurmaErrada: { type: Array, default: () => [] },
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

            <!-- Cartão: Alertas de Secretaria & Seguros -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-display font-bold text-sm sm:text-base text-obsidian">
                            Alertas de Secretaria & Seguros
                        </h3>
                        <p class="text-xs text-gray-500">
                            Turmas desajustadas à idade e seguros FNK-P pendentes
                        </p>
                    </div>
                    <span
                        v-if="alunosTurmaErrada.length + alunosSeguroAlerta.length > 0"
                        class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold"
                    >
                        {{ alunosTurmaErrada.length + alunosSeguroAlerta.length }} alerta(s)
                    </span>
                </div>
            
                <div
                    v-if="!alunosTurmaErrada.length && !alunosSeguroAlerta.length"
                    class="p-6 text-center text-xs text-gray-500"
                >
                    Sem alertas de secretaria ou seguros neste momento.
                </div>
            
                <div v-else class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
                    <!-- 1. Alertas de Turma / Escalão incompatível com a idade -->
                    <button
                        v-for="a in alunosTurmaErrada"
                        :key="`turma-${a.id}`"
                        type="button"
                        @click="$emit('abrir-aluno', a.id)"
                        class="w-full px-4 sm:px-5 py-3 flex items-center justify-between gap-3 text-left hover:bg-amber-50/50 transition cursor-pointer"
                    >
                        <div class="min-w-0">
                            <p class="font-bold text-xs sm:text-sm text-obsidian truncate">{{ a.nome }}</p>
                            <p class="text-[11px] text-amber-800 font-medium truncate">
                                ⚠ {{ a.alerta_turma.motivo }} • {{ a.polo }}
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-900 text-[10px] font-bold uppercase shrink-0">
                            Turma Errada
                        </span>
                    </button>
                
                    <!-- 2. Alertas de Seguro FNK-P -->
                    <button
                        v-for="a in alunosSeguroAlerta"
                        :key="`seguro-${a.id}`"
                        type="button"
                        @click="$emit('abrir-aluno', a.id)"
                        class="w-full px-4 sm:px-5 py-3 flex items-center justify-between gap-3 text-left hover:bg-red-50/40 transition cursor-pointer"
                    >
                        <div class="min-w-0">
                            <p class="font-bold text-xs sm:text-sm text-obsidian truncate">{{ a.nome }}</p>
                            <p class="text-[11px] text-gray-500 truncate">{{ a.polo }} • {{ a.escalao }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-red-100 text-crimson text-[10px] font-bold uppercase shrink-0">
                            Seguro {{ a.seguro_estado || 'Pendente' }}
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>