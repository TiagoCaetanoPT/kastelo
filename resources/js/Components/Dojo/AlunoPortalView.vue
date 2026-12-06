<script setup>
import { ref, computed } from 'vue';
import FotoPreviewModal from './FotoPreviewModal.vue';

const props = defineProps({
    meuPerfil: Object,
});

const mostrarPresencas = ref(false);
const mostrarMensalidades = ref(false);
const fotoAmpliadaAberta = ref(false);

const iniciais = computed(() => {
    const partes = (props.meuPerfil?.nome || '').trim().split(/\s+/).filter(Boolean);
    if (!partes.length) return '?';
    if (partes.length === 1) return partes[0].slice(0, 2).toUpperCase();
    return (partes[0][0] + partes[partes.length - 1][0]).toUpperCase();
});
</script>

<template>
    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div v-if="!meuPerfil" class="bg-white p-8 rounded-2xl border border-gray-200 text-center space-y-2">
            <h2 class="font-display font-bold text-lg text-obsidian">Ficha de Praticante ainda não associada</h2>
            <p class="text-sm text-gray-500">Contacte a secretaria ou o treinador para associar a sua ficha de atleta a
                esta conta.</p>
        </div>

        <template v-else>
            <section
                class="bg-obsidian text-white p-6 sm:p-8 rounded-2xl shadow-lg border-b-4 border-crimson flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div class="flex items-center gap-4 min-w-0">
                    <!-- Fotografia / Avatar do Praticante -->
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

                    <div class="min-w-0">
                        <span class="text-[11px] font-bold uppercase tracking-widest text-stoneGold block truncate">
                            {{ meuPerfil.polo }} • {{ meuPerfil.escalao }}
                        </span>
                        <h1 class="font-display font-bold text-2xl sm:text-3xl mt-1 truncate">{{ meuPerfil.nome }}</h1>
                        <p class="text-xs text-gray-300 mt-1">
                            Telemóvel: {{ meuPerfil.telefone }}
                            <span v-if="meuPerfil.nif"> • NIF: {{ meuPerfil.nif }}</span>
                        </p>
                    </div>
                </div>

                <div class="bg-white/10 border border-white/15 px-4 py-3 rounded-xl text-left sm:text-right shrink-0">
                    <p class="text-[10px] uppercase tracking-wider text-stoneGold font-bold">Graduação Atual</p>
                    <p class="font-display font-bold text-lg text-white">{{ meuPerfil.graduacao }}</p>
                    <span v-if="meuPerfil.apto_exame"
                        class="inline-block mt-1 px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px] font-bold">
                        ★ Apto para Exame
                    </span>
                </div>
            </section>

            <!-- CARTÕES DE RESUMO -->
            <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-sm">
                    <p class="text-xs font-bold uppercase text-gray-400">Mensalidade</p>
                    <p :class="{
                        'text-emerald-600': meuPerfil.mensalidade_estado === 'Pago',
                        'text-blue-600': meuPerfil.mensalidade_estado === 'Isento',
                        'text-crimson': meuPerfil.mensalidade_estado === 'Pendente',
                    }" class="font-display font-bold text-2xl mt-1">
                        {{ meuPerfil.mensalidade_estado }}
                    </p>
                    <p v-if="meuPerfil.mensalidade_estado === 'Pendente' && Number(meuPerfil.divida_acumulada) > 0"
                        class="text-xs font-bold text-crimson mt-1">
                        Em dívida: {{ Number(meuPerfil.divida_acumulada).toFixed(2) }} € ({{ meuPerfil.meses_em_atraso }} {{ meuPerfil.meses_em_atraso === 1 ? 'mês' : 'meses' }})
                    </p>
                    <p v-else class="text-xs text-gray-500 mt-1">
                        Quota: {{ Number(meuPerfil.mensalidade_valor).toFixed(2) }} € / mês
                    </p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-sm">
                    <p class="text-xs font-bold uppercase text-gray-400">Seguro Desportivo FNK-P</p>
                    <p :class="meuPerfil.seguro_estado === 'Ativo' ? 'text-blue-600' : 'text-amber-600'"
                        class="font-display font-bold text-2xl mt-1">
                        {{ meuPerfil.seguro_estado }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">Cobertura federativa</p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-sm">
                    <p class="text-xs font-bold uppercase text-gray-400">Treinos Realizados</p>
                    <p class="font-display font-bold text-2xl text-obsidian mt-1">{{ meuPerfil.presencas_count || 0 }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">De {{ meuPerfil.sessoes_registadas || 0 }} aulas registadas
                    </p>
                </div>
            </section>

            <!-- ALERTA DE MENSALIDADES POR LIQUIDAR (SE EXISTIREM) -->
            <section v-if="meuPerfil.meses_pendentes && meuPerfil.meses_pendentes.length"
                class="bg-red-50/80 border border-red-200 p-5 rounded-2xl space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-display font-bold text-sm text-crimson">
                        Mensalidades Pendentes de Regularização
                    </h3>
                    <span class="px-2.5 py-1 rounded-lg bg-crimson text-white text-xs font-bold">
                        Total: {{ Number(meuPerfil.divida_acumulada).toFixed(2) }} €
                    </span>
                </div>
                <div class="flex flex-wrap gap-2 pt-1">
                    <span v-for="m in meuPerfil.meses_pendentes" :key="`${m.ano}-${m.mes}`"
                        class="px-3 py-1 rounded-lg bg-white border border-red-200 text-xs font-bold text-crimson">
                        {{ m.label }} ({{ Number(meuPerfil.mensalidade_valor).toFixed(2) }} €)
                    </span>
                </div>
            </section>

            <!-- OBSERVAÇÕES PÚBLICAS DO DOJO -->
            <section v-if="meuPerfil.notas" class="bg-white p-5 rounded-2xl border border-gray-200 shadow-sm">
                <h3 class="font-display font-bold text-sm text-obsidian mb-1">Observações do Dojo</h3>
                <p class="text-sm text-gray-600 whitespace-pre-line">{{ meuPerfil.notas }}</p>
            </section>

            <!-- HISTÓRICO DE PRESENÇAS (MINIMIZÁVEL) -->
            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <button
                    type="button"
                    @click="mostrarPresencas = !mostrarPresencas"
                    class="w-full p-4 sm:p-5 flex items-center justify-between text-left hover:bg-gray-50/80 transition cursor-pointer"
                >
                    <div class="flex items-center gap-2.5">
                        <h3 class="font-display font-bold text-base text-obsidian">Meu Histórico de Presenças</h3>
                        <span class="px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-600 text-xs font-bold">
                            {{ meuPerfil.presencas?.length || 0 }}
                        </span>
                    </div>
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-500">
                        <span>{{ mostrarPresencas ? 'Minimizar' : 'Ver histórico' }}</span>
                        <svg
                            :class="{ 'rotate-180': mostrarPresencas }"
                            class="w-4 h-4 transition-transform duration-200"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </button>

                <div v-show="mostrarPresencas" class="border-t border-gray-100">
                    <div v-if="!meuPerfil.presencas || !meuPerfil.presencas.length"
                        class="p-6 text-center text-sm text-gray-500">
                        Ainda não existem registos de presença na sua ficha.
                    </div>
                    <ul v-else class="divide-y divide-gray-100 max-h-96 overflow-y-auto">
                        <li v-for="p in meuPerfil.presencas" :key="p.id"
                            class="px-5 py-3.5 flex items-center justify-between text-sm">
                            <div>
                                <span class="font-semibold text-obsidian">{{ new
                                    Date(p.data_treino).toLocaleDateString('pt-PT') }}</span>
                                <span class="text-xs text-gray-500 ml-2">• {{ p.polo }}</span>
                            </div>
                            <span
                                :class="p.estado === 'Presente' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-crimson'"
                                class="px-2.5 py-1 rounded-lg text-xs font-bold">
                                {{ p.estado }}
                            </span>
                        </li>
                    </ul>
                </div>
            </section>

            <!-- HISTÓRICO DE MENSALIDADES LIQUIDADAS / ISENTAS (MINIMIZÁVEL) -->
            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <button
                    type="button"
                    @click="mostrarMensalidades = !mostrarMensalidades"
                    class="w-full p-4 sm:p-5 flex items-center justify-between text-left hover:bg-gray-50/80 transition cursor-pointer"
                >
                    <div class="flex items-center gap-2.5">
                        <h3 class="font-display font-bold text-base text-obsidian">Histórico de Mensalidades</h3>
                        <span class="px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-600 text-xs font-bold">
                            {{ meuPerfil.pagamentos?.length || 0 }}
                        </span>
                    </div>
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-500">
                        <span>{{ mostrarMensalidades ? 'Minimizar' : 'Ver histórico' }}</span>
                        <svg
                            :class="{ 'rotate-180': mostrarMensalidades }"
                            class="w-4 h-4 transition-transform duration-200"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </button>

                <div v-show="mostrarMensalidades" class="border-t border-gray-100">
                    <div v-if="!meuPerfil.pagamentos || !meuPerfil.pagamentos.length"
                        class="p-6 text-center text-sm text-gray-500">
                        Ainda não existem registos no histórico de mensalidades.
                    </div>
                    <ul v-else class="divide-y divide-gray-100 max-h-96 overflow-y-auto">
                        <li v-for="pag in meuPerfil.pagamentos" :key="pag.id"
                            class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-sm">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-obsidian">
                                        {{ String(pag.mes).padStart(2, '0') }}/{{ pag.ano }}
                                    </span>
                                    <span v-if="pag.numero_recibo"
                                        class="px-2 py-0.5 rounded bg-gray-100 text-gray-600 text-[11px] font-bold">
                                        {{ pag.numero_recibo }}
                                    </span>
                                </div>
                                <span v-if="pag.pago_em" class="text-xs text-gray-500 block mt-0.5">
                                    {{ pag.estado === 'Isento' ? 'Registado em' : 'Pago em' }} {{ new Date(pag.pago_em).toLocaleDateString('pt-PT') }}
                                </span>
                                <span v-if="pag.observacoes && pag.estado === 'Isento'"
                                    class="block text-xs text-blue-700 mt-0.5">
                                    Motivo: {{ pag.observacoes }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <span class="font-bold text-obsidian">{{ Number(pag.valor).toFixed(2) }} €</span>
                                <span
                                    :class="pag.estado === 'Isento' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800'"
                                    class="px-2.5 py-1 rounded-lg text-xs font-bold">
                                    {{ pag.estado }}
                                </span>

                                <a
                                    v-if="pag.tem_recibo || pag.recibo_pdf_path || pag.recibo_path"
                                    :href="route('pagamentos.recibo.download', pag.id)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-obsidian hover:bg-crimson text-white text-xs font-bold transition shadow-2xs"
                                    title="Abrir Fatura / Recibo em PDF num novo separador"
                                >
                                    <span>Ver PDF</span>
                                </a>
                            </div>
                        </li>
                    </ul>
                </div>
            </section>
        </template>

        <FotoPreviewModal
            :aberto="fotoAmpliadaAberta"
            :foto-url="meuPerfil?.foto_url"
            :nome="meuPerfil?.nome"
            :subtitulo="`${meuPerfil?.polo || ''} • ${meuPerfil?.escalao || ''} • ${meuPerfil?.graduacao || ''}`"
            @fechar="fotoAmpliadaAberta = false"
        />
    </main>
</template>