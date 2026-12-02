<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { useDojoHelpers } from '@/Composables/useDojoHelpers';

const props = defineProps({
    role: String,
    canAdmin: Boolean,
    alunos: Array,
    alunosInativos: Array,
});

defineEmits(['editar-aluno']);
const { whatsappUrl } = useDojoHelpers();

const verInativos = ref(false);
const pesquisaAluno = ref('');
const filtroMensalidade = ref('Todos');

const alunosTabelaFiltrados = computed(() => {
    const listaBase = (props.canAdmin && verInativos.value)
        ? (props.alunosInativos || [])
        : (props.alunos || []);
    const termo = pesquisaAluno.value.toLowerCase();

    return listaBase.filter(a => {
        const matchTexto = a.nome.toLowerCase().includes(termo) ||
            (a.nif && a.nif.includes(termo)) ||
            a.graduacao.toLowerCase().includes(termo) ||
            a.polo.toLowerCase().includes(termo);
        const matchMens = !props.canAdmin || verInativos.value || filtroMensalidade.value === 'Todos' || a.mensalidade_estado === filtroMensalidade.value;
        return matchTexto && matchMens;
    });
});

function alternarMensalidade(aluno) {
    router.post(route('alunos.mensalidade', aluno.id), { _method: 'PATCH' }, { preserveScroll: true });
}

function removerAluno(aluno) {
    if (confirm(`Mover ${aluno.nome} para a lista de ex-alunos?`)) {
        router.post(route('alunos.destroy', aluno.id), { _method: 'PATCH' }, { preserveScroll: true });
    }
}

function reativarAluno(aluno) {
    if (confirm(`Voltar a inscrever ${aluno.nome} como praticante ativo?`)) {
        router.post(route('alunos.reativar', aluno.id), { _method: 'PATCH' }, {
            preserveScroll: true,
            onSuccess: () => { verInativos.value = false; },
        });
    }
}
</script>

<template>
    <section class="space-y-4">
        <div class="bg-white p-4 rounded-2xl border border-gray-200/80 shadow-sm flex flex-col lg:flex-row gap-3 justify-between lg:items-center">
            <div v-if="canAdmin" class="flex flex-wrap items-center gap-2">
                <button type="button" @click="verInativos = false"
                        :class="!verInativos ? 'bg-obsidian text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                        class="px-3.5 py-2 rounded-xl text-xs font-display font-bold transition cursor-pointer">
                    Inscritos ({{ (alunos || []).length }})
                </button>
                <button type="button" @click="verInativos = true"
                        :class="verInativos ? 'bg-stoneGold text-obsidian' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                        class="px-3.5 py-2 rounded-xl text-xs font-display font-bold transition cursor-pointer">
                    Ex-Alunos ({{ (alunosInativos || []).length }})
                </button>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 flex-1 lg:justify-end">
                <input type="text" v-model="pesquisaAluno" placeholder="Pesquisar por nome, graduação ou polo..." class="w-full sm:max-w-xs px-4 py-2 rounded-xl border border-gray-300 text-sm">
                <select v-if="canAdmin && !verInativos" v-model="filtroMensalidade" class="px-3 py-2 rounded-xl border border-gray-300 text-sm">
                    <option value="Todos">Todas as Mensalidades</option>
                    <option value="Pago">Mensalidade Paga</option>
                    <option value="Pendente">Em Atraso (Pendente)</option>
                </select>
            </div>
        </div>

        <div v-if="canAdmin && verInativos" class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs">
            Estes atletas têm o histórico de graduações e presenças preservado. Clique em <strong>"✓ Voltar a Inscrever"</strong> para reativar a ficha.
        </div>

        <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-[11px] font-display font-bold uppercase text-gray-500">
                        <th class="py-3.5 px-4">Atleta</th>
                        <th class="py-3.5 px-4">Polo & Escalão</th>
                        <th class="py-3.5 px-4">Graduação</th>
                        <th v-if="canAdmin" class="py-3.5 px-4">{{ verInativos ? 'Histórico' : 'Mensalidade' }}</th>
                        <th class="py-3.5 px-4">Seguro FNK-P</th>
                        <th class="py-3.5 px-4 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-if="!alunosTabelaFiltrados.length">
                        <td :colspan="canAdmin ? 6 : 5" class="py-8 text-center text-sm text-gray-500">
                            {{ verInativos ? 'Não existem ex-alunos na lista de inativos.' : 'Nenhum praticante encontrado.' }}
                        </td>
                    </tr>
                    <tr v-for="a in alunosTabelaFiltrados" :key="a.id" class="hover:bg-gray-50/70">
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-obsidian">{{ a.nome }}</div>
                            <div class="text-xs text-gray-500">
                                Tel: {{ a.telefone }}
                                <span v-if="canAdmin && a.nif">• NIF: {{ a.nif }}</span>
                                <span v-if="canAdmin && a.user?.email" class="block text-[11px] text-emerald-700 font-medium">Login: {{ a.user.email }}</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="text-xs font-semibold text-obsidian">{{ a.polo }}</div>
                            <div class="text-xs text-gray-500">{{ a.escalao }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="px-2.5 py-1 rounded-lg bg-gray-100 text-xs font-semibold text-obsidian">{{ a.graduacao }}</span>
                            <span v-if="!verInativos && a.apto_exame" class="ml-1 px-2 py-0.5 rounded bg-stoneGold/25 text-[10px] font-bold">Apto Exame</span>
                        </td>
                        <td v-if="canAdmin" class="py-3.5 px-4">
                            <span v-if="verInativos" class="text-xs text-gray-600 font-medium">{{ a.presencas_count || 0 }} treinos realizados</span>
                            <button v-else @click="alternarMensalidade(a)"
                                    :class="a.mensalidade_estado === 'Pago' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-crimson'"
                                    class="px-2.5 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                                {{ a.mensalidade_estado }} ({{ Number(a.mensalidade_valor).toFixed(2) }}€)
                            </button>
                        </td>
                        <td class="py-3.5 px-4">
                            <span :class="a.seguro_estado === 'Ativo' ? 'bg-blue-50 text-blue-700' : 'bg-amber-100 text-amber-800'"
                                  class="px-2.5 py-1 rounded-lg text-xs font-semibold">
                                {{ a.seguro_estado }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-right space-x-1 whitespace-nowrap">
                            <a :href="whatsappUrl(a.telefone, a.nome)" target="_blank" class="inline-block px-2.5 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700">WA</a>
                            <button @click="$emit('editar-aluno', a)" class="px-2.5 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-xs font-bold text-obsidian cursor-pointer">
                                {{ role === 'treinador' ? 'Avaliar' : 'Editar' }}
                            </button>
                            <template v-if="canAdmin">
                                <button v-if="verInativos" @click="reativarAluno(a)" class="px-3 py-1.5 rounded-lg bg-obsidian hover:bg-crimson text-white text-xs font-display font-bold transition cursor-pointer">
                                    ✓ Voltar a Inscrever
                                </button>
                                <button v-else @click="removerAluno(a)" class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-xs font-bold text-crimson cursor-pointer">
                                    Remover
                                </button>
                            </template>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>