<script setup>
import { ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    eventos: { type: Array, default: () => [] },
    alunos: { type: Array, default: () => [] },
    canTech: { type: Boolean, default: false },
});

const { mostrarFeedback } = useToast();

const eventoSelecionadoId = ref(props.eventos[0]?.id ?? null);
const modalNovoEvento = ref(false);
const modalConvocar = ref(false);
const filtroSelecao = ref('Competição'); // 'todos' | 'Competição' | 'aptos'
const alunosSelecionados = ref([]);
const provasPadrao = ref(['Kata', 'Kumite']);

const eventoAtivo = computed(() =>
    props.eventos.find((e) => e.id === eventoSelecionadoId.value) || props.eventos[0] || null
);

const formEvento = useForm({
    titulo: '',
    tipo: 'Competição',
    data_inicio: '',
    data_fim: '',
    hora_concentracao: '08:30',
    local: '',
    data_limite_resposta: '',
    valor_inscricao: 0,
    descricao: '',
});

function criarEvento() {
    formEvento.post(route('eventos.store'), {
        preserveScroll: true,
        onSuccess: () => {
            mostrarFeedback('Evento criado com sucesso!');
            modalNovoEvento.value = false;
            formEvento.reset();
        },
    });
}

const alunosDisponiveisParaConvocar = computed(() => {
    const jaConvocados = new Set((eventoAtivo.value?.convocatorias || []).map((c) => c.aluno_id));
    return props.alunos.filter((a) => {
        if (jaConvocados.has(a.id)) return false;
        if (filtroSelecao.value === 'Competição') return a.escalao === 'Competição';
        if (filtroSelecao.value === 'aptos') return Boolean(a.apto_exame);
        return true;
    });
});

function selecionarTodosFiltrados() {
    alunosSelecionados.value = alunosDisponiveisParaConvocar.value.map((a) => a.id);
}

function enviarConvocatorias() {
    if (!eventoAtivo.value || !alunosSelecionados.value.length) return;

    router.post(
        route('eventos.convocar', eventoAtivo.value.id),
        {
            aluno_ids: alunosSelecionados.value,
            provas_padrao: eventoAtivo.value.tipo === 'Competição' ? provasPadrao.value : [],
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                mostrarFeedback(`${alunosSelecionados.value.length} atleta(s) convocado(s)!`);
                alunosSelecionados.value = [];
                modalConvocar.value = false;
            },
        }
    );
}

function atualizarLinha(conv, campo, valor) {
    router.patch(
        route('convocatorias.update', conv.id),
        { [campo]: valor },
        {
            preserveScroll: true,
            onSuccess: () => mostrarFeedback('Atualizado!'),
        }
    );
}

function alternarEstadoEvento(evento, novoEstado) {
    router.put(
        route('eventos.update', evento.id),
        { estado: novoEstado },
        {
            preserveScroll: true,
            onSuccess: () => mostrarFeedback(`Evento marcado como ${novoEstado}.`),
        }
    );
}

const statsEvento = computed(() => {
    const lista = eventoAtivo.value?.convocatorias || [];
    return {
        total: lista.length,
        confirmados: lista.filter((c) => c.estado === 'Confirmado').length,
        pendentes: lista.filter((c) => c.estado === 'Pendente').length,
        recusados: lista.filter((c) => c.estado === 'Recusado').length,
    };
});
</script>

<template>
    <div class="space-y-6">
        <!-- Barra Superior -->
        <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-gray-200 shadow-2xs">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-widest text-crimson">Época 2026 / 2027</span>
                <h2 class="font-display font-bold text-lg text-obsidian">Competições, Estágios & Convocatórias</h2>
            </div>

            <button type="button" @click="modalNovoEvento = true"
                class="px-4 py-2.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-xs transition cursor-pointer">
                + Novo Evento / Convocatória
            </button>
        </div>

        <div v-if="!eventos.length" class="bg-white p-10 rounded-2xl border border-gray-200 text-center space-y-2">
            <p class="font-display font-bold text-base text-obsidian">Ainda não existem eventos criados</p>
            <p class="text-xs text-gray-500">Crie uma competição, estágio ou exame para convocar atletas e recolher confirmações no portal.</p>
        </div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Lista Lateral de Eventos -->
            <div class="lg:col-span-4 space-y-2.5">
                <button
                    v-for="ev in eventos"
                    :key="ev.id"
                    type="button"
                    @click="eventoSelecionadoId = ev.id"
                    :class="eventoAtivo?.id === ev.id
                        ? 'bg-obsidian text-white border-obsidian shadow-md'
                        : 'bg-white text-obsidian border-gray-200 hover:border-gray-300'"
                    class="w-full text-left p-4 rounded-2xl border transition cursor-pointer space-y-1.5"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                            :class="eventoAtivo?.id === ev.id ? 'bg-crimson text-white' : 'bg-gray-100 text-gray-700'">
                            {{ ev.tipo }}
                        </span>
                        <span class="text-[10px] font-bold"
                            :class="ev.estado === 'Aberto' ? 'text-emerald-500' : 'text-gray-400'">
                            ● {{ ev.estado }}
                        </span>
                    </div>
                    <h3 class="font-display font-bold text-sm leading-snug">{{ ev.titulo }}</h3>
                    <p class="text-[11px]" :class="eventoAtivo?.id === ev.id ? 'text-gray-300' : 'text-gray-500'">
                        📅 {{ new Date(ev.data_inicio).toLocaleDateString('pt-PT') }} • 📍 {{ ev.local }}
                    </p>
                </button>
            </div>

            <!-- Detalhe e Gestão do Evento Selecionado -->
            <div v-if="eventoAtivo" class="lg:col-span-8 space-y-4">
                <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-2xs space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded bg-obsidian text-stoneGold text-[10px] font-bold uppercase">
                                    {{ eventoAtivo.tipo }}
                                </span>
                                <span v-if="Number(eventoAtivo.valor_inscricao) > 0"
                                    class="px-2.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                    Taxa: {{ Number(eventoAtivo.valor_inscricao).toFixed(2) }} €
                                </span>
                            </div>
                            <h3 class="font-display font-bold text-xl text-obsidian mt-1">{{ eventoAtivo.titulo }}</h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                📅 {{ new Date(eventoAtivo.data_inicio).toLocaleDateString('pt-PT') }}
                                <span v-if="eventoAtivo.hora_concentracao"> às {{ eventoAtivo.hora_concentracao }}</span>
                                • 📍 {{ eventoAtivo.local }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="modalConvocar = true; alunosSelecionados = []"
                                class="px-3.5 py-2 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-bold text-xs transition cursor-pointer">
                                + Convocar Atletas
                            </button>

                            <a v-if="statsEvento.confirmados > 0"
                                :href="route('eventos.exportar-fnkp', eventoAtivo.id)"
                                class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs transition">
                                ↓ Excel FNK-P ({{ statsEvento.confirmados }})
                            </a>

                            <select :value="eventoAtivo.estado"
                                @change="alternarEstadoEvento(eventoAtivo, $event.target.value)"
                                class="px-3 py-2 rounded-xl border border-gray-300 text-xs font-bold text-obsidian bg-white">
                                <option value="Aberto">Inscrições Abertas</option>
                                <option value="Fechado">Inscrições Fechadas</option>
                                <option value="Concluído">Evento Concluído</option>
                            </select>
                        </div>
                    </div>

                    <!-- KPIs de Resposta -->
                    <div class="grid grid-cols-4 gap-2.5 text-center text-xs">
                        <div class="p-2.5 rounded-xl bg-offwhite border border-gray-200">
                            <span class="block text-[10px] font-bold uppercase text-gray-400">Convocados</span>
                            <span class="font-display font-bold text-base text-obsidian">{{ statsEvento.total }}</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200">
                            <span class="block text-[10px] font-bold uppercase text-emerald-700">Confirmados</span>
                            <span class="font-display font-bold text-base text-emerald-800">{{ statsEvento.confirmados }}</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200">
                            <span class="block text-[10px] font-bold uppercase text-amber-700">Aguardar</span>
                            <span class="font-display font-bold text-base text-amber-800">{{ statsEvento.pendentes }}</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-red-50 border border-red-200">
                            <span class="block text-[10px] font-bold uppercase text-crimson">Recusados</span>
                            <span class="font-display font-bold text-base text-crimson">{{ statsEvento.recusados }}</span>
                        </div>
                    </div>

                    <!-- Tabela de Convocados -->
                    <div v-if="!eventoAtivo.convocatorias?.length"
                        class="p-6 text-center rounded-xl border border-gray-200 bg-gray-50 text-xs text-gray-500">
                        Nenhum atleta convocado ainda. Clique em <strong>+ Convocar Atletas</strong> para enviar a convocatória.
                    </div>

                    <div v-else class="overflow-x-auto border border-gray-200 rounded-xl">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-50 border-b border-gray-200 text-[10px] font-bold uppercase text-gray-500">
                                <tr>
                                    <th class="px-3.5 py-2.5">Atleta / Escalão FNK-P</th>
                                    <th class="px-3 py-2.5">Estado</th>
                                    <th class="px-3 py-2.5">Peso / Cat.</th>
                                    <th class="px-3 py-2.5">Taxa</th>
                                    <th class="px-3 py-2.5">Resultado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="c in eventoAtivo.convocatorias" :key="c.id" class="hover:bg-gray-50">
                                    <td class="px-3.5 py-2.5">
                                        <span class="font-bold text-obsidian block">{{ c.aluno?.nome }}</span>
                                        <span class="text-[11px] text-gray-500">
                                            {{ c.aluno?.escalao_fnkp }} • {{ c.aluno?.graduacao }}
                                            <span v-if="c.provas?.length"> • {{ c.provas.join(' + ') }}</span>
                                        </span>
                                        <span v-if="c.observacoes_atleta" class="block text-[10px] text-blue-700 italic">
                                            "{{ c.observacoes_atleta }}"
                                        </span>
                                    </td>
                                    <td class="px-3.5 py-2.5">
                                        <select :value="c.estado"
                                            @change="atualizarLinha(c, 'estado', $event.target.value)"
                                            :class="{
                                                'bg-emerald-100 text-emerald-800': c.estado === 'Confirmado',
                                                'bg-amber-100 text-amber-800': c.estado === 'Pendente',
                                                'bg-red-100 text-crimson': c.estado === 'Recusado',
                                            }"
                                            class="px-2 py-1 rounded-lg font-bold text-[11px] border-0 cursor-pointer">
                                            <option value="Pendente">Pendente</option>
                                            <option value="Confirmado">Confirmado</option>
                                            <option value="Recusado">Recusado</option>
                                        </select>
                                    </td>
                                    <td class="px-3.5 py-2.5 space-y-1">
                                        <span v-if="c.peso_atual" class="block font-semibold text-obsidian">
                                            {{ Number(c.peso_atual).toFixed(1) }} kg
                                        </span>
                                        <input type="text"
                                            :value="c.categoria_peso || ''"
                                            @blur="atualizarLinha(c, 'categoria_peso', $event.target.value)"
                                            placeholder="Ex: -55 kg"
                                            class="w-20 px-2 py-1 rounded border border-gray-300 text-[11px]">
                                    </td>
                                    <td class="px-3.5 py-2.5">
                                        <input type="checkbox" :checked="c.taxa_paga"
                                            @change="atualizarLinha(c, 'taxa_paga', $event.target.checked)"
                                            class="rounded text-crimson focus:ring-crimson cursor-pointer">
                                    </td>
                                    <td class="px-3.5 py-2.5">
                                        <input type="text"
                                            :value="c.resultado_obtido || ''"
                                            @blur="atualizarLinha(c, 'resultado_obtido', $event.target.value)"
                                            placeholder="Ex: 1.º Lugar"
                                            class="w-28 px-2 py-1 rounded border border-gray-300 text-[11px]">
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: NOVO EVENTO -->
        <div v-if="modalNovoEvento" @click.self="modalNovoEvento = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-obsidian/70 backdrop-blur-xs">
            <form @submit.prevent="criarEvento"
                class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl border border-gray-200 space-y-4 text-xs">
                <h3 class="font-display font-bold text-lg text-obsidian">Criar Competição / Estágio</h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-gray-700 mb-1">Título do Evento *</label>
                        <input v-model="formEvento.titulo" type="text" required placeholder="Ex: Campeonato Regional Centro-Norte"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300">
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Tipo *</label>
                        <select v-model="formEvento.tipo" class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white">
                            <option value="Competição">Competição</option>
                            <option value="Estágio">Estágio</option>
                            <option value="Torneio Interno">Torneio Interno</option>
                            <option value="Exame">Exame</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Data *</label>
                        <input v-model="formEvento.data_inicio" type="date" required
                            class="w-full px-3 py-2 rounded-xl border border-gray-300">
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Concentração</label>
                        <input v-model="formEvento.hora_concentracao" type="time"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300">
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Taxa (€)</label>
                        <input v-model="formEvento.valor_inscricao" type="number" step="0.5" min="0"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Local / Pavilhão *</label>
                        <input v-model="formEvento.local" type="text" required placeholder="Ex: Pavilhão Municipal da Maia"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300">
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Prazo Confirmação</label>
                        <input v-model="formEvento.data_limite_resposta" type="date"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 mb-1">Informações / Equipamento Obrigatório</label>
                    <textarea v-model="formEvento.descricao" rows="2" placeholder="Ex: Levar cinto vermelho/azul, proteções WKF e licença desportiva..."
                        class="w-full px-3 py-2 rounded-xl border border-gray-300"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" @click="modalNovoEvento = false"
                        class="px-4 py-2 rounded-xl border border-gray-300 font-bold text-gray-600 cursor-pointer">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="formEvento.processing"
                        class="px-4 py-2 rounded-xl bg-crimson text-white font-bold cursor-pointer">
                        Guardar Evento
                    </button>
                </div>
            </form>
        </div>

        <!-- MODAL: CONVOCAR ATLETAS -->
        <div v-if="modalConvocar && eventoAtivo" @click.self="modalConvocar = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-obsidian/70 backdrop-blur-xs">
            <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl border border-gray-200 space-y-4 text-xs">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-bold text-lg text-obsidian">Convocar Atletas — {{ eventoAtivo.titulo }}</h3>
                    <button type="button" @click="modalConvocar = false" class="text-gray-400 hover:text-obsidian font-bold">✕</button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 bg-offwhite p-3 rounded-xl border border-gray-200">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-gray-600">Filtrar:</span>
                        <select v-model="filtroSelecao" class="px-2.5 py-1.5 rounded-lg border border-gray-300 bg-white font-semibold">
                            <option value="Competição">Turma Competição</option>
                            <option value="aptos">Aptos para Exame</option>
                            <option value="todos">Todos os Ativos</option>
                        </select>
                    </div>
                    <button type="button" @click="selecionarTodosFiltrados"
                        class="px-3 py-1.5 rounded-lg bg-obsidian text-white font-bold cursor-pointer">
                        Selecionar Todos ({{ alunosDisponiveisParaConvocar.length }})
                    </button>
                </div>

                <div class="max-h-64 overflow-y-auto divide-y divide-gray-100 border border-gray-200 rounded-xl">
                    <label v-for="al in alunosDisponiveisParaConvocar" :key="al.id"
                        class="flex items-center justify-between p-3 hover:bg-gray-50 cursor-pointer">
                        <div class="flex items-center gap-2.5">
                            <input type="checkbox" :value="al.id" v-model="alunosSelecionados"
                                class="rounded text-crimson focus:ring-crimson">
                            <div>
                                <span class="font-bold text-obsidian block">{{ al.nome }}</span>
                                <span class="text-[11px] text-gray-500">{{ al.polo }} • {{ al.graduacao }} • FNK-P: {{ al.escalao_fnkp }}</span>
                            </div>
                        </div>
                    </label>
                    <div v-if="!alunosDisponiveisParaConvocar.length" class="p-6 text-center text-gray-500">
                        Todos os atletas deste filtro já foram convocados.
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" @click="modalConvocar = false"
                        class="px-4 py-2 rounded-xl border border-gray-300 font-bold text-gray-600 cursor-pointer">
                        Cancelar
                    </button>
                    <button type="button" @click="enviarConvocatorias" :disabled="!alunosSelecionados.length"
                        class="px-4 py-2 rounded-xl bg-crimson disabled:opacity-50 text-white font-bold cursor-pointer">
                        Enviar Convocatória ({{ alunosSelecionados.length }})
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>