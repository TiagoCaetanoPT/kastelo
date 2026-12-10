<script setup>
import { ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';
import FotoPreviewModal from './FotoPreviewModal.vue';

const props = defineProps({
    meuPerfil: Object,
});

const { mostrarFeedback } = useToast();

const abaAtiva = ref('resumo'); // 'resumo' | 'convocatorias' | 'graduacoes' | 'financeiro'
const fotoAmpliadaAberta = ref(false);
const enviandoConvocatoriaId = ref(null);

const iniciais = computed(() => {
    const partes = (props.meuPerfil?.nome || '').trim().split(/\s+/).filter(Boolean);
    if (!partes.length) return '?';
    if (partes.length === 1) return partes[0].slice(0, 2).toUpperCase();
    return (partes[0][0] + partes[partes.length - 1][0]).toUpperCase();
});

const corCinto = computed(() => {
    if (!props.meuPerfil) return '#F8FAFC';
    if (props.meuPerfil.graduacao_relacao?.cor_hex) return props.meuPerfil.graduacao_relacao.cor_hex;
    const g = (props.meuPerfil.graduacao || '').toLowerCase();
    if (g.includes('amarelo')) return '#FACC15';
    if (g.includes('laranja')) return '#F97316';
    if (g.includes('verde')) return '#16A34A';
    if (g.includes('azul')) return '#2563EB';
    if (g.includes('roxo')) return '#7C3AED';
    if (g.includes('castanho')) return '#78350F';
    if (g.includes('negro')) return '#0F172A';
    return '#F8FAFC';
});

const escalaoFnkp = computed(() => {
    if (props.meuPerfil?.escalao_fnkp) return props.meuPerfil.escalao_fnkp;
    if (!props.meuPerfil?.data_nascimento) return '—';

    const dt = String(props.meuPerfil.data_nascimento).slice(0, 10);
    if (dt > '2017-05-16') return 'Infantil';
    if (dt >= '2015-05-16' && dt <= '2017-05-15') return 'Iniciado';
    if (dt >= '2013-02-06' && dt <= '2015-05-15') return 'Juvenil';
    if (dt >= '2011-02-06' && dt <= '2013-02-05') return 'Cadete';
    if (dt >= '2009-02-06' && dt <= '2011-02-05') return 'Júnior';
    if (dt >= '2006-02-06' && dt <= '2009-02-05') return 'Sub-21';
    return 'Sénior';
});

const convocatoriasPendentes = computed(() =>
    (props.meuPerfil?.convocatorias || []).filter(
        (c) => c.estado === 'Pendente' && c.evento?.estado === 'Aberto'
    )
);

const taxaAssiduidade = computed(() => {
    const total = Number(props.meuPerfil?.sessoes_registadas || 0);
    const presentes = Number(props.meuPerfil?.presencas_count || 0);
    if (!total) return 0;
    return Math.round((presentes / total) * 100);
});

const progressoExamePercent = computed(() => {
    const treinos = Number(props.meuPerfil?.treinos_desde_ultimo_exame ?? 0);
    const meta = Number(props.meuPerfil?.graduacao_relacao?.treinos_minimos || 36);
    return Math.min(100, Math.round((treinos / meta) * 100));
});

const modalConvidarAmigo = ref(false);

const formAmigo = useForm({
    nome: '',
    telefone: '',
    idade: '',
    observacoes: '',
});

function enviarConviteAmigo() {
    formAmigo.post(route('portal.indicar-amigo'), {
        preserveScroll: true,
        onSuccess: () => {
            mostrarFeedback('Convite enviado! Quando o teu amigo se inscrever, recebes 10% de desconto.');
            modalConvidarAmigo.value = false;
            formAmigo.reset();
        },
    });
}

function responderConvocatoria(conv, estado) {
    enviandoConvocatoriaId.value = conv.id;
    router.patch(
        route('convocatorias.responder', conv.id),
        {
            estado,
            peso_atual: estado === 'Confirmado' ? conv.peso_atual : null,
            observacoes_atleta: conv.observacoes_atleta,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                mostrarFeedback(
                    estado === 'Confirmado'
                        ? 'Presença confirmada com sucesso!'
                        : 'Resposta registada.'
                );
            },
            onFinish: () => {
                enviandoConvocatoriaId.value = null;
            },
        }
    );
}
</script>

<template>
    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
        <!-- ESTADO VAZIO (SEM FICHA ASSOCIADA) -->
        <div v-if="!meuPerfil" class="bg-white p-10 rounded-3xl border border-gray-200 text-center space-y-3 shadow-xs">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto text-xl">
                🥋
            </div>
            <h2 class="font-display font-bold text-lg text-obsidian">Ficha de Praticante ainda não associada</h2>
            <p class="text-sm text-gray-500 max-w-md mx-auto">
                Contacte a secretaria ou o treinador do dojo para associar a sua ficha de atleta a esta conta de acesso.
            </p>
        </div>

        <template v-else>
            <!-- 1. CARTÃO DE IDENTIDADE DO ATLETA (HERO) -->
            <section class="relative overflow-hidden bg-obsidian text-white rounded-3xl shadow-xl border border-white/10">
                <div class="h-2 w-full" :style="{ backgroundColor: corCinto }"></div>

                <div class="p-6 sm:p-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6">
                    <div class="flex items-center gap-4 sm:gap-5 min-w-0">
                        <div
                            @click="meuPerfil.foto_url && (fotoAmpliadaAberta = true)"
                            :title="meuPerfil.foto_url ? 'Clique para ampliar fotografia' : ''"
                            :class="meuPerfil.foto_url ? 'cursor-zoom-in hover:ring-2 hover:ring-stoneGold' : ''"
                            class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center font-display font-bold text-xl text-stoneGold overflow-hidden shrink-0 transition shadow-md"
                        >
                            <img
                                v-if="meuPerfil.foto_url"
                                :src="meuPerfil.foto_url"
                                :alt="meuPerfil.nome"
                                class="w-full h-full object-cover"
                            />
                            <span v-else>{{ iniciais }}</span>
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-md bg-white/10 text-stoneGold text-[10px] font-bold uppercase tracking-wider">
                                    {{ meuPerfil.polo }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-md bg-crimson/20 text-red-200 text-[10px] font-bold uppercase tracking-wider">
                                    {{ meuPerfil.escalao }}
                                </span>
                                <span v-if="escalaoFnkp !== '—'" class="px-2.5 py-0.5 rounded-md bg-blue-500/20 text-blue-200 text-[10px] font-bold uppercase tracking-wider">
                                    FNK-P: {{ escalaoFnkp }}
                                </span>
                            </div>

                            <h1 class="font-display font-bold text-2xl sm:text-3xl tracking-tight truncate">
                                {{ meuPerfil.nome }}
                            </h1>

                            <p class="text-xs text-gray-300 flex flex-wrap items-center gap-x-3 gap-y-1">
                                <span v-if="meuPerfil.telefone">📞 {{ meuPerfil.telefone }}</span>
                                <span v-if="meuPerfil.nif">🪪 NIF {{ meuPerfil.nif }}</span>
                                <span v-if="meuPerfil.licenca_fnkp">🥋 Lic. {{ meuPerfil.licenca_fnkp }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="w-full sm:w-auto bg-white/[0.07] border border-white/15 px-4 py-3.5 rounded-2xl flex sm:flex-col items-center sm:items-end justify-between gap-2 shrink-0">
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-stoneGold font-bold">Graduação Atual</p>
                            <div class="font-display font-bold text-base sm:text-lg text-white flex items-center gap-2 mt-0.5">
                                <span
                                    class="w-5 h-2.5 rounded-xs border border-white/40 shadow-2xs shrink-0"
                                    :style="{ backgroundColor: corCinto }"
                                ></span>
                                <span>{{ meuPerfil.graduacao }}</span>
                            </div>
                        </div>

                        <span
                            v-if="meuPerfil.apto_exame"
                            class="px-2.5 py-1 rounded-lg bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-[10px] font-bold uppercase tracking-wide"
                        >
                            ★ Apto para Exame
                        </span>
                    </div>
                </div>
            </section>

            <!-- 2. BARRA DE NAVEGAÇÃO POR SEPARADORES -->
            <nav class="flex items-center gap-1.5 p-1.5 bg-white rounded-2xl border border-gray-200 shadow-2xs overflow-x-auto">
                <button
                    type="button"
                    @click="abaAtiva = 'resumo'"
                    :class="abaAtiva === 'resumo' ? 'bg-obsidian text-white shadow-xs' : 'text-gray-600 hover:bg-gray-100'"
                    class="px-4 py-2.5 rounded-xl text-xs font-display font-bold transition cursor-pointer whitespace-nowrap"
                >
                    Visão Geral
                </button>

                <button
                    type="button"
                    @click="abaAtiva = 'convocatorias'"
                    :class="abaAtiva === 'convocatorias' ? 'bg-obsidian text-white shadow-xs' : 'text-gray-600 hover:bg-gray-100'"
                    class="px-4 py-2.5 rounded-xl text-xs font-display font-bold transition cursor-pointer whitespace-nowrap inline-flex items-center gap-2"
                >
                    <span>Convocatórias & Eventos</span>
                    <span
                        v-if="convocatoriasPendentes.length"
                        class="px-1.5 py-0.5 rounded-full bg-crimson text-white text-[10px] font-bold leading-none"
                    >
                        {{ convocatoriasPendentes.length }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="abaAtiva = 'graduacoes'"
                    :class="abaAtiva === 'graduacoes' ? 'bg-obsidian text-white shadow-xs' : 'text-gray-600 hover:bg-gray-100'"
                    class="px-4 py-2.5 rounded-xl text-xs font-display font-bold transition cursor-pointer whitespace-nowrap"
                >
                    Graduações & Diplomas
                </button>

                <button
                    type="button"
                    @click="abaAtiva = 'financeiro'"
                    :class="abaAtiva === 'financeiro' ? 'bg-obsidian text-white shadow-xs' : 'text-gray-600 hover:bg-gray-100'"
                    class="px-4 py-2.5 rounded-xl text-xs font-display font-bold transition cursor-pointer whitespace-nowrap"
                >
                    Presenças & Quotas
                </button>
            </nav>

            <!-- ========================================================= -->
            <!-- ABA 1: VISÃO GERAL (PRIORIDADES + KPIS + PROGRESSO)       -->
            <!-- ========================================================= -->
            <div v-if="abaAtiva === 'resumo'" class="space-y-6">
                <!-- ALERTA DE CONVOCATÓRIAS PENDENTES -->
                <section v-if="convocatoriasPendentes.length" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-bold text-sm uppercase tracking-wider text-crimson">
                            Convocatórias a Aguardar Resposta ({{ convocatoriasPendentes.length }})
                        </h2>
                    </div>

                    <div
                        v-for="conv in convocatoriasPendentes"
                        :key="conv.id"
                        class="bg-white rounded-2xl border-2 border-crimson/30 p-5 shadow-sm space-y-4"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <span class="px-2.5 py-0.5 rounded bg-crimson text-white text-[10px] font-bold uppercase">
                                    {{ conv.evento?.tipo }}
                                </span>
                                <h3 class="font-display font-bold text-lg text-obsidian mt-1">{{ conv.evento?.titulo }}</h3>
                                <p class="text-xs text-gray-600 mt-0.5">
                                    📅 {{ new Date(conv.evento?.data_inicio).toLocaleDateString('pt-PT') }}
                                    <span v-if="conv.evento?.hora_concentracao"> às {{ conv.evento.hora_concentracao }}</span>
                                    • 📍 {{ conv.evento?.local }}
                                    <span v-if="Number(conv.evento?.valor_inscricao) > 0">
                                        • Taxa: <strong>{{ Number(conv.evento.valor_inscricao).toFixed(2) }} €</strong>
                                    </span>
                                </p>
                            </div>
                            <span class="px-3 py-1 rounded-lg bg-amber-100 text-amber-800 text-xs font-bold">
                                Aguardar Resposta
                            </span>
                        </div>

                        <p v-if="conv.evento?.descricao" class="text-xs text-gray-600 bg-offwhite p-3 rounded-xl border border-gray-200/80">
                            {{ conv.evento.descricao }}
                        </p>

                        <div class="pt-2 border-t border-gray-100 flex flex-wrap items-end gap-3 text-xs">
                            <div v-if="conv.evento?.tipo === 'Competição'">
                                <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Peso Atual (kg)</label>
                                <input
                                    v-model="conv.peso_atual"
                                    type="number"
                                    step="0.1"
                                    placeholder="Ex: 52.5"
                                    class="w-24 px-3 py-2 rounded-xl border border-gray-300 focus:border-obsidian focus:ring-0"
                                >
                            </div>

                            <div class="flex-1 min-w-[180px]">
                                <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Observações (Opcional)</label>
                                <input
                                    v-model="conv.observacoes_atleta"
                                    type="text"
                                    placeholder="Ex: Vou direto para o pavilhão"
                                    class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:border-obsidian focus:ring-0"
                                >
                            </div>

                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    :disabled="enviandoConvocatoriaId === conv.id"
                                    @click="responderConvocatoria(conv, 'Confirmado')"
                                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-bold transition cursor-pointer"
                                >
                                    ✓ Confirmar Presença
                                </button>
                                <button
                                    type="button"
                                    :disabled="enviandoConvocatoriaId === conv.id"
                                    @click="responderConvocatoria(conv, 'Recusado')"
                                    class="px-3.5 py-2 rounded-xl border border-gray-300 hover:bg-gray-100 disabled:opacity-50 text-gray-700 font-bold transition cursor-pointer"
                                >
                                    Não Posso Ir
                                </button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ALERTA DE MENSALIDADES EM ATRASO -->
                <section
                    v-if="meuPerfil.meses_pendentes && meuPerfil.meses_pendentes.length"
                    class="bg-red-50/90 border border-red-200 p-5 rounded-2xl space-y-2.5"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-display font-bold text-sm text-crimson">
                            Mensalidades Pendentes de Regularização
                        </h3>
                        <span class="px-2.5 py-1 rounded-lg bg-crimson text-white text-xs font-bold">
                            Total: {{ Number(meuPerfil.divida_acumulada).toFixed(2) }} €
                        </span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="m in meuPerfil.meses_pendentes"
                            :key="`${m.ano}-${m.mes}`"
                            class="px-3 py-1 rounded-lg bg-white border border-red-200 text-xs font-bold text-crimson"
                        >
                            {{ m.label }} ({{ Number(meuPerfil.mensalidade_final ?? meuPerfil.mensalidade_valor).toFixed(2) }} €)
                        </span>
                    </div>
                </section>

                <!-- 3 KPIS PRINCIPAIS -->
                <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div
                        @click="abaAtiva = 'financeiro'"
                        class="bg-white p-5 rounded-2xl border border-gray-200 shadow-2xs hover:border-gray-300 transition cursor-pointer"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Situação de Quotas</p>
                            <span
                                v-if="Number(meuPerfil.desconto_calculado) > 0"
                                class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-bold"
                            >
                                -{{ Number(meuPerfil.desconto_calculado).toFixed(0) }}% Desconto
                            </span>
                        </div>

                        <p
                            :class="{
                                'text-emerald-600': meuPerfil.mensalidade_estado === 'Pago',
                                'text-blue-600': meuPerfil.mensalidade_estado === 'Isento',
                                'text-crimson': meuPerfil.mensalidade_estado === 'Pendente',
                            }"
                            class="font-display font-bold text-2xl mt-1"
                        >
                            {{ meuPerfil.mensalidade_estado }}
                        </p>

                        <p v-if="meuPerfil.mensalidade_estado === 'Pendente' && Number(meuPerfil.divida_acumulada) > 0"
                            class="text-xs font-bold text-crimson mt-1">
                            {{ Number(meuPerfil.divida_acumulada).toFixed(2) }} € em dívida
                        </p>
                        <p v-else-if="Number(meuPerfil.desconto_calculado) > 0" class="text-xs text-gray-600 mt-1">
                            Quota:
                            <span class="line-through text-gray-400 mr-1">{{ Number(meuPerfil.mensalidade_valor).toFixed(2) }} €</span>
                            <strong class="text-emerald-700">{{ Number(meuPerfil.mensalidade_final).toFixed(2) }} € / mês</strong>
                        </p>
                        <p v-else class="text-xs text-gray-500 mt-1">
                            Quota: {{ Number(meuPerfil.mensalidade_valor).toFixed(2) }} € / mês
                        </p>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-2xs">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Seguro Desportivo FNK-P</p>
                        <p
                            :class="meuPerfil.seguro_estado === 'Ativo' ? 'text-blue-600' : 'text-amber-600'"
                            class="font-display font-bold text-2xl mt-1"
                        >
                            {{ meuPerfil.seguro_estado }}
                        </p>
                        <p class="text-xs text-gray-500 mt-1">Cobertura federativa anual</p>
                    </div>

                    <div
                        @click="abaAtiva = 'financeiro'"
                        class="bg-white p-5 rounded-2xl border border-gray-200 shadow-2xs hover:border-gray-300 transition cursor-pointer"
                    >
                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Assiduidade Global</p>
                        <div class="flex items-baseline gap-2 mt-1">
                            <p class="font-display font-bold text-2xl text-obsidian">{{ meuPerfil.presencas_count || 0 }}</p>
                            <span class="text-xs font-bold text-emerald-600">({{ taxaAssiduidade }}%)</span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Em {{ meuPerfil.sessoes_registadas || 0 }} treinos registados</p>
                    </div>
                </section>

                <!-- BARRA DE PROGRESSO PARA O PRÓXIMO EXAME -->
                <section
                    @click="abaAtiva = 'graduacoes'"
                    class="bg-white p-5 sm:p-6 rounded-2xl border border-gray-200 shadow-2xs hover:border-gray-300 transition cursor-pointer space-y-3"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="font-display font-bold text-base text-obsidian">Progresso na Graduação Atual</h3>
                            <p class="text-xs text-gray-500">
                                Próximo exame previsto:
                                <strong class="text-obsidian">
                                    {{ meuPerfil.proximo_exame_previsto ? new Date(meuPerfil.proximo_exame_previsto).toLocaleDateString('pt-PT') : 'A definir pelo treinador' }}
                                </strong>
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-xl bg-offwhite border border-gray-200 text-xs font-bold text-obsidian">
                            {{ meuPerfil.treinos_desde_ultimo_exame ?? 0 }} treinos acumulados
                        </span>
                    </div>

                    <div class="w-full h-2.5 bg-gray-100 rounded-full overflow-hidden">
                        <div
                            class="h-full rounded-full transition-all duration-500"
                            :style="{ width: `${progressoExamePercent}%`, backgroundColor: corCinto === '#F8FAFC' ? '#0F1115' : corCinto }"
                        ></div>
                    </div>
                </section>

                <!-- PROGRAMA TRAZ UM AMIGO (DESCONTO + AMIGOS INSCRITOS & CONVIDADOS) -->
                <section class="bg-white rounded-2xl border border-gray-200 shadow-2xs overflow-hidden">
                    <div class="bg-gradient-to-r from-obsidian to-zinc-900 text-white p-5 sm:p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded bg-stoneGold text-obsidian text-[10px] font-bold uppercase tracking-wider">
                                    Programa Traz um Amigo
                                </span>
                                <span
                                    v-if="Number(meuPerfil.desconto_calculado) > 0"
                                    class="px-2.5 py-0.5 rounded bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-[10px] font-bold"
                                >
                                    ✓ Desconto Ativo: -{{ Number(meuPerfil.desconto_calculado).toFixed(0) }}%
                                </span>
                            </div>

                            <h3 class="font-display font-bold text-base sm:text-lg text-white">
                                Ganha 10% de desconto na mensalidade por cada amigo inscrito!
                            </h3>
                            <p class="text-xs text-gray-300">
                                Convida amigos para uma aula experimental gratuita. Por cada amigo ativo no dojo, acumulas 10% de desconto (até 30%).
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="modalConvidarAmigo = true"
                            class="px-4 py-2.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-xs transition shrink-0 cursor-pointer shadow-md"
                        >
                            + Convidar Amigo
                        </button>
                    </div>

                    <div class="p-5 sm:p-6 space-y-5 bg-offwhite/50">
                        <!-- Barra de Cálculo da Mensalidade -->
                        <div class="grid grid-cols-3 gap-3 text-center text-xs bg-white p-3.5 rounded-xl border border-gray-200">
                            <div>
                                <span class="block text-[10px] font-bold uppercase text-gray-400">Quota Base</span>
                                <span class="font-display font-bold text-sm text-obsidian mt-0.5 block">
                                    {{ Number(meuPerfil.mensalidade_valor).toFixed(2) }} €
                                </span>
                            </div>
                            <div class="border-x border-gray-100">
                                <span class="block text-[10px] font-bold uppercase text-emerald-600">Desconto Aplicado</span>
                                <span class="font-display font-bold text-sm text-emerald-700 mt-0.5 block">
                                    -{{ Number(meuPerfil.desconto_calculado || 0).toFixed(0) }}%
                                    <span v-if="Number(meuPerfil.desconto_calculado) > 0" class="text-[11px] font-normal">
                                        (-{{ (Number(meuPerfil.mensalidade_valor) - Number(meuPerfil.mensalidade_final)).toFixed(2) }} €)
                                    </span>
                                </span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-bold uppercase text-gray-400">Mensalidade Final</span>
                                <span class="font-display font-bold text-sm text-obsidian mt-0.5 block">
                                    {{ Number(meuPerfil.mensalidade_final ?? meuPerfil.mensalidade_valor).toFixed(2) }} €
                                </span>
                            </div>
                        </div>

                        <!-- Lista de Amigos Inscritos (Afilhados) -->
                        <div class="space-y-2">
                            <h4 class="text-[11px] font-bold uppercase tracking-wider text-gray-500">
                                Amigos Inscritos por Ti ({{ meuPerfil.afilhados?.length || 0 }})
                            </h4>

                            <div v-if="!meuPerfil.afilhados || !meuPerfil.afilhados.length"
                                class="p-4 rounded-xl border border-dashed border-gray-300 bg-white text-center text-xs text-gray-500">
                                Ainda não tens amigos inscritos através do teu convite. Clica em <strong>+ Convidar Amigo</strong> para começar!
                            </div>

                            <ul v-else class="divide-y divide-gray-100 rounded-xl border border-gray-200 bg-white overflow-hidden">
                                <li
                                    v-for="af in meuPerfil.afilhados"
                                    :key="af.id"
                                    class="px-4 py-3 flex items-center justify-between gap-3 text-xs"
                                >
                                    <div>
                                        <span class="font-bold text-obsidian block">{{ af.nome }}</span>
                                        <span class="text-[11px] text-gray-500">
                                            {{ af.polo || meuPerfil.polo }}
                                            <span v-if="af.graduacao"> • {{ af.graduacao }}</span>
                                            <span v-if="af.created_at"> • Inscrito em {{ new Date(af.created_at).toLocaleDateString('pt-PT') }}</span>
                                        </span>
                                    </div>

                                    <span
                                        :class="af.ativo
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : 'bg-gray-100 text-gray-500'"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold shrink-0"
                                    >
                                        {{ af.ativo ? '✓ Ativo (-10%)' : 'Inativo' }}
                                    </span>
                                </li>
                            </ul>
                        </div>

                        <!-- Convites em Curso (Aguardar Aula Experimental / Inscrição) -->
                        <div v-if="meuPerfil.convites_enviados && meuPerfil.convites_enviados.length" class="space-y-2">
                            <h4 class="text-[11px] font-bold uppercase tracking-wider text-gray-500">
                                Convites a Aguardar Aula Experimental ({{ meuPerfil.convites_enviados.length }})
                            </h4>
                            <ul class="divide-y divide-gray-100 rounded-xl border border-gray-200 bg-white overflow-hidden">
                                <li
                                    v-for="conv in meuPerfil.convites_enviados"
                                    :key="conv.id"
                                    class="px-4 py-2.5 flex items-center justify-between gap-3 text-xs"
                                >
                                    <div>
                                        <span class="font-semibold text-obsidian">{{ conv.nome }}</span>
                                        <span class="text-[11px] text-gray-500 ml-2">
                                            • Enviado em {{ new Date(conv.created_at).toLocaleDateString('pt-PT') }}
                                        </span>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[11px] font-bold">
                                        {{ conv.estado }}
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- OBSERVAÇÕES PÚBLICAS DO DOJO -->
                <section v-if="meuPerfil.notas" class="bg-white p-5 rounded-2xl border border-gray-200 shadow-2xs">
                    <h3 class="font-display font-bold text-sm text-obsidian mb-1">Notas da Direção Técnica</h3>
                    <p class="text-sm text-gray-600 whitespace-pre-line">{{ meuPerfil.notas }}</p>
                </section>
            </div>

            <!-- ========================================================= -->
            <!-- ABA 2: TODAS AS CONVOCATÓRIAS & EVENTOS                   -->
            <!-- ========================================================= -->
            <div v-if="abaAtiva === 'convocatorias'" class="space-y-4">
                <div v-if="!meuPerfil.convocatorias || !meuPerfil.convocatorias.length"
                    class="bg-white p-10 rounded-2xl border border-gray-200 text-center space-y-1">
                    <p class="font-display font-bold text-base text-obsidian">Sem convocatórias registadas</p>
                    <p class="text-xs text-gray-500">Quando for convocado para uma competição ou estágio, a convocatória aparecerá aqui.</p>
                </div>

                <div
                    v-for="conv in meuPerfil.convocatorias"
                    :key="conv.id"
                    class="bg-white rounded-2xl border border-gray-200 p-5 shadow-2xs space-y-3"
                >
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded bg-obsidian text-stoneGold text-[10px] font-bold uppercase">
                                    {{ conv.evento?.tipo }}
                                </span>
                                <span v-if="conv.resultado_obtido" class="px-2.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                    🏆 {{ conv.resultado_obtido }}
                                </span>
                            </div>
                            <h3 class="font-display font-bold text-lg text-obsidian mt-1">{{ conv.evento?.titulo }}</h3>
                            <p class="text-xs text-gray-600">
                                📅 {{ new Date(conv.evento?.data_inicio).toLocaleDateString('pt-PT') }}
                                <span v-if="conv.evento?.hora_concentracao"> às {{ conv.evento.hora_concentracao }}</span>
                                • 📍 {{ conv.evento?.local }}
                                <span v-if="Number(conv.evento?.valor_inscricao) > 0">
                                    • Taxa: <strong>{{ Number(conv.evento.valor_inscricao).toFixed(2) }} €</strong>
                                </span>
                            </p>
                        </div>

                        <span
                            :class="{
                                'bg-amber-100 text-amber-800': conv.estado === 'Pendente',
                                'bg-emerald-100 text-emerald-800': conv.estado === 'Confirmado',
                                'bg-red-100 text-crimson': conv.estado === 'Recusado',
                            }"
                            class="px-3 py-1 rounded-lg text-xs font-bold"
                        >
                            {{ conv.estado === 'Pendente' ? 'Aguardar Resposta' : conv.estado }}
                        </span>
                    </div>

                    <p v-if="conv.evento?.descricao" class="text-xs text-gray-600 bg-offwhite p-3 rounded-xl border border-gray-200/80">
                        {{ conv.evento.descricao }}
                    </p>

                    <div v-if="conv.evento?.estado === 'Aberto'" class="pt-3 border-t border-gray-100 flex flex-wrap items-end gap-3 text-xs">
                        <div v-if="conv.evento?.tipo === 'Competição'">
                            <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Peso Atual (kg)</label>
                            <input
                                v-model="conv.peso_atual"
                                type="number"
                                step="0.1"
                                placeholder="Ex: 52.5"
                                class="w-24 px-3 py-2 rounded-xl border border-gray-300"
                            >
                        </div>

                        <div class="flex-1 min-w-[180px]">
                            <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Observações (Opcional)</label>
                            <input
                                v-model="conv.observacoes_atleta"
                                type="text"
                                placeholder="Ex: Vou direto para o pavilhão"
                                class="w-full px-3 py-2 rounded-xl border border-gray-300"
                            >
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                :disabled="enviandoConvocatoriaId === conv.id"
                                @click="responderConvocatoria(conv, 'Confirmado')"
                                class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold transition cursor-pointer"
                            >
                                ✓ Confirmar
                            </button>
                            <button
                                type="button"
                                :disabled="enviandoConvocatoriaId === conv.id"
                                @click="responderConvocatoria(conv, 'Recusado')"
                                class="px-3.5 py-2 rounded-xl border border-gray-300 hover:bg-gray-100 text-gray-700 font-bold transition cursor-pointer"
                            >
                                Recusar
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- ABA 3: GRADUAÇÕES & HISTÓRICO DE EXAMES                   -->
            <!-- ========================================================= -->
            <div v-if="abaAtiva === 'graduacoes'" class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 shadow-2xs space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-3.5 rounded-xl bg-offwhite border border-gray-200/80">
                        <span class="block text-[10px] uppercase text-gray-400 font-bold">Escalão Competitivo FNK-P</span>
                        <span class="font-display font-bold text-sm text-obsidian mt-0.5 block">{{ escalaoFnkp }}</span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-offwhite border border-gray-200/80">
                        <span class="block text-[10px] uppercase text-gray-400 font-bold">Treinos nesta Graduação</span>
                        <span class="font-display font-bold text-sm text-obsidian mt-0.5 block">
                            {{ meuPerfil.treinos_desde_ultimo_exame ?? 0 }} aulas
                        </span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-offwhite border border-gray-200/80">
                        <span class="block text-[10px] uppercase text-gray-400 font-bold">Próximo Exame Previsto</span>
                        <span class="font-display font-bold text-sm text-obsidian mt-0.5 block">
                            {{ meuPerfil.proximo_exame_previsto ? new Date(meuPerfil.proximo_exame_previsto).toLocaleDateString('pt-PT') : 'A definir pelo treinador' }}
                        </span>
                    </div>
                </div>

                <div v-if="!meuPerfil.exames_graduacao || !meuPerfil.exames_graduacao.length"
                    class="p-8 text-center rounded-xl border border-gray-200 bg-gray-50 text-sm text-gray-500">
                    Ainda não existem exames registados no histórico desta ficha.
                </div>

                <ul v-else class="divide-y divide-gray-100 rounded-xl border border-gray-200 overflow-hidden">
                    <li
                        v-for="ex in meuPerfil.exames_graduacao"
                        :key="ex.id"
                        class="px-4 py-4 flex flex-wrap items-center justify-between gap-3 text-sm hover:bg-gray-50/70 transition"
                    >
                        <div>
                            <div class="flex items-center gap-2">
                                <span
                                    class="w-4 h-2.5 rounded-xs border border-gray-300"
                                    :style="{ backgroundColor: ex.graduacao?.cor_hex || '#E2E8F0' }"
                                ></span>
                                <span class="font-bold text-obsidian">{{ ex.graduacao?.nome || 'Graduação' }}</span>
                                <span
                                    :class="ex.resultado === 'Adiado'
                                        ? 'bg-red-100 text-crimson'
                                        : (ex.resultado === 'Aprovado com Mérito'
                                            ? 'bg-amber-100 text-amber-800'
                                            : 'bg-emerald-100 text-emerald-800')"
                                    class="px-2 py-0.5 rounded text-[11px] font-bold"
                                >
                                    {{ ex.resultado }}
                                </span>
                            </div>
                            <span class="text-xs text-gray-500 block mt-1">
                                Realizado a {{ new Date(ex.data_exame).toLocaleDateString('pt-PT') }}
                                <span v-if="ex.examinador"> • Júri: {{ ex.examinador }}</span>
                                <span v-if="ex.observacoes"> • {{ ex.observacoes }}</span>
                            </span>
                        </div>

                        <a
                            v-if="ex.resultado !== 'Adiado'"
                            :href="route('alunos.exames.diploma', [meuPerfil.id, ex.id])"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-obsidian hover:bg-crimson text-white text-xs font-bold transition shadow-2xs shrink-0"
                        >
                            <span>🎓 Ver Diploma</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- ========================================================= -->
            <!-- ABA 4: PRESENÇAS & QUOTAS                                 -->
            <!-- ========================================================= -->
            <div v-if="abaAtiva === 'financeiro'" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Coluna Esquerda: Histórico de Mensalidades -->
                <section class="bg-white rounded-2xl border border-gray-200 shadow-2xs overflow-hidden flex flex-col">
                    <div class="p-4 sm:p-5 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="font-display font-bold text-base text-obsidian">Histórico de Mensalidades</h3>
                        <span class="px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-600 text-xs font-bold">
                            {{ meuPerfil.pagamentos?.length || 0 }}
                        </span>
                    </div>

                    <div v-if="!meuPerfil.pagamentos || !meuPerfil.pagamentos.length"
                        class="p-8 text-center text-sm text-gray-500">
                        Sem registos no histórico de mensalidades.
                    </div>

                    <ul v-else class="divide-y divide-gray-100 max-h-[460px] overflow-y-auto">
                        <li
                            v-for="pag in meuPerfil.pagamentos"
                            :key="pag.id"
                            class="px-5 py-3.5 flex items-center justify-between gap-3 text-sm"
                        >
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-obsidian">
                                        {{ String(pag.mes).padStart(2, '0') }}/{{ pag.ano }}
                                    </span>
                                    <span v-if="pag.numero_recibo"
                                        class="px-2 py-0.5 rounded bg-gray-100 text-gray-600 text-[10px] font-bold">
                                        {{ pag.numero_recibo }}
                                    </span>
                                </div>
                                <span v-if="pag.pago_em" class="text-xs text-gray-500 block mt-0.5">
                                    {{ pag.estado === 'Isento' ? 'Registado em' : 'Pago em' }} {{ new Date(pag.pago_em).toLocaleDateString('pt-PT') }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2">
                                <span class="font-bold text-obsidian">{{ Number(pag.valor).toFixed(2) }} €</span>
                                <span
                                    :class="pag.estado === 'Isento' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800'"
                                    class="px-2 py-0.5 rounded-md text-[11px] font-bold"
                                >
                                    {{ pag.estado }}
                                </span>
                                <a
                                    v-if="pag.tem_recibo || pag.recibo_pdf_path || pag.recibo_path"
                                    :href="route('pagamentos.recibo.download', pag.id)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="px-2.5 py-1 rounded-lg bg-obsidian hover:bg-crimson text-white text-[11px] font-bold transition"
                                >
                                    PDF
                                </a>
                            </div>
                        </li>
                    </ul>
                </section>

                <!-- Coluna Direita: Histórico de Presenças -->
                <section class="bg-white rounded-2xl border border-gray-200 shadow-2xs overflow-hidden flex flex-col">
                    <div class="p-4 sm:p-5 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="font-display font-bold text-base text-obsidian">Histórico de Presenças</h3>
                        <span class="px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-600 text-xs font-bold">
                            {{ meuPerfil.presencas?.length || 0 }}
                        </span>
                    </div>

                    <div v-if="!meuPerfil.presencas || !meuPerfil.presencas.length"
                        class="p-8 text-center text-sm text-gray-500">
                        Sem registos de presença na ficha.
                    </div>

                    <ul v-else class="divide-y divide-gray-100 max-h-[460px] overflow-y-auto">
                        <li
                            v-for="p in meuPerfil.presencas"
                            :key="p.id"
                            class="px-5 py-3.5 flex items-center justify-between text-sm"
                        >
                            <div>
                                <span class="font-semibold text-obsidian">
                                    {{ new Date(p.data_treino).toLocaleDateString('pt-PT') }}
                                </span>
                                <span class="text-xs text-gray-500 ml-2">• {{ p.polo }}</span>
                            </div>
                            <span
                                :class="p.estado === 'Presente' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-crimson'"
                                class="px-2.5 py-1 rounded-lg text-xs font-bold"
                            >
                                {{ p.estado }}
                            </span>
                        </li>
                    </ul>
                </section>
            </div>
        </template>

        <FotoPreviewModal
            :aberto="fotoAmpliadaAberta"
            :foto-url="meuPerfil?.foto_url"
            :nome="meuPerfil?.nome"
            :subtitulo="`${meuPerfil?.polo || ''} • ${meuPerfil?.escalao || ''} • ${meuPerfil?.graduacao || ''}`"
            @fechar="fotoAmpliadaAberta = false"
        />

        <!-- MODAL: CONVIDAR AMIGO PARA AULA EXPERIMENTAL -->
        <div
            v-if="modalConvidarAmigo"
            @click.self="modalConvidarAmigo = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-obsidian/70 backdrop-blur-xs"
        >
            <form
                @submit.prevent="enviarConviteAmigo"
                class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-gray-200 space-y-4 text-xs"
            >
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-crimson">Oferta 10% na Mensalidade</span>
                    <h3 class="font-display font-bold text-lg text-obsidian mt-0.5">Convidar Amigo para Aula Experimental</h3>
                    <p class="text-gray-500 mt-1">
                        A secretaria entrará em contacto para agendar a primeira aula gratuita no polo de <strong>{{ meuPerfil.polo }}</strong>.
                    </p>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 mb-1">Nome do Amigo *</label>
                    <input
                        v-model="formAmigo.nome"
                        type="text"
                        required
                        placeholder="Ex: João Silva"
                        class="w-full px-3 py-2 rounded-xl border border-gray-300"
                    >
                    <p v-if="formAmigo.errors.nome" class="text-crimson mt-1">{{ formAmigo.errors.nome }}</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Telemóvel (ou Encarregado) *</label>
                        <input
                            v-model="formAmigo.telefone"
                            type="text"
                            required
                            placeholder="912 345 678"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300"
                        >
                        <p v-if="formAmigo.errors.telefone" class="text-crimson mt-1">{{ formAmigo.errors.telefone }}</p>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Idade (Opcional)</label>
                        <input
                            v-model="formAmigo.idade"
                            type="number"
                            min="3"
                            max="99"
                            placeholder="Ex: 12"
                            class="w-full px-3 py-2 rounded-xl border border-gray-300"
                        >
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 mb-1">Observações / Horário Preferido</label>
                    <input
                        v-model="formAmigo.observacoes"
                        type="text"
                        placeholder="Ex: Quer experimentar na próxima terça-feira"
                        class="w-full px-3 py-2 rounded-xl border border-gray-300"
                    >
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                    <button
                        type="button"
                        @click="modalConvidarAmigo = false"
                        class="px-4 py-2 rounded-xl border border-gray-300 font-bold text-gray-600 cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        :disabled="formAmigo.processing"
                        class="px-4 py-2 rounded-xl bg-crimson hover:bg-crimson-hover disabled:opacity-50 text-white font-bold cursor-pointer"
                    >
                        Enviar Convite
                    </button>
                </div>
            </form>
        </div>
    </main>
</template> 