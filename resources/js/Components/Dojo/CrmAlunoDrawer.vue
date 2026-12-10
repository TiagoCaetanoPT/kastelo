<script setup>
import { ref, computed, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';
import CampoEditavelInline from './CampoEditavelInline.vue';
import FotoPreviewModal from './FotoPreviewModal.vue';

const props = defineProps({
    aluno: { type: Object, default: null },
    canAdmin: { type: Boolean, default: true },
    canTech: { type: Boolean, default: false },
    polos: { type: Array, default: () => [] },
    graduacoes: { type: Array, default: () => [] },
});

const emit = defineEmits(['fechar', 'editar']);
const { mostrarFeedback } = useToast();

const abaAtiva = ref('resumo'); // 'resumo' | 'graduacoes' | 'financeiro' | 'notas'
const ficheiroReciboInput = ref(null);
const pagamentoUploadId = ref(null);
const aGuardarCampo = ref(false);

// Estado do modal de isenção pontual
const mesParaIsentar = ref(null);
const motivoIsencao = ref('Atestado médico');
const processandoIsencao = ref(false);

// Formulário de registo de novo exame de graduação
const formExame = useForm({
    graduacao_id: '',
    data_exame: new Date().toISOString().slice(0, 10),
    resultado: 'Aprovado',
    examinador: '',
    observacoes: '',
    nova_data_prevista: '',
});

const graduacoesAtivas = computed(() =>
    props.graduacoes.filter((g) => g.ativo !== false)
);

function sugerirProximaGraduacao(alunoAtual) {
    if (!alunoAtual || !props.graduacoes.length) return;
    const lista = graduacoesAtivas.value.length ? graduacoesAtivas.value : props.graduacoes;
    const idxAtual = lista.findIndex((g) => g.id === alunoAtual.graduacao_id);
    const seguinte = idxAtual >= 0 ? (lista[idxAtual + 1] || lista[idxAtual]) : lista[0];
    formExame.graduacao_id = seguinte?.id ?? '';
}

watch(
    () => props.aluno?.id,
    () => {
        abaAtiva.value = 'resumo';
        mesParaIsentar.value = null;
        formExame.reset('examinador', 'observacoes', 'nova_data_prevista');
        formExame.data_exame = new Date().toISOString().slice(0, 10);
        formExame.resultado = 'Aprovado';
        sugerirProximaGraduacao(props.aluno);
    },
    { immediate: true }
);

watch(
    () => [props.aluno?.graduacao_id, props.graduacoes.length],
    () => {
        sugerirProximaGraduacao(props.aluno);
    }
);

const fotoAmpliadaAberta = ref(false);

const iniciais = computed(() => {
    const nome = props.aluno?.nome;
    if (!nome) return 'AT';
    const partes = nome.trim().split(/\s+/);
    if (partes.length === 1) return partes[0].slice(0, 2).toUpperCase();
    return (partes[0][0] + partes[partes.length - 1][0]).toUpperCase();
});

const idade = computed(() => {
    if (!props.aluno?.data_nascimento) return null;
    const nasc = new Date(props.aluno.data_nascimento);
    if (Number.isNaN(nasc.getTime())) return null;
    const hoje = new Date();
    let anos = hoje.getFullYear() - nasc.getFullYear();
    const m = hoje.getMonth() - nasc.getMonth();
    if (m < 0 || (m === 0 && hoje.getDate() < nasc.getDate())) anos--;
    return anos >= 0 ? anos : null;
});

const escalaoFnkpCalculado = computed(() => {
    if (props.aluno?.escalao_fnkp) return props.aluno.escalao_fnkp;
    if (!props.aluno?.data_nascimento) return '—';

    const dt = String(props.aluno.data_nascimento).slice(0, 10);
    if (dt > '2017-05-16') return 'Infantil';
    if (dt >= '2015-05-16' && dt <= '2017-05-15') return 'Iniciado';
    if (dt >= '2013-02-06' && dt <= '2015-05-15') return 'Juvenil';
    if (dt >= '2011-02-06' && dt <= '2013-02-05') return 'Cadete';
    if (dt >= '2009-02-06' && dt <= '2011-02-05') return 'Júnior';
    if (dt >= '2006-02-06' && dt <= '2009-02-05') return 'Sub-21';
    return 'Sénior';
});

const corCinto = computed(() => {
    if (!props.aluno) return '#F8FAFC';
    if (props.aluno.graduacao_relacao?.cor_hex) return props.aluno.graduacao_relacao.cor_hex;
    const g = (props.aluno.graduacao || '').toLowerCase();
    if (g.includes('amarelo')) return '#FACC15';
    if (g.includes('laranja')) return '#F97316';
    if (g.includes('verde')) return '#16A34A';
    if (g.includes('azul')) return '#2563EB';
    if (g.includes('roxo')) return '#7C3AED';
    if (g.includes('castanho')) return '#78350F';
    if (g.includes('negro')) return '#0F172A';
    return '#F8FAFC';
});

const opcoesPolos = computed(() =>
    props.polos.map((p) => ({ value: p.id, label: p.nome }))
);

const opcoesGraduacoes = computed(() =>
    props.graduacoes.map((g) => ({ value: g.id, label: g.nome }))
);

const opcoesEscaloes = [
    { value: 'Infantil (4-6)', label: 'Infantil (3-6)' },
    { value: 'Jovem (7-13)', label: 'Jovem (7-13)' },
    { value: 'Adultos (+14)', label: 'Adultos (+14)' },
    { value: 'Competição', label: 'Competição' },
    { value: 'Escolas / ATL', label: 'Escolas / ATL' },
];

const opcoesGenero = ['Masculino', 'Feminino', 'Outro'];
const opcoesSeguro = ['Ativo', 'Pendente', 'Por Renovar'];

function formatarWhatsapp(telefone) {
    if (!telefone) return null;
    const limpo = String(telefone).replace(/\D/g, '');
    if (!limpo) return null;
    const numero = limpo.startsWith('351') ? limpo : `351${limpo}`;
    return `https://wa.me/${numero}`;
}

function formatarData(data) {
    if (!data) return '—';
    return new Date(data).toLocaleDateString('pt-PT');
}

function guardarCampoInline(campo, novoValor) {
    if (!props.aluno?.id || aGuardarCampo.value) return;

    aGuardarCampo.value = true;

    router.post(
        route('alunos.update', props.aluno.id),
        {
            _method: 'PUT',
            [campo]: novoValor,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                mostrarFeedback('Dado atualizado com sucesso!');
            },
            onError: (errors) => {
                const primeiraMsg = Object.values(errors || {})[0];
                mostrarFeedback(primeiraMsg || 'Não foi possível guardar a alteração.', 'error');
            },
            onFinish: () => {
                aGuardarCampo.value = false;
            },
        }
    );
}

function submeterNovoExame() {
    if (!props.aluno?.id || !formExame.graduacao_id) return;

    formExame.post(route('alunos.exames.store', props.aluno.id), {
        preserveScroll: true,
        onSuccess: () => {
            mostrarFeedback('Exame registado no histórico do praticante!');
            formExame.reset('observacoes', 'nova_data_prevista');
        },
        onError: (errors) => {
            const primeiraMsg = Object.values(errors || {})[0];
            mostrarFeedback(primeiraMsg || 'Erro ao registar o exame.', 'error');
        },
    });
}

function eliminarExame(exameId) {
    if (!props.aluno?.id) return;
    if (!confirm('Eliminar este registo de exame do histórico?')) return;

    router.delete(route('alunos.exames.destroy', [props.aluno.id, exameId]), {
        preserveScroll: true,
        onSuccess: () => {
            mostrarFeedback('Registo de exame eliminado.');
        },
    });
}

function liquidarMes(item) {
    if (!props.aluno) return;
    router.patch(
        route('alunos.mensalidade', props.aluno.id),
        { ano: item.ano, mes: item.mes },
        {
            preserveScroll: true,
            onSuccess: () => mostrarFeedback(`Mensalidade ${item.label} liquidada!`),
        }
    );
}

function abrirModalIsencao(item) {
    mesParaIsentar.value = item;
    motivoIsencao.value = 'Atestado médico';
}

function confirmarIsencao() {
    if (!props.aluno || !mesParaIsentar.value || processandoIsencao.value) return;
    processandoIsencao.value = true;

    const item = mesParaIsentar.value;
    router.patch(
        route('alunos.isentar-mes', props.aluno.id),
        {
            ano: item.ano,
            mes: item.mes,
            observacoes: motivoIsencao.value.trim() || 'Isenção pontual',
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                mostrarFeedback(`Mensalidade ${item.label} isentada!`);
                mesParaIsentar.value = null;
            },
            onFinish: () => {
                processandoIsencao.value = false;
            },
        }
    );
}

function selecionarReciboParaUpload(pagamentoId) {
    pagamentoUploadId.value = pagamentoId;
    ficheiroReciboInput.value?.click();
}

function enviarReciboPdf(event) {
    const file = event.target.files?.[0];
    if (!file || !pagamentoUploadId.value) return;

    router.post(
        route('pagamentos.recibo.upload', pagamentoUploadId.value),
        { recibo: file },
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                mostrarFeedback('Recibo PDF anexado com sucesso!');
                pagamentoUploadId.value = null;
                event.target.value = '';
            },
        }
    );
}
</script>

<template>
    <div v-if="aluno" @click.self="emit('fechar')"
        class="fixed inset-0 z-50 flex justify-end bg-obsidian/70 backdrop-blur-xs transition-opacity">

        <div class="relative w-full max-w-2xl bg-white text-obsidian h-full shadow-2xl flex flex-col overflow-hidden">

            <!-- CABEÇALHO EXECUTIVO 360º -->
            <div class="bg-obsidian text-white p-6 space-y-4 shrink-0">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-4 min-w-0 flex-1">
                        <div
                            @click="aluno.foto_url && (fotoAmpliadaAberta = true)"
                            :title="aluno.foto_url ? 'Clique para ampliar fotografia' : ''"
                            :class="aluno.foto_url ? 'cursor-zoom-in hover:ring-2 hover:ring-stoneGold' : ''"
                            class="w-10 h-10 rounded-xl bg-obsidian text-white font-display font-bold text-xs flex items-center justify-center shrink-0 overflow-hidden border border-gray-200 group-hover:border-crimson transition"
                        >
                            <img
                                v-if="aluno.foto_url"
                                :src="aluno.foto_url"
                                :alt="aluno.nome"
                                class="w-full h-full object-cover"
                            />
                            <span v-else>{{ iniciais }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    :class="aluno.ativo ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30' : 'bg-gray-500/20 text-gray-300 border-gray-500/30'"
                                    class="px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase tracking-wider">
                                    {{ aluno.ativo ? 'Praticante Ativo' : 'Ex-Aluno / Inativo' }}
                                </span>
                                <span v-if="idade !== null" class="text-[11px] text-gray-300 font-medium">
                                    {{ idade }} anos
                                </span>
                                <span v-if="escalaoFnkpCalculado !== '—'"
                                    class="px-2 py-0.5 rounded-md bg-crimson/20 text-red-200 border border-crimson/30 text-[10px] font-bold">
                                    FNK-P: {{ escalaoFnkpCalculado }}
                                </span>
                                <button
                                    v-if="canTech || canAdmin"
                                    type="button"
                                    @dblclick="guardarCampoInline('apto_exame', !aluno.apto_exame)"
                                    title="Duplo clique para alternar aptidão para exame"
                                    :class="aluno.apto_exame
                                        ? 'bg-stoneGold text-obsidian'
                                        : 'bg-white/10 text-gray-300 hover:bg-white/20'"
                                    class="px-2 py-0.5 rounded-md text-[10px] font-bold cursor-pointer transition">
                                    {{ aluno.apto_exame ? '★ Apto Exame' : '☆ Não Apto Exame' }}
                                </button>
                                <span v-else-if="aluno.apto_exame"
                                    class="px-2 py-0.5 rounded-md bg-stoneGold text-obsidian text-[10px] font-bold">
                                    ★ Apto Exame
                                </span>
                            </div>

                            <h2 class="font-display font-bold text-xl text-white mt-1 leading-tight">
                                {{ aluno.nome }}
                            </h2>

                            <div class="flex flex-wrap items-center gap-2.5 mt-1.5 text-xs text-gray-300">
                                <span class="inline-flex items-center gap-1.5 font-semibold text-white">
                                    <span class="w-5 h-2 rounded-xs border border-white/40"
                                        :style="{ backgroundColor: corCinto }"></span>
                                    {{ aluno.graduacao }}
                                </span>
                                <span class="text-gray-500">•</span>
                                <span>{{ aluno.polo }}</span>
                                <span class="text-gray-500">•</span>
                                <span>{{ aluno.escalao }}</span>
                            </div>
                        </div>
                    </div>

                    <button @click="emit('fechar')" type="button"
                        class="p-2 rounded-xl text-gray-400 hover:text-white hover:bg-white/10 transition cursor-pointer shrink-0">
                        ✕
                    </button>
                </div>

                <!-- Barra de Ações Rápidas -->
                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10 text-xs">
                    <div class="flex flex-wrap items-center gap-2">
                        <button @click="emit('editar', aluno)" type="button"
                            class="px-3.5 py-2 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold transition cursor-pointer">
                            ✎ Editar Ficha Completa
                        </button>

                        <a v-if="formatarWhatsapp(aluno.telefone)" :href="formatarWhatsapp(aluno.telefone)" target="_blank"
                            rel="noopener noreferrer"
                            class="px-3 py-2 rounded-xl bg-emerald-600/90 hover:bg-emerald-600 text-white font-bold transition">
                            WhatsApp Atleta ↗
                        </a>

                        <a v-if="aluno.encarregado_telefone && formatarWhatsapp(aluno.encarregado_telefone)"
                            :href="formatarWhatsapp(aluno.encarregado_telefone)" target="_blank" rel="noopener noreferrer"
                            class="px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold transition">
                            WhatsApp EE ↗
                        </a>

                        <a v-if="aluno.telefone" :href="`tel:${aluno.telefone}`"
                            class="px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-gray-200 font-bold transition">
                            📞 Ligar
                        </a>
                    </div>
                </div>
            </div>

            <!-- KPIs RÁPIDOS DO ATLETA (EDITÁVEIS POR DUPLO CLIQUE) -->
            <div
                class="grid grid-cols-3 divide-x divide-gray-200 bg-offwhite border-b border-gray-200 text-xs shrink-0">
                <div class="p-3.5 text-center">
                    <span class="block text-[10px] font-bold uppercase text-gray-400 mb-0.5">Mensalidade</span>
                    <div v-if="aluno.isento_mensalidade" class="font-display font-bold text-sm text-obsidian">
                        Isento
                    </div>
                    <div v-else class="flex justify-center font-display font-bold text-sm text-obsidian">
                        <CampoEditavelInline
                            :model-value="Number(aluno.mensalidade_valor || 0)"
                            :valor-formatado="`${Number(aluno.mensalidade_valor || 0).toFixed(2)} €`"
                            tipo="number"
                            :editavel="canAdmin"
                            :a-guardar="aGuardarCampo"
                            @guardar="(val) => guardarCampoInline('mensalidade_valor', val)"
                        />
                    </div>
                </div>

                <div class="p-3.5 text-center">
                    <span class="block text-[10px] font-bold uppercase text-gray-400 mb-0.5">Dívida Acumulada</span>
                    <span :class="Number(aluno.divida_acumulada || 0) > 0 ? 'text-crimson' : 'text-emerald-700'"
                        class="font-display font-bold text-sm block">
                        {{ Number(aluno.divida_acumulada || 0).toFixed(2) }} €
                    </span>
                </div>

                <div class="p-3.5 text-center">
                    <span class="block text-[10px] font-bold uppercase text-gray-400 mb-0.5">Seguro FNK-P</span>
                    <div class="flex justify-center font-display font-bold text-sm"
                        :class="aluno.seguro_estado === 'Ativo' ? 'text-emerald-700' : 'text-amber-700'">
                        <CampoEditavelInline
                            :model-value="aluno.seguro_estado"
                            tipo="select"
                            :opcoes="opcoesSeguro"
                            :editavel="canAdmin"
                            :a-guardar="aGuardarCampo"
                            @guardar="(val) => guardarCampoInline('seguro_estado', val)"
                        />
                    </div>
                </div>
            </div>

            <!-- NAVEGAÇÃO POR SEPARADORES (TABS) -->
            <div class="px-6 pt-3 bg-gray-50 border-b border-gray-200 flex items-center gap-2 overflow-x-auto shrink-0">
                <button type="button" @click="abaAtiva = 'resumo'" :class="abaAtiva === 'resumo'
                    ? 'bg-white text-obsidian border-gray-200 border-b-white shadow-2xs'
                    : 'text-gray-500 hover:text-obsidian border-transparent'"
                    class="px-4 py-2.5 rounded-t-xl border text-xs font-display font-bold transition cursor-pointer -mb-px whitespace-nowrap">
                    Identificação & Contactos
                </button>

                <button type="button" @click="abaAtiva = 'graduacoes'" :class="abaAtiva === 'graduacoes'
                    ? 'bg-white text-obsidian border-gray-200 border-b-white shadow-2xs'
                    : 'text-gray-500 hover:text-obsidian border-transparent'"
                    class="px-4 py-2.5 rounded-t-xl border text-xs font-display font-bold transition cursor-pointer -mb-px flex items-center gap-1.5 whitespace-nowrap">
                    <span>Graduações & Exames</span>
                    <span v-if="aluno.exames_graduacao?.length"
                        class="px-1.5 py-0.2 rounded-full bg-obsidian text-stoneGold text-[10px]">
                        {{ aluno.exames_graduacao.length }}
                    </span>
                </button>

                <button type="button" @click="abaAtiva = 'financeiro'" :class="abaAtiva === 'financeiro'
                    ? 'bg-white text-obsidian border-gray-200 border-b-white shadow-2xs'
                    : 'text-gray-500 hover:text-obsidian border-transparent'"
                    class="px-4 py-2.5 rounded-t-xl border text-xs font-display font-bold transition cursor-pointer -mb-px flex items-center gap-1.5 whitespace-nowrap">
                    <span>Quotas & Recibos</span>
                    <span v-if="aluno.meses_pendentes?.length"
                        class="px-1.5 py-0.2 rounded-full bg-crimson text-white text-[10px]">
                        {{ aluno.meses_pendentes.length }}
                    </span>
                </button>

                <button type="button" @click="abaAtiva = 'notas'" :class="abaAtiva === 'notas'
                    ? 'bg-white text-obsidian border-gray-200 border-b-white shadow-2xs'
                    : 'text-gray-500 hover:text-obsidian border-transparent'"
                    class="px-4 py-2.5 rounded-t-xl border text-xs font-display font-bold transition cursor-pointer -mb-px whitespace-nowrap">
                    Notas & Portal
                </button>
            </div>

            <!-- CONTEÚDO DO SEPARADOR ATIVO -->
            <div class="flex-1 overflow-y-auto p-6 space-y-6 text-xs">

                <!-- ABA 1: IDENTIFICAÇÃO, ENCARREGADO & MORADA -->
                <template v-if="abaAtiva === 'resumo'">
                    <!-- Enquadramento Técnico -->
                    <div class="space-y-3">
                        <h3 class="font-display font-bold text-xs uppercase tracking-wider text-gray-400">
                            Enquadramento Técnico & Dojo
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 rounded-2xl bg-offwhite border border-gray-200/80">
                            <div>
                                <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Polo</span>
                                <div class="font-semibold text-obsidian">
                                    <CampoEditavelInline
                                        :model-value="aluno.polo_id"
                                        :valor-formatado="aluno.polo"
                                        tipo="select"
                                        :opcoes="opcoesPolos"
                                        :editavel="(canAdmin || canTech) && opcoesPolos.length > 0"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('polo_id', val)"
                                    />
                                </div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Turma / Escalão</span>
                                <div class="font-semibold text-obsidian">
                                    <CampoEditavelInline
                                        :model-value="aluno.escalao"
                                        tipo="select"
                                        :opcoes="opcoesEscaloes"
                                        :editavel="canAdmin || canTech"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('escalao', val)"
                                    />
                                </div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Graduação Atual</span>
                                <div class="font-semibold text-obsidian">
                                    <CampoEditavelInline
                                        :model-value="aluno.graduacao_id"
                                        :valor-formatado="aluno.graduacao"
                                        tipo="select"
                                        :opcoes="opcoesGraduacoes"
                                        :editavel="(canAdmin || canTech) && opcoesGraduacoes.length > 0"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('graduacao_id', val)"
                                    />
                                </div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold uppercase text-crimson block mb-0.5">Escalão FNK-P 26/27</span>
                                <div class="font-display font-bold text-obsidian">
                                    {{ escalaoFnkpCalculado }}
                                    <span v-if="idade !== null" class="text-gray-500 font-normal">({{ idade }} anos)</span>
                                </div>
                            </div>

                            <div class="sm:col-span-2">
                                <span class="text-[10px] font-bold uppercase text-amber-700 block mb-0.5">Próx. Exame Previsto</span>
                                <div class="font-semibold text-obsidian">
                                    <CampoEditavelInline
                                        :model-value="aluno.proximo_exame_previsto ? String(aluno.proximo_exame_previsto).slice(0, 10) : ''"
                                        :valor-formatado="aluno.proximo_exame_previsto ? formatarData(aluno.proximo_exame_previsto) : 'Não agendado'"
                                        tipo="date"
                                        :editavel="canAdmin || canTech"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('proximo_exame_previsto', val)"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Dados Pessoais & Fiscais -->
                    <div class="space-y-3">
                        <h3 class="font-display font-bold text-xs uppercase tracking-wider text-gray-400">
                            Dados Pessoais & Fiscais
                        </h3>
                        <div
                            class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 rounded-2xl bg-offwhite border border-gray-200/80">
                            <div class="sm:col-span-3">
                                <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Nome Completo</span>
                                <div class="font-semibold text-obsidian">
                                    <CampoEditavelInline
                                        :model-value="aluno.nome"
                                        tipo="text"
                                        :editavel="canAdmin"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('nome', val)"
                                    />
                                </div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Data Nascimento</span>
                                <div class="font-semibold text-obsidian">
                                    <CampoEditavelInline
                                        :model-value="aluno.data_nascimento ? String(aluno.data_nascimento).slice(0, 10) : ''"
                                        :valor-formatado="aluno.data_nascimento ? formatarData(aluno.data_nascimento) : ''"
                                        tipo="date"
                                        :editavel="canAdmin"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('data_nascimento', val)"
                                    />
                                </div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Género</span>
                                <div class="font-semibold text-obsidian">
                                    <CampoEditavelInline
                                        :model-value="aluno.genero"
                                        tipo="select"
                                        :opcoes="opcoesGenero"
                                        :editavel="canAdmin"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('genero', val)"
                                    />
                                </div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">NIF</span>
                                <div class="font-semibold text-obsidian">
                                    <CampoEditavelInline
                                        :model-value="aluno.nif"
                                        tipo="text"
                                        :editavel="canAdmin"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('nif', val)"
                                    />
                                </div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">CC / Passaporte</span>
                                <div class="font-semibold text-obsidian">
                                    <CampoEditavelInline
                                        :model-value="aluno.num_identificacao"
                                        tipo="text"
                                        :editavel="canAdmin"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('num_identificacao', val)"
                                    />
                                </div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Telemóvel</span>
                                <div class="font-semibold text-obsidian">
                                    <CampoEditavelInline
                                        :model-value="aluno.telefone"
                                        tipo="text"
                                        :editavel="canAdmin"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('telefone', val)"
                                    />
                                </div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">E-mail</span>
                                <div class="font-semibold text-obsidian break-all">
                                    <CampoEditavelInline
                                        :model-value="aluno.email || aluno.user?.email || ''"
                                        tipo="email"
                                        :editavel="canAdmin"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('email', val)"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Encarregado de Educação -->
                    <div v-if="aluno.encarregado || aluno.encarregado_telefone || aluno.encarregado_email || (idade !== null && idade < 18)"
                        class="space-y-3">
                        <h3 class="font-display font-bold text-xs uppercase tracking-wider text-amber-700">
                            Encarregado de Educação
                        </h3>
                        <div
                            class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-2xl bg-amber-50/70 border border-amber-200">
                            <div>
                                <span class="text-[10px] font-bold uppercase text-amber-700/70 block mb-0.5">Nome EE</span>
                                <div class="font-bold text-obsidian">
                                    <CampoEditavelInline
                                        :model-value="aluno.encarregado"
                                        tipo="text"
                                        :editavel="canAdmin"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('encarregado', val)"
                                    />
                                </div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold uppercase text-amber-700/70 block mb-0.5">Parentesco</span>
                                <div class="font-semibold text-obsidian">
                                    <CampoEditavelInline
                                        :model-value="aluno.encarregado_parentesco"
                                        tipo="text"
                                        :editavel="canAdmin"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('encarregado_parentesco', val)"
                                    />
                                </div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold uppercase text-amber-700/70 block mb-0.5">Telemóvel EE</span>
                                <div class="font-semibold text-obsidian">
                                    <CampoEditavelInline
                                        :model-value="aluno.encarregado_telefone"
                                        tipo="text"
                                        :editavel="canAdmin"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('encarregado_telefone', val)"
                                    />
                                </div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold uppercase text-amber-700/70 block mb-0.5">E-mail EE</span>
                                <div class="font-semibold text-obsidian break-all">
                                    <CampoEditavelInline
                                        :model-value="aluno.encarregado_email"
                                        tipo="email"
                                        :editavel="canAdmin"
                                        :a-guardar="aGuardarCampo"
                                        @guardar="(val) => guardarCampoInline('encarregado_email', val)"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Morada & Faturação -->
                    <div class="space-y-3">
                        <h3 class="font-display font-bold text-xs uppercase tracking-wider text-gray-400">
                            Morada & Faturação
                        </h3>
                        <div class="p-4 rounded-2xl bg-offwhite border border-gray-200/80 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                <div class="sm:col-span-2">
                                    <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Morada Residencial</span>
                                    <div class="font-semibold text-obsidian">
                                        <CampoEditavelInline
                                            :model-value="aluno.morada"
                                            tipo="text"
                                            :editavel="canAdmin"
                                            :a-guardar="aGuardarCampo"
                                            @guardar="(val) => guardarCampoInline('morada', val)"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Código Postal</span>
                                    <div class="font-semibold text-obsidian">
                                        <CampoEditavelInline
                                            :model-value="aluno.codigo_postal"
                                            tipo="text"
                                            :editavel="canAdmin"
                                            :a-guardar="aGuardarCampo"
                                            @guardar="(val) => guardarCampoInline('codigo_postal', val)"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Localidade</span>
                                    <div class="font-semibold text-obsidian">
                                        <CampoEditavelInline
                                            :model-value="aluno.localidade"
                                            tipo="text"
                                            :editavel="canAdmin"
                                            :a-guardar="aGuardarCampo"
                                            @guardar="(val) => guardarCampoInline('localidade', val)"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div v-if="aluno.faturacao_diferente" class="pt-3 border-t border-gray-200 space-y-2">
                                <span
                                    class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 text-[10px] font-bold uppercase">
                                    Entidade de Faturação Diferente
                                </span>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="sm:col-span-2">
                                        <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Nome Faturação</span>
                                        <div class="font-bold text-obsidian">
                                            <CampoEditavelInline
                                                :model-value="aluno.faturacao_nome"
                                                tipo="text"
                                                :editavel="canAdmin"
                                                :a-guardar="aGuardarCampo"
                                                @guardar="(val) => guardarCampoInline('faturacao_nome', val)"
                                            />
                                        </div>
                                    </div>
                                    <div>
                                        <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">NIF Faturação</span>
                                        <div class="font-bold text-obsidian">
                                            <CampoEditavelInline
                                                :model-value="aluno.faturacao_nif"
                                                tipo="text"
                                                :editavel="canAdmin"
                                                :a-guardar="aGuardarCampo"
                                                @guardar="(val) => guardarCampoInline('faturacao_nif', val)"
                                            />
                                        </div>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Morada Faturação</span>
                                        <div class="text-gray-700 font-semibold">
                                            <CampoEditavelInline
                                                :model-value="aluno.faturacao_morada"
                                                tipo="text"
                                                :editavel="canAdmin"
                                                :a-guardar="aGuardarCampo"
                                                @guardar="(val) => guardarCampoInline('faturacao_morada', val)"
                                            />
                                        </div>
                                    </div>
                                    <div>
                                        <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Localidade Faturação</span>
                                        <div class="text-gray-700 font-semibold">
                                            <CampoEditavelInline
                                                :model-value="aluno.faturacao_localidade"
                                                tipo="text"
                                                :editavel="canAdmin"
                                                :a-guardar="aGuardarCampo"
                                                @guardar="(val) => guardarCampoInline('faturacao_localidade', val)"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- ABA 2: GRADUAÇÕES, ESCALÃO COMPETITIVO & HISTÓRICO DE EXAMES -->
                <template v-if="abaAtiva === 'graduacoes'">
                    <!-- Cartão Resumo de Graduação & Escalão -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-4 rounded-2xl bg-offwhite border border-gray-200">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-gray-400 block mb-1">Cinto Atual</span>
                            <span class="inline-flex items-center gap-1.5 font-display font-bold text-sm text-obsidian">
                                <span class="w-4 h-2 rounded-xs border border-gray-300" :style="{ backgroundColor: corCinto }"></span>
                                {{ aluno.graduacao }}
                            </span>
                        </div>
                    
                        <div>
                            <span class="text-[10px] font-bold uppercase text-emerald-700 block mb-1">Treinos no Cinto</span>
                            <span class="font-display font-bold text-sm text-obsidian">
                                {{ aluno.treinos_desde_ultimo_exame ?? 0 }} aulas
                            </span>
                        </div>
                    
                        <div>
                            <span class="text-[10px] font-bold uppercase text-crimson block mb-1">Escalão FNK-P 26/27</span>
                            <span class="font-display font-bold text-sm text-obsidian">
                                {{ escalaoFnkpCalculado }}
                            </span>
                        </div>
                    
                        <div>
                            <span class="text-[10px] font-bold uppercase text-amber-700 block mb-1">Data Prevista Exame</span>
                            <div class="font-display font-bold text-sm text-obsidian">
                                <CampoEditavelInline
                                    :model-value="aluno.proximo_exame_previsto ? String(aluno.proximo_exame_previsto).slice(0, 10) : ''"
                                    :valor-formatado="aluno.proximo_exame_previsto ? formatarData(aluno.proximo_exame_previsto) : 'Definir data'"
                                    tipo="date"
                                    :editavel="canAdmin || canTech"
                                    :a-guardar="aGuardarCampo"
                                    @guardar="(val) => guardarCampoInline('proximo_exame_previsto', val)"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Formulário para Registar Exame -->
                    <form v-if="(canTech || canAdmin) && graduacoes.length" @submit.prevent="submeterNovoExame"
                        class="p-4 rounded-2xl bg-gray-50 border border-gray-200 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-display font-bold text-xs uppercase tracking-wider text-obsidian">
                                + Registar Exame de Graduação
                            </span>
                            <span class="text-[10px] text-gray-500">Atualiza o cinto se aprovado</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Graduação Avaliada *</label>
                                <select v-model="formExame.graduacao_id" required
                                    class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-obsidian">
                                    <option v-for="g in (graduacoesAtivas.length ? graduacoesAtivas : graduacoes)" :key="g.id" :value="g.id">
                                        {{ g.nome }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Data do Exame *</label>
                                <input v-model="formExame.data_exame" type="date" required
                                    class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white text-xs text-obsidian">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Resultado *</label>
                                <select v-model="formExame.resultado"
                                    class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-obsidian">
                                    <option value="Aprovado">Aprovado (atualiza cinto)</option>
                                    <option value="Aprovado com Mérito">Aprovado com Mérito</option>
                                    <option value="Adiado">Adiado / Não Aprovado</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Examinador / Júri</label>
                                <input v-model="formExame.examinador" type="text" placeholder="Ex: Sensei / Júri ANAM"
                                    class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white text-xs text-obsidian">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Nova Data Prevista (Seguinte)</label>
                                <input v-model="formExame.nova_data_prevista" type="date"
                                    class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white text-xs text-obsidian">
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Observações Técnicas</label>
                                <input v-model="formExame.observacoes" type="text" placeholder="Kihon, Kata ou Kumite..."
                                    class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white text-xs text-obsidian">
                            </div>
                        </div>

                        <button type="submit" :disabled="formExame.processing"
                            class="w-full py-2.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-xs transition cursor-pointer">
                            {{ formExame.processing ? 'A guardar...' : 'Guardar Exame no Histórico' }}
                        </button>
                    </form>

                    <!-- Lista Cronológica de Exames Realizados -->
                    <div class="space-y-2.5">
                        <h3 class="font-display font-bold text-xs uppercase tracking-wider text-gray-400">
                            Histórico de Exames Realizados ({{ aluno.exames_graduacao?.length || 0 }})
                        </h3>

                        <div v-if="!aluno.exames_graduacao?.length"
                            class="p-8 text-center rounded-2xl border border-gray-200 bg-gray-50 text-gray-500">
                            Ainda não existem exames registados no histórico deste praticante.
                        </div>

                        <div v-else class="divide-y divide-gray-100 rounded-2xl border border-gray-200 overflow-hidden">
                            <div v-for="ex in aluno.exames_graduacao" :key="ex.id"
                                class="p-3.5 flex items-center justify-between gap-3 hover:bg-gray-50">
                                <div class="space-y-0.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="w-3.5 h-2 rounded-xs border border-gray-300"
                                            :style="{ backgroundColor: ex.graduacao?.cor_hex || '#E2E8F0' }"></span>
                                        <span class="font-display font-bold text-sm text-obsidian">
                                            {{ ex.graduacao?.nome || 'Graduação' }}
                                        </span>
                                        <span
                                            :class="ex.resultado === 'Adiado'
                                                ? 'bg-red-100 text-red-700'
                                                : (ex.resultado === 'Aprovado com Mérito'
                                                    ? 'bg-amber-100 text-amber-800'
                                                    : 'bg-emerald-100 text-emerald-800')"
                                            class="px-2 py-0.5 rounded text-[10px] font-bold">
                                            {{ ex.resultado }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-gray-500">
                                        Data: <strong class="text-obsidian">{{ formatarData(ex.data_exame) }}</strong>
                                        <span v-if="ex.examinador"> • Júri: {{ ex.examinador }}</span>
                                        <span v-if="ex.observacoes"> • "{{ ex.observacoes }}"</span>
                                    </p>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <a v-if="ex.resultado !== 'Adiado'"
                                        :href="route('alunos.exames.diploma', [aluno.id, ex.id])"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="px-2.5 py-1 rounded-lg bg-obsidian hover:bg-stoneGold hover:text-obsidian text-white font-bold text-[10px] transition">
                                        🎓 Diploma
                                    </a>
                                    <button v-if="canTech || canAdmin" type="button" @click="eliminarExame(ex.id)"
                                        title="Eliminar registo"
                                        class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 font-bold transition cursor-pointer">
                                        ✕
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- ABA 3: QUOTAS & HISTÓRICO DE RECIBOS -->
                <template v-if="abaAtiva === 'financeiro'">
                    <input ref="ficheiroReciboInput" type="file" accept="application/pdf" class="hidden"
                        @change="enviarReciboPdf">

                    <!-- Mensalidades em Dívida -->
                    <div v-if="!aluno.isento_mensalidade && aluno.meses_pendentes?.length" class="space-y-2.5">
                        <h3 class="font-display font-bold text-xs uppercase tracking-wider text-crimson">
                            Mensalidades por Liquidar ({{ aluno.meses_pendentes.length }})
                        </h3>
                        <div
                            class="divide-y divide-red-100 rounded-2xl border border-red-200 bg-red-50/40 overflow-hidden">
                            <div v-for="m in aluno.meses_pendentes" :key="`${m.ano}-${m.mes}`"
                                class="p-3.5 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <span class="font-display font-bold text-sm text-obsidian">{{ m.label }}</span>
                                    <span class="ml-2 text-gray-600 font-semibold">
                                        {{ Number(aluno.mensalidade_final || 0).toFixed(2) }} €
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button @click="abrirModalIsencao(m)" type="button"
                                        class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 font-bold text-xs transition cursor-pointer">
                                        Isentar
                                    </button>
                                    <button @click="liquidarMes(m)" type="button"
                                        class="px-3.5 py-1.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-bold text-xs transition cursor-pointer">
                                        Liquidar Agora
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Histórico de Pagamentos & Recibos -->
                    <div class="space-y-2.5">
                        <h3 class="font-display font-bold text-xs uppercase tracking-wider text-gray-400">
                            Histórico de Quotas & Recibos
                        </h3>

                        <div v-if="!aluno.pagamentos?.length"
                            class="p-8 text-center rounded-2xl border border-gray-200 bg-gray-50 text-gray-500">
                            Ainda não existem pagamentos registados para este praticante.
                        </div>

                        <div v-else class="divide-y divide-gray-100 rounded-2xl border border-gray-200 overflow-hidden">
                            <div v-for="pag in aluno.pagamentos" :key="pag.id"
                                class="p-3.5 flex items-center justify-between gap-3 hover:bg-gray-50">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-display font-bold text-sm text-obsidian">
                                            {{ String(pag.mes).padStart(2, '0') }}/{{ pag.ano }}
                                        </span>
                                        <span
                                            :class="pag.estado === 'Isento' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800'"
                                            class="px-2 py-0.5 rounded text-[10px] font-bold">
                                            {{ pag.estado }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-gray-500 mt-0.5">
                                        {{ Number(pag.valor || 0).toFixed(2) }} €
                                        <span v-if="pag.pago_em"> • Registado a {{ formatarData(pag.pago_em) }}</span>
                                        <span v-if="pag.observacoes"> • {{ pag.observacoes }}</span>
                                    </p>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <a v-if="pag.tem_recibo || pag.recibo_pdf_path"
                                        :href="route('pagamentos.recibo.download', pag.id)" target="_blank"
                                        rel="noopener noreferrer"
                                        class="px-3 py-1.5 rounded-lg bg-obsidian text-white font-bold text-[11px] hover:bg-crimson transition">
                                        ↓ PDF
                                    </a>
                                    <button @click="selecionarReciboParaUpload(pag.id)" type="button"
                                        class="px-2.5 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-100 text-obsidian font-bold text-[11px] transition cursor-pointer">
                                        {{ (pag.tem_recibo || pag.recibo_pdf_path) ? 'Substituir' : '+ Anexar PDF' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- ABA 4: NOTAS & ACESSO PORTAL (EDITÁVEIS POR DUPLO CLIQUE) -->
                <template v-if="abaAtiva === 'notas'">
                    <div class="p-4 rounded-2xl bg-offwhite border border-gray-200/80 space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">
                            Conta de Acesso ao Portal do Atleta
                        </span>
                        <p class="font-display font-bold text-sm text-obsidian">
                            {{ aluno.user?.email || 'Sem conta de login associada' }}
                        </p>
                        <p class="text-[11px] text-gray-500">
                            Para alterar o e-mail de login ou redefinir a palavra-passe, clique em <strong>Editar Ficha Completa</strong>.
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <h3 class="font-display font-bold text-xs uppercase tracking-wider text-gray-500">
                            Notas Públicas (Visíveis pelo Atleta)
                        </h3>
                        <div class="p-4 rounded-2xl bg-gray-50 border border-gray-200 text-gray-700 whitespace-pre-line">
                            <CampoEditavelInline
                                :model-value="aluno.notas"
                                tipo="textarea"
                                placeholder="Sem notas públicas registadas. (Duplo clique para adicionar)"
                                :editavel="canAdmin || canTech"
                                :a-guardar="aGuardarCampo"
                                @guardar="(val) => guardarCampoInline('notas', val)"
                            />
                        </div>
                    </div>

                    <div v-if="canAdmin" class="space-y-1.5">
                        <h3 class="font-display font-bold text-xs uppercase tracking-wider text-amber-700">
                            Notas Administrativas (Privadas — Secretaria)
                        </h3>
                        <div class="p-4 rounded-2xl bg-amber-50/60 border border-amber-200 text-gray-800 whitespace-pre-line">
                            <CampoEditavelInline
                                :model-value="aluno.notas_administrativas"
                                tipo="textarea"
                                placeholder="Sem observações administrativas. (Duplo clique para adicionar)"
                                :editavel="canAdmin"
                                :a-guardar="aGuardarCampo"
                                @guardar="(val) => guardarCampoInline('notas_administrativas', val)"
                            />
                        </div>
                    </div>

                    <div v-if="canTech" class="space-y-1.5">
                        <h3 class="font-display font-bold text-xs uppercase tracking-wider text-crimson">
                            Notas Técnicas (Privadas — Equipa Técnica)
                        </h3>
                        <div class="p-4 rounded-2xl bg-red-50/50 border border-red-200 text-gray-800 whitespace-pre-line">
                            <CampoEditavelInline
                                :model-value="aluno.notas_tecnicas"
                                tipo="textarea"
                                placeholder="Sem observações técnicas registadas. (Duplo clique para adicionar)"
                                :editavel="canTech"
                                :a-guardar="aGuardarCampo"
                                @guardar="(val) => guardarCampoInline('notas_tecnicas', val)"
                            />
                        </div>
                    </div>
                </template>
            </div>

            <!-- MINI-MODAL DE ISENÇÃO DE MENSALIDADE -->
            <div v-if="mesParaIsentar" @click.self="mesParaIsentar = null"
                class="absolute inset-0 z-10 flex items-center justify-center p-4 bg-obsidian/60 backdrop-blur-2xs">
                <div
                    class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-2xl border border-gray-200 space-y-4 text-xs">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700">Perdão de
                            Quota</span>
                        <h4 class="font-display font-bold text-base text-obsidian">
                            Isentar Mensalidade {{ mesParaIsentar.label }}
                        </h4>
                        <p class="text-gray-500 mt-0.5">
                            A quota ficará registada como <strong>Isento</strong> (0,00 €) no histórico de {{ aluno.nome
                            }}.
                        </p>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Motivo da Isenção</label>
                        <input v-model="motivoIsencao" type="text" placeholder="Ex: Atestado médico, férias..."
                            class="w-full px-3.5 py-2 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                        <button type="button" @click="mesParaIsentar = null"
                            class="px-3.5 py-2 rounded-xl border border-gray-300 font-bold text-gray-600 cursor-pointer">
                            Cancelar
                        </button>
                        <button type="button" @click="confirmarIsencao" :disabled="processandoIsencao"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">
                            {{ processandoIsencao ? 'A guardar...' : 'Confirmar Isenção' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <FotoPreviewModal
        :aberto="fotoAmpliadaAberta"
        :foto-url="aluno?.foto_url"
        :nome="aluno?.nome"
        :subtitulo="`${aluno?.polo || ''} • ${aluno?.escalao || ''} • ${aluno?.graduacao || ''}`"
        @fechar="fotoAmpliadaAberta = false"
    />
</template>