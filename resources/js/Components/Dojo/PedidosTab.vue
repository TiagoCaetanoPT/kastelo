<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';
import { useDojoHelpers } from '@/Composables/useDojoHelpers';

defineProps({
    pedidos: Array,
});

const page = usePage();
const { mostrarFeedback } = useToast();
const { whatsappUrl } = useDojoHelpers();

function converterPedido(pedido) {
    if (confirm(`Converter ${pedido.nome} em praticante ativo?`)) {
        router.post(route('pedidos.converter', pedido.id), {}, {
            preserveScroll: true,
            onSuccess: () => mostrarFeedback(page.props.flash?.success || `${pedido.nome} inscrito e utilizador criado!`),
        });
    }
}

function arquivarPedido(pedido) {
    router.post(route('pedidos.arquivar', pedido.id), { _method: 'PATCH' }, { preserveScroll: true });
}
</script>

<template>
    <section class="space-y-4">
        <div v-if="!(pedidos || []).length" class="bg-white p-8 rounded-2xl border border-gray-200 text-center text-sm text-gray-500">
            Não existem pedidos pendentes de aula experimental.
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div v-for="ped in pedidos" :key="ped.id" class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="px-2.5 py-0.5 rounded bg-crimson/10 text-crimson text-[10px] font-bold uppercase">{{ ped.polo }}</span>
                        <h4 class="font-display font-bold text-base text-obsidian mt-1">{{ ped.nome }}</h4>
                        <p class="text-xs text-gray-500">{{ ped.escalao }} • Tel: {{ ped.telefone }}</p>
                    </div>
                    <span class="text-[11px] text-gray-400">{{ new Date(ped.created_at).toLocaleDateString('pt-PT') }}</span>
                </div>
                <p v-if="ped.mensagem" class="text-xs text-gray-600 bg-gray-50 p-3 rounded-xl border border-gray-100">{{ ped.mensagem }}</p>
                <div class="flex flex-wrap gap-2 pt-2">
                    <a :href="whatsappUrl(ped.telefone, ped.nome)" target="_blank" class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                        WhatsApp
                    </a>
                    <button @click="converterPedido(ped)" class="px-3 py-2 rounded-xl bg-obsidian hover:bg-crimson text-white text-xs font-bold transition cursor-pointer">
                        ✓ Inscrever Aluno
                    </button>
                    <button @click="arquivarPedido(ped)" class="px-3 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-semibold cursor-pointer">
                        Arquivar
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>