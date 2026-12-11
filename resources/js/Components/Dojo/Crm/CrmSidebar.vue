<script setup>
import { ref, computed, watch } from 'vue';
import { useCrmMenuCustomization } from '@/Composables/useCrmMenuCustomization';

const props = defineProps({
    secaoAtiva: { type: String, required: true },
    kpis: { type: Object, required: true },
    polosCount: { type: Number, default: 0 },
    graduacoesCount: { type: Number, default: 0 },
    parceriasCount: { type: Number, default: 0 },
    canTech: { type: Boolean, default: false },
    userId: { type: [Number, String, null], default: null },
    role: { type: String, default: 'admin' },
});

const emit = defineEmits(['mudar-secao', 'novo-aluno', 'abrir-parcerias', 'ir-operacional']);

const {
    modoPersonalizar,
    itensOrdenados,
    itensFixadosTopo,
    itensRestantes,
    moverItem,
    alternarFixadoTopo,
    reporPadrao: reporItensPadrao,
} = useCrmMenuCustomization(props.userId, props.role);

const itemAssiduidadePadrao = {
    id: 'assiduidade',
    label: 'Métricas & Assiduidade',
    badgeType: null,
};

const temAssiduidadeConfigurada = computed(() =>
    itensOrdenados.value.some((i) => i.id === 'assiduidade')
);

// Lista final já na ordem exata definida pelo utilizador / composable
const itensRestantesOrdenados = computed(() => {
    if (temAssiduidadeConfigurada.value) return itensRestantes.value;
    return [...itensRestantes.value, itemAssiduidadePadrao];
});

// Chave no localStorage para guardar divisórias e respetivas legendas por utilizador e perfil
const storageDivisoriasKey = computed(() => {
    const uid = props.userId ?? 'anon';
    return `kastelo_crm_divisorias_${props.role}_${uid}`;
});

const estadoDivisoriasPadrao = {
    ids: ['financeiro', 'whatsapp'],
    legendas: {
        financeiro: 'Tesouraria & Análise',
        whatsapp: 'Estrutura & Comunicação',
    },
};

const legendasSugeridasPorItem = {
    overview: 'Visão Geral',
    leads: 'Captação',
    praticantes: 'Atletas',
    inativos: 'Arquivo',
    financeiro: 'Tesouraria & Análise',
    assiduidade: 'Desempenho',
    whatsapp: 'Estrutura & Comunicação',
    polos: 'Instalações',
    graduacoes: 'Graduações',
};

function carregarConfigDivisorias() {
    try {
        const raw = localStorage.getItem(storageDivisoriasKey.value);
        if (!raw) {
            return {
                ids: [...estadoDivisoriasPadrao.ids],
                legendas: { ...estadoDivisoriasPadrao.legendas },
            };
        }
        const parsed = JSON.parse(raw);

        // Compatibilidade caso anteriormente tenha sido guardado apenas um array de IDs
        if (Array.isArray(parsed)) {
            const ids = parsed.map(String);
            const legendas = {};
            ids.forEach((id) => {
                legendas[id] = legendasSugeridasPorItem[id] ?? 'Secção';
            });
            return { ids, legendas };
        }

        const ids = Array.isArray(parsed?.ids) ? parsed.ids.map(String) : [...estadoDivisoriasPadrao.ids];
        const legendas = parsed?.legendas && typeof parsed.legendas === 'object'
            ? { ...parsed.legendas }
            : {};

        return { ids, legendas };
    } catch {
        return {
            ids: [...estadoDivisoriasPadrao.ids],
            legendas: { ...estadoDivisoriasPadrao.legendas },
        };
    }
}

const configDivisorias = ref(carregarConfigDivisorias());

watch(
    storageDivisoriasKey,
    () => {
        configDivisorias.value = carregarConfigDivisorias();
    }
);

watch(
    configDivisorias,
    (val) => {
        try {
            localStorage.setItem(storageDivisoriasKey.value, JSON.stringify(val));
        } catch {
            // Ignora falhas de armazenamento (ex.: modo privado restrito)
        }
    },
    { deep: true }
);

function temDivisoriaAntes(itemId) {
    return configDivisorias.value.ids.includes(String(itemId));
}

function obterLegendaDivisoria(itemId) {
    const idStr = String(itemId);
    if (Object.prototype.hasOwnProperty.call(configDivisorias.value.legendas, idStr)) {
        return configDivisorias.value.legendas[idStr];
    }
    return legendasSugeridasPorItem[idStr] ?? 'Secção';
}

function definirLegendaDivisoria(itemId, texto) {
    const idStr = String(itemId);
    configDivisorias.value.legendas = {
        ...configDivisorias.value.legendas,
        [idStr]: texto,
    };
}

function alternarDivisoriaAntes(itemId) {
    const idStr = String(itemId);
    if (temDivisoriaAntes(idStr)) {
        configDivisorias.value.ids = configDivisorias.value.ids.filter((id) => id !== idStr);
    } else {
        configDivisorias.value.ids = [...configDivisorias.value.ids, idStr];
        if (!Object.prototype.hasOwnProperty.call(configDivisorias.value.legendas, idStr)) {
            definirLegendaDivisoria(idStr, legendasSugeridasPorItem[idStr] ?? 'Secção');
        }
    }
}

function reporPadrao() {
    reporItensPadrao();
    configDivisorias.value = {
        ids: [...estadoDivisoriasPadrao.ids],
        legendas: { ...estadoDivisoriasPadrao.legendas },
    };
}

function badgeValor(item) {
    if (item.badgeType === 'leads') return props.kpis.totalLeads > 0 ? props.kpis.totalLeads : null;
    if (item.badgeType === 'ativos') return props.kpis.totalAtivos;
    if (item.badgeType === 'pendentes') return props.kpis.pendentesCount > 0 ? props.kpis.pendentesCount : null;
    if (item.badgeType === 'inativos') return props.kpis.totalInativos;
    if (item.badgeType === 'polos') return props.polosCount;
    if (item.badgeType === 'graduacoes') return props.graduacoesCount;
    if (item.badgeType === 'parcerias') return props.parceriasCount;
    return null;
}

function badgeClasses(item) {
    if (item.badgeType === 'leads') return 'bg-crimson text-white';
    if (item.badgeType === 'pendentes') return 'bg-amber-100 text-amber-800';
    if (item.badgeType === 'ativos') return 'bg-gray-200 text-obsidian';
    if (item.badgeType === 'parcerias') return 'bg-amber-100 text-amber-900';
    return 'text-gray-400';
}

const totalItens = computed(() => itensOrdenados.value.length);
</script>

<template>
    <aside class="lg:w-64 shrink-0 space-y-4">
        <div class="bg-white rounded-2xl border border-gray-200 p-3 shadow-2xs space-y-2">
            <div class="px-3 pt-1 pb-1 flex items-center justify-between gap-2">
                <p class="text-[10px] font-display font-bold uppercase tracking-wider text-gray-400">
                    Módulos CRM
                </p>
                <button
                    type="button"
                    @click="modoPersonalizar = !modoPersonalizar"
                    :class="modoPersonalizar
                        ? 'bg-crimson text-white'
                        : 'bg-gray-100 text-gray-600 hover:bg-gray-200 hover:text-obsidian'"
                    class="px-2 py-0.5 rounded-md text-[10px] font-bold transition cursor-pointer"
                >
                    {{ modoPersonalizar ? 'Concluir' : 'Personalizar' }}
                </button>
            </div>

            <!-- Barra de ajuda quando em modo personalização -->
            <div
                v-if="modoPersonalizar"
                class="mx-1 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 space-y-2"
            >
                <p class="leading-snug">
                    Use <strong>↑ / ↓</strong> para reordenar, <strong>★</strong> para fixar nos mais usados ou <strong>—</strong> para divisórias e legendas.
                </p>
                <button
                    type="button"
                    @click="reporPadrao"
                    class="w-full py-1 px-2 rounded-lg bg-white border border-amber-300 text-[10px] font-bold text-amber-900 hover:bg-amber-100 transition cursor-pointer"
                >
                    Repor ordem e divisórias padrão
                </button>
            </div>

            <!-- Modo Normal: Mais Usados + Lista na Ordem Exata com Divisórias e Legendas -->
            <template v-if="!modoPersonalizar">
                <div v-if="itensFixadosTopo.length" class="space-y-1 pb-2.5 border-b border-gray-200">
                    <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-stoneGold">
                        ★ Mais usados
                    </p>
                    <button
                        v-for="item in itensFixadosTopo"
                        :key="`top-${item.id}`"
                        type="button"
                        @click="emit('mudar-secao', item.id)"
                        :class="secaoAtiva === item.id ? 'bg-obsidian text-white' : 'text-gray-700 hover:bg-gray-100'"
                        class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer"
                    >
                        <span class="truncate">{{ item.label }}</span>
                        <span
                            v-if="badgeValor(item) !== null"
                            :class="secaoAtiva === item.id ? 'bg-white/15 text-white' : badgeClasses(item)"
                            class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                        >
                            {{ badgeValor(item) }}
                        </span>
                    </button>
                </div>

                <div class="space-y-1">
                    <template v-for="(item, idx) in itensRestantesOrdenados" :key="item.id">
                        <div
                            v-if="idx > 0 && temDivisoriaAntes(item.id)"
                            class="pt-2.5 mt-2 border-t border-gray-200 flex items-center gap-2 px-3"
                            role="separator"
                        >
                            <span
                                v-if="obterLegendaDivisoria(item.id).trim()"
                                class="text-[10px] font-display font-bold uppercase tracking-wider text-gray-400 truncate"
                            >
                                {{ obterLegendaDivisoria(item.id) }}
                            </span>
                        </div>
                        <button
                            type="button"
                            @click="emit('mudar-secao', item.id)"
                            :class="secaoAtiva === item.id ? 'bg-obsidian text-white' : 'text-gray-700 hover:bg-gray-100'"
                            class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold transition cursor-pointer"
                        >
                            <span class="truncate">{{ item.label }}</span>
                            <span
                                v-if="badgeValor(item) !== null"
                                :class="secaoAtiva === item.id ? 'bg-white/15 text-white' : badgeClasses(item)"
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                            >
                                {{ badgeValor(item) }}
                            </span>
                        </button>
                    </template>
                </div>
            </template>

            <!-- Modo Personalização: Reordenar, Fixar e Gerir Divisórias + Legendas -->
            <div v-else class="space-y-1">
                <template v-for="(item, idx) in itensOrdenados" :key="`edit-${item.id}`">
                    <!-- Bloco de edição da divisória e legenda antes do item -->
                    <div
                        v-if="idx > 0 && temDivisoriaAntes(item.id)"
                        class="my-1.5 p-2 rounded-xl bg-amber-50/70 border border-dashed border-amber-300 space-y-1.5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[9px] font-bold uppercase tracking-wider text-amber-800">
                                Legenda da divisória
                            </span>
                            <button
                                type="button"
                                @click="alternarDivisoriaAntes(item.id)"
                                title="Remover divisória"
                                class="px-1.5 py-0.5 rounded bg-white hover:bg-red-100 border border-amber-200 text-amber-900 hover:text-crimson text-[9px] font-bold transition cursor-pointer"
                            >
                                × remover
                            </button>
                        </div>
                        <input
                            type="text"
                            :value="obterLegendaDivisoria(item.id)"
                            @input="definirLegendaDivisoria(item.id, $event.target.value)"
                            placeholder="Ex: Tesouraria, Estrutura..."
                            maxlength="32"
                            class="w-full px-2 py-1 rounded-lg bg-white border border-amber-200 focus:border-amber-500 focus:outline-none text-[11px] font-semibold text-obsidian"
                        />
                    </div>

                    <div class="flex items-center justify-between gap-1.5 px-2.5 py-2 rounded-xl bg-gray-50 border border-gray-200/80 text-xs">
                        <button
                            type="button"
                            @click="alternarFixadoTopo(item.id)"
                            :title="itensFixadosTopo.some(f => f.id === item.id) ? 'Remover dos mais usados' : 'Fixar nos mais usados no topo'"
                            :class="itensFixadosTopo.some(f => f.id === item.id)
                                ? 'text-amber-500 font-bold'
                                : 'text-gray-300 hover:text-amber-400'"
                            class="text-sm leading-none cursor-pointer shrink-0"
                        >
                            ★
                        </button>

                        <span class="font-bold text-obsidian truncate flex-1">{{ item.label }}</span>

                        <div class="flex items-center gap-0.5 shrink-0">
                            <button
                                v-if="idx > 0"
                                type="button"
                                @click="alternarDivisoriaAntes(item.id)"
                                :title="temDivisoriaAntes(item.id) ? 'Remover divisória acima' : 'Adicionar divisória acima'"
                                :class="temDivisoriaAntes(item.id)
                                    ? 'bg-amber-100 border-amber-300 text-amber-900'
                                    : 'bg-white border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-obsidian'"
                                class="w-6 h-6 rounded-md border text-[11px] font-bold cursor-pointer"
                            >
                                —
                            </button>
                            <button
                                type="button"
                                :disabled="idx === 0"
                                @click="moverItem(item.id, 'up')"
                                title="Subir no menu"
                                class="w-6 h-6 rounded-md bg-white border border-gray-200 text-gray-700 hover:bg-gray-100 disabled:opacity-30 text-[11px] font-bold cursor-pointer"
                            >
                                ↑
                            </button>
                            <button
                                type="button"
                                :disabled="idx === totalItens - 1"
                                @click="moverItem(item.id, 'down')"
                                title="Descer no menu"
                                class="w-6 h-6 rounded-md bg-white border border-gray-200 text-gray-700 hover:bg-gray-100 disabled:opacity-30 text-[11px] font-bold cursor-pointer"
                            >
                                ↓
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Atalhos de Ação Rápida -->
        <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-2xs space-y-2.5">
            <p class="text-[10px] font-display font-bold uppercase tracking-wider text-gray-400">
                Ações Rápidas
            </p>
            <button
                type="button"
                @click="emit('novo-aluno')"
                class="w-full py-2.5 px-3 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-xs shadow-2xs transition cursor-pointer"
            >
                + Nova Inscrição
            </button>
            <button
                type="button"
                @click="emit('abrir-parcerias')"
                class="w-full py-2 px-3 rounded-xl bg-obsidian hover:bg-zinc-800 text-white font-bold text-xs transition cursor-pointer flex items-center justify-between"
            >
                <span>Parcerias & Descontos</span>
                <span class="px-1.5 py-0.5 rounded bg-white/15 text-stoneGold text-[10px] font-bold">
                    {{ parceriasCount }}
                </span>
            </button>
            <a
                :href="route('alunos.export')"
                class="block w-full text-center py-2 px-3 rounded-xl border border-gray-300 hover:bg-gray-50 text-obsidian font-bold text-xs transition"
            >
                Exportar Base CSV
            </a>
            <button
                v-if="canTech"
                type="button"
                @click="emit('ir-operacional')"
                class="w-full py-2 px-3 rounded-xl bg-stoneGold/20 hover:bg-stoneGold/30 text-obsidian font-bold text-xs transition cursor-pointer"
            >
                Ir para Folha de Chamada →
            </button>
        </div>
    </aside>
</template>