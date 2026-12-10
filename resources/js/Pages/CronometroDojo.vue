<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import logoKastelo from '../../images/logo_kastelo_bg_black.png';

// =========================================================================
// 1. PRESETS DE TREINO DO DOJO
// =========================================================================
const presets = [
    {
        id: 'tabata',
        nome: 'Tabata Clássico',
        descricao: '8 rondas • 20s / 10s',
        prep: 10,
        trabalho: 20,
        descanso: 10,
        rondas: 8,
        series: 1,
        descansoSerie: 60,
    },
    {
        id: 'kumite',
        nome: 'Kumite Explosivo',
        descricao: '6 rondas • 45s / 15s',
        prep: 10,
        trabalho: 45,
        descanso: 15,
        rondas: 6,
        series: 2,
        descansoSerie: 60,
    },
    {
        id: 'saco',
        nome: 'Saco / Plastrão',
        descricao: '5 rondas • 1:30 / 0:30',
        prep: 10,
        trabalho: 90,
        descanso: 30,
        rondas: 5,
        series: 1,
        descansoSerie: 60,
    },
    {
        id: 'circuito',
        nome: 'Circuito Estações',
        descricao: '10 estações • 40s / 20s',
        prep: 10,
        trabalho: 40,
        descanso: 20,
        rondas: 10,
        series: 1,
        descansoSerie: 60,
    },
];

const presetAtivo = ref('tabata');
const tituloSessao = ref('TREINO INTERVALADO • DOJO');

// Parâmetros configuráveis (em segundos)
const tempoPrep = ref(10);
const tempoTrabalho = ref(20);
const tempoDescanso = ref(10);
const totalRondas = ref(8);
const totalSeries = ref(1);
const tempoDescansoSerie = ref(60);

// Opções de interface
const somAtivo = ref(true);
const isFullscreen = ref(false);
const painelConfigAberto = ref(true);

// =========================================================================
// 2. ESTADO DO TEMPORIZADOR
// =========================================================================
// Fases: 'pronto' | 'prep' | 'trabalho' | 'descanso' | 'descanso_serie' | 'concluido'
const fase = ref('pronto');
const segundosRestantes = ref(tempoTrabalho.value);
const rondaAtual = ref(1);
const serieAtual = ref(1);
const aDecorrer = ref(false);
let intervalId = null;

const tempoFormatado = computed(() => {
    const mins = Math.floor(segundosRestantes.value / 60);
    const secs = segundosRestantes.value % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

const duracaoFaseAtual = computed(() => {
    if (fase.value === 'prep') return tempoPrep.value || 1;
    if (fase.value === 'trabalho') return tempoTrabalho.value || 1;
    if (fase.value === 'descanso') return tempoDescanso.value || 1;
    if (fase.value === 'descanso_serie') return tempoDescansoSerie.value || 1;
    return tempoTrabalho.value || 1;
});

const percentagemProgresso = computed(() => {
    if (fase.value === 'pronto') return 100;
    if (fase.value === 'concluido') return 0;
    return Math.min(100, Math.max(0, (segundosRestantes.value / duracaoFaseAtual.value) * 100));
});

const duracaoTotalEstimada = computed(() => {
    const porSerie =
        totalRondas.value * tempoTrabalho.value +
        Math.max(0, totalRondas.value - 1) * tempoDescanso.value;
    const total =
        tempoPrep.value +
        totalSeries.value * porSerie +
        Math.max(0, totalSeries.value - 1) * tempoDescansoSerie.value;
    const m = Math.floor(total / 60);
    const s = total % 60;
    return `${m}m ${String(s).padStart(2, '0')}s`;
});

const infoFase = computed(() => {
    switch (fase.value) {
        case 'prep':
            return {
                label: 'PREPARAÇÃO • YOI',
                sub: 'Posição inicial no tatami',
                bgClass: 'from-amber-900/80 via-amber-950/60 to-slateDark border-stoneGold',
                badgeClass: 'bg-stoneGold text-obsidian',
                barClass: 'bg-stoneGold',
            };
        case 'trabalho':
            return {
                label: 'TRABALHO • HAJIME!',
                sub: 'Intensidade máxima',
                bgClass: 'from-red-950 via-red-900/70 to-slateDark border-crimson',
                badgeClass: 'bg-crimson text-white',
                barClass: 'bg-crimson',
            };
        case 'descanso':
            return {
                label: 'DESCANSO • YAME',
                sub: 'Recuperação ativa / troca de estação',
                bgClass: 'from-emerald-950 via-emerald-900/60 to-slateDark border-emerald-500',
                badgeClass: 'bg-emerald-500 text-obsidian',
                barClass: 'bg-emerald-400',
            };
        case 'descanso_serie':
            return {
                label: 'INTERVALO ENTRE SÉRIES',
                sub: 'Hidratação e recuperação',
                bgClass: 'from-sky-950 via-sky-900/60 to-slateDark border-sky-400',
                badgeClass: 'bg-sky-400 text-obsidian',
                barClass: 'bg-sky-400',
            };
        case 'concluido':
            return {
                label: 'TREINO CONCLUÍDO • OSS!',
                sub: 'Excelente trabalho no tatami',
                bgClass: 'from-slateDark via-obsidian to-slateDark border-stoneGold',
                badgeClass: 'bg-stoneGold text-obsidian',
                barClass: 'bg-stoneGold',
            };
        default:
            return {
                label: 'PRONTO A INICIAR',
                sub: 'Configure os intervalos ou prima Iniciar',
                bgClass: 'from-slateDark via-obsidian to-slateDark border-white/15',
                badgeClass: 'bg-white/10 text-stoneGold',
                barClass: 'bg-crimson',
            };
    }
});

// =========================================================================
// 3. ÁUDIO SINTETIZADO (WEB AUDIO API — SEM DEPENDÊNCIAS EXTERNAS)
// =========================================================================
function tocarSom(tipo = 'tick') {
    if (!somAtivo.value) return;
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        const ctx = new AudioCtx();

        const bip = (freq, inicio, duracao, vol = 0.25, wave = 'sine') => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = wave;
            osc.frequency.setValueAtTime(freq, ctx.currentTime + inicio);
            gain.gain.setValueAtTime(vol, ctx.currentTime + inicio);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + inicio + duracao);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(ctx.currentTime + inicio);
            osc.stop(ctx.currentTime + inicio + duracao);
        };

        if (tipo === 'countdown') {
            // 3, 2, 1
            bip(660, 0, 0.14, 0.2, 'triangle');
        } else if (tipo === 'trabalho') {
            // Hajime! (tom agudo enérgico)
            bip(980, 0, 0.45, 0.32, 'sawtooth');
        } else if (tipo === 'descanso') {
            // Yame! (dois tons descendentes)
            bip(720, 0, 0.18, 0.25, 'triangle');
            bip(520, 0.2, 0.28, 0.25, 'triangle');
        } else if (tipo === 'fim') {
            // Fim da sessão (3 toques festivos)
            bip(660, 0, 0.18, 0.28, 'triangle');
            bip(880, 0.2, 0.18, 0.28, 'triangle');
            bip(1100, 0.4, 0.55, 0.32, 'triangle');
        }
    } catch (e) {
        // Ignorar se bloqueado pelo browser
    }
}

// =========================================================================
// 4. MOTOR DO CRONÓMETRO & TRANSIÇÕES DE FASE
// =========================================================================
function aplicarPreset(preset) {
    pararTimer();
    presetAtivo.value = preset.id;
    tempoPrep.value = preset.prep;
    tempoTrabalho.value = preset.trabalho;
    tempoDescanso.value = preset.descanso;
    totalRondas.value = preset.rondas;
    totalSeries.value = preset.series;
    tempoDescansoSerie.value = preset.descansoSerie;
    reiniciarSessao();
}

function iniciarOuPausar() {
    if (aDecorrer.value) {
        pararTimer();
        return;
    }

    if (fase.value === 'concluido') {
        reiniciarSessao();
    }

    if (fase.value === 'pronto') {
        rondaAtual.value = 1;
        serieAtual.value = 1;
        if (tempoPrep.value > 0) {
            fase.value = 'prep';
            segundosRestantes.value = tempoPrep.value;
        } else {
            fase.value = 'trabalho';
            segundosRestantes.value = tempoTrabalho.value;
            tocarSom('trabalho');
        }
    }

    aDecorrer.value = true;
    intervalId = setInterval(tick, 1000);
}

function pararTimer() {
    aDecorrer.value = false;
    if (intervalId) {
        clearInterval(intervalId);
        intervalId = null;
    }
}

function tick() {
    if (segundosRestantes.value > 1) {
        segundosRestantes.value -= 1;
        if (segundosRestantes.value <= 3) {
            tocarSom('countdown');
        }
        return;
    }

    avancarFase();
}

function avancarFase() {
    if (fase.value === 'prep') {
        fase.value = 'trabalho';
        segundosRestantes.value = tempoTrabalho.value;
        tocarSom('trabalho');
        return;
    }

    if (fase.value === 'trabalho') {
        // Ainda há rondas nesta série?
        if (rondaAtual.value < totalRondas.value) {
            if (tempoDescanso.value > 0) {
                fase.value = 'descanso';
                segundosRestantes.value = tempoDescanso.value;
                tocarSom('descanso');
            } else {
                rondaAtual.value += 1;
                segundosRestantes.value = tempoTrabalho.value;
                tocarSom('trabalho');
            }
            return;
        }

        // Acabou a série atual; há mais séries?
        if (serieAtual.value < totalSeries.value) {
            if (tempoDescansoSerie.value > 0) {
                fase.value = 'descanso_serie';
                segundosRestantes.value = tempoDescansoSerie.value;
                tocarSom('descanso');
            } else {
                serieAtual.value += 1;
                rondaAtual.value = 1;
                fase.value = 'trabalho';
                segundosRestantes.value = tempoTrabalho.value;
                tocarSom('trabalho');
            }
            return;
        }

        // Fim total do treino
        fase.value = 'concluido';
        segundosRestantes.value = 0;
        pararTimer();
        tocarSom('fim');
        return;
    }

    if (fase.value === 'descanso') {
        rondaAtual.value += 1;
        fase.value = 'trabalho';
        segundosRestantes.value = tempoTrabalho.value;
        tocarSom('trabalho');
        return;
    }

    if (fase.value === 'descanso_serie') {
        serieAtual.value += 1;
        rondaAtual.value = 1;
        fase.value = 'trabalho';
        segundosRestantes.value = tempoTrabalho.value;
        tocarSom('trabalho');
    }
}

function reiniciarSessao() {
    pararTimer();
    fase.value = 'pronto';
    rondaAtual.value = 1;
    serieAtual.value = 1;
    segundosRestantes.value = tempoTrabalho.value;
}

function ajustarParametro(campo, delta, min, max) {
    presetAtivo.value = 'custom';
    if (campo === 'prep') tempoPrep.value = Math.min(max, Math.max(min, tempoPrep.value + delta));
    if (campo === 'trabalho') tempoTrabalho.value = Math.min(max, Math.max(min, tempoTrabalho.value + delta));
    if (campo === 'descanso') tempoDescanso.value = Math.min(max, Math.max(min, tempoDescanso.value + delta));
    if (campo === 'rondas') totalRondas.value = Math.min(max, Math.max(min, totalRondas.value + delta));
    if (campo === 'series') totalSeries.value = Math.min(max, Math.max(min, totalSeries.value + delta));
    if (campo === 'descansoSerie') tempoDescansoSerie.value = Math.min(max, Math.max(min, tempoDescansoSerie.value + delta));

    if (fase.value === 'pronto') {
        segundosRestantes.value = tempoTrabalho.value;
    }
}

// =========================================================================
// 5. ECRÃ INTEIRO & ATALHOS DE TECLADO
// =========================================================================
function alternarFullscreen() {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen().catch(() => {});
    } else {
        document.exitFullscreen().catch(() => {});
    }
}

function handleFullscreenChange() {
    isFullscreen.value = !!document.fullscreenElement;
}

function handleKeydown(e) {
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;

    if (e.code === 'Space') {
        e.preventDefault();
        iniciarOuPausar();
    } else if (e.key.toLowerCase() === 'r') {
        reiniciarSessao();
    } else if (e.key.toLowerCase() === 'n' && fase.value !== 'pronto' && fase.value !== 'concluido') {
        avancarFase();
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
    document.addEventListener('fullscreenchange', handleFullscreenChange);
});

onUnmounted(() => {
    pararTimer();
    window.removeEventListener('keydown', handleKeydown);
    document.removeEventListener('fullscreenchange', handleFullscreenChange);
});
</script>

<template>
    <Head title="Cronómetro HIIT / Tabata Dojo | K'astelo - Karaté Leiria" />

    <div class="min-h-screen bg-obsidian text-white flex flex-col justify-between select-none overflow-x-hidden">
        <!-- BARRA SUPERIOR -->
        <header class="bg-slateDark/90 border-b border-white/10 px-4 sm:px-6 py-3">
            <div class="max-w-[1600px] mx-auto flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <Link :href="route('links-uteis')" class="flex items-center gap-2.5 group" title="Voltar a Links Úteis">
                        <img :src="logoKastelo" alt="K'astelo" class="w-9 h-9 object-contain rounded-lg">
                        <div class="hidden sm:block">
                            <span class="font-display font-bold text-sm tracking-wider text-white block leading-none">K'ASTELO</span>
                            <span class="text-[9px] font-semibold tracking-[0.2em] text-stoneGold uppercase">Cronómetro Dojo</span>
                        </div>
                    </Link>

                    <span class="hidden md:inline-block h-6 w-px bg-white/10 mx-1"></span>

                    <input
                        v-model="tituloSessao"
                        type="text"
                        aria-label="Título do Treino"
                        class="bg-obsidian/80 border border-white/15 focus:border-stoneGold rounded-lg px-3 py-1.5 text-xs sm:text-sm font-display font-bold uppercase tracking-wider text-stoneGold focus:outline-none w-52 sm:w-72"
                    >
                </div>

                <!-- Presets Rápidos -->
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex flex-wrap rounded-lg bg-obsidian p-1 border border-white/10 gap-1">
                        <button
                            v-for="p in presets"
                            :key="p.id"
                            type="button"
                            @click="aplicarPreset(p)"
                            :class="presetAtivo === p.id ? 'bg-crimson text-white' : 'text-gray-400 hover:text-white'"
                            class="px-2.5 py-1 rounded-md text-xs font-display font-bold transition-colors cursor-pointer"
                        >
                            {{ p.nome }}
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="painelConfigAberto = !painelConfigAberto"
                        class="px-3 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-xs font-semibold text-gray-200 cursor-pointer"
                    >
                        {{ painelConfigAberto ? 'Ocultar Ajustes' : 'Ajustar Tempos' }}
                    </button>

                    <button
                        type="button"
                        @click="somAtivo = !somAtivo"
                        :class="somAtivo ? 'bg-white/10 text-white' : 'bg-white/5 text-gray-500'"
                        class="p-2 rounded-lg border border-white/10 hover:bg-white/15 transition-colors cursor-pointer"
                        :title="somAtivo ? 'Som Ativo' : 'Som Desativado'"
                    >
                        <svg v-if="somAtivo" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                        </svg>
                        <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15zM17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        @click="alternarFullscreen"
                        class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 border border-white/15 text-xs font-semibold text-white cursor-pointer"
                    >
                        {{ isFullscreen ? 'Sair Ecrã Inteiro' : 'Ecrã Inteiro' }}
                    </button>
                </div>
            </div>
        </header>

        <!-- ÁREA PRINCIPAL -->
        <main class="flex-1 max-w-[1600px] w-full mx-auto px-4 sm:px-6 py-5 grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <!-- VISOR CENTRAL GIGANTE -->
            <section
                :class="[painelConfigAberto ? 'lg:col-span-8' : 'lg:col-span-12', infoFase.bgClass]"
                class="rounded-3xl bg-gradient-to-b border-2 p-6 sm:p-10 flex flex-col justify-between shadow-2xl transition-all duration-300"
            >
                <!-- Topo do Visor: Fase + Indicadores de Ronda/Série -->
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <span :class="infoFase.badgeClass" class="inline-block px-4 py-1.5 rounded-xl font-display font-bold text-sm sm:text-base tracking-widest uppercase shadow-md">
                            {{ infoFase.label }}
                        </span>
                        <p class="text-xs sm:text-sm text-gray-300 mt-2">{{ infoFase.sub }}</p>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="px-4 py-2.5 rounded-2xl bg-black/40 border border-white/10 text-center">
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-400">Ronda</span>
                            <span class="font-display font-bold text-xl sm:text-2xl text-white">
                                {{ rondaAtual }} <span class="text-sm text-gray-400">/ {{ totalRondas }}</span>
                            </span>
                        </div>

                        <div v-if="totalSeries > 1" class="px-4 py-2.5 rounded-2xl bg-black/40 border border-white/10 text-center">
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-400">Série</span>
                            <span class="font-display font-bold text-xl sm:text-2xl text-stoneGold">
                                {{ serieAtual }} <span class="text-sm text-gray-400">/ {{ totalSeries }}</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Relógio Central -->
                <div class="my-8 flex flex-col items-center justify-center text-center">
                    <div
                        :class="segundosRestantes <= 3 && aDecorrer ? 'scale-105 text-yellow-300' : 'text-white'"
                        class="font-display font-black text-[6.5rem] sm:text-[10rem] xl:text-[12rem] leading-none tracking-tight tabular-nums drop-shadow-2xl transition-transform duration-150"
                    >
                        {{ tempoFormatado }}
                    </div>

                    <!-- Barra de Progresso Visual da Fase -->
                    <div class="w-full max-w-2xl h-3.5 rounded-full bg-black/50 border border-white/10 overflow-hidden mt-6">
                        <div
                            :class="infoFase.barClass"
                            :style="{ width: `${percentagemProgresso}%` }"
                            class="h-full transition-all duration-300 ease-linear"
                        ></div>
                    </div>

                    <!-- Indicador visual de bolinhas por ronda -->
                    <div class="mt-5 flex flex-wrap justify-center gap-2">
                        <span
                            v-for="r in totalRondas"
                            :key="r"
                            :class="[
                                r < rondaAtual || fase === 'concluido'
                                    ? 'bg-emerald-400 border-emerald-300'
                                    : r === rondaAtual && fase !== 'pronto'
                                        ? 'bg-crimson border-white scale-110'
                                        : 'bg-white/10 border-white/20'
                            ]"
                            class="w-3.5 h-3.5 rounded-full border transition-all"
                        ></span>
                    </div>
                </div>

                <!-- Botões Principais de Controlo -->
                <div class="flex flex-wrap items-center justify-center gap-3 sm:gap-4">
                    <button
                        type="button"
                        @click="iniciarOuPausar"
                        :class="aDecorrer ? 'bg-amber-500 hover:bg-amber-400 text-obsidian' : 'bg-emerald-600 hover:bg-emerald-500 text-white'"
                        class="px-8 sm:px-12 py-4 rounded-2xl font-display font-bold text-base sm:text-lg uppercase tracking-wider shadow-xl transition-all active:scale-95 cursor-pointer"
                    >
                        {{ aDecorrer ? '⏸ Pausar' : fase === 'concluido' ? '↺ Repetir Treino' : '▶ Iniciar' }}
                    </button>

                    <button
                        v-if="fase !== 'pronto' && fase !== 'concluido'"
                        type="button"
                        @click="avancarFase"
                        class="px-5 py-4 rounded-2xl bg-white/10 hover:bg-white/20 border border-white/15 font-display font-bold text-sm uppercase tracking-wider text-white transition-all cursor-pointer"
                        title="Avançar para o próximo intervalo (Tecla N)"
                    >
                        Seguinte ⏭
                    </button>

                    <button
                        type="button"
                        @click="reiniciarSessao"
                        class="px-5 py-4 rounded-2xl bg-white/5 hover:bg-crimson border border-white/10 font-display font-bold text-sm uppercase tracking-wider text-gray-200 hover:text-white transition-all cursor-pointer"
                        title="Reiniciar sessão (Tecla R)"
                    >
                        ↺ Reiniciar
                    </button>
                </div>
            </section>

            <!-- PAINEL LATERAL DE CONFIGURAÇÃO -->
            <aside v-if="painelConfigAberto" class="lg:col-span-4 rounded-3xl bg-slateDark border border-white/10 p-6 flex flex-col justify-between gap-5">
                <div class="space-y-4">
                    <div class="flex items-center justify-between border-b border-white/10 pb-3">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-stoneGold">Configuração</span>
                            <h2 class="font-display font-bold text-lg text-white">Intervalos & Rondas</h2>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-obsidian border border-white/10 text-xs font-semibold text-gray-300">
                            Total: {{ duracaoTotalEstimada }}
                        </span>
                    </div>

                    <!-- Preparação -->
                    <div class="p-3.5 rounded-2xl bg-obsidian/80 border border-white/10 flex items-center justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-stoneGold">Preparação Inicial</p>
                            <p class="text-[11px] text-gray-400">Contagem antes do 1.º Hajime</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="ajustarParametro('prep', -5, 0, 60)" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 font-bold cursor-pointer">-</button>
                            <span class="w-12 text-center font-display font-bold text-base">{{ tempoPrep }}s</span>
                            <button type="button" @click="ajustarParametro('prep', 5, 0, 60)" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 font-bold cursor-pointer">+</button>
                        </div>
                    </div>

                    <!-- Trabalho -->
                    <div class="p-3.5 rounded-2xl bg-obsidian/80 border border-crimson/40 flex items-center justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-crimson">Tempo de Trabalho</p>
                            <p class="text-[11px] text-gray-400">Execução / Combate / Saco</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="ajustarParametro('trabalho', -5, 5, 600)" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 font-bold cursor-pointer">-</button>
                            <span class="w-12 text-center font-display font-bold text-base">{{ tempoTrabalho }}s</span>
                            <button type="button" @click="ajustarParametro('trabalho', 5, 5, 600)" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 font-bold cursor-pointer">+</button>
                        </div>
                    </div>

                    <!-- Descanso -->
                    <div class="p-3.5 rounded-2xl bg-obsidian/80 border border-emerald-500/30 flex items-center justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-400">Tempo de Descanso</p>
                            <p class="text-[11px] text-gray-400">Entre cada ronda</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="ajustarParametro('descanso', -5, 0, 300)" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 font-bold cursor-pointer">-</button>
                            <span class="w-12 text-center font-display font-bold text-base">{{ tempoDescanso }}s</span>
                            <button type="button" @click="ajustarParametro('descanso', 5, 0, 300)" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 font-bold cursor-pointer">+</button>
                        </div>
                    </div>

                    <!-- Rondas -->
                    <div class="p-3.5 rounded-2xl bg-obsidian/80 border border-white/10 flex items-center justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-white">Número de Rondas</p>
                            <p class="text-[11px] text-gray-400">Repetições por série</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="ajustarParametro('rondas', -1, 1, 30)" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 font-bold cursor-pointer">-</button>
                            <span class="w-12 text-center font-display font-bold text-base">{{ totalRondas }}</span>
                            <button type="button" @click="ajustarParametro('rondas', 1, 1, 30)" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 font-bold cursor-pointer">+</button>
                        </div>
                    </div>

                    <!-- Séries & Descanso entre séries -->
                    <div class="p-3.5 rounded-2xl bg-obsidian/80 border border-white/10 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-white">Séries / Blocos</p>
                                <p class="text-[11px] text-gray-400">Blocos completos de rondas</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="ajustarParametro('series', -1, 1, 10)" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 font-bold cursor-pointer">-</button>
                                <span class="w-12 text-center font-display font-bold text-base">{{ totalSeries }}</span>
                                <button type="button" @click="ajustarParametro('series', 1, 1, 10)" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 font-bold cursor-pointer">+</button>
                            </div>
                        </div>

                        <div v-if="totalSeries > 1" class="pt-2.5 border-t border-white/10 flex items-center justify-between">
                            <span class="text-xs text-sky-300 font-semibold">Descanso entre séries</span>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="ajustarParametro('descansoSerie', -10, 10, 300)" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 font-bold text-xs cursor-pointer">-</button>
                                <span class="w-12 text-center font-display font-bold text-sm">{{ tempoDescansoSerie }}s</span>
                                <button type="button" @click="ajustarParametro('descansoSerie', 10, 10, 300)" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 font-bold text-xs cursor-pointer">+</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Nota de Atalhos -->
                <div class="pt-3 border-t border-white/10 text-[11px] text-gray-400 flex flex-wrap justify-between gap-2">
                    <span><kbd class="px-1.5 py-0.5 rounded bg-white/10 text-white font-mono">Espaço</kbd> Iniciar/Pausar</span>
                    <span><kbd class="px-1.5 py-0.5 rounded bg-white/10 text-white font-mono">N</kbd> Seguinte</span>
                    <span><kbd class="px-1.5 py-0.5 rounded bg-white/10 text-white font-mono">R</kbd> Reiniciar</span>
                </div>
            </aside>
        </main>

        <!-- RODAPÉ -->
        <footer class="px-6 py-2.5 border-t border-white/5 text-center text-[11px] text-gray-500">
            K'astelo - Karaté Leiria • Cronómetro HIIT / Tabata & Intervalos para Dojo
        </footer>
    </div>
</template>