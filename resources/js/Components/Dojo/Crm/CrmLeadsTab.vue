<script setup>
import { router } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

defineProps({
    pedidos: { type: Array, default: () => [] },
});

const { mostrarFeedback } = useToast();

function converterLead(pedido) {
    router.post(route('pedidos.converter', pedido.id), {}, {
        preserveScroll: true,
        onSuccess: () => mostrarFeedback(`${pedido.nome} convertido em praticante ativo!`),
    });
}

function arquivarLead(pedido) {
    router.patch(route('pedidos.arquivar', pedido.id), {}, {
        preserveScroll: true,
        onSuccess: () => mostrarFeedback('Lead arquivado.'),
    });
}
</script>

<template>
    <div class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-lg text-obsidian">Pipeline de Captação (Aulas Experimentais)</h2>
                <p class="text-xs text-gray-500">Converta interessados em praticantes inscritos com criação automática de acesso ao portal.</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-crimson/10 text-crimson text-xs font-bold">
                {{ pedidos.length }} lead(s) ativo(s)
            </span>
        </div>

        <div v-if="!pedidos.length" class="p-10 text-center text-sm text-gray-500">
            Não existem pedidos de aula experimental por processar neste momento.
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4 p-5">
            <div v-for="p in pedidos" :key="p.id"
                class="p-4 rounded-2xl border border-gray-200 bg-gray-50/60 flex flex-col justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">
                            {{ p.estado || 'Novo Pedido' }}
                        </span>
                        <span class="text-[11px] text-gray-400">
                            {{ p.created_at ? new Date(p.created_at).toLocaleDateString('pt-PT') : '' }}
                        </span>
                    </div>
                    <h3 class="font-display font-bold text-base text-obsidian">{{ p.nome }}</h3>
                    <p class="text-xs text-gray-600">📞 <strong>{{ p.telefone }}</strong> <span v-if="p.email">• {{ p.email }}</span></p>
                    <p class="text-xs text-gray-500">🥋 {{ p.polo || 'Polo não indicado' }} • {{ p.escalao || 'Escalão não indicado' }}</p>
                    <p v-if="p.mensagem"
                        class="text-xs text-gray-600 italic bg-white p-2.5 rounded-xl border border-gray-100 mt-2">
                        "{{ p.mensagem }}"
                    </p>
                </div>

                <div class="flex items-center gap-2 pt-2 border-t border-gray-200/70">
                    <button @click="converterLead(p)"
                        class="flex-1 py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer">
                        ✓ Converter em Atleta
                    </button>
                    <button @click="arquivarLead(p)"
                        class="py-2 px-3 rounded-xl border border-gray-300 hover:bg-gray-100 text-gray-600 text-xs font-bold transition cursor-pointer">
                        Arquivar
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>