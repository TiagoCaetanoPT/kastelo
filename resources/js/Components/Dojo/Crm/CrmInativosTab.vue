<script setup>
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    alunosInativos: { type: Array, default: () => [] },
    polos: { type: Array, default: () => [] },
});

defineEmits(['abrir-aluno']);
const { mostrarFeedback } = useToast();

const pesquisaInativos = ref(sessionStorage.getItem('kastelo_inativos_pesquisa') || '');
const filtroPoloInativos = ref(sessionStorage.getItem('kastelo_inativos_polo') || 'Todos');

watch(pesquisaInativos, (val) => sessionStorage.setItem('kastelo_inativos_pesquisa', val));
watch(filtroPoloInativos, (val) => sessionStorage.setItem('kastelo_inativos_polo', val));

const alunosInativosFiltrados = computed(() => {
    const termo = pesquisaInativos.value.toLowerCase().trim();

    return props.alunosInativos.filter((a) => {
        const matchPolo = filtroPoloInativos.value === 'Todos' || a.polo === filtroPoloInativos.value;

        const matchTexto = !termo
            || a.nome?.toLowerCase().includes(termo)
            || a.telefone?.includes(termo)
            || a.nif?.includes(termo)
            || a.encarregado?.toLowerCase().includes(termo);

        return matchPolo && matchTexto;
    });
});

function reativarAluno(aluno) {
    router.patch(route('alunos.reativar', aluno.id), {}, {
        preserveScroll: true,
        onSuccess: () => mostrarFeedback(`${aluno.nome} reativado com sucesso!`),
    });
}
</script>

<template>
    <div class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-gray-100 space-y-4">
            <div>
                <h2 class="font-display font-bold text-lg text-obsidian">Arquivo de Ex-Alunos</h2>
                <p class="text-xs text-gray-500">Histórico de praticantes inativos com opção de reingresso rápido.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input type="text" v-model="pesquisaInativos"
                    placeholder="Pesquisar ex-aluno por nome, telemóvel, NIF ou encarregado..."
                    class="sm:col-span-2 px-3.5 py-2 rounded-xl border border-gray-300 text-xs">
                <select v-model="filtroPoloInativos" class="px-3 py-2 rounded-xl border border-gray-300 text-xs">
                    <option value="Todos">Todos os Polos</option>
                    <option v-for="p in polos.filter(x => x.ativo)" :key="p.id" :value="p.nome">{{ p.nome }}</option>
                </select>
            </div>
        </div>

        <div v-if="!alunosInativos.length" class="p-8 text-center text-xs text-gray-500">
            Nenhum ex-aluno arquivado.
        </div>

        <div v-else-if="!alunosInativosFiltrados.length" class="p-8 text-center text-xs text-gray-500">
            Nenhum ex-aluno encontrado para os filtros pesquisados.
        </div>

        <div v-else class="divide-y divide-gray-100">
            <div v-for="a in alunosInativosFiltrados" :key="a.id"
                class="p-4 px-5 flex items-center justify-between gap-3 hover:bg-gray-50/80 transition">
                <div>
                    <button @click="$emit('abrir-aluno', a.id)"
                        class="font-bold text-sm text-obsidian hover:text-crimson cursor-pointer">
                        {{ a.nome }}
                    </button>
                    <p class="text-xs text-gray-500">
                        {{ a.polo }} • {{ a.graduacao }} • Tel: {{ a.telefone }}
                        <span v-if="a.nif"> • NIF: {{ a.nif }}</span>
                    </p>
                </div>
                <button @click="reativarAluno(a)"
                    class="px-3.5 py-1.5 rounded-xl bg-obsidian hover:bg-stoneGold hover:text-obsidian text-white text-xs font-bold transition cursor-pointer shrink-0">
                    Reativar Inscrição
                </button>
            </div>
        </div>
    </div>
</template>