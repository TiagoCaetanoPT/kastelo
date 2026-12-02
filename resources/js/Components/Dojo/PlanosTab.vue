<script setup>
import { ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

defineProps({
    planos: {
        type: Array,
        default: () => [],
    },
});

const { mostrarFeedback } = useToast();
const modalPlanoAberto = ref(false);
const planoEmEdicaoId = ref(null);
const usarBlocosEstruturados = ref(true);

const blocosPadrao = () => [
    {
        fase: 'Abertura & Rei-ho',
        duracao: 5,
        intensidade: 'Baixa',
        descricao: 'Alinhamento, postura, saudação inicial e enquadramento do objetivo da sessão.',
    },
    {
        fase: 'Aquecimento / Psicomotricidade',
        duracao: 10,
        intensidade: 'Moderada',
        descricao: 'Mobilidade articular, ativação neuromuscular e coordenação específica.',
    },
    {
        fase: 'Parte Principal',
        duracao: 25,
        intensidade: 'Alta',
        descricao: 'Desenvolvimento técnico/tático principal (Kihon, Kata, Kumite ou trabalho físico).',
    },
    {
        fase: 'Retorno à Calma',
        duracao: 5,
        intensidade: 'Baixa',
        descricao: 'Alongamentos, respiração, balanço técnico e saudação final.',
    },
];

const formPlano = useForm({
    id: null,
    titulo: '',
    escalao: 'Jovem (7-13)',
    nivel_graduacao: '',
    duracao_min: 45,
    intensidade: 'Moderada',
    foco: 'Kihon',
    objetivo_principal: '',
    material_necessario: '',
    conteudo: '',
    blocos: blocosPadrao(),
    adaptacoes: '',
});

const somaMinutosBlocos = computed(() => {
    if (!Array.isArray(formPlano.blocos)) return 0;
    return formPlano.blocos.reduce((acc, b) => acc + (Number(b.duracao) || 0), 0);
});

function abrirModalNovo() {
    planoEmEdicaoId.value = null;
    usarBlocosEstruturados.value = true;
    formPlano.reset();
    formPlano.clearErrors();
    formPlano.id = null;
    formPlano.escalao = 'Jovem (7-13)';
    formPlano.nivel_graduacao = '';
    formPlano.duracao_min = 45;
    formPlano.intensidade = 'Moderada';
    formPlano.foco = 'Kihon';
    formPlano.objetivo_principal = '';
    formPlano.material_necessario = '';
    formPlano.conteudo = '';
    formPlano.blocos = blocosPadrao();
    formPlano.adaptacoes = '';
    modalPlanoAberto.value = true;
}

function abrirModalEditar(plano) {
    planoEmEdicaoId.value = plano.id;
    formPlano.clearErrors();

    const temBlocos = Array.isArray(plano.blocos) && plano.blocos.length > 0;
    usarBlocosEstruturados.value = temBlocos || !plano.conteudo;

    formPlano.id = plano.id;
    formPlano.titulo = plano.titulo ?? '';
    formPlano.escalao = plano.escalao ?? 'Jovem (7-13)';
    formPlano.nivel_graduacao = plano.nivel_graduacao ?? '';
    formPlano.duracao_min = Number(plano.duracao_min) || 45;
    formPlano.intensidade = plano.intensidade ?? 'Moderada';
    formPlano.foco = plano.foco ?? 'Kihon';
    formPlano.objetivo_principal = plano.objetivo_principal ?? '';
    formPlano.material_necessario = plano.material_necessario ?? '';
    formPlano.conteudo = plano.conteudo ?? '';
    formPlano.blocos = temBlocos
        ? plano.blocos.map((b) => ({
            fase: b.fase ?? '',
            duracao: Number(b.duracao) || 10,
            intensidade: b.intensidade ?? 'Moderada',
            descricao: b.descricao ?? '',
        }))
        : blocosPadrao();
    formPlano.adaptacoes = plano.adaptacoes ?? '';

    modalPlanoAberto.value = true;
}

function fecharModal() {
    modalPlanoAberto.value = false;
    planoEmEdicaoId.value = null;
    formPlano.clearErrors();
}

function adicionarBloco() {
    formPlano.blocos.push({
        fase: 'Bloco Técnico',
        duracao: 10,
        intensidade: formPlano.intensidade || 'Moderada',
        descricao: '',
    });
}

function removerBloco(index) {
    if (formPlano.blocos.length <= 1) return;
    formPlano.blocos.splice(index, 1);
}

function moverBloco(index, direcao) {
    const novoIdx = direcao === 'up' ? index - 1 : index + 1;
    if (novoIdx < 0 || novoIdx >= formPlano.blocos.length) return;
    const copia = [...formPlano.blocos];
    const [item] = copia.splice(index, 1);
    copia.splice(novoIdx, 0, item);
    formPlano.blocos = copia;
}

function submeterPlano() {
    const emEdicao = Boolean(planoEmEdicaoId.value);

    formPlano
        .transform((data) => ({
            ...data,
            blocos: usarBlocosEstruturados.value ? data.blocos : null,
            conteudo: usarBlocosEstruturados.value ? null : data.conteudo,
        }))
        .post(route('planos.store'), {
            preserveScroll: true,
            onSuccess: () => {
                fecharModal();
                mostrarFeedback(
                    emEdicao
                        ? 'Plano técnico de treino atualizado!'
                        : 'Plano técnico de treino guardado!'
                );
            },
            onError: () => {
                mostrarFeedback(
                    emEdicao
                        ? 'Erro ao atualizar o plano técnico.'
                        : 'Erro ao guardar o plano técnico.',
                    'error'
                );
            },
        });
}

function duplicarPlano(plano) {
    router.post(
        route('planos.duplicar', plano.id),
        {},
        {
            preserveScroll: true,
            onSuccess: () => mostrarFeedback('Plano duplicado com sucesso!'),
            onError: () => mostrarFeedback('Erro ao duplicar o plano.', 'error'),
        }
    );
}

function removerPlano(plano) {
    if (confirm('Apagar este plano técnico?')) {
        router.post(
            route('planos.destroy', plano.id),
            { _method: 'DELETE' },
            {
                preserveScroll: true,
                onSuccess: () => {
                    if (planoEmEdicaoId.value === plano.id) {
                        fecharModal();
                    }
                    mostrarFeedback('Plano técnico removido.');
                },
                onError: () => mostrarFeedback('Erro ao remover o plano técnico.', 'error'),
            }
        );
    }
}
</script>

<template>
    <section class="space-y-4">
        <!-- Cabeçalho da Biblioteca de Planos -->
        <div class="flex flex-wrap justify-between items-center gap-3 bg-white p-4 rounded-2xl border border-gray-200/80 shadow-sm">
            <div>
                <h2 class="font-display font-bold text-base text-obsidian">Planeamento & Planos Técnicos de Treino</h2>
                <p class="text-xs text-gray-500">
                    Sessões estruturadas por blocos, intensidade, objetivos e adaptações para o dojo.
                </p>
            </div>
            <button
                type="button"
                @click="abrirModalNovo"
                class="px-4 py-2 rounded-xl bg-obsidian text-white text-xs font-display font-bold hover:bg-crimson transition cursor-pointer"
            >
                + Novo Plano Estruturado
            </button>
        </div>

        <!-- Lista de Planos -->
        <div v-if="!planos?.length" class="bg-white p-8 rounded-2xl border border-gray-200/80 text-center text-xs text-gray-500">
            Ainda não existem planos técnicos guardados. Crie o primeiro plano estruturado para a equipa técnica.
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="p in planos"
                :key="p.id"
                class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-sm flex flex-col justify-between gap-4"
            >
                <div class="space-y-3">
                    <div class="flex justify-between items-start gap-2">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    class="px-2.5 py-0.5 rounded-md bg-obsidian text-stoneGold text-[10px] font-display font-bold uppercase"
                                >
                                    {{ p.foco }} • {{ p.duracao_min }} min
                                </span>
                                <span
                                    v-if="p.intensidade"
                                    class="px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 text-[10px] font-bold"
                                >
                                    Intensidade: {{ p.intensidade }}
                                </span>
                            </div>
                            <h4 class="font-display font-bold text-base text-obsidian pt-0.5">{{ p.titulo }}</h4>
                            <p class="text-xs text-gray-500">
                                Escalão: <strong class="text-gray-700">{{ p.escalao }}</strong>
                                <span v-if="p.nivel_graduacao"> • Graduação: {{ p.nivel_graduacao }}</span>
                            </p>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <button
                                type="button"
                                @click="abrirModalEditar(p)"
                                class="px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-obsidian hover:text-white text-obsidian text-xs font-bold transition cursor-pointer"
                            >
                                Editar
                            </button>
                            <button
                                type="button"
                                @click="duplicarPlano(p)"
                                title="Duplicar plano"
                                class="px-2 py-1 rounded-lg border border-gray-200 hover:bg-gray-100 text-gray-600 text-xs font-bold transition cursor-pointer"
                            >
                                Duplicar
                            </button>
                            <button
                                type="button"
                                @click="removerPlano(p)"
                                class="px-2 py-1 text-xs text-gray-400 hover:text-crimson font-bold cursor-pointer"
                            >
                                Apagar
                            </button>
                        </div>
                    </div>

                    <div v-if="p.objetivo_principal" class="text-xs text-obsidian bg-amber-50/70 border border-amber-200/80 rounded-xl px-3 py-2">
                        <span class="font-bold text-amber-800">Objetivo:</span> {{ p.objetivo_principal }}
                    </div>

                    <!-- Blocos se existirem, senão conteúdo formatado -->
                    <div v-if="Array.isArray(p.blocos) && p.blocos.length" class="space-y-1.5">
                        <div
                            v-for="(bloco, i) in p.blocos"
                            :key="i"
                            class="p-2.5 rounded-xl bg-gray-50 border border-gray-100 text-xs"
                        >
                            <div class="flex items-center justify-between gap-2 font-bold text-obsidian">
                                <span>{{ i + 1 }}. {{ bloco.fase }}</span>
                                <span class="text-[11px] text-crimson font-semibold">
                                    {{ bloco.duracao }} min{{ bloco.intensidade ? ` • ${bloco.intensidade}` : '' }}
                                </span>
                            </div>
                            <p class="text-gray-600 mt-1 whitespace-pre-line leading-relaxed">{{ bloco.descricao }}</p>
                        </div>
                    </div>
                    <pre
                        v-else
                        class="text-xs text-gray-700 bg-gray-50 p-3.5 rounded-xl whitespace-pre-wrap font-sans leading-relaxed border border-gray-100"
                    >{{ p.conteudo }}</pre>
                </div>

                <div v-if="p.material_necessario || p.adaptacoes" class="pt-3 border-t border-gray-100 space-y-1 text-[11px] text-gray-500">
                    <p v-if="p.material_necessario">
                        <strong class="text-gray-700">Material:</strong> {{ p.material_necessario }}
                    </p>
                    <p v-if="p.adaptacoes">
                        <strong class="text-gray-700">Adaptações:</strong> {{ p.adaptacoes }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Modal Criar / Editar Plano Estruturado -->
        <div
            v-if="modalPlanoAberto"
            class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4 overflow-y-auto"
        >
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl my-8 max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center pb-3 border-b border-gray-100">
                    <h3 class="font-display font-bold text-lg text-obsidian">
                        {{ planoEmEdicaoId ? 'Editar Plano Técnico Estruturado' : 'Novo Plano Técnico Estruturado' }}
                    </h3>
                    <button
                        type="button"
                        @click="fecharModal"
                        class="text-gray-400 hover:text-obsidian text-xl font-bold cursor-pointer"
                    >
                        ×
                    </button>
                </div>

                <form @submit.prevent="submeterPlano" class="mt-4 space-y-4 text-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-gray-600 mb-1">Título da Sessão *</label>
                            <input
                                type="text"
                                v-model="formPlano.titulo"
                                required
                                placeholder="Ex.: Heian Shodan — Base, Ritmo & Bunkai"
                                class="w-full px-3 py-2 rounded-xl border border-gray-300"
                            >
                            <p v-if="formPlano.errors.titulo" class="text-xs text-crimson mt-1">
                                {{ formPlano.errors.titulo }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Nível / Cintos</label>
                            <input
                                type="text"
                                v-model="formPlano.nivel_graduacao"
                                placeholder="Ex.: Branco a Laranja"
                                class="w-full px-3 py-2 rounded-xl border border-gray-300"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Escalão</label>
                            <select v-model="formPlano.escalao" class="w-full px-3 py-2 rounded-xl border border-gray-300">
                                <option>Infantil (4-6)</option>
                                <option>Jovem (7-13)</option>
                                <option>Adultos (+14)</option>
                                <option>Competição</option>
                                <option>Escolas / ATL</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Duração</label>
                            <select v-model="formPlano.duracao_min" class="w-full px-3 py-2 rounded-xl border border-gray-300">
                                <option :value="30">30 min</option>
                                <option :value="45">45 min</option>
                                <option :value="60">60 min</option>
                                <option :value="90">90 min</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Foco</label>
                            <select v-model="formPlano.foco" class="w-full px-3 py-2 rounded-xl border border-gray-300">
                                <option>Kihon</option>
                                <option>Kata</option>
                                <option>Kumite</option>
                                <option>Psicomotricidade</option>
                                <option>Preparação Física</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Intensidade</label>
                            <select v-model="formPlano.intensidade" class="w-full px-3 py-2 rounded-xl border border-gray-300">
                                <option>Baixa</option>
                                <option>Moderada</option>
                                <option>Alta</option>
                                <option>Variável</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Objetivo Principal</label>
                            <input
                                type="text"
                                v-model="formPlano.objetivo_principal"
                                placeholder="Ex.: Consolidar zenkutsu-dachi e coordenação de quadril"
                                class="w-full px-3 py-2 rounded-xl border border-gray-300"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Material Necessário</label>
                            <input
                                type="text"
                                v-model="formPlano.material_necessario"
                                placeholder="Ex.: Tatami, PAOs, cones"
                                class="w-full px-3 py-2 rounded-xl border border-gray-300"
                            >
                        </div>
                    </div>

                    <!-- Alternar entre Blocos Estruturados e Texto Livre -->
                    <div class="flex items-center justify-between pt-1">
                        <span class="text-xs font-bold text-obsidian">Estrutura da Sessão</span>
                        <div class="flex items-center gap-2 text-xs">
                            <button
                                type="button"
                                @click="usarBlocosEstruturados = true"
                                :class="usarBlocosEstruturados ? 'bg-obsidian text-white' : 'bg-gray-100 text-gray-600'"
                                class="px-3 py-1 rounded-lg font-bold cursor-pointer"
                            >
                                Blocos Cronológicos
                            </button>
                            <button
                                type="button"
                                @click="usarBlocosEstruturados = false"
                                :class="!usarBlocosEstruturados ? 'bg-obsidian text-white' : 'bg-gray-100 text-gray-600'"
                                class="px-3 py-1 rounded-lg font-bold cursor-pointer"
                            >
                                Texto Livre
                            </button>
                        </div>
                    </div>

                    <template v-if="usarBlocosEstruturados">
                        <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 space-y-3">
                            <div class="flex items-center justify-between text-xs">
                                <span
                                    :class="somaMinutosBlocos === Number(formPlano.duracao_min)
                                        ? 'text-emerald-700 font-bold'
                                        : 'text-amber-700 font-bold'"
                                >
                                    Total nos blocos: {{ somaMinutosBlocos }} min / {{ formPlano.duracao_min }} min previstos
                                </span>
                                <button
                                    type="button"
                                    @click="adicionarBloco"
                                    class="px-2.5 py-1 rounded-lg bg-white border border-gray-300 text-obsidian font-bold hover:bg-gray-100 cursor-pointer"
                                >
                                    + Adicionar Bloco
                                </button>
                            </div>

                            <div
                                v-for="(bloco, idx) in formPlano.blocos"
                                :key="idx"
                                class="p-3 rounded-xl bg-white border border-gray-200 space-y-2"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <input
                                        type="text"
                                        v-model="bloco.fase"
                                        required
                                        placeholder="Nome do bloco (ex.: Kihon)"
                                        class="flex-1 min-w-[150px] px-2.5 py-1.5 rounded-lg border border-gray-300 text-xs font-bold"
                                    >
                                    <div class="flex items-center gap-1.5">
                                        <input
                                            type="number"
                                            v-model.number="bloco.duracao"
                                            min="1"
                                            max="180"
                                            required
                                            class="w-16 px-2 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-center"
                                        >
                                        <span class="text-xs text-gray-500">min</span>
                                        <select
                                            v-model="bloco.intensidade"
                                            class="px-2 py-1.5 rounded-lg border border-gray-300 text-xs"
                                        >
                                            <option>Baixa</option>
                                            <option>Moderada</option>
                                            <option>Alta</option>
                                        </select>
                                        <button
                                            type="button"
                                            :disabled="idx === 0"
                                            @click="moverBloco(idx, 'up')"
                                            class="px-1.5 py-1 rounded border border-gray-200 text-xs disabled:opacity-30 cursor-pointer"
                                        >
                                            ↑
                                        </button>
                                        <button
                                            type="button"
                                            :disabled="idx === formPlano.blocos.length - 1"
                                            @click="moverBloco(idx, 'down')"
                                            class="px-1.5 py-1 rounded border border-gray-200 text-xs disabled:opacity-30 cursor-pointer"
                                        >
                                            ↓
                                        </button>
                                        <button
                                            type="button"
                                            :disabled="formPlano.blocos.length <= 1"
                                            @click="removerBloco(idx)"
                                            class="px-1.5 py-1 text-xs text-gray-400 hover:text-crimson font-bold disabled:opacity-30 cursor-pointer"
                                        >
                                            ✕
                                        </button>
                                    </div>
                                </div>

                                <textarea
                                    v-model="bloco.descricao"
                                    rows="2"
                                    required
                                    placeholder="Exercícios, repetições, pontos técnicos chave..."
                                    class="w-full px-2.5 py-1.5 rounded-lg border border-gray-300 text-xs"
                                ></textarea>
                            </div>
                        </div>
                    </template>

                    <div v-else>
                        <textarea
                            v-model="formPlano.conteudo"
                            rows="5"
                            required
                            placeholder="1. Aquecimento...
2. Parte Principal...
3. Retorno à calma..."
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs"
                        ></textarea>
                        <p v-if="formPlano.errors.conteudo" class="text-xs text-crimson mt-1">
                            {{ formPlano.errors.conteudo }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Adaptações / Progressão & Regressão</label>
                        <textarea
                            v-model="formPlano.adaptacoes"
                            rows="2"
                            placeholder="Como adaptar para iniciantes, cintos avançados ou atletas de competição..."
                            class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                        <button
                            type="button"
                            @click="fecharModal"
                            class="px-4 py-2 rounded-xl border border-gray-300 text-xs font-bold cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="formPlano.processing"
                            class="px-5 py-2 rounded-xl bg-obsidian text-white text-xs font-display font-bold hover:bg-crimson cursor-pointer"
                        >
                            {{ planoEmEdicaoId ? 'Guardar Alterações' : 'Guardar Plano' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</template>