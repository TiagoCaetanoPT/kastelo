<script setup>
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';
import FotoPreviewModal from '@/Components/Dojo/FotoPreviewModal.vue';

const props = defineProps({
    alunos: { type: Array, default: () => [] },
    polos: { type: Array, default: () => [] },
});

const emit = defineEmits(['novo-aluno', 'editar-aluno', 'abrir-aluno', 'aluno-desativado']);
const { mostrarFeedback } = useToast();

const pesquisa = ref(sessionStorage.getItem('kastelo_crm_pesquisa') || '');
const filtroPolo = ref(sessionStorage.getItem('kastelo_crm_polo') || 'Todos');
const filtroFinanceiro = ref(sessionStorage.getItem('kastelo_crm_financeiro') || 'Todos');
const filtroEscalao = ref(sessionStorage.getItem('kastelo_crm_escalao') || 'Todos');
const filtroExame = ref('todos'); // 'todos' | 'aptos' | 'agendados'

const fotoAmpliada = ref(null);

watch(pesquisa, (val) => sessionStorage.setItem('kastelo_crm_pesquisa', val));
watch(filtroPolo, (val) => sessionStorage.setItem('kastelo_crm_polo', val));
watch(filtroFinanceiro, (val) => sessionStorage.setItem('kastelo_crm_financeiro', val));
watch(filtroEscalao, (val) => sessionStorage.setItem('kastelo_crm_escalao', val));

const temFiltrosAtivos = computed(() =>
    pesquisa.value.trim() !== '' ||
    filtroPolo.value !== 'Todos' ||
    filtroFinanceiro.value !== 'Todos' ||
    filtroEscalao.value !== 'Todos'
);

function abrirFotoAmpliada(aluno) {
    if (!aluno?.foto_url) return;
    fotoAmpliada.value = {
        url: aluno.foto_url,
        nome: aluno.nome,
        subtitulo: `${aluno.polo || ''} • ${aluno.escalao || ''} • ${aluno.graduacao || ''}`,
    };
}

function limparFiltros() {
    pesquisa.value = '';
    filtroPolo.value = 'Todos';
    filtroFinanceiro.value = 'Todos';
    filtroEscalao.value = 'Todos';
}

const baseSemFiltroFinanceiro = computed(() => {
    const termo = pesquisa.value.toLowerCase().trim();
    return props.alunos.filter((a) => {
        const matchTexto = !termo
            || a.nome?.toLowerCase().includes(termo)
            || a.telefone?.includes(termo)
            || a.nif?.includes(termo)
            || a.encarregado?.toLowerCase().includes(termo);

        const matchPolo = filtroPolo.value === 'Todos' || a.polo === filtroPolo.value;
        const matchEscalao = filtroEscalao.value === 'Todos' || a.escalao === filtroEscalao.value;

        return matchTexto && matchPolo && matchEscalao;
    });
});

const contadoresFin = computed(() => ({
    Todos: baseSemFiltroFinanceiro.value.length,
    Pago: baseSemFiltroFinanceiro.value.filter((a) => a.mensalidade_estado === 'Pago').length,
    Pendente: baseSemFiltroFinanceiro.value.filter((a) => a.mensalidade_estado === 'Pendente').length,
    Isento: baseSemFiltroFinanceiro.value.filter((a) => a.mensalidade_estado === 'Isento').length,
}));

const alunosFiltrados = computed(() => {
    if (filtroFinanceiro.value === 'Todos') return baseSemFiltroFinanceiro.value;
    if (filtroExame.value === 'aptos' && !a.apto_exame) return false;
    if (filtroExame.value === 'agendados' && !a.proximo_exame_previsto) return false;
    return baseSemFiltroFinanceiro.value.filter((a) => a.mensalidade_estado === filtroFinanceiro.value);
});

function iniciais(nome) {
    if (!nome) return 'AT';
    const partes = nome.trim().split(/\s+/);
    if (partes.length === 1) return partes[0].slice(0, 2).toUpperCase();
    return (partes[0][0] + partes[partes.length - 1][0]).toUpperCase();
}

function corCinto(aluno) {
    if (aluno.graduacao_relacao?.cor_hex) return aluno.graduacao_relacao.cor_hex;
    const g = (aluno.graduacao || '').toLowerCase();
    if (g.includes('amarelo')) return '#FACC15';
    if (g.includes('laranja')) return '#F97316';
    if (g.includes('verde')) return '#16A34A';
    if (g.includes('azul')) return '#2563EB';
    if (g.includes('roxo')) return '#7C3AED';
    if (g.includes('castanho')) return '#78350F';
    if (g.includes('negro')) return '#0F172A';
    return '#F8FAFC';
}

function valorEmFalta(aluno) {
    if (aluno.isento_mensalidade || aluno.mensalidade_estado === 'Isento') return 0;
    const acumulada = Number(aluno.divida_acumulada || 0);
    if (acumulada > 0) return acumulada;
    if (aluno.mensalidade_estado === 'Pendente') return Number(aluno.mensalidade_valor || 0);
    return 0;
}

function formatarMoeda(valor) {
    return `${Number(valor || 0).toFixed(2).replace('.', ',')} €`;
}

function desativarAluno(aluno) {
    if (!confirm(`Mover ${aluno.nome} para o arquivo de ex-alunos?`)) return;
    router.patch(route('alunos.destroy', aluno.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            emit('aluno-desativado', aluno.id);
            mostrarFeedback(`${aluno.nome} movido para ex-alunos.`);
        },
    });
}
</script>

<template>
    <div class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
        <!-- Cabeçalho & Filtros -->
        <div class="p-5 border-b border-gray-100 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="font-display font-bold text-lg text-obsidian">Praticantes</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-gray-100 text-obsidian text-xs font-bold">
                            {{ alunosFiltrados.length }}<span v-if="alunosFiltrados.length !== alunos.length"
                                class="text-gray-400 font-normal"> / {{ alunos.length }}</span>
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Clique num praticante para consultar a Ficha 360º.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <button v-if="temFiltrosAtivos" @click="limparFiltros" type="button"
                        class="px-3 py-2 rounded-xl border border-gray-300 hover:bg-gray-50 text-gray-600 text-xs font-bold transition cursor-pointer">
                        Limpar filtros
                    </button>
                    <button @click="$emit('novo-aluno')" type="button"
                        class="px-4 py-2 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-xs shadow-xs transition cursor-pointer">
                        + Novo Praticante
                    </button>
                </div>
            </div>

            <!-- Barra de Pesquisa e Seletores -->
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-6 relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs">🔍</span>
                    <input type="text" v-model="pesquisa"
                        placeholder="Pesquisar por nome, telemóvel, NIF ou encarregado..."
                        class="w-full pl-9 pr-8 py-2.5 rounded-xl border border-gray-300 text-xs focus:border-obsidian focus:outline-none">
                    <button v-if="pesquisa" @click="pesquisa = ''" type="button"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-obsidian text-xs cursor-pointer">
                        ✕
                    </button>
                </div>

                
                <div class="sm:col-span-3">
                    <select v-model="filtroPolo"
                        class="w-full px-3 py-2.5 rounded-xl border border-gray-300 bg-white text-xs font-medium focus:border-obsidian focus:outline-none">
                        <option value="Todos">Todos os Polos</option>
                        <option v-for="p in polos.filter(x => x.ativo)" :key="p.id" :value="p.nome">{{ p.nome }}
                        </option>
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <select v-model="filtroEscalao"
                        class="w-full px-3 py-2.5 rounded-xl border border-gray-300 bg-white text-xs font-medium focus:border-obsidian focus:outline-none">
                        <option value="Todos">Todos os Escalões</option>
                        <option value="Infantil (4-6)">Infantil (3-6)</option>
                        <option value="Jovem (7-13)">Jovem (7-13)</option>
                        <option value="Adultos (+14)">Adultos (+14)</option>
                        <option value="Competição">Competição</option>
                        <option value="Escolas / ATL">Escolas / ATL</option>
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <select v-model="filtroExame"
                        class="w-full px-3 py-2.5 rounded-xl border border-gray-300 bg-white text-xs font-medium focus:border-obsidian focus:outline-none">
                        <option value="todos">Exames: Todos os Alunos</option>
                        <option value="aptos">★ Aptos para Exame</option>
                        <option value="agendados">📅 Com Exame Previsto</option>
                    </select>
                </div>
            </div>

            <!-- Pills Rápidas de Estado Financeiro -->
            <div class="flex flex-wrap items-center gap-2 pt-0.5">
                <button type="button" @click="filtroFinanceiro = 'Todos'"
                    :class="filtroFinanceiro === 'Todos' ? 'bg-obsidian text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200/70'"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5">
                    <span>Todos</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px]"
                        :class="filtroFinanceiro === 'Todos' ? 'bg-white/20 text-white' : 'bg-white text-gray-600'">
                        {{ contadoresFin.Todos }}
                    </span>
                </button>

                <button type="button" @click="filtroFinanceiro = 'Pago'"
                    :class="filtroFinanceiro === 'Pago' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100'"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5">
                    <span>Regularizados</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px]"
                        :class="filtroFinanceiro === 'Pago' ? 'bg-white/20 text-white' : 'bg-white text-emerald-800'">
                        {{ contadoresFin.Pago }}
                    </span>
                </button>

                <button type="button" @click="filtroFinanceiro = 'Pendente'"
                    :class="filtroFinanceiro === 'Pendente' ? 'bg-crimson text-white' : 'bg-red-50 text-crimson hover:bg-red-100'"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5">
                    <span>Por Pagar</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px]"
                        :class="filtroFinanceiro === 'Pendente' ? 'bg-white/20 text-white' : 'bg-white text-crimson'">
                        {{ contadoresFin.Pendente }}
                    </span>
                </button>

                <button type="button" @click="filtroFinanceiro = 'Isento'"
                    :class="filtroFinanceiro === 'Isento' ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-800 hover:bg-blue-100'"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5">
                    <span>Isentos</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px]"
                        :class="filtroFinanceiro === 'Isento' ? 'bg-white/20 text-white' : 'bg-white text-blue-800'">
                        {{ contadoresFin.Isento }}
                    </span>
                </button>
            </div>
        </div>

        <!-- Estado Vazio -->
        <div v-if="!alunosFiltrados.length" class="p-12 text-center space-y-3">
            <p class="font-display font-bold text-base text-obsidian">Nenhum praticante encontrado</p>
            <p class="text-xs text-gray-500 max-w-md mx-auto">
                Ajuste os filtros ou a pesquisa para visualizar os praticantes.
            </p>
            <button v-if="temFiltrosAtivos" @click="limparFiltros" type="button"
                class="px-4 py-2 rounded-xl bg-obsidian text-white text-xs font-bold cursor-pointer">
                Repor Filtros
            </button>
        </div>

        <template v-else>
            <!-- VISTA DESKTOP -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr
                            class="bg-gray-50/80 border-b border-gray-200 text-gray-500 uppercase text-[10px] font-bold tracking-wider">
                            <th class="py-3 px-4">Praticante</th>
                            <th class="py-3 px-4">Polo & Graduação</th>
                            <th class="py-3 px-4">Situação de Quotas</th>
                            <th class="py-3 px-4 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="a in alunosFiltrados" :key="a.id" @click="$emit('abrir-aluno', a.id)"
                            class="group hover:bg-offwhite/80 transition cursor-pointer">

                            <!-- Avatar + Nome + NIF -->
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div
                                        @click.stop="a.foto_url ? abrirFotoAmpliada(a) : $emit('abrir-aluno', a.id)"
                                        :title="a.foto_url ? 'Clique para ampliar fotografia' : ''"
                                        :class="a.foto_url ? 'cursor-zoom-in ring-offset-1 hover:ring-2 hover:ring-crimson' : ''"
                                        class="relative w-10 h-10 rounded-xl bg-obsidian text-white font-display font-bold text-xs flex items-center justify-center shrink-0 overflow-hidden border border-gray-200 transition"
                                    >
                                        <img
                                            v-if="a.foto_url"
                                            :src="a.foto_url"
                                            :alt="a.nome"
                                            class="w-full h-full object-cover"
                                        />
                                        <span v-else>{{ iniciais(a.nome) }}</span>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <p
                                                class="font-bold text-obsidian text-sm group-hover:text-crimson transition">
                                                {{ a.nome }}
                                            </p>
                                        </div>
                                        <p v-if="a.encarregado" class="text-[11px] text-gray-500 mt-0.5">
                                            EE: {{ a.encarregado }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <!-- Polo + Escalão + Barra de Cinto -->
                            <td class="py-3.5 px-4">
                                <p class="font-semibold text-obsidian">{{ a.polo }}</p>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="w-5 h-2 rounded-xs border border-gray-300 shrink-0"
                                        :style="{ backgroundColor: corCinto(a) }"></span>
                                    <span class="text-[11px] text-gray-500">{{ a.escalao }} • {{ a.graduacao }}</span>
                                </div>
                            </td>

                            <!-- Mensagem subtil do valor em falta -->
                            <td class="py-3.5 px-4">
                                <template v-if="a.isento_mensalidade || a.mensalidade_estado === 'Isento'">
                                    <span class="text-[11px] font-medium text-blue-700">
                                        Isento de mensalidade
                                    </span>
                                </template>
                                <template v-else-if="valorEmFalta(a) > 0">
                                    <div class="inline-flex flex-col">
                                        <span class="text-xs font-semibold text-crimson">
                                            Em falta: {{ formatarMoeda(valorEmFalta(a)) }}
                                        </span>
                                        <span v-if="a.meses_pendentes?.length > 1" class="text-[10px] text-gray-400">
                                            {{ a.meses_pendentes.length }} meses por liquidar
                                        </span>
                                        <span v-else-if="a.proximo_mes_pendente?.label"
                                            class="text-[10px] text-gray-400">
                                            Ref. {{ a.proximo_mes_pendente.label }}
                                        </span>
                                    </div>
                                </template>
                                <template v-else>
                                    <span class="text-[11px] font-medium text-emerald-700">
                                        Quotas em dia
                                    </span>
                                </template>
                            </td>

                            <!-- Ações essenciais -->
                            <td class="py-3.5 px-4 text-right whitespace-nowrap" @click.stop>
                                <div class="inline-flex items-center gap-1.5">
                                    <button @click="$emit('editar-aluno', a)" type="button"
                                        class="px-2.5 py-1.5 rounded-lg bg-gray-100 hover:bg-obsidian hover:text-white font-bold text-obsidian transition cursor-pointer">
                                        Editar
                                    </button>
                                    <button @click="desativarAluno(a)" type="button"
                                        class="px-2 py-1.5 rounded-lg text-gray-400 hover:text-crimson hover:bg-red-50 font-medium transition cursor-pointer">
                                        Arquivar
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- VISTA MOBILE -->
            <div class="md:hidden divide-y divide-gray-100">
                <div v-for="a in alunosFiltrados" :key="a.id" @click="$emit('abrir-aluno', a.id)"
                    class="p-4 space-y-2.5 hover:bg-gray-50 transition cursor-pointer">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div
                                @click.stop="a.foto_url ? abrirFotoAmpliada(a) : $emit('abrir-aluno', a.id)"
                                :title="a.foto_url ? 'Clique para ampliar fotografia' : ''"
                                :class="a.foto_url ? 'cursor-zoom-in ring-offset-1 hover:ring-2 hover:ring-crimson' : ''"
                                class="relative w-10 h-10 rounded-xl bg-obsidian text-white font-display font-bold text-xs flex items-center justify-center shrink-0 overflow-hidden border border-gray-200 transition"
                            >
                                <img
                                    v-if="a.foto_url"
                                    :src="a.foto_url"
                                    :alt="a.nome"
                                    class="w-full h-full object-cover"
                                />
                                <span v-else>{{ iniciais(a.nome) }}</span>
                            
                            </div>
                            <div>
                                <p class="font-bold text-sm text-obsidian">{{ a.nome }}</p>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="w-4 h-1.5 rounded-xs border border-gray-300"
                                        :style="{ backgroundColor: corCinto(a) }"></span>
                                    <span class="text-[11px] text-gray-500">{{ a.polo }} • {{ a.graduacao }}</span>
                                </div>
                            </div>
                        </div>

                        <button @click.stop="$emit('editar-aluno', a)" type="button"
                            class="px-2.5 py-1 rounded-lg bg-gray-100 font-bold text-xs text-obsidian shrink-0">
                            Editar
                        </button>
                    </div>

                    <div class="flex items-center justify-between text-[11px] pt-0.5">
                        <span class="text-gray-500">{{ a.telefone || 'Sem contacto' }}</span>

                        <span v-if="a.isento_mensalidade || a.mensalidade_estado === 'Isento'"
                            class="text-blue-700 font-medium">
                            Isento
                        </span>
                        <span v-else-if="valorEmFalta(a) > 0" class="text-crimson font-semibold">
                            Em falta: {{ formatarMoeda(valorEmFalta(a)) }}
                        </span>
                        <span v-else class="text-emerald-700 font-medium">
                            Quotas em dia
                        </span>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <FotoPreviewModal
        :aberto="Boolean(fotoAmpliada)"
        :foto-url="fotoAmpliada?.url"
        :nome="fotoAmpliada?.nome"
        :subtitulo="fotoAmpliada?.subtitulo"
        @fechar="fotoAmpliada = null"
    />
</template>