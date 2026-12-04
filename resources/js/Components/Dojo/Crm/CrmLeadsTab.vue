<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    pedidos: { type: Array, default: () => [] },
});

const { mostrarFeedback } = useToast();

// Filtros & Pesquisa
const pesquisa = ref('');
const filtroEstado = ref('todos'); // 'todos' | 'novo' | 'contactado'
const telefoneCopiadoId = ref(null);

// Modal WhatsApp
const modalWhatsappAberto = ref(false);
const leadSelecionada = ref(null);
const mensagemWhatsapp = ref('');
const templateAtivo = ref('boas_vindas');
const aEnviarWhatsapp = ref(false);

const totalNovos = computed(() =>
    props.pedidos.filter((p) => !p.estado || p.estado === 'Novo').length
);

const totalContactados = computed(() =>
    props.pedidos.filter((p) => p.estado === 'Contactado').length
);

const pedidosFiltrados = computed(() => {
    const termo = pesquisa.value.trim().toLowerCase();

    return props.pedidos.filter((p) => {
        const isContactado = p.estado === 'Contactado';
        if (filtroEstado.value === 'novo' && isContactado) return false;
        if (filtroEstado.value === 'contactado' && !isContactado) return false;

        if (!termo) return true;

        return [p.nome, p.telefone, p.email, p.polo, p.escalao, p.mensagem]
            .filter(Boolean)
            .some((campo) => String(campo).toLowerCase().includes(termo));
    });
});

function obterIniciais(nome) {
    if (!nome) return '?';
    const partes = nome.trim().split(/\s+/);
    if (partes.length === 1) return partes[0].slice(0, 2).toUpperCase();
    return (partes[0][0] + partes[partes.length - 1][0]).toUpperCase();
}

function formatarDataRelativa(dataStr) {
    if (!dataStr) return '';
    const data = new Date(dataStr);
    const agora = new Date();
    const diffDias = Math.floor((agora - data) / (1000 * 60 * 60 * 24));

    if (diffDias === 0) return 'Hoje';
    if (diffDias === 1) return 'Ontem';
    if (diffDias < 7) return `Há ${diffDias} dias`;
    return data.toLocaleDateString('pt-PT', { day: '2-digit', month: 'short' });
}

function formatarNumeroWa(telefone) {
    const limpo = String(telefone || '').replace(/[^0-9]/g, '');
    if (limpo.length === 9 && limpo.startsWith('9')) {
        return '351' + limpo;
    }
    return limpo;
}

function gerarMensagemTemplate(pedido, tipo = 'boas_vindas') {
    const nome = pedido?.nome || 'Praticante';
    const polo = pedido?.polo || 'Leiria';
    const escalao = pedido?.escalao || 'Karaté';

    const templates = {
        boas_vindas: `Olá ${nome}! Daqui fala o Treinador Tiago Caetano da K'astelo - Karaté Leiria. Recebemos o teu pedido de aula experimental gratuita (${escalao} • ${polo}). Qual o melhor dia para virem experimentar?`,
        agendamento: `Olá ${nome}! Confirmamos a tua aula experimental gratuita na K'astelo - Karaté Leiria (${polo}). Basta trazer roupa desportiva confortável e uma garrafa de água (no tatami treinamos descalços). Até já!`,
        lembrete: `Olá ${nome}! Passamos apenas para lembrar da aula experimental hoje no polo ${polo} (K'astelo - Karaté Leiria). Qualquer dúvida, estamos disponíveis por aqui!`,
    };

    return templates[tipo] || templates.boas_vindas;
}

function aplicarTemplate(tipo) {
    if (!leadSelecionada.value) return;
    templateAtivo.value = tipo;
    mensagemWhatsapp.value = gerarMensagemTemplate(leadSelecionada.value, tipo);
}

function linkWhatsappDireto(pedido) {
    const num = formatarNumeroWa(pedido.telefone);
    const texto = encodeURIComponent(gerarMensagemTemplate(pedido, 'boas_vindas'));
    return `https://wa.me/${num}?text=${texto}`;
}

async function copiarTelefone(pedido) {
    if (!pedido.telefone) return;
    try {
        await navigator.clipboard.writeText(pedido.telefone);
        telefoneCopiadoId.value = pedido.id;
        setTimeout(() => {
            if (telefoneCopiadoId.value === pedido.id) {
                telefoneCopiadoId.value = null;
            }
        }, 1800);
    } catch {
        mostrarFeedback('Não foi possível copiar o número.', 'error');
    }
}

function abrirModalWhatsapp(pedido) {
    leadSelecionada.value = pedido;
    templateAtivo.value = 'boas_vindas';
    mensagemWhatsapp.value = gerarMensagemTemplate(pedido, 'boas_vindas');
    modalWhatsappAberto.value = true;
}

function fecharModalWhatsapp() {
    modalWhatsappAberto.value = false;
    leadSelecionada.value = null;
    mensagemWhatsapp.value = '';
}

function enviarMensagemApi() {
    if (!leadSelecionada.value || !mensagemWhatsapp.value.trim()) return;

    aEnviarWhatsapp.value = true;
    router.post(
        route('pedidos.whatsapp', leadSelecionada.value.id),
        { mensagem: mensagemWhatsapp.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                mostrarFeedback(`Mensagem WhatsApp enviada para ${leadSelecionada.value.nome}!`);
                fecharModalWhatsapp();
            },
            onError: () => {
                mostrarFeedback('Não foi possível enviar a mensagem via Evolution API.', 'error');
            },
            onFinish: () => {
                aEnviarWhatsapp.value = false;
            },
        }
    );
}

function converterLead(pedido) {
    router.post(route('pedidos.converter', pedido.id), {}, {
        preserveScroll: true,
        onSuccess: () => mostrarFeedback(`${pedido.nome} convertido em praticante ativo!`),
    });
}

function arquivarLead(pedido) {
    router.patch(route('pedidos.arquivar', pedido.id), {}, {
        preserveScroll: true,
        onSuccess: () => mostrarFeedback('Lead arquivado.'),
    });
}

function handleKeydown(e) {
    if (e.key === 'Escape' && modalWhatsappAberto.value) {
        fecharModalWhatsapp();
    }
}

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
        <!-- Cabeçalho Superior -->
        <div class="p-5 sm:p-6 border-b border-gray-100 bg-gradient-to-r from-white via-gray-50/50 to-white">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-crimson animate-pulse"></span>
                        <h2 class="font-display font-bold text-lg sm:text-xl text-obsidian tracking-tight">
                            Pipeline de Captação
                        </h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-obsidian text-white text-xs font-bold">
                            {{ pedidos.length }}
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">
                        Acompanhe os pedidos de aula experimental, responda via WhatsApp e converta novos praticantes.
                    </p>
                </div>

                <!-- Filtros Rápidos por Estado -->
                <div class="flex flex-wrap items-center gap-1.5 bg-gray-100/90 p-1 rounded-xl border border-gray-200/70 self-start lg:self-auto">
                    <button
                        type="button"
                        @click="filtroEstado = 'todos'"
                        :class="filtroEstado === 'todos' ? 'bg-white text-obsidian shadow-xs' : 'text-gray-600 hover:text-obsidian'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer"
                    >
                        Todos ({{ pedidos.length }})
                    </button>
                    <button
                        type="button"
                        @click="filtroEstado = 'novo'"
                        :class="filtroEstado === 'novo' ? 'bg-white text-amber-800 shadow-xs' : 'text-gray-600 hover:text-obsidian'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        Novos ({{ totalNovos }})
                    </button>
                    <button
                        type="button"
                        @click="filtroEstado = 'contactado'"
                        :class="filtroEstado === 'contactado' ? 'bg-white text-blue-800 shadow-xs' : 'text-gray-600 hover:text-obsidian'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                        Contactados ({{ totalContactados }})
                    </button>
                </div>
            </div>

            <!-- Barra de Pesquisa -->
            <div v-if="pedidos.length > 0" class="mt-4 relative max-w-md">
                <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                </svg>
                <input
                    v-model="pesquisa"
                    type="text"
                    placeholder="Pesquisar por nome, telemóvel, polo ou escalão..."
                    class="w-full pl-10 pr-8 py-2 rounded-xl bg-white border border-gray-200 text-xs sm:text-sm text-obsidian placeholder-gray-400 focus:border-obsidian focus:ring-0 transition-colors"
                />
                <button
                    v-if="pesquisa"
                    type="button"
                    @click="pesquisa = ''"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-obsidian text-xs font-bold cursor-pointer"
                >
                    ✕
                </button>
            </div>
        </div>

        <!-- Estado Vazio -->
        <div v-if="!pedidos.length" class="py-14 px-6 text-center">
            <div class="w-12 h-12 rounded-2xl bg-gray-100 text-gray-400 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <p class="font-display font-bold text-base text-obsidian">Nenhum pedido pendente</p>
            <p class="text-xs text-gray-500 mt-1 max-w-sm mx-auto">
                Os pedidos submetidos no formulário de aula experimental do site aparecerão aqui automaticamente.
            </p>
        </div>

        <!-- Sem resultados na pesquisa -->
        <div v-else-if="!pedidosFiltrados.length" class="py-12 px-6 text-center">
            <p class="text-sm font-semibold text-gray-600">Nenhuma lead encontrada com os filtros atuais.</p>
            <button
                type="button"
                @click="pesquisa = ''; filtroEstado = 'todos'"
                class="mt-2 text-xs font-bold text-crimson hover:underline cursor-pointer"
            >
                Limpar filtros
            </button>
        </div>

        <!-- Grelha de Leads -->
        <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 p-5 sm:p-6 bg-gray-50/40">
            <article
                v-for="p in pedidosFiltrados"
                :key="p.id"
                class="group relative rounded-2xl bg-white border border-gray-200/90 hover:border-obsidian/30 shadow-2xs hover:shadow-md transition-all duration-200 flex flex-col justify-between overflow-hidden"
            >
                <!-- Barra lateral indicadora de estado -->
                <div
                    :class="p.estado === 'Contactado' ? 'bg-blue-500' : 'bg-amber-500'"
                    class="absolute inset-y-0 left-0 w-1"
                ></div>

                <div class="p-4 sm:p-5 pl-5 sm:pl-6 space-y-3.5">
                    <!-- Topo do Cartão: Avatar + Nome + Estado + Data -->
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div
                                :class="p.estado === 'Contactado' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-amber-50 text-amber-800 border-amber-200'"
                                class="w-10 h-10 rounded-xl border flex items-center justify-center font-display font-bold text-xs shrink-0"
                            >
                                {{ obterIniciais(p.nome) }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-display font-bold text-base text-obsidian truncate">
                                    {{ p.nome }}
                                </h3>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <button
                                        type="button"
                                        @click="copiarTelefone(p)"
                                        title="Clique para copiar o número"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-gray-700 hover:text-obsidian transition cursor-pointer"
                                    >
                                        <span>{{ p.telefone }}</span>
                                        <span v-if="telefoneCopiadoId === p.id" class="text-[10px] font-bold text-emerald-600">✓ Copiado</span>
                                        <svg v-else class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span
                                :class="p.estado === 'Contactado'
                                    ? 'bg-blue-50 text-blue-700 border-blue-200/80'
                                    : 'bg-amber-50 text-amber-800 border-amber-200/80'"
                                class="px-2.5 py-0.5 rounded-full border text-[10px] font-bold uppercase tracking-wider"
                            >
                                {{ p.estado || 'Novo' }}
                            </span>
                            <span class="text-[11px] text-gray-400">
                                {{ formatarDataRelativa(p.created_at) }}
                            </span>
                        </div>
                    </div>

                    <!-- Badges de Polo e Escalão -->
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 text-xs font-medium">
                            <svg class="w-3.5 h-3.5 text-crimson shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            </svg>
                            {{ p.polo || 'Polo não indicado' }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 text-xs font-medium">
                            <svg class="w-3.5 h-3.5 text-stoneGold shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            {{ p.escalao || 'Escalão não indicado' }}
                        </span>
                    </div>

                    <!-- Observações do Candidato -->
                    <div
                        v-if="p.mensagem"
                        class="text-xs text-gray-600 bg-offwhite/90 px-3 py-2.5 rounded-xl border border-gray-200/60 leading-relaxed"
                    >
                        <span class="font-semibold text-gray-700">Nota:</span> "{{ p.mensagem }}"
                    </div>
                </div>

                <!-- Rodapé de Ações -->
                <div class="px-4 sm:px-5 pl-5 sm:pl-6 py-3 bg-gray-50/80 border-t border-gray-100 space-y-2">
                    <!-- Ações WhatsApp -->
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="abrirModalWhatsapp(p)"
                            :disabled="!p.telefone"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-40 text-white text-xs font-bold shadow-2xs transition cursor-pointer"
                        >
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z" />
                            </svg>
                            <span>WhatsApp Dojo</span>
                        </button>

                        <a
                            v-if="p.telefone"
                            :href="linkWhatsappDireto(p)"
                            target="_blank"
                            rel="noopener noreferrer"
                            title="Abrir conversa direta no WhatsApp Web / App"
                            class="inline-flex items-center gap-1 py-2 px-3 rounded-xl bg-white hover:bg-emerald-50 text-emerald-700 border border-gray-200 hover:border-emerald-300 text-xs font-bold transition"
                        >
                            <span>wa.me</span>
                            <span class="text-[10px]">↗</span>
                        </a>
                    </div>

                    <!-- Ações de Pipeline -->
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="converterLead(p)"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl bg-obsidian hover:bg-crimson text-white text-xs font-bold transition cursor-pointer"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Converter em Atleta</span>
                        </button>

                        <button
                            type="button"
                            @click="arquivarLead(p)"
                            class="py-2 px-3 rounded-xl bg-white hover:bg-gray-100 border border-gray-200 text-gray-600 text-xs font-semibold transition cursor-pointer"
                        >
                            Arquivar
                        </button>
                    </div>
                </div>
            </article>
        </div>
    </div>

    <!-- Modal Melhorado de Envio Direto via Evolution API -->
    <div
        v-if="modalWhatsappAberto && leadSelecionada"
        @click.self="fecharModalWhatsapp"
        class="fixed inset-0 z-50 flex items-center justify-center bg-obsidian/70 backdrop-blur-xs p-4"
    >
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-gray-200 overflow-hidden animate-fade-up">
            <!-- Cabeçalho Escuro Institucional -->
            <div class="px-6 py-4 bg-obsidian text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-display font-bold text-xs">
                        {{ obterIniciais(leadSelecionada.nome) }}
                    </div>
                    <div>
                        <h3 class="font-display font-bold text-sm sm:text-base text-white">Enviar WhatsApp pelo Dojo</h3>
                        <p class="text-xs text-gray-300">
                            {{ leadSelecionada.nome }} • <span class="text-stoneGold font-semibold">{{ leadSelecionada.telefone }}</span>
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="fecharModalWhatsapp"
                    class="p-1.5 rounded-lg text-gray-400 hover:text-white hover:bg-white/10 transition cursor-pointer"
                >
                    ✕
                </button>
            </div>

            <div class="p-6 space-y-4">
                <!-- Seletor de Mensagens Rápidas -->
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">
                        Modelos Rápidos
                    </label>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            type="button"
                            @click="aplicarTemplate('boas_vindas')"
                            :class="templateAtivo === 'boas_vindas' ? 'bg-obsidian text-white border-obsidian' : 'bg-gray-100 text-gray-700 border-gray-200 hover:bg-gray-200/70'"
                            class="px-3 py-1.5 rounded-lg border text-xs font-semibold transition cursor-pointer"
                        >
                            1.º Contacto
                        </button>
                        <button
                            type="button"
                            @click="aplicarTemplate('agendamento')"
                            :class="templateAtivo === 'agendamento' ? 'bg-obsidian text-white border-obsidian' : 'bg-gray-100 text-gray-700 border-gray-200 hover:bg-gray-200/70'"
                            class="px-3 py-1.5 rounded-lg border text-xs font-semibold transition cursor-pointer"
                        >
                            Confirmar Aula
                        </button>
                        <button
                            type="button"
                            @click="aplicarTemplate('lembrete')"
                            :class="templateAtivo === 'lembrete' ? 'bg-obsidian text-white border-obsidian' : 'bg-gray-100 text-gray-700 border-gray-200 hover:bg-gray-200/70'"
                            class="px-3 py-1.5 rounded-lg border text-xs font-semibold transition cursor-pointer"
                        >
                            Lembrete Hoje
                        </button>
                    </div>
                </div>

                <!-- Caixa de Texto com Estilo Bolha WhatsApp -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-[11px] font-bold uppercase tracking-wider text-gray-500">
                            Mensagem a Enviar
                        </label>
                        <span class="text-[11px] text-gray-400">
                            {{ mensagemWhatsapp.length }} caracteres
                        </span>
                    </div>
                    <textarea
                        v-model="mensagemWhatsapp"
                        rows="5"
                        class="w-full p-3.5 rounded-xl bg-emerald-50/40 border border-emerald-200/80 text-xs sm:text-sm text-obsidian leading-relaxed focus:bg-white focus:border-emerald-600 focus:ring-0 transition"
                        placeholder="Escreva a mensagem para o interessado..."
                    ></textarea>
                </div>

                <!-- Rodapé do Modal -->
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <span class="text-[11px] text-gray-400">
                        Marca automaticamente como <strong>Contactado</strong>
                    </span>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="fecharModalWhatsapp"
                            class="px-4 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-600 hover:bg-gray-50 transition cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            @click="enviarMensagemApi"
                            :disabled="aEnviarWhatsapp || !mensagemWhatsapp.trim()"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-bold shadow-sm transition cursor-pointer"
                        >
                            <span>{{ aEnviarWhatsapp ? 'A enviar...' : 'Enviar via WhatsApp' }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>