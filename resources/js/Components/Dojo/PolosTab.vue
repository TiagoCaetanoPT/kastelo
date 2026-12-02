<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    polos: { type: Array, default: () => [] },
    alunos: { type: Array, default: () => [] },
});

const { mostrarFeedback } = useToast();

const modalAberto = ref(false);
const editandoId = ref(null);
const pesquisa = ref('');
const filtroEstado = ref('todos'); // 'todos' | 'ativos' | 'inativos'

const form = useForm({
    nome: '',
    morada: '',
    codigo_postal: '',
    localidade: 'Leiria',
    maps_url: '',
    horario_resumo: '',
    ativo: true,
    ordem: 1,
});

// Contagem de praticantes ativos por polo
const contagemPorPolo = computed(() => {
    const mapa = {};
    props.alunos.forEach((a) => {
        if (a.polo_id) {
            mapa[a.polo_id] = (mapa[a.polo_id] || 0) + 1;
        }
    });
    return mapa;
});

const polosFiltrados = computed(() => {
    const termo = pesquisa.value.toLowerCase().trim();
    return [...props.polos]
        .sort((a, b) => (a.ordem || 99) - (b.ordem || 99))
        .filter((p) => {
            const matchEstado =
                filtroEstado.value === 'todos' ||
                (filtroEstado.value === 'ativos' && p.ativo) ||
                (filtroEstado.value === 'inativos' && !p.ativo);

            const matchTexto =
                !termo ||
                p.nome?.toLowerCase().includes(termo) ||
                p.morada?.toLowerCase().includes(termo) ||
                p.localidade?.toLowerCase().includes(termo);

            return matchEstado && matchTexto;
        });
});

function abrirModalNovo() {
    editandoId.value = null;
    form.reset();
    form.clearErrors();
    form.localidade = 'Leiria';
    form.ativo = true;
    form.ordem = (props.polos?.length || 0) + 1;
    modalAberto.value = true;
}

function abrirModalEditar(polo) {
    editandoId.value = polo.id;
    form.clearErrors();
    form.nome = polo.nome ?? '';
    form.morada = polo.morada ?? '';
    form.codigo_postal = polo.codigo_postal ?? '';
    form.localidade = polo.localidade ?? 'Leiria';
    form.maps_url = polo.maps_url ?? '';
    form.horario_resumo = polo.horario_resumo ?? '';
    form.ativo = Boolean(polo.ativo);
    form.ordem = polo.ordem ?? 1;
    modalAberto.value = true;
}

function fecharModal() {
    modalAberto.value = false;
    editandoId.value = null;
}

function guardar() {
    if (editandoId.value) {
        form.transform((data) => ({ ...data, _method: 'PUT' }))
            .post(route('polos.update', editandoId.value), {
                preserveScroll: true,
                onSuccess: () => {
                    mostrarFeedback('Local de treino atualizado!');
                    fecharModal();
                },
            });
    } else {
        form.post(route('polos.store'), {
            preserveScroll: true,
            onSuccess: () => {
                mostrarFeedback('Novo local de treino adicionado!');
                fecharModal();
            },
        });
    }
}

function alternarEstadoRapido(polo) {
    router.post(
        route('polos.update', polo.id),
        {
            _method: 'PUT',
            nome: polo.nome,
            morada: polo.morada,
            codigo_postal: polo.codigo_postal,
            localidade: polo.localidade,
            maps_url: polo.maps_url,
            horario_resumo: polo.horario_resumo,
            ordem: polo.ordem,
            ativo: !polo.ativo,
        },
        {
            preserveScroll: true,
            onSuccess: () =>
                mostrarFeedback(
                    !polo.ativo ? `${polo.nome} ativado.` : `${polo.nome} desativado.`
                ),
        }
    );
}

function eliminar(polo) {
    const total = contagemPorPolo.value[polo.id] || 0;
    if (total > 0) {
        alert(
            `Não é possível eliminar "${polo.nome}" porque tem ${total} praticante(s) associado(s). Desative o polo em vez de o eliminar.`
        );
        return;
    }

    if (!confirm(`Tem a certeza que pretende eliminar definitivamente o local "${polo.nome}"?`)) return;

    router.delete(route('polos.destroy', polo.id), {
        preserveScroll: true,
        onSuccess: () => mostrarFeedback('Local de treino removido.'),
    });
}
</script>

<template>
    <div class="space-y-6">
        <!-- Cabeçalho & Barra de Ferramentas -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="font-display font-bold text-lg text-obsidian">
                            Locais de Treino (Polos)
                        </h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-gray-100 text-obsidian text-xs font-bold">
                            {{ polos.length }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Gira os dojos e espaços parceiros. As alterações refletem-se no site público, inscrições e chamadas.
                    </p>
                </div>

                <button @click="abrirModalNovo" type="button"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-xs shadow-xs transition cursor-pointer">
                    <span>+ Novo Local de Treino</span>
                </button>
            </div>

            <!-- Pesquisa e Filtros -->
            <div class="flex flex-col sm:flex-row gap-3 pt-1">
                <input v-model="pesquisa" type="text"
                    placeholder="Pesquisar por nome, morada ou localidade..."
                    class="flex-1 px-3.5 py-2 rounded-xl border border-gray-300 text-xs focus:border-obsidian focus:outline-none">

                <div class="inline-flex rounded-xl bg-gray-100 p-1 text-xs font-bold">
                    <button type="button" @click="filtroEstado = 'todos'"
                        :class="filtroEstado === 'todos' ? 'bg-white text-obsidian shadow-2xs' : 'text-gray-500 hover:text-obsidian'"
                        class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                        Todos
                    </button>
                    <button type="button" @click="filtroEstado = 'ativos'"
                        :class="filtroEstado === 'ativos' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-gray-500 hover:text-obsidian'"
                        class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                        Ativos
                    </button>
                    <button type="button" @click="filtroEstado = 'inativos'"
                        :class="filtroEstado === 'inativos' ? 'bg-white text-gray-700 shadow-2xs' : 'text-gray-500 hover:text-obsidian'"
                        class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                        Inativos
                    </button>
                </div>
            </div>
        </div>

        <!-- Estado Vazio -->
        <div v-if="!polosFiltrados.length"
            class="bg-white rounded-2xl border border-gray-200 p-12 text-center space-y-3">
            <p class="font-display font-bold text-base text-obsidian">Nenhum local de treino encontrado</p>
            <p class="text-xs text-gray-500 max-w-md mx-auto">
                Ajuste os filtros de pesquisa ou crie um novo polo para começar a associar praticantes e horários.
            </p>
            <button @click="abrirModalNovo" type="button"
                class="mt-2 px-4 py-2 rounded-xl bg-obsidian text-white text-xs font-bold cursor-pointer">
                + Criar Primeiro Polo
            </button>
        </div>

        <!-- Grelha de Cartões de Polos -->
        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div v-for="polo in polosFiltrados" :key="polo.id"
                :class="!polo.ativo ? 'opacity-70 bg-gray-50/70' : 'bg-white'"
                class="rounded-2xl border border-gray-200 p-5 shadow-xs hover:border-obsidian/30 transition flex flex-col justify-between gap-4">
                
                <div class="space-y-3">
                    <!-- Topo do Cartão -->
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-gray-100 text-gray-600 font-display font-bold text-[10px]">
                                    Ordem #{{ polo.ordem }}
                                </span>
                                <span :class="polo.ativo ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-gray-100 text-gray-500 border-gray-200'"
                                    class="px-2 py-0.5 rounded-md border text-[10px] font-bold">
                                    {{ polo.ativo ? '● Visível no Site' : '○ Oculto / Inativo' }}
                                </span>
                            </div>
                            <h3 class="font-display font-bold text-base text-obsidian mt-2">
                                {{ polo.nome }}
                            </h3>
                        </div>

                        <!-- Badge de Atletas Inscritos -->
                        <div class="text-right shrink-0 bg-offwhite px-3 py-1.5 rounded-xl border border-gray-200/80">
                            <span class="block font-display font-bold text-base text-obsidian leading-none">
                                {{ contagemPorPolo[polo.id] || 0 }}
                            </span>
                            <span class="text-[10px] font-semibold text-gray-500">atletas</span>
                        </div>
                    </div>

                    <!-- Detalhes de Morada & Horário -->
                    <div class="space-y-1.5 text-xs text-gray-600 pt-1">
                        <p class="flex items-start gap-2">
                            <span class="text-crimson shrink-0">📍</span>
                            <span>
                                {{ polo.morada || 'Morada não definida' }}
                                <span v-if="polo.codigo_postal || polo.localidade" class="text-gray-400">
                                    • {{ [polo.codigo_postal, polo.localidade].filter(Boolean).join(' ') }}
                                </span>
                            </span>
                        </p>
                        <p class="flex items-start gap-2">
                            <span class="text-stoneGold shrink-0">🕒</span>
                            <span class="font-medium text-obsidian">
                                {{ polo.horario_resumo || 'Horário por definir' }}
                            </span>
                        </p>
                    </div>
                </div>

                <!-- Rodapé de Ações -->
                <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2">
                        <button @click="alternarEstadoRapido(polo)" type="button"
                            class="px-2.5 py-1.5 rounded-lg border border-gray-200 hover:bg-gray-100 text-gray-600 font-bold transition cursor-pointer">
                            {{ polo.ativo ? 'Desativar' : 'Ativar' }}
                        </button>
                        <a v-if="polo.maps_url" :href="polo.maps_url" target="_blank" rel="noopener noreferrer"
                            class="px-2.5 py-1.5 rounded-lg border border-gray-200 hover:bg-gray-100 text-obsidian font-bold transition">
                            Mapa ↗
                        </a>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button @click="abrirModalEditar(polo)" type="button"
                            class="px-3 py-1.5 rounded-lg bg-obsidian hover:bg-crimson text-white font-bold transition cursor-pointer">
                            Editar
                        </button>
                        <button @click="eliminar(polo)" type="button"
                            class="p-1.5 rounded-lg text-gray-400 hover:text-crimson hover:bg-red-50 transition cursor-pointer"
                            title="Eliminar local">
                            ✕
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Criação / Edição de Polo -->
        <div v-if="modalAberto" @click.self="fecharModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-obsidian/80 backdrop-blur-xs overflow-y-auto">
            <div class="relative w-full max-w-xl rounded-2xl bg-white text-obsidian shadow-2xl border border-gray-200 overflow-hidden my-8">
                <div class="px-6 py-4 bg-obsidian text-white flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-stoneGold">
                            Configuração de Espaço
                        </span>
                        <h3 class="font-display font-bold text-lg text-white">
                            {{ editandoId ? 'Editar Local de Treino' : 'Novo Local de Treino (Polo)' }}
                        </h3>
                    </div>
                    <button type="button" @click="fecharModal"
                        class="p-2 rounded-xl text-gray-400 hover:text-white hover:bg-white/10 cursor-pointer">
                        ✕
                    </button>
                </div>

                <form @submit.prevent="guardar" class="p-6 space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5">
                        <div class="sm:col-span-3">
                            <label class="block font-bold text-gray-700 mb-1">Nome do Polo / Local *</label>
                            <input v-model="form.nome" type="text" required placeholder="Ex: Leiria Centro (Andrinos)"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                            <p v-if="form.errors.nome" class="text-crimson mt-1 font-semibold">{{ form.errors.nome }}</p>
                        </div>

                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Ordem *</label>
                            <input v-model.number="form.ordem" type="number" min="1" required
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-center">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Morada / Pavilhão</label>
                        <input v-model="form.morada" type="text" placeholder="Ex: Centro Recreativo Andrinense, Rua..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                    </div>

                    <div class="grid grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Código Postal</label>
                            <input v-model="form.codigo_postal" type="text" placeholder="2400-000"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Localidade</label>
                            <input v-model="form.localidade" type="text" placeholder="Leiria"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Resumo de Horários (exibido no site)</label>
                        <input v-model="form.horario_resumo" type="text" placeholder="Ex: 4ª e 6ª Feira • 18:15 – 19:00"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Link Google Maps (URL)</label>
                        <input v-model="form.maps_url" type="url" placeholder="https://maps.google.com/..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                        <p v-if="form.errors.maps_url" class="text-crimson mt-1 font-semibold">{{ form.errors.maps_url }}</p>
                    </div>

                    <div class="pt-1">
                        <label class="inline-flex items-center gap-2.5 font-bold text-gray-700 cursor-pointer">
                            <input v-model="form.ativo" type="checkbox" class="rounded border-gray-300 text-crimson">
                            <span>Polo ativo (visível no site público e disponível para novas inscrições)</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                        <button type="button" @click="fecharModal"
                            class="px-4 py-2 rounded-xl border border-gray-300 font-bold text-gray-600 hover:text-obsidian cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="form.processing"
                            class="px-5 py-2.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold transition cursor-pointer">
                            {{ form.processing ? 'A guardar...' : (editandoId ? 'Guardar Alterações' : 'Criar Local de Treino') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>