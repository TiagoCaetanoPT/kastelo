<script setup>
import { ref, computed, watch } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    aberto: { type: Boolean, default: false },
    parcerias: { type: Array, default: () => [] },
});

const emit = defineEmits(['fechar']);
const { mostrarFeedback } = useToast();

const filtroEstado = ref('ativas'); // 'ativas' | 'inativas' | 'todas'
const pesquisa = ref('');
const parceriaEmEdicao = ref(null);

const form = useForm({
    nome: '',
    codigo: '',
    desconto_percentagem: 10,
    observacoes: '',
    ativo: true,
});

const parceriasAtivasCount = computed(() =>
    (props.parcerias || []).filter((p) => Boolean(p.ativo)).length
);

const parceriasInativasCount = computed(() =>
    (props.parcerias || []).filter((p) => !Boolean(p.ativo)).length
);

const parceriasFiltradas = computed(() => {
    const termo = pesquisa.value.toLowerCase().trim();

    return (props.parcerias || []).filter((p) => {
        const estaAtiva = Boolean(p.ativo);
        if (filtroEstado.value === 'ativas' && !estaAtiva) return false;
        if (filtroEstado.value === 'inativas' && estaAtiva) return false;

        if (!termo) return true;
        return (
            String(p.nome || '').toLowerCase().includes(termo) ||
            String(p.codigo || '').toLowerCase().includes(termo) ||
            String(p.observacoes || '').toLowerCase().includes(termo)
        );
    });
});

function iniciarNova() {
    parceriaEmEdicao.value = null;
    form.reset();
    form.clearErrors();
    form.desconto_percentagem = 10;
    form.ativo = true;
}

function editarParceria(parceria) {
    parceriaEmEdicao.value = parceria;
    form.clearErrors();
    form.nome = parceria.nome ?? '';
    form.codigo = parceria.codigo ?? '';
    form.desconto_percentagem = Number(parceria.desconto_percentagem ?? 0);
    form.observacoes = parceria.observacoes ?? '';
    form.ativo = Boolean(parceria.ativo);
}

function guardarParceria() {
    const opcoes = {
        preserveScroll: true,
        onSuccess: () => {
            mostrarFeedback(
                parceriaEmEdicao.value
                    ? 'Parceria atualizada com sucesso!'
                    : 'Nova parceria criada com sucesso!'
            );
            iniciarNova();
        },
    };

    if (parceriaEmEdicao.value?.id) {
        form.put(route('parcerias.update', parceriaEmEdicao.value.id), opcoes);
    } else {
        form.post(route('parcerias.store'), opcoes);
    }
}

function alternarEstado(parceria) {
    router.patch(
        route('parcerias.update', parceria.id),
        {
            nome: parceria.nome,
            codigo: parceria.codigo,
            desconto_percentagem: Number(parceria.desconto_percentagem ?? 0),
            observacoes: parceria.observacoes,
            ativo: !Boolean(parceria.ativo),
        },
        {
            preserveScroll: true,
            onSuccess: () =>
                mostrarFeedback(
                    !Boolean(parceria.ativo)
                        ? `Parceria "${parceria.nome}" ativada.`
                        : `Parceria "${parceria.nome}" desativada.`
                ),
        }
    );
}

watch(
    () => props.aberto,
    (aberto) => {
        if (aberto) {
            filtroEstado.value = 'ativas';
            pesquisa.value = '';
            iniciarNova();
        }
    }
);
</script>

<template>
    <div
        v-if="aberto"
        @click.self="emit('fechar')"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-obsidian/80 backdrop-blur-xs overflow-y-auto"
    >
        <div class="relative w-full max-w-4xl rounded-2xl bg-white text-obsidian shadow-2xl border border-gray-200 overflow-hidden my-6 flex flex-col max-h-[90vh]">
            <!-- Cabeçalho -->
            <div class="px-6 py-4 bg-obsidian text-white flex items-center justify-between shrink-0">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-stoneGold">
                        CRM • Protocolos & Convénios
                    </span>
                    <h3 class="font-display font-bold text-lg text-white leading-tight">
                        Gestão de Parcerias & Descontos
                    </h3>
                </div>
                <button
                    type="button"
                    @click="emit('fechar')"
                    class="p-2 rounded-xl text-gray-400 hover:text-white hover:bg-white/10 transition cursor-pointer"
                >
                    ✕
                </button>
            </div>

            <!-- Corpo -->
            <div class="flex-1 overflow-y-auto p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 text-xs">
                <!-- Coluna Esquerda: Consulta de Parcerias Ativas / Todas -->
                <div class="lg:col-span-7 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="inline-flex rounded-xl bg-gray-100 p-1 border border-gray-200">
                            <button
                                type="button"
                                @click="filtroEstado = 'ativas'"
                                :class="filtroEstado === 'ativas' ? 'bg-obsidian text-white' : 'text-gray-600 hover:text-obsidian'"
                                class="px-3 py-1 rounded-lg font-bold transition cursor-pointer"
                            >
                                Ativas ({{ parceriasAtivasCount }})
                            </button>
                            <button
                                type="button"
                                @click="filtroEstado = 'inativas'"
                                :class="filtroEstado === 'inativas' ? 'bg-obsidian text-white' : 'text-gray-600 hover:text-obsidian'"
                                class="px-3 py-1 rounded-lg font-bold transition cursor-pointer"
                            >
                                Inativas ({{ parceriasInativasCount }})
                            </button>
                            <button
                                type="button"
                                @click="filtroEstado = 'todas'"
                                :class="filtroEstado === 'todas' ? 'bg-obsidian text-white' : 'text-gray-600 hover:text-obsidian'"
                                class="px-3 py-1 rounded-lg font-bold transition cursor-pointer"
                            >
                                Todas ({{ (parcerias || []).length }})
                            </button>
                        </div>
                    </div>

                    <input
                        v-model="pesquisa"
                        type="text"
                        placeholder="Pesquisar parceria por nome, código ou observações..."
                        class="w-full px-3.5 py-2 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none"
                    />

                    <div v-if="!parceriasFiltradas.length" class="p-8 rounded-2xl border border-dashed border-gray-200 text-center text-gray-500">
                        Nenhuma parceria encontrada neste filtro.
                    </div>

                    <div v-else class="space-y-2.5">
                        <div
                            v-for="p in parceriasFiltradas"
                            :key="p.id"
                            class="p-3.5 rounded-2xl border border-gray-200 bg-offwhite/60 flex flex-wrap items-center justify-between gap-3"
                        >
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-display font-bold text-sm text-obsidian">{{ p.nome }}</span>
                                    <span
                                        v-if="p.codigo"
                                        class="px-2 py-0.5 rounded bg-gray-200 text-gray-800 text-[10px] font-bold uppercase"
                                    >
                                        {{ p.codigo }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                                        -{{ Number(p.desconto_percentagem ?? 0).toFixed(0) }}%
                                    </span>
                                    <span
                                        :class="p.ativo ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-gray-100 text-gray-500 border-gray-200'"
                                        class="px-2 py-0.5 rounded border text-[10px] font-bold"
                                    >
                                        {{ p.ativo ? 'Ativa' : 'Inativa' }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-500">
                                    Praticantes associados: <strong>{{ p.alunos_count ?? 0 }}</strong>
                                    <span v-if="p.observacoes"> • {{ p.observacoes }}</span>
                                </p>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <button
                                    type="button"
                                    @click="editarParceria(p)"
                                    class="px-3 py-1.5 rounded-xl bg-white border border-gray-300 hover:bg-gray-100 font-bold text-obsidian transition cursor-pointer"
                                >
                                    Editar
                                </button>
                                <button
                                    type="button"
                                    @click="alternarEstado(p)"
                                    class="px-3 py-1.5 rounded-xl bg-white border border-gray-300 hover:bg-gray-100 font-bold text-gray-700 transition cursor-pointer"
                                >
                                    {{ p.ativo ? 'Desativar' : 'Ativar' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Coluna Direita: Criar / Editar Parceria -->
                <div class="lg:col-span-5">
                    <form @submit.prevent="guardarParceria" class="p-4 rounded-2xl bg-gray-50 border border-gray-200 space-y-3.5">
                        <div class="flex items-center justify-between">
                            <h4 class="font-display font-bold text-xs uppercase tracking-wider text-obsidian">
                                {{ parceriaEmEdicao ? 'Editar Instituição Parceira' : 'Nova Instituição Parceira' }}
                            </h4>
                            <button
                                v-if="parceriaEmEdicao"
                                type="button"
                                @click="iniciarNova"
                                class="text-[11px] font-bold text-crimson hover:underline cursor-pointer"
                            >
                                + Nova
                            </button>
                        </div>

                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Nome da Instituição *</label>
                            <input
                                v-model="form.nome"
                                type="text"
                                required
                                placeholder="Nome da instituição"
                                class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white"
                            />
                            <p v-if="form.errors.nome" class="text-crimson mt-1">{{ form.errors.nome }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-gray-700 mb-1">Código</label>
                                <input
                                    v-model="form.codigo"
                                    type="text"
                                    placeholder="Ex: CODIGO10"
                                    class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white"
                                />
                            </div>
                            <div>
                                <label class="block font-bold text-gray-700 mb-1">Desconto (%) *</label>
                                <input
                                    v-model="form.desconto_percentagem"
                                    type="number"
                                    step="0.5"
                                    min="0"
                                    max="100"
                                    required
                                    class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white font-display font-bold"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Observações</label>
                            <textarea
                                v-model="form.observacoes"
                                rows="2"
                                placeholder="Condições do protocolo..."
                                class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white"
                            ></textarea>
                        </div>

                        <label class="flex items-center gap-2 cursor-pointer select-none pt-1">
                            <input v-model="form.ativo" type="checkbox" class="rounded border-gray-300 text-obsidian" />
                            <span class="font-bold text-gray-700">Parceria ativa</span>
                        </label>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full py-2.5 px-4 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-xs transition cursor-pointer"
                        >
                            {{ form.processing ? 'A guardar...' : (parceriaEmEdicao ? 'Guardar Alterações' : 'Criar Parceria') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>