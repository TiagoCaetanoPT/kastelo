<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import logoKastelo from '../../images/logo_kastelo_bg_black.png';

// =========================================================================
// 1. CONFIGURAÇÕES DO COMBATE
// =========================================================================
const categoria = ref('KUMITE • TATAMI 1');
const duracaoInicial = ref(90); // segundos (90s = 1:30, 120s = 2:00, 180s = 3:00)
const regra8Pontos = ref(true);
const somAtivo = ref(true);
const mostrarAjuda = ref(false);
const isFullscreen = ref(false);

// =========================================================================
// 2. ESTADO DO CRONÓMETRO
// =========================================================================
const tempoRestante = ref(duracaoInicial.value);
const aDecorrer = ref(false);
const atoshiBarakuTocado = ref(false);
let timerInterval = null;

const tempoFormatado = computed(() => {
    const mins = Math.floor(tempoRestante.value / 60);
    const secs = tempoRestante.value % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

const emAtoshiBaraku = computed(() => tempoRestante.value > 0 && tempoRestante.value <= 15);

// =========================================================================
// 3. ESTADO DOS COMPETIDORES (AKA = VERMELHO | AO = AZUL)
// =========================================================================
const aka = ref({
    nome: 'AKA',
    clube: "K'astelo - Karaté Leiria",
    pontos: 0,
    senshu: false,
    faltas: 0, // 0..5 (1=C1, 2=C2, 3=C3, 4=HC, 5=H)
    kiken: false,
});

const ao = ref({
    nome: 'AO',
    clube: "K'astelo - Karaté Leiria",
    pontos: 0,
    senshu: false,
    faltas: 0,
    kiken: false,
});

const vencedorManual = ref(null); // 'aka' | 'ao' | 'empate' | null

// =========================================================================
// 4. SINTETIZADOR DE SOM (APITO / BUZZER OFICIAL SEM FICHEIROS EXTERNOS)
// =========================================================================
function tocarApito(tipo = 'fim') {
    if (!somAtivo.value) return;
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        const ctx = new AudioCtx();

        const tocarBip = (freq, inicio, duracao, vol = 0.25) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sawtooth';
            osc.frequency.setValueAtTime(freq, ctx.currentTime + inicio);
            gain.gain.setValueAtTime(vol, ctx.currentTime + inicio);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + inicio + duracao);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(ctx.currentTime + inicio);
            osc.stop(ctx.currentTime + inicio + duracao);
        };

        if (tipo === 'atoshi') {
            // Dois bips curtos aos 15s (Atoshi Baraku)
            tocarBip(880, 0, 0.22);
            tocarBip(880, 0.3, 0.22);
        } else if (tipo === 'ponto') {
            tocarBip(660, 0, 0.08, 0.1);
        } else {
            // Apito longo de fim de combate
            tocarBip(780, 0, 0.9, 0.3);
        }
    } catch (e) {
        // Ignorar caso o browser bloqueie áudio antes de interação
    }
}

// =========================================================================
// 5. LÓGICA DE PONTUAÇÃO, FALTAS E VENCEDOR (WKF)
// =========================================================================
const resultadoCombate = computed(() => {
    if (vencedorManual.value) {
        if (vencedorManual.value === 'aka') return { lado: 'aka', motivo: 'Decisão / Hantei' };
        if (vencedorManual.value === 'ao') return { lado: 'ao', motivo: 'Decisão / Hantei' };
        return { lado: 'empate', motivo: 'Hikiwake (Empate)' };
    }

    // Desqualificação (Hansoku = 5) ou Kiken
    if (aka.value.faltas >= 5) return { lado: 'ao', motivo: 'Hansoku (Desqualificação AKA)' };
    if (ao.value.faltas >= 5) return { lado: 'aka', motivo: 'Hansoku (Desqualificação AO)' };
    if (aka.value.kiken) return { lado: 'ao', motivo: 'Kiken (Desistência AKA)' };
    if (ao.value.kiken) return { lado: 'aka', motivo: 'Kiken (Desistência AO)' };

    // Diferença de 8 pontos
    if (regra8Pontos.value) {
        if (aka.value.pontos - ao.value.pontos >= 8) {
            return { lado: 'aka', motivo: 'Diferença de 8 Pontos' };
        }
        if (ao.value.pontos - aka.value.pontos >= 8) {
            return { lado: 'ao', motivo: 'Diferença de 8 Pontos' };
        }
    }

    // Fim do tempo regulamentar
    if (tempoRestante.value === 0) {
        if (aka.value.pontos > ao.value.pontos) return { lado: 'aka', motivo: 'Vitória por Pontos' };
        if (ao.value.pontos > aka.value.pontos) return { lado: 'ao', motivo: 'Vitória por Pontos' };
        if (aka.value.senshu) return { lado: 'aka', motivo: 'Vitória por Senshu' };
        if (ao.value.senshu) return { lado: 'ao', motivo: 'Vitória por Senshu' };
        return { lado: 'hantei', motivo: 'Empate — Aguardar Hantei' };
    }

    return null;
});

watch(resultadoCombate, (novoRes, antigoRes) => {
    if (novoRes && !antigoRes && novoRes.lado !== 'hantei') {
        pausarTempo();
        tocarApito('fim');
    }
});

function adicionarPontos(lado, valor) {
    const alvo = lado === 'aka' ? aka.value : ao.value;
    const novoValor = Math.max(0, alvo.pontos + valor);
    alvo.pontos = novoValor;
    if (valor > 0) tocarApito('ponto');
}

function alternarSenshu(lado) {
    if (lado === 'aka') {
        aka.value.senshu = !aka.value.senshu;
        if (aka.value.senshu) ao.value.senshu = false;
    } else {
        ao.value.senshu = !ao.value.senshu;
        if (ao.value.senshu) aka.value.senshu = false;
    }
}

function definirFaltas(lado, nivel) {
    const alvo = lado === 'aka' ? aka.value : ao.value;
    // Se clicar no mesmo nível ativo, reduz 1 nível; caso contrário define o nível
    alvo.faltas = alvo.faltas === nivel ? nivel - 1 : nivel;
}

function alternarKiken(lado) {
    const alvo = lado === 'aka' ? aka.value : ao.value;
    alvo.kiken = !alvo.kiken;
}

// =========================================================================
// 6. CONTROLOS DO CRONÓMETRO
// =========================================================================
function iniciarTempo() {
    if (aDecorrer.value || tempoRestante.value <= 0) return;
    aDecorrer.value = true;
    timerInterval = setInterval(() => {
        if (tempoRestante.value > 0) {
            tempoRestante.value -= 1;

            if (tempoRestante.value === 15 && !atoshiBarakuTocado.value) {
                atoshiBarakuTocado.value = true;
                tocarApito('atoshi');
            }

            if (tempoRestante.value === 0) {
                pausarTempo();
                tocarApito('fim');
            }
        }
    }, 1000);
}

function pausarTempo() {
    aDecorrer.value = false;
    if (timerInterval) {
        clearInterval(timerInterval);
        timerInterval = null;
    }
}

function alternarTempo() {
    if (aDecorrer.value) pausarTempo();
    else iniciarTempo();
}

function ajustarSegundos(delta) {
    tempoRestante.value = Math.max(0, tempoRestante.value + delta);
    if (tempoRestante.value > 15) {
        atoshiBarakuTocado.value = false;
    }
}

function definirPresetTempo(segundos) {
    pausarTempo();
    duracaoInicial.value = segundos;
    tempoRestante.value = segundos;
    atoshiBarakuTocado.value = false;
}

function novoCombate(trocarNomes = false) {
    pausarTempo();
    tempoRestante.value = duracaoInicial.value;
    atoshiBarakuTocado.value = false;
    vencedorManual.value = null;

    const nomeAka = trocarNomes ? 'AKA' : aka.value.nome;
    const clubeAka = trocarNomes ? "K'astelo - Karaté Leiria" : aka.value.clube;
    const nomeAo = trocarNomes ? 'AO' : ao.value.nome;
    const clubeAo = trocarNomes ? "K'astelo - Karaté Leiria" : ao.value.clube;

    aka.value = { nome: nomeAka, clube: clubeAka, pontos: 0, senshu: false, faltas: 0, kiken: false };
    ao.value = { nome: nomeAo, clube: clubeAo, pontos: 0, senshu: false, faltas: 0, kiken: false };
}

// =========================================================================
// 7. ECRÃ INTEIRO & ATALHOS DE TECLADO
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
    // Ignorar atalhos enquanto o utilizador escreve nos inputs de nome/categoria
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;

    if (e.code === 'Space') {
        e.preventDefault();
        alternarTempo();
    } else if (e.key === '1') {
        adicionarPontos('aka', 1);
    } else if (e.key === '2') {
        adicionarPontos('aka', 2);
    } else if (e.key === '3') {
        adicionarPontos('aka', 3);
    } else if (e.key === '7') {
        adicionarPontos('ao', 1);
    } else if (e.key === '8') {
        adicionarPontos('ao', 2);
    } else if (e.key === '9') {
        adicionarPontos('ao', 3);
    } else if (e.key.toLowerCase() === 'r') {
        novoCombate(false);
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
    document.addEventListener('fullscreenchange', handleFullscreenChange);
});

onUnmounted(() => {
    pausarTempo();
    window.removeEventListener('keydown', handleKeydown);
    document.removeEventListener('fullscreenchange', handleFullscreenChange);
});

const niveisFalta = [
    { nivel: 1, label: 'C1' },
    { nivel: 2, label: 'C2' },
    { nivel: 3, label: 'C3' },
    { nivel: 4, label: 'HC' },
    { nivel: 5, label: 'H' },
];
</script>

<template>
    <Head title="Scoreboard Kumite WKF | K'astelo - Karaté Leiria" />

    <div class="min-h-screen bg-obsidian text-white flex flex-col justify-between select-none overflow-x-hidden">
        <!-- BARRA SUPERIOR DE MESA -->
        <header class="bg-slateDark/90 border-b border-white/10 px-4 sm:px-6 py-3">
            <div class="max-w-[1600px] mx-auto flex flex-wrap items-center justify-between gap-3">
                <!-- Identidade K'astelo -->
                <div class="flex items-center gap-3">
                    <Link :href="route('links-uteis')" class="flex items-center gap-2.5 group" title="Voltar a Links Úteis">
                        <img :src="logoKastelo" alt="K'astelo" class="w-9 h-9 object-contain rounded-lg">
                        <div class="hidden sm:block">
                            <span class="font-display font-bold text-sm tracking-wider text-white block leading-none">K'ASTELO</span>
                            <span class="text-[9px] font-semibold tracking-[0.2em] text-stoneGold uppercase">Scoreboard Kumite</span>
                        </div>
                    </Link>

                    <span class="hidden md:inline-block h-6 w-px bg-white/10 mx-1"></span>

                    <input
                        v-model="categoria"
                        type="text"
                        aria-label="Categoria ou Tatami"
                        class="bg-obsidian/80 border border-white/15 focus:border-stoneGold rounded-lg px-3 py-1.5 text-xs sm:text-sm font-display font-bold uppercase tracking-wider text-stoneGold focus:outline-none w-48 sm:w-64"
                    >
                </div>

                <!-- Presets de Tempo & Opções -->
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex rounded-lg bg-obsidian p-1 border border-white/10">
                        <button
                            v-for="preset in [
                                { seg: 60, label: '1:00' },
                                { seg: 90, label: '1:30' },
                                { seg: 120, label: '2:00' },
                                { seg: 180, label: '3:00' },
                            ]"
                            :key="preset.seg"
                            type="button"
                            @click="definirPresetTempo(preset.seg)"
                            :class="duracaoInicial === preset.seg ? 'bg-crimson text-white' : 'text-gray-400 hover:text-white'"
                            class="px-2.5 py-1 rounded-md text-xs font-display font-bold transition-colors cursor-pointer"
                        >
                            {{ preset.label }}
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="regra8Pontos = !regra8Pontos"
                        :class="regra8Pontos ? 'bg-stoneGold/20 text-stoneGold border-stoneGold/40' : 'bg-white/5 text-gray-400 border-white/10'"
                        class="px-2.5 py-1.5 rounded-lg border text-xs font-semibold transition-colors cursor-pointer"
                        title="Vitória automática por diferença de 8 pontos"
                    >
                        Dif. 8 Pts: {{ regra8Pontos ? 'ON' : 'OFF' }}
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
                        @click="mostrarAjuda = !mostrarAjuda"
                        class="px-2.5 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-xs font-semibold text-gray-300 cursor-pointer"
                    >
                        Atalhos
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

            <!-- Barra de Atalhos Rápidos -->
            <div v-if="mostrarAjuda" class="max-w-[1600px] mx-auto mt-3 pt-2.5 border-t border-white/10 flex flex-wrap items-center justify-between gap-3 text-xs text-gray-300">
                <div class="flex flex-wrap gap-4">
                    <span><kbd class="px-1.5 py-0.5 rounded bg-white/10 text-white font-mono">Espaço</kbd> Iniciar / Pausar</span>
                    <span><kbd class="px-1.5 py-0.5 rounded bg-red-600/40 text-white font-mono">1 / 2 / 3</kbd> Yuko / Waza-ari / Ippon (AKA)</span>
                    <span><kbd class="px-1.5 py-0.5 rounded bg-blue-600/40 text-white font-mono">7 / 8 / 9</kbd> Yuko / Waza-ari / Ippon (AO)</span>
                    <span><kbd class="px-1.5 py-0.5 rounded bg-white/10 text-white font-mono">R</kbd> Reiniciar Combate</span>
                </div>
                <button type="button" @click="mostrarAjuda = false" class="text-gray-400 hover:text-white cursor-pointer">Fechar ✕</button>
            </div>
        </header>

        <!-- BANNER DE RESULTADO / VENCEDOR -->
        <div
            v-if="resultadoCombate"
            :class="{
                'bg-red-600 text-white': resultadoCombate.lado === 'aka',
                'bg-blue-600 text-white': resultadoCombate.lado === 'ao',
                'bg-stoneGold text-obsidian': resultadoCombate.lado === 'hantei' || resultadoCombate.lado === 'empate',
            }"
            class="px-4 py-3 text-center shadow-lg transition-all"
        >
            <div class="max-w-5xl mx-auto flex flex-wrap items-center justify-center gap-4">
                <span class="font-display font-bold text-lg sm:text-2xl uppercase tracking-wider">
                    <template v-if="resultadoCombate.lado === 'aka'">🏆 VENCEDOR AKA: {{ aka.nome }}</template>
                    <template v-else-if="resultadoCombate.lado === 'ao'">🏆 VENCEDOR AO: {{ ao.nome }}</template>
                    <template v-else>⚖️ {{ resultadoCombate.motivo }}</template>
                </span>
                <span class="px-3 py-1 rounded-full bg-black/25 text-xs font-bold uppercase tracking-wider">
                    {{ resultadoCombate.motivo }}
                </span>

                <!-- Botões Hantei em caso de empate -->
                <div v-if="resultadoCombate.lado === 'hantei'" class="flex items-center gap-2">
                    <button type="button" @click="vencedorManual = 'aka'" class="px-3 py-1 rounded-lg bg-red-600 text-white text-xs font-bold cursor-pointer">Hantei AKA</button>
                    <button type="button" @click="vencedorManual = 'ao'" class="px-3 py-1 rounded-lg bg-blue-600 text-white text-xs font-bold cursor-pointer">Hantei AO</button>
                </div>
            </div>
        </div>

        <!-- ÁREA CENTRAL DO PLACAR -->
        <main class="flex-1 max-w-[1600px] w-full mx-auto px-4 sm:px-6 py-5 grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <!-- COMPETIDOR AKA (VERMELHO) -->
            <section
                :class="resultadoCombate?.lado === 'aka' ? 'ring-4 ring-yellow-400' : 'border-red-600/40'"
                class="lg:col-span-5 rounded-3xl bg-gradient-to-b from-red-950/90 via-red-950/60 to-slateDark border-2 p-5 sm:p-7 flex flex-col justify-between shadow-2xl"
            >
                <!-- Cabeçalho AKA -->
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="px-3 py-1 rounded-lg bg-red-600 text-white font-display font-bold text-sm tracking-widest uppercase">
                                AKA
                            </span>
                            <button
                                type="button"
                                @click="alternarSenshu('aka')"
                                :class="aka.senshu ? 'bg-yellow-400 text-obsidian shadow-lg shadow-yellow-400/30' : 'bg-white/5 text-gray-400 hover:text-white border border-white/15'"
                                class="px-3 py-1 rounded-lg font-display font-bold text-xs uppercase tracking-wider transition-all cursor-pointer"
                                title="Vantagem do primeiro ponto sem resposta (Senshu)"
                            >
                                ★ SENSHU
                            </button>
                        </div>
                        <input
                            v-model="aka.nome"
                            type="text"
                            class="w-full bg-transparent border-b border-transparent hover:border-white/20 focus:border-red-400 font-display font-bold text-2xl sm:text-3xl text-white focus:outline-none pt-1"
                        >
                        <input
                            v-model="aka.clube"
                            type="text"
                            class="w-full bg-transparent text-xs sm:text-sm text-red-200/80 focus:outline-none"
                        >
                    </div>

                    <button
                        type="button"
                        @click="alternarKiken('aka')"
                        :class="aka.kiken ? 'bg-red-600 text-white' : 'bg-white/5 text-gray-400 hover:text-white border border-white/10'"
                        class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold uppercase cursor-pointer"
                    >
                        Kiken
                    </button>
                </div>

                <!-- Pontuação Gigante AKA -->
                <div class="my-6 flex flex-col items-center justify-center">
                    <div class="font-display font-black text-[7rem] sm:text-[9.5rem] leading-none tracking-tight text-white drop-shadow-lg">
                        {{ aka.pontos }}
                    </div>

                    <!-- Botões de Pontos AKA -->
                    <div class="mt-5 grid grid-cols-4 gap-2.5 w-full max-w-md">
                        <button
                            type="button"
                            @click="adicionarPontos('aka', 3)"
                            class="py-3 rounded-xl bg-red-600 hover:bg-red-500 text-white font-display font-bold text-sm sm:text-base shadow-lg transition-all active:scale-95 cursor-pointer"
                        >
                            +3 Ippon
                        </button>
                        <button
                            type="button"
                            @click="adicionarPontos('aka', 2)"
                            class="py-3 rounded-xl bg-red-700 hover:bg-red-600 text-white font-display font-bold text-sm sm:text-base shadow-lg transition-all active:scale-95 cursor-pointer"
                        >
                            +2 Waza
                        </button>
                        <button
                            type="button"
                            @click="adicionarPontos('aka', 1)"
                            class="py-3 rounded-xl bg-red-800 hover:bg-red-700 text-white font-display font-bold text-sm sm:text-base shadow-lg transition-all active:scale-95 cursor-pointer"
                        >
                            +1 Yuko
                        </button>
                        <button
                            type="button"
                            @click="adicionarPontos('aka', -1)"
                            class="py-3 rounded-xl bg-white/10 hover:bg-white/20 text-gray-200 font-display font-bold text-sm sm:text-base transition-all active:scale-95 cursor-pointer"
                        >
                            -1
                        </button>
                    </div>
                </div>

                <!-- Faltas / Penalizações AKA -->
                <div class="pt-4 border-t border-white/10">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-red-200/70">Penalizações (WKF)</span>
                        <span v-if="aka.faltas >= 4" class="text-[11px] font-bold text-yellow-400 uppercase">
                            {{ aka.faltas === 4 ? 'Aviso Hansoku-Chui' : 'Hansoku (Desqualificado)' }}
                        </span>
                    </div>
                    <div class="grid grid-cols-5 gap-2">
                        <button
                            v-for="f in niveisFalta"
                            :key="f.nivel"
                            type="button"
                            @click="definirFaltas('aka', f.nivel)"
                            :class="[
                                aka.faltas >= f.nivel
                                    ? f.nivel === 5
                                        ? 'bg-red-600 text-white ring-2 ring-yellow-400'
                                        : f.nivel === 4
                                            ? 'bg-amber-500 text-obsidian'
                                            : 'bg-yellow-400 text-obsidian'
                                    : 'bg-black/40 text-gray-400 hover:text-white border border-white/10'
                            ]"
                            class="py-2.5 rounded-xl font-display font-bold text-xs sm:text-sm transition-all cursor-pointer"
                        >
                            {{ f.label }}
                        </button>
                    </div>
                </div>
            </section>

            <!-- COLUNA CENTRAL: CRONÓMETRO & MESA -->
            <section class="lg:col-span-2 flex flex-col justify-between gap-4">
                <div
                    :class="emAtoshiBaraku ? 'border-amber-400 bg-amber-950/30' : 'border-white/15 bg-slateDark'"
                    class="flex-1 rounded-3xl border-2 p-5 flex flex-col items-center justify-center text-center shadow-2xl transition-colors"
                >
                    <span
                        :class="emAtoshiBaraku ? 'text-amber-400 animate-pulse' : 'text-gray-400'"
                        class="text-[11px] font-bold uppercase tracking-[0.2em]"
                    >
                        {{ emAtoshiBaraku ? 'Atoshi Baraku (<15s)' : 'Tempo Restante' }}
                    </span>

                    <div
                        :class="emAtoshiBaraku ? 'text-amber-400' : tempoRestante === 0 ? 'text-crimson' : 'text-white'"
                        class="my-4 font-display font-black text-5xl sm:text-6xl lg:text-5xl xl:text-6xl tracking-tight tabular-nums"
                    >
                        {{ tempoFormatado }}
                    </div>

                    <!-- Iniciar / Pausar -->
                    <button
                        type="button"
                        @click="alternarTempo"
                        :class="aDecorrer ? 'bg-amber-500 hover:bg-amber-400 text-obsidian' : 'bg-emerald-600 hover:bg-emerald-500 text-white'"
                        class="w-full py-4 px-4 rounded-2xl font-display font-bold text-base uppercase tracking-wider shadow-lg transition-all active:scale-95 cursor-pointer"
                    >
                        {{ aDecorrer ? '⏸ Pausar' : '▶ Iniciar' }}
                    </button>

                    <!-- Ajuste fino de segundos -->
                    <div class="mt-3 grid grid-cols-2 gap-2 w-full">
                        <button
                            type="button"
                            @click="ajustarSegundos(1)"
                            class="py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-xs font-bold text-gray-300 cursor-pointer"
                        >
                            +1 seg
                        </button>
                        <button
                            type="button"
                            @click="ajustarSegundos(-1)"
                            class="py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-xs font-bold text-gray-300 cursor-pointer"
                        >
                            -1 seg
                        </button>
                    </div>
                </div>

                <!-- Controlos de Reinício -->
                <div class="rounded-2xl bg-slateDark border border-white/10 p-4 space-y-2.5">
                    <button
                        type="button"
                        @click="novoCombate(false)"
                        class="w-full py-3 px-3 rounded-xl bg-white/10 hover:bg-crimson text-white font-display font-bold text-xs uppercase tracking-wider transition-colors cursor-pointer"
                    >
                        ↺ Reiniciar Combate
                    </button>
                    <button
                        type="button"
                        @click="novoCombate(true)"
                        class="w-full py-2.5 px-3 rounded-xl bg-white/5 hover:bg-white/10 text-gray-400 hover:text-white text-[11px] font-semibold transition-colors cursor-pointer"
                    >
                        Limpar Tudo & Nomes
                    </button>
                </div>
            </section>

            <!-- COMPETIDOR AO (AZUL) -->
            <section
                :class="resultadoCombate?.lado === 'ao' ? 'ring-4 ring-yellow-400' : 'border-blue-600/40'"
                class="lg:col-span-5 rounded-3xl bg-gradient-to-b from-blue-950/90 via-blue-950/60 to-slateDark border-2 p-5 sm:p-7 flex flex-col justify-between shadow-2xl"
            >
                <!-- Cabeçalho AO -->
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="px-3 py-1 rounded-lg bg-blue-600 text-white font-display font-bold text-sm tracking-widest uppercase">
                                AO
                            </span>
                            <button
                                type="button"
                                @click="alternarSenshu('ao')"
                                :class="ao.senshu ? 'bg-yellow-400 text-obsidian shadow-lg shadow-yellow-400/30' : 'bg-white/5 text-gray-400 hover:text-white border border-white/15'"
                                class="px-3 py-1 rounded-lg font-display font-bold text-xs uppercase tracking-wider transition-all cursor-pointer"
                                title="Vantagem do primeiro ponto sem resposta (Senshu)"
                            >
                                ★ SENSHU
                            </button>
                        </div>
                        <input
                            v-model="ao.nome"
                            type="text"
                            class="w-full bg-transparent border-b border-transparent hover:border-white/20 focus:border-blue-400 font-display font-bold text-2xl sm:text-3xl text-white focus:outline-none pt-1"
                        >
                        <input
                            v-model="ao.clube"
                            type="text"
                            class="w-full bg-transparent text-xs sm:text-sm text-blue-200/80 focus:outline-none"
                        >
                    </div>

                    <button
                        type="button"
                        @click="alternarKiken('ao')"
                        :class="ao.kiken ? 'bg-blue-600 text-white' : 'bg-white/5 text-gray-400 hover:text-white border border-white/10'"
                        class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold uppercase cursor-pointer"
                    >
                        Kiken
                    </button>
                </div>

                <!-- Pontuação Gigante AO -->
                <div class="my-6 flex flex-col items-center justify-center">
                    <div class="font-display font-black text-[7rem] sm:text-[9.5rem] leading-none tracking-tight text-white drop-shadow-lg">
                        {{ ao.pontos }}
                    </div>

                    <!-- Botões de Pontos AO -->
                    <div class="mt-5 grid grid-cols-4 gap-2.5 w-full max-w-md">
                        <button
                            type="button"
                            @click="adicionarPontos('ao', 3)"
                            class="py-3 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-display font-bold text-sm sm:text-base shadow-lg transition-all active:scale-95 cursor-pointer"
                        >
                            +3 Ippon
                        </button>
                        <button
                            type="button"
                            @click="adicionarPontos('ao', 2)"
                            class="py-3 rounded-xl bg-blue-700 hover:bg-blue-600 text-white font-display font-bold text-sm sm:text-base shadow-lg transition-all active:scale-95 cursor-pointer"
                        >
                            +2 Waza
                        </button>
                        <button
                            type="button"
                            @click="adicionarPontos('ao', 1)"
                            class="py-3 rounded-xl bg-blue-800 hover:bg-blue-700 text-white font-display font-bold text-sm sm:text-base shadow-lg transition-all active:scale-95 cursor-pointer"
                        >
                            +1 Yuko
                        </button>
                        <button
                            type="button"
                            @click="adicionarPontos('ao', -1)"
                            class="py-3 rounded-xl bg-white/10 hover:bg-white/20 text-gray-200 font-display font-bold text-sm sm:text-base transition-all active:scale-95 cursor-pointer"
                        >
                            -1
                        </button>
                    </div>
                </div>

                <!-- Faltas / Penalizações AO -->
                <div class="pt-4 border-t border-white/10">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-blue-200/70">Penalizações (WKF)</span>
                        <span v-if="ao.faltas >= 4" class="text-[11px] font-bold text-yellow-400 uppercase">
                            {{ ao.faltas === 4 ? 'Aviso Hansoku-Chui' : 'Hansoku (Desqualificado)' }}
                        </span>
                    </div>
                    <div class="grid grid-cols-5 gap-2">
                        <button
                            v-for="f in niveisFalta"
                            :key="f.nivel"
                            type="button"
                            @click="definirFaltas('ao', f.nivel)"
                            :class="[
                                ao.faltas >= f.nivel
                                    ? f.nivel === 5
                                        ? 'bg-red-600 text-white ring-2 ring-yellow-400'
                                        : f.nivel === 4
                                            ? 'bg-amber-500 text-obsidian'
                                            : 'bg-yellow-400 text-obsidian'
                                    : 'bg-black/40 text-gray-400 hover:text-white border border-white/10'
                            ]"
                            class="py-2.5 rounded-xl font-display font-bold text-xs sm:text-sm transition-all cursor-pointer"
                        >
                            {{ f.label }}
                        </button>
                    </div>
                </div>
            </section>
        </main>

        <!-- RODAPÉ DISCRETO -->
        <footer class="px-6 py-2.5 border-t border-white/5 text-center text-[11px] text-gray-500">
            K'astelo - Karaté Leiria • Ferramenta Gratuita de Apoio ao Treino e Competição WKF
        </footer>
    </div>
</template>