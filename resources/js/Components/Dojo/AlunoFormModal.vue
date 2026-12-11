<script setup>
import { ref, watch, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    aberto: Boolean,
    aluno: { type: Object, default: null },
    canAdmin: Boolean,
    canTech: Boolean,
    polos: { type: Array, default: () => [] },
    graduacoes: { type: Array, default: () => [] },
    parcerias: { type: Array, default: () => [] },
});

const emit = defineEmits(['fechar']);

const abaAtiva = ref('desportivo'); // 'desportivo' | 'pessoal' | 'morada' | 'financeiro' | 'notas'

const poloPadraoId = computed(() => props.polos[0]?.id ?? null);
const graduacaoPadraoId = computed(() => props.graduacoes[0]?.id ?? null);

const previewFoto = ref(null);

const form = useForm({
    nome: '',
    genero: 'Masculino',
    data_nascimento: '',
    num_identificacao: '',
    nif: '',
    email: '',
    telefone: '',
    encarregado: '',
    encarregado_parentesco: '',
    encarregado_email: '',
    encarregado_telefone: '',
    morada: '',
    codigo_postal: '',
    localidade: 'Leiria',
    faturacao_diferente: false,
    faturacao_nome: '',
    faturacao_nif: '',
    faturacao_morada: '',
    faturacao_codigo_postal: '',
    faturacao_localidade: '',
    escalao: 'Jovem (7-13)',
    polo_id: poloPadraoId.value,
    parceria_ids: [],
    graduacao_id: graduacaoPadraoId.value,
    mensalidade_valor: 30,
    desconto_parceria_percentagem: 0,
    mensalidade_estado: 'Pendente',
    seguro_estado: 'Pendente',
    apto_exame: false,
    notas: '',
    notas_administrativas: '',
    notas_tecnicas: '',
    criar_acesso_email: '',
    criar_acesso_pass: '',
    foto: null,
    remover_foto: false,
    proximo_exame_previsto: '',
});

const graduacaoSelecionada = computed(() =>
    props.graduacoes.find((g) => g.id === form.graduacao_id) || null
);

const parceriasAtivasDisponiveis = computed(() =>
    (props.parcerias || []).filter((p) => Boolean(p.ativo))
);

const parceriasSelecionadas = computed(() => {
    const ids = (form.parceria_ids || []).map(Number);
    return parceriasAtivasDisponiveis.value.filter((p) => ids.includes(Number(p.id)));
});

const descontoParceriaPercent = computed(() => {
    const soma = parceriasSelecionadas.value.reduce(
        (acc, p) => acc + Number(p.desconto_percentagem ?? 0),
        0
    );
    return Math.min(50, Math.max(0, soma));
});

watch(
    descontoParceriaPercent,
    (novoDesconto) => {
        form.desconto_parceria_percentagem = Number(novoDesconto.toFixed(2));
    },
    { immediate: true }
);

const idadeCalculada = computed(() => {
    if (!form.data_nascimento) return null;
    const nasc = new Date(form.data_nascimento);
    if (Number.isNaN(nasc.getTime())) return null;
    const hoje = new Date();
    let idade = hoje.getFullYear() - nasc.getFullYear();
    const m = hoje.getMonth() - nasc.getMonth();
    if (m < 0 || (m === 0 && hoje.getDate() < nasc.getDate())) {
        idade--;
    }
    return idade >= 0 ? idade : null;
});

const ehMenor = computed(() => idadeCalculada.value !== null && idadeCalculada.value < 18);

const escalaoSugerido = computed(() => {
    if (idadeCalculada.value === null) return null;
    if (idadeCalculada.value <= 6) return 'Infantil (4-6)';
    if (idadeCalculada.value <= 13) return 'Jovem (7-13)';
    return 'Adultos (+14)';
});

const descontoAmigosPercent = computed(() => {
    if (!props.aluno) return 0;
    if (props.aluno.desconto_amigos !== undefined && props.aluno.desconto_amigos !== null) {
        return Number(props.aluno.desconto_amigos);
    }
    const ativos = (props.aluno.afilhados || []).filter((a) => Boolean(a.ativo)).length;
    return Math.min(30, ativos * 10);
});

const descontoAtivoPercent = computed(() =>
    Math.min(100, Math.max(0, descontoAmigosPercent.value + descontoParceriaPercent.value))
);

const mensalidadeFinalCalculada = computed(() => {
    const base = Number(form.mensalidade_valor || 0);
    const desc = descontoAtivoPercent.value;
    return Math.max(0, base * (1 - desc / 100));
});

const abas = computed(() => {
    const lista = [
        {
            id: 'desportivo',
            label: '1. Técnico & Polo',
            temErro: Boolean(form.errors.polo_id || form.errors.escalao || form.errors.graduacao_id),
        },
    ];

    if (props.canAdmin) {
        lista.push(
            {
                id: 'pessoal',
                label: '2. Identificação',
                temErro: Boolean(
                    form.errors.nome ||
                    form.errors.telefone ||
                    form.errors.email ||
                    form.errors.data_nascimento ||
                    form.errors.nif
                ),
            },
            {
                id: 'morada',
                label: '3. Morada & Faturação',
                temErro: Boolean(form.errors.morada || form.errors.localidade || form.errors.faturacao_nif),
            },
            {
                id: 'financeiro',
                label: '4. Quotas & Portal',
                badge: descontoAtivoPercent.value > 0 ? `-${descontoAtivoPercent.value.toFixed(0)}%` : null,
                temErro: Boolean(
                    form.errors.mensalidade_valor ||
                    form.errors.parceria_ids ||
                    form.errors.desconto_parceria_percentagem ||
                    form.errors.seguro_estado ||
                    form.errors.criar_acesso_email ||
                    form.errors.criar_acesso_pass
                ),
            }
        );
    }

    lista.push({
        id: 'notas',
        label: props.canAdmin ? '5. Notas' : '2. Notas Técnicas',
        temErro: Boolean(form.errors.notas || form.errors.notas_administrativas || form.errors.notas_tecnicas),
    });

    return lista;
});

watch(
    () => [props.aberto, props.aluno],
    ([aberto, aluno]) => {
        if (!aberto) return;

        form.clearErrors();
        abaAtiva.value = 'desportivo';

        if (aluno) {
            form.nome = aluno.nome ?? '';
            form.genero = aluno.genero ?? 'Masculino';
            form.data_nascimento = aluno.data_nascimento ? String(aluno.data_nascimento).slice(0, 10) : '';
            form.num_identificacao = aluno.num_identificacao ?? '';
            form.nif = aluno.nif ?? '';
            form.email = aluno.email ?? aluno.user?.email ?? '';
            form.telefone = aluno.telefone ?? '';
            form.encarregado = aluno.encarregado ?? '';
            form.encarregado_parentesco = aluno.encarregado_parentesco ?? '';
            form.encarregado_email = aluno.encarregado_email ?? '';
            form.encarregado_telefone = aluno.encarregado_telefone ?? '';
            form.morada = aluno.morada ?? '';
            form.codigo_postal = aluno.codigo_postal ?? '';
            form.localidade = aluno.localidade ?? 'Leiria';
            form.faturacao_diferente = Boolean(aluno.faturacao_diferente);
            form.faturacao_nome = aluno.faturacao_nome ?? '';
            form.faturacao_nif = aluno.faturacao_nif ?? '';
            form.faturacao_morada = aluno.faturacao_morada ?? '';
            form.faturacao_codigo_postal = aluno.faturacao_codigo_postal ?? '';
            form.faturacao_localidade = aluno.faturacao_localidade ?? '';
            form.escalao = aluno.escalao ?? 'Jovem (7-13)';
            form.polo_id = aluno.polo_id ?? poloPadraoId.value;
            form.parceria_ids = Array.isArray(aluno.parcerias)
                ? aluno.parcerias.map((p) => Number(p.id))
                : (aluno.parceria_id ? [Number(aluno.parceria_id)] : []);
            form.graduacao_id = aluno.graduacao_id ?? graduacaoPadraoId.value;
            form.mensalidade_valor = Number(aluno.mensalidade_valor ?? 30);
            form.desconto_parceria_percentagem = Number(aluno.desconto_parceria_percentagem ?? 0);
            form.mensalidade_estado = aluno.mensalidade_estado ?? 'Pendente';
            form.seguro_estado = aluno.seguro_estado ?? 'Pendente';
            form.apto_exame = Boolean(aluno.apto_exame);
            form.proximo_exame_previsto = aluno.proximo_exame_previsto
                ? String(aluno.proximo_exame_previsto).slice(0, 10)
                : '';
            form.notas = aluno.notas ?? '';
            form.notas_administrativas = aluno.notas_administrativas ?? '';
            form.notas_tecnicas = aluno.notas_tecnicas ?? '';
            form.criar_acesso_email = aluno.user?.email ?? '';
            form.criar_acesso_pass = '';
            form.foto = null;
            form.remover_foto = false;
            previewFoto.value = aluno.foto_url || null;
        } else {
            form.reset();
            form.genero = 'Masculino';
            form.localidade = 'Leiria';
            form.escalao = 'Jovem (7-13)';
            form.polo_id = poloPadraoId.value;
            form.parceria_ids = [];
            form.graduacao_id = graduacaoPadraoId.value;
            form.mensalidade_valor = 30;
            form.desconto_parceria_percentagem = 0;
            form.mensalidade_estado = 'Pendente';
            form.seguro_estado = 'Pendente';
            form.apto_exame = false;
            form.faturacao_diferente = false;
            form.foto = null;
            form.remover_foto = false;
            previewFoto.value = null;
        }
    },
    { immediate: true }
);

function submeter() {
    const opcoes = {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => emit('fechar'),
        onError: () => {
            const primeiraComErro = abas.value.find((a) => a.temErro);
            if (primeiraComErro) abaAtiva.value = primeiraComErro.id;
        },
    };

    const idsNormalizados = Array.from(
        new Set((form.parceria_ids || []).map((id) => Number(id)).filter((id) => id > 0))
    );

    form.transform((data) => ({
        ...data,
        parceria_ids: idsNormalizados,
        desconto_parceria_percentagem: Number(descontoParceriaPercent.value.toFixed(2)),
        ...(props.aluno?.id ? { _method: 'PUT' } : {}),
    }));

    if (props.aluno?.id) {
        form.post(route('alunos.update', props.aluno.id), opcoes);
    } else {
        form.post(route('alunos.store'), opcoes);
    }
}

function selecionarFoto(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    form.foto = file;
    form.remover_foto = false;
    previewFoto.value = URL.createObjectURL(file);
}

function removerFotoAtual() {
    form.foto = null;
    form.remover_foto = true;
    previewFoto.value = null;
}
</script>

<template>
    <div v-if="aberto"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-obsidian/80 backdrop-blur-xs overflow-y-auto">
        <div class="relative w-full max-w-3xl rounded-2xl bg-white text-obsidian shadow-2xl border border-gray-200 overflow-hidden my-6 flex flex-col max-h-[90vh]">

            <!-- Cabeçalho -->
            <div class="px-6 py-4 bg-obsidian text-white flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center font-display font-bold text-sm text-stoneGold overflow-hidden shrink-0">
                        <img
                            v-if="previewFoto || (aluno && aluno.foto_url)"
                            :src="previewFoto || aluno.foto_url"
                            :alt="aluno?.nome || form.nome"
                            class="w-full h-full object-cover"
                        />
                        <span v-else>{{ (form.nome || 'NP').slice(0, 2).toUpperCase() }}</span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-stoneGold">
                                {{ aluno ? 'Editar Ficha de Praticante' : 'Nova Inscrição no Dojo' }}
                            </span>
                            <span v-if="idadeCalculada !== null"
                                class="px-2 py-0.5 rounded bg-white/10 text-[10px] font-semibold text-gray-200">
                                {{ idadeCalculada }} anos
                            </span>
                            <span v-if="canAdmin && descontoAtivoPercent > 0"
                                class="px-2 py-0.5 rounded bg-emerald-500/20 border border-emerald-400/30 text-[10px] font-bold text-emerald-300">
                                Desconto -{{ descontoAtivoPercent.toFixed(0) }}% ({{ mensalidadeFinalCalculada.toFixed(2) }} €)
                            </span>
                        </div>
                        <h3 class="font-display font-bold text-lg text-white leading-tight">
                            {{ form.nome || 'Novo Praticante' }}
                        </h3>
                    </div>
                </div>

                <button type="button" @click="emit('fechar')"
                    class="p-2 rounded-xl text-gray-400 hover:text-white hover:bg-white/10 transition cursor-pointer">
                    ✕
                </button>
            </div>

            <!-- Navegação por Separadores (Tabs) -->
            <div class="px-6 pt-3 bg-gray-50 border-b border-gray-200 flex items-center gap-1.5 overflow-x-auto shrink-0">
                <button v-for="aba in abas" :key="aba.id" type="button" @click="abaAtiva = aba.id"
                    :class="abaAtiva === aba.id
                        ? 'bg-white text-obsidian border-gray-200 border-b-white shadow-2xs'
                        : 'text-gray-500 hover:text-obsidian border-transparent hover:bg-gray-100/80'"
                    class="relative px-3.5 py-2.5 rounded-t-xl border text-xs font-display font-bold whitespace-nowrap transition cursor-pointer -mb-px flex items-center gap-2">
                    <span>{{ aba.label }}</span>
                    <span v-if="aba.badge" class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold leading-none">
                        {{ aba.badge }}
                    </span>
                    <span v-if="aba.temErro" class="w-2 h-2 rounded-full bg-crimson animate-pulse"></span>
                </button>
            </div>

            <!-- Corpo do Formulário -->
            <form @submit.prevent="submeter" class="flex-1 overflow-y-auto p-6 space-y-5 text-xs">

                <div v-if="Object.keys(form.errors).length > 0"
                    class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-crimson text-xs space-y-1">
                    <p class="font-bold">Existem campos que precisam de atenção:</p>
                    <ul class="list-disc pl-4 space-y-0.5">
                        <li v-for="(erro, campo) in form.errors" :key="campo">{{ erro }}</li>
                    </ul>
                </div>

                <!-- ABA 1: TÉCNICO & POLO -->
                <div v-show="abaAtiva === 'desportivo'" class="space-y-5">
                    <div class="p-4 rounded-2xl bg-offwhite border border-gray-200/90 flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-16 h-6 rounded-md border border-gray-300 shadow-xs relative overflow-hidden shrink-0"
                                :style="{ backgroundColor: graduacaoSelecionada?.cor_hex || '#F8FAFC' }">
                                <div class="absolute inset-y-0 right-3 w-2 bg-black/15"></div>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Graduação Selecionada</span>
                                <p class="font-display font-bold text-sm text-obsidian">
                                    {{ graduacaoSelecionada?.nome || 'Por definir' }}
                                </p>
                            </div>
                        </div>

                        <label class="flex items-center gap-3 px-3.5 py-2 rounded-xl bg-white border border-gray-200 cursor-pointer select-none">
                            <input v-model="form.apto_exame" type="checkbox" class="sr-only peer">
                            <div class="w-9 h-5 bg-gray-200 rounded-full peer peer-checked:bg-emerald-600 relative transition after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-4"></div>
                            <span class="font-bold text-obsidian">Apto para Exame</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">Local de Treino (Polo) *</label>
                            <select v-model="form.polo_id" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 bg-white focus:border-obsidian focus:outline-none">
                                <option v-for="p in polos" :key="p.id" :value="p.id">
                                    {{ p.nome }}
                                </option>
                            </select>
                            <p v-if="form.errors.polo_id" class="text-crimson mt-1 font-semibold">{{ form.errors.polo_id }}</p>
                        </div>

                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">Escalão *</label>
                            <select v-model="form.escalao" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 bg-white focus:border-obsidian focus:outline-none">
                                <option value="Infantil (4-6)">Infantil (3-6)</option>
                                <option value="Jovem (7-13)">Jovem (7-13)</option>
                                <option value="Adultos (+14)">Adultos (+14)</option>
                                <option value="Competição">Competição</option>
                                <option value="Escolas / ATL">Escolas / ATL</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">Graduação Atual *</label>
                            <select v-model="form.graduacao_id" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 bg-white focus:border-obsidian focus:outline-none">
                                <option v-for="g in graduacoes" :key="g.id" :value="g.id">
                                    {{ g.nome }}
                                </option>
                            </select>
                            <p v-if="form.errors.graduacao_id" class="text-crimson mt-1 font-semibold">{{ form.errors.graduacao_id }}</p>
                        </div>
                    </div>

                    <div v-if="escalaoSugerido && escalaoSugerido !== form.escalao && form.escalao !== 'Competição' && form.escalao !== 'Escolas / ATL'"
                        class="p-3 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-between gap-3 text-amber-900">
                        <span>
                            Com <strong>{{ idadeCalculada }} anos</strong>, o escalão habitual é <strong>{{ escalaoSugerido }}</strong>.
                        </span>
                        <button type="button" @click="form.escalao = escalaoSugerido"
                            class="px-3 py-1 rounded-lg bg-amber-200/80 hover:bg-amber-300 font-bold text-amber-950 transition cursor-pointer shrink-0">
                            Aplicar
                        </button>
                    </div>

                    <div v-if="!aluno && canAdmin" class="pt-3 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">Nome Completo do Atleta *</label>
                            <input v-model="form.nome" type="text" required placeholder="Ex: João Silva"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">Telemóvel / WhatsApp *</label>
                            <input v-model="form.telefone" type="text" required placeholder="912 345 678"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none">
                        </div>
                    </div>
                </div>

                <!-- ABA 2: IDENTIFICAÇÃO & ENCARREGADO -->
                <div v-if="canAdmin" v-show="abaAtiva === 'pessoal'" class="space-y-5">
                    <div class="flex items-center gap-4 p-3.5 rounded-xl bg-gray-50 border border-gray-200">
                        <div class="w-16 h-16 rounded-2xl bg-obsidian text-white flex items-center justify-center overflow-hidden shrink-0 border border-gray-300">
                            <img v-if="previewFoto" :src="previewFoto" alt="Foto do aluno" class="w-full h-full object-cover" />
                            <span v-else class="font-display font-bold text-sm text-stoneGold">FOTO</span>
                        </div>

                        <div class="space-y-1.5">
                            <p class="text-xs font-bold text-obsidian">Fotografia do Praticante</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="px-3 py-1.5 rounded-lg bg-white border border-gray-300 hover:bg-gray-100 text-xs font-semibold text-obsidian cursor-pointer transition">
                                    {{ previewFoto ? 'Alterar foto' : 'Carregar foto' }}
                                    <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="selecionarFoto" />
                                </label>
                                <button
                                    v-if="previewFoto"
                                    type="button"
                                    @click="removerFotoAtual"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-crimson hover:bg-red-50 transition cursor-pointer"
                                >
                                    Remover
                                </button>
                            </div>
                            <p class="text-[11px] text-gray-400">JPG, PNG ou WebP até 3 MB.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-gray-700 mb-1.5">Nome Completo *</label>
                            <input v-model="form.nome" type="text" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">Género</label>
                            <select v-model="form.genero"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 bg-white focus:border-obsidian focus:outline-none">
                                <option value="Masculino">Masculino</option>
                                <option value="Feminino">Feminino</option>
                                <option value="Outro">Outro</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">Data de Nascimento</label>
                            <input v-model="form.data_nascimento" type="date"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">CC / Passaporte</label>
                            <input v-model="form.num_identificacao" type="text"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">NIF</label>
                            <input v-model="form.nif" type="text" maxlength="9"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">Telemóvel / WhatsApp *</label>
                            <input v-model="form.telefone" type="text" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">E-mail de Contacto</label>
                            <input v-model="form.email" type="email"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none">
                        </div>
                    </div>

                    <div :class="ehMenor ? 'bg-amber-50/60 border-amber-200' : 'bg-gray-50 border-gray-200/80'"
                        class="space-y-3.5 p-4 rounded-2xl border transition">
                        <div class="flex items-center justify-between">
                            <h4 class="font-display font-bold text-xs uppercase tracking-wider text-obsidian">
                                Encarregado de Educação
                            </h4>
                            <span v-if="ehMenor"
                                class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                Atleta Menor ({{ idadeCalculada }} anos)
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block font-bold text-gray-700 mb-1">Nome do Encarregado</label>
                                <input v-model="form.encarregado" type="text"
                                    class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white">
                            </div>
                            <div>
                                <label class="block font-bold text-gray-700 mb-1">Grau de Parentesco</label>
                                <input v-model="form.encarregado_parentesco" type="text" placeholder="Mãe, Pai, Tutor..."
                                    class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white">
                            </div>
                            <div>
                                <label class="block font-bold text-gray-700 mb-1">Telemóvel Encarregado</label>
                                <input v-model="form.encarregado_telefone" type="text"
                                    class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white">
                            </div>
                            <div>
                                <label class="block font-bold text-gray-700 mb-1">E-mail Encarregado</label>
                                <input v-model="form.encarregado_email" type="email"
                                    class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ABA 3: MORADA & FATURAÇÃO -->
                <div v-if="canAdmin" v-show="abaAtiva === 'morada'" class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-gray-700 mb-1.5">Morada Residencial</label>
                            <input v-model="form.morada" type="text"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">Código Postal</label>
                            <input v-model="form.codigo_postal" type="text" placeholder="2400-000"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">Localidade</label>
                            <input v-model="form.localidade" type="text"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none">
                        </div>
                    </div>

                    <div class="pt-2 border-t border-gray-100">
                        <label class="flex items-center justify-between p-3.5 rounded-2xl bg-gray-50 border border-gray-200 cursor-pointer select-none">
                            <div>
                                <span class="block font-bold text-obsidian">Dados de Faturação Diferentes</span>
                                <span class="text-[11px] text-gray-500">Ative caso os recibos devam ser emitidos em nome de outra pessoa ou empresa.</span>
                            </div>
                            <input v-model="form.faturacao_diferente" type="checkbox" class="sr-only peer">
                            <div class="w-10 h-5 bg-gray-300 rounded-full peer peer-checked:bg-crimson relative transition shrink-0 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-5"></div>
                        </label>
                    </div>

                    <div v-if="form.faturacao_diferente"
                        class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-2xl bg-offwhite border border-gray-200">
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-gray-700 mb-1">Nome / Entidade Faturação</label>
                            <input v-model="form.faturacao_nome" type="text"
                                class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">NIF Faturação</label>
                            <input v-model="form.faturacao_nif" type="text" maxlength="9"
                                class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-gray-700 mb-1">Morada Faturação</label>
                            <input v-model="form.faturacao_morada" type="text"
                                class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Cód. Postal / Localidade</label>
                            <input v-model="form.faturacao_localidade" type="text"
                                class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white">
                        </div>
                    </div>
                </div>

                <!-- ABA 4: QUOTAS, PARCERIAS, DESCONTOS & PORTAL -->
                <div v-if="canAdmin" v-show="abaAtiva === 'financeiro'" class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">Mensalidade Base (€) *</label>
                            <input v-model="form.mensalidade_valor" type="number" step="0.01" min="0" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 font-display font-bold text-sm">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">Estado Mês Atual *</label>
                            <select v-model="form.mensalidade_estado" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 bg-white">
                                <option value="Pendente">Pendente</option>
                                <option value="Pago">Pago</option>
                                <option value="Isento">Isento</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1.5">Seguro FNK-P *</label>
                            <select v-model="form.seguro_estado" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 bg-white">
                                <option value="Pendente">Pendente</option>
                                <option value="Ativo">Ativo</option>
                                <option value="Por Renovar">Por Renovar</option>
                            </select>
                        </div>
                    </div>

                    <!-- Múltiplas Parcerias Institucionais & Desconto Acumulado -->
                    <div class="rounded-2xl border border-gray-200 bg-gray-50/80 p-4 space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-stoneGold">Protocolos & Convénios</span>
                                <h4 class="font-display font-bold text-xs uppercase tracking-wider text-obsidian">
                                    Instituições Parceiras Associadas (Múltipla Escolha)
                                </h4>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-[11px] font-bold">
                                Desconto Parcerias: -{{ descontoParceriaPercent.toFixed(0) }}%
                            </span>
                        </div>

                        <div v-if="!parceriasAtivasDisponiveis.length" class="text-[11px] text-gray-500">
                            Não existem parcerias ativas configuradas.
                        </div>

                        <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <label
                                v-for="p in parceriasAtivasDisponiveis"
                                :key="p.id"
                                class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-white border border-gray-200 hover:border-obsidian cursor-pointer transition select-none"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <input
                                        type="checkbox"
                                        :value="Number(p.id)"
                                        v-model="form.parceria_ids"
                                        class="rounded border-gray-300 text-obsidian focus:ring-0"
                                    />
                                    <span class="font-bold text-obsidian truncate">{{ p.nome }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 text-[10px] font-bold shrink-0">
                                    -{{ Number(p.desconto_percentagem ?? 0).toFixed(0) }}%
                                </span>
                            </label>
                        </div>
                        <p v-if="form.errors.parceria_ids" class="text-crimson font-semibold">{{ form.errors.parceria_ids }}</p>
                    </div>

                    <!-- PAINEL DE DESCONTO APLICADO, PADRINHO & AFILHADOS -->
                    <div v-if="aluno" class="rounded-2xl border border-gray-200 bg-offwhite/70 p-4 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-crimson">Descontos & Programa Traz um Amigo</span>
                                <h4 class="font-display font-bold text-xs uppercase tracking-wider text-obsidian">
                                    Desconto Aplicado, Padrinho & Afilhados
                                </h4>
                            </div>

                            <span
                                :class="descontoAtivoPercent > 0
                                    ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
                                    : 'bg-gray-100 text-gray-600 border-gray-200'"
                                class="px-2.5 py-1 rounded-lg border text-[11px] font-bold"
                            >
                                Desconto Total: {{ descontoAtivoPercent.toFixed(0) }}%
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-2 bg-white p-3 rounded-xl border border-gray-200 text-center">
                            <div>
                                <span class="block text-[10px] font-bold uppercase text-gray-400">Quota Base</span>
                                <span class="font-display font-bold text-sm text-obsidian mt-0.5 block">
                                    {{ Number(form.mensalidade_valor || 0).toFixed(2) }} €
                                </span>
                            </div>
                            <div class="border-x border-gray-100">
                                <span class="block text-[10px] font-bold uppercase text-emerald-600">Desconto</span>
                                <span class="font-display font-bold text-sm text-emerald-700 mt-0.5 block">
                                    -{{ descontoAtivoPercent.toFixed(0) }}%
                                    <span v-if="descontoAtivoPercent > 0" class="text-[10px] font-normal block">
                                        Amigos: -{{ descontoAmigosPercent.toFixed(0) }}% | Parcerias: -{{ descontoParceriaPercent.toFixed(0) }}%
                                    </span>
                                </span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-bold uppercase text-gray-400">A Pagar / Mês</span>
                                <span class="font-display font-bold text-sm text-obsidian mt-0.5 block">
                                    {{ mensalidadeFinalCalculada.toFixed(2) }} €
                                </span>
                            </div>
                        </div>

                        <div class="bg-white px-3.5 py-2.5 rounded-xl border border-gray-200 flex items-center justify-between gap-2">
                            <span class="font-bold text-gray-600">Padrinho (Quem indicou):</span>
                            <span v-if="aluno.padrinho" class="inline-flex items-center gap-1.5 font-bold text-obsidian">
                                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px]">🥋 Padrinho</span>
                                {{ aluno.padrinho.nome }}
                            </span>
                            <span v-else class="text-gray-400 italic">Inscrição direta (sem padrinho)</span>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-gray-700">
                                    Afilhados / Amigos Trazidos ({{ aluno.afilhados?.length || 0 }})
                                </span>
                                <span class="text-[11px] text-gray-500">
                                    Ativos: <strong>{{ (aluno.afilhados || []).filter(a => a.ativo).length }}</strong> × 10%
                                </span>
                            </div>

                            <div v-if="!aluno.afilhados || !aluno.afilhados.length"
                                class="p-3 rounded-xl border border-dashed border-gray-300 bg-white text-center text-gray-400">
                                Este praticante ainda não indicou nenhum amigo.
                            </div>

                            <ul v-else class="divide-y divide-gray-100 rounded-xl border border-gray-200 bg-white overflow-hidden">
                                <li
                                    v-for="af in aluno.afilhados"
                                    :key="af.id"
                                    class="px-3.5 py-2.5 flex items-center justify-between gap-2"
                                >
                                    <div>
                                        <span class="font-bold text-obsidian block">{{ af.nome }}</span>
                                        <span class="text-[11px] text-gray-500">
                                            {{ af.polo_relacao?.nome || 'Polo não definido' }}
                                            <span v-if="af.graduacao_relacao?.nome"> • {{ af.graduacao_relacao.nome }}</span>
                                            <span v-if="af.created_at"> • Desde {{ new Date(af.created_at).toLocaleDateString('pt-PT') }}</span>
                                        </span>
                                    </div>

                                    <span
                                        :class="af.ativo
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : 'bg-red-100 text-crimson'"
                                        class="px-2.5 py-0.5 rounded-md text-[10px] font-bold shrink-0"
                                    >
                                        {{ af.ativo ? 'Ativo (+10% desc.)' : 'Desistiu (0%)' }}
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-gray-50 border border-gray-200/80 space-y-3.5">
                        <div>
                            <h4 class="font-display font-bold text-xs uppercase tracking-wider text-obsidian">
                                Credenciais de Acesso ao Portal do Atleta
                            </h4>
                            <p class="text-[11px] text-gray-500">
                                Permite ao praticante ou encarregado consultar presenças, recibos e dados do dojo.
                            </p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div v-if="aluno">
                                <label class="block font-bold text-gray-700 mb-1">E-mail de Login</label>
                                <input v-model="form.criar_acesso_email" type="email"
                                    class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white">
                            </div>
                            <div :class="!aluno ? 'sm:col-span-2' : ''">
                                <label class="block font-bold text-gray-700 mb-1">
                                    {{ aluno ? 'Redefinir Palavra-Passe (opcional)' : 'Palavra-Passe Inicial (opcional)' }}
                                </label>
                                <input v-model="form.criar_acesso_pass" type="text"
                                    placeholder="Mín. 8 caracteres (padrão automático: KasteloKarate)"
                                    class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ABA 5: NOTAS -->
                <div v-show="abaAtiva === 'notas'" class="space-y-4">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1.5">
                            Notas Públicas <span class="text-gray-400 font-normal">(visíveis na área do atleta)</span>
                        </label>
                        <textarea v-model="form.notas" rows="2" placeholder="Observações gerais, recomendações de treino..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none"></textarea>
                    </div>

                    <div v-if="canAdmin">
                        <label class="block font-bold text-gray-700 mb-1.5">
                            Notas Administrativas <span class="text-amber-700 font-normal">(privadas — secretaria)</span>
                        </label>
                        <textarea v-model="form.notas_administrativas" rows="2" placeholder="Acordos de pagamento, documentação pendente..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none"></textarea>
                    </div>

                    <div v-if="canTech">
                        <label class="block font-bold text-gray-700 mb-1.5">
                            Notas Técnicas <span class="text-crimson font-normal">(privadas — equipa técnica)</span>
                        </label>
                        <textarea v-model="form.notas_tecnicas" rows="2" placeholder="Evolução em Kata/Kumite, objetivos para exame..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:border-obsidian focus:outline-none"></textarea>
                    </div>
                </div>
            </form>

            <!-- Rodapé Fixo -->
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-center justify-between gap-3 shrink-0">
                <span class="text-[11px] text-gray-400 hidden sm:inline">
                    * Campos obrigatórios
                </span>
                <div class="flex items-center gap-3 ml-auto">
                    <button type="button" @click="emit('fechar')"
                        class="px-4 py-2 rounded-xl border border-gray-300 bg-white font-bold text-xs text-gray-600 hover:text-obsidian transition cursor-pointer">
                        Cancelar
                    </button>
                    <button type="button" @click="submeter" :disabled="form.processing"
                        class="px-5 py-2.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-xs shadow-xs transition cursor-pointer">
                        {{ form.processing ? 'A guardar...' : (aluno ? 'Guardar Alterações' : 'Inscrever Praticante') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>