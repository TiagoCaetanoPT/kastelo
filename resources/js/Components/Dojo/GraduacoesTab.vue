<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    graduacoes: { type: Array, default: () => [] },
    alunos: { type: Array, default: () => [] },
});

const { mostrarFeedback } = useToast();

const modalAberto = ref(false);
const editandoId = ref(null);

const coresRapidas = [
    { nome: 'Branco', hex: '#F8FAFC' },
    { nome: 'Amarelo', hex: '#FACC15' },
    { nome: 'Laranja', hex: '#F97316' },
    { nome: 'Verde', hex: '#16A34A' },
    { nome: 'Azul', hex: '#2563EB' },
    { nome: 'Roxo', hex: '#7C3AED' },
    { nome: 'Castanho', hex: '#78350F' },
    { nome: 'Negro', hex: '#0F172A' },
];

const form = useForm({
    nome: '',
    nivel: '',
    cor_hex: '#F8FAFC',
    ordem: 1,
    ativo: true,
});

const contagemPorGraduacao = computed(() => {
    const mapa = {};
    props.alunos.forEach((a) => {
        if (a.graduacao_id) {
            mapa[a.graduacao_id] = (mapa[a.graduacao_id] || 0) + 1;
        }
    });
    return mapa;
});

const graduacoesOrdenadas = computed(() =>
    [...props.graduacoes].sort((a, b) => (a.ordem || 99) - (b.ordem || 99))
);

function abrirModalNovo() {
    editandoId.value = null;
    form.reset();
    form.clearErrors();
    form.cor_hex = '#F8FAFC';
    form.ordem = (props.graduacoes?.length || 0) + 1;
    form.ativo = true;
    modalAberto.value = true;
}

function abrirModalEditar(g) {
    editandoId.value = g.id;
    form.clearErrors();
    form.nome = g.nome;
    form.nivel = g.nivel || '';
    form.cor_hex = g.cor_hex || '#F8FAFC';
    form.ordem = g.ordem || 1;
    form.ativo = Boolean(g.ativo);
    modalAberto.value = true;
}

function fecharModal() {
    modalAberto.value = false;
    editandoId.value = null;
}

function guardar() {
    if (editandoId.value) {
        form.transform((data) => ({ ...data, _method: 'PUT' }))
            .post(route('graduacoes.update', editandoId.value), {
                preserveScroll: true,
                onSuccess: () => {
                    mostrarFeedback('Graduação atualizada!');
                    fecharModal();
                },
            });
    } else {
        form.post(route('graduacoes.store'), {
            preserveScroll: true,
            onSuccess: () => {
                mostrarFeedback('Nova graduação adicionada!');
                fecharModal();
            },
        });
    }
}

function eliminar(g) {
    const total = contagemPorGraduacao.value[g.id] || 0;
    if (total > 0) {
        alert(`Existem ${total} praticante(s) com a graduação "${g.nome}". Não pode ser eliminada.`);
        return;
    }
    if (!confirm(`Eliminar a graduação "${g.nome}"?`)) return;

    router.delete(route('graduacoes.destroy', g.id), {
        preserveScroll: true,
        onSuccess: () => mostrarFeedback('Graduação removida.'),
    });
}
</script>

<template>
    <div class="space-y-6">
        <!-- Cabeçalho -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-xs flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="font-display font-bold text-lg text-obsidian">
                        Hierarquia de Graduações (Cintos)
                    </h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-gray-100 text-obsidian text-xs font-bold">
                        {{ graduacoes.length }}
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-0.5">
                    Ordem oficial de Kyus e Dans aplicada nas fichas técnicas e exames de graduação.
                </p>
            </div>

            <button @click="abrirModalNovo" type="button"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-xs shadow-xs transition cursor-pointer">
                <span>+ Nova Graduação</span>
            </button>
        </div>

        <!-- Lista Hierárquica -->
        <div class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden divide-y divide-gray-100">
            <div v-for="g in graduacoesOrdenadas" :key="g.id"
                :class="!g.ativo ? 'opacity-60 bg-gray-50' : 'hover:bg-gray-50/80'"
                class="p-4 px-5 flex items-center justify-between gap-4 transition">
                
                <div class="flex items-center gap-4">
                    <span class="font-display font-bold text-xs text-gray-400 w-7">
                        #{{ g.ordem }}
                    </span>

                    <!-- Representação Visual de Cinto -->
                    <div class="w-14 h-5 rounded-md border border-gray-300 shadow-2xs relative overflow-hidden shrink-0"
                        :style="{ backgroundColor: g.cor_hex }">
                        <div class="absolute inset-y-0 right-2.5 w-1.5 bg-black/15"></div>
                    </div>

                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-display font-bold text-sm text-obsidian">{{ g.nome }}</span>
                            <span v-if="g.nivel"
                                class="px-2 py-0.5 rounded bg-gray-100 text-gray-600 text-[10px] font-bold">
                                {{ g.nivel }}
                            </span>
                            <span v-if="!g.ativo"
                                class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                Inativo
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3 text-xs">
                    <span class="px-2.5 py-1 rounded-lg bg-offwhite border border-gray-200 font-bold text-obsidian">
                        {{ contagemPorGraduacao[g.id] || 0 }} atleta(s)
                    </span>

                    <button @click="abrirModalEditar(g)" type="button"
                        class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-obsidian hover:text-white font-bold text-obsidian transition cursor-pointer">
                        Editar
                    </button>
                    <button @click="eliminar(g)" type="button"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-crimson hover:bg-red-50 transition cursor-pointer">
                        ✕
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Criação / Edição -->
        <div v-if="modalAberto" @click.self="fecharModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-obsidian/80 backdrop-blur-xs">
            <div class="relative w-full max-w-md rounded-2xl bg-white text-obsidian shadow-2xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 bg-obsidian text-white flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-stoneGold">Programa Técnico</span>
                        <h3 class="font-display font-bold text-lg text-white">
                            {{ editandoId ? 'Editar Graduação' : 'Nova Graduação' }}
                        </h3>
                    </div>
                    <button type="button" @click="fecharModal"
                        class="p-2 rounded-xl text-gray-400 hover:text-white hover:bg-white/10 cursor-pointer">
                        ✕
                    </button>
                </div>

                <form @submit.prevent="guardar" class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Nome da Graduação *</label>
                        <input v-model="form.nome" type="text" required placeholder="Ex: Amarelo (9.º Kyu)"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                        <p v-if="form.errors.nome" class="text-crimson mt-1 font-semibold">{{ form.errors.nome }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Nível (Kyu / Dan)</label>
                            <input v-model="form.nivel" type="text" placeholder="Ex: 9.º Kyu"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Ordem Hierárquica *</label>
                            <input v-model.number="form.ordem" type="number" min="1" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-center">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1.5">Cor do Cinto *</label>
                        <div class="flex flex-wrap items-center gap-2">
                            <button v-for="c in coresRapidas" :key="c.hex" type="button"
                                @click="form.cor_hex = c.hex"
                                :class="form.cor_hex.toUpperCase() === c.hex ? 'ring-2 ring-crimson ring-offset-2' : ''"
                                :style="{ backgroundColor: c.hex }"
                                :title="c.nome"
                                class="w-7 h-7 rounded-full border border-gray-300 cursor-pointer transition">
                            </button>
                            <input v-model="form.cor_hex" type="color"
                                class="w-8 h-8 rounded-lg border border-gray-300 cursor-pointer p-0.5 ml-1">
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 font-bold text-gray-700 cursor-pointer pt-1">
                        <input v-model="form.ativo" type="checkbox" class="rounded border-gray-300 text-crimson">
                        <span>Graduação ativa nas fichas dos praticantes</span>
                    </label>

                    <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                        <button type="button" @click="fecharModal"
                            class="px-4 py-2 rounded-xl border border-gray-300 font-bold text-gray-600 hover:text-obsidian cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="form.processing"
                            class="px-5 py-2.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold transition cursor-pointer">
                            {{ form.processing ? 'A guardar...' : 'Guardar Graduação' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>