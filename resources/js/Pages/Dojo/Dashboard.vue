<script setup>
import { ref, computed, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    alunos: Array,
    presencasDia: Object,
    planos: Array,
    sessoesMes: Number,
    dataFiltro: String,
});

const page = usePage();
const tabAtiva = ref('chamada');
const dataSelecionada = ref(props.dataFiltro);
const filtroPolo = ref('Todos');
const filtroEscalao = ref('Todos');
const pesquisaAluno = ref('');
const filtroMensalidade = ref('Todos');

// Estado local reativo para a folha de chamada do dia
const presencasLocais = ref({ ...props.presencasDia });
watch(() => props.presencasDia, (novo) => {
    presencasLocais.value = { ...novo };
}, { deep: true });

// KPIs computados em tempo real
const kpis = computed(() => {
    let totalPres = 0, totalReg = 0, alertas = 0;
    props.alunos.forEach(a => {
        totalPres += Number(a.presencas_count || 0);
        totalReg += Number(a.sessoes_registadas || 0);
        if (a.mensalidade_estado === 'Pendente' || a.seguro_estado !== 'Ativo' || a.apto_exame) {
            alertas++;
        }
    });
    return {
        ativos: props.alunos.length,
        assiduidade: totalReg > 0 ? Math.round((totalPres / totalReg) * 100) : 100,
        sessoes: props.sessoesMes,
        alertas,
    };
});

// Filtros Folha de Chamada
const alunosChamada = computed(() =>
    props.alunos.filter(a =>
        (filtroPolo.value === 'Todos' || a.polo === filtroPolo.value) &&
        (filtroEscalao.value === 'Todos' || a.escalao === filtroEscalao.value)
    )
);

function mudarData() {
    router.get(route('dashboard'), { data: dataSelecionada.value }, { preserveState: true, replace: true });
}

function togglePresenca(alunoId) {
    const atual = presencasLocais.value[alunoId] || 'Presente';
    presencasLocais.value[alunoId] = atual === 'Presente' ? 'Falta' : 'Presente';
}

function guardarChamada() {
    const registos = alunosChamada.value.map(a => ({
        aluno_id: a.id,
        polo: a.polo,
        estado: presencasLocais.value[a.id] || 'Presente',
    }));

    router.post(route('presencas.save'), {
        data_treino: dataSelecionada.value,
        registos,
    }, { preserveScroll: true });
}

// Filtros Tabela Alunos
const alunosFiltrados = computed(() => {
    const t = pesquisaAluno.value.toLowerCase();
    return props.alunos.filter(a => {
        const matchTexto = a.nome.toLowerCase().includes(t) ||
            (a.nif && a.nif.includes(t)) ||
            a.graduacao.toLowerCase().includes(t) ||
            a.polo.toLowerCase().includes(t);
        const matchMens = filtroMensalidade.value === 'Todos' || a.mensalidade_estado === filtroMensalidade.value;
        return matchTexto && matchMens;
    });
});

// Modal Aluno
const modalAlunoAberto = ref(false);
const alunoEmEdicao = ref(null);

const formAluno = useForm({
    nome: '',
    data_nascimento: '',
    polo: 'Leiria Centro (Andrinos)',
    escalao: 'Jovem (7-13)',
    graduacao: 'Branco (10.º Kyu)',
    telefone: '',
    encarregado: '',
    nif: '',
    mensalidade_valor: 30.00,
    mensalidade_estado: 'Pago',
    seguro_estado: 'Ativo',
    apto_exame: false,
    notas: '',
});

function abrirModalAluno(aluno = null) {
    alunoEmEdicao.value = aluno;
    if (aluno) {
        Object.assign(formAluno, {
            nome: aluno.nome,
            data_nascimento: aluno.data_nascimento || '',
            polo: aluno.polo,
            escalao: aluno.escalao,
            graduacao: aluno.graduacao,
            telefone: aluno.telefone,
            encarregado: aluno.encarregado || '',
            nif: aluno.nif || '',
            mensalidade_valor: aluno.mensalidade_valor,
            mensalidade_estado: aluno.mensalidade_estado,
            seguro_estado: aluno.seguro_estado,
            apto_exame: Boolean(aluno.apto_exame),
            notas: aluno.notas || '',
        });
    } else {
        formAluno.reset();
    }
    modalAlunoAberto.value = true;
}

function submeterAluno() {
    if (alunoEmEdicao.value) {
        formAluno.put(route('alunos.update', alunoEmEdicao.value.id), {
            onSuccess: () => { modalAlunoAberto.value = false; },
        });
    } else {
        formAluno.post(route('alunos.store'), {
            onSuccess: () => { modalAlunoAberto.value = false; formAluno.reset(); },
        });
    }
}

function toggleMensalidade(aluno) {
    router.patch(route('alunos.mensalidade', aluno.id), {}, { preserveScroll: true });
}

function removerAluno(aluno) {
    if (confirm(`Remover ${aluno.nome} da lista ativa?`)) {
        router.delete(route('alunos.destroy', aluno.id), { preserveScroll: true });
    }
}

function linkWhatsApp(telefone) {
    const limpo = (telefone || '').replace(/\D/g, '');
    return `https://wa.me/${limpo.length === 9 ? '351' + limpo : limpo}`;
}

// Modal Plano de Treino
const modalPlanoAberto = ref(false);
const formPlano = useForm({
    titulo: '',
    escalao: 'Jovem (7-13)',
    duracao_min: 45,
    foco: 'Kihon',
    conteudo: '',
});

function submeterPlano() {
    formPlano.post(route('planos.store'), {
        onSuccess: () => { modalPlanoAberto.value = false; formPlano.reset(); },
    });
}

function removerPlano(plano) {
    if (confirm('Apagar este plano técnico?')) {
        router.delete(route('planos.destroy', plano.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Gestão Técnica — K'astelo Karaté Leiria" />

    <div class="min-h-screen bg-[#F8F9FA] text-[#0F1115] font-sans">
        <!-- Cabeçalho Institucional -->
        <header class="bg-[#0F1115] text-white border-b-4 border-[#C81E1E] sticky top-0 z-30 shadow-md">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="bg-white p-1 rounded-lg shrink-0">
                        <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT1rpJkEsx070xjV4ZG30pnLH73fT-zmH0SxBWmtLzvUXzPjEoaTLB91lw&s=10" alt="K'astelo" class="h-9 w-auto object-contain">
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-sm sm:text-base tracking-tight">K'ASTELO — DOJO MANAGER</span>
                            <span class="hidden md:inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-[#B89F72]/20 text-[#B89F72] border border-[#B89F72]/40">Laravel + Vue 3</span>
                        </div>
                        <p class="text-[11px] text-[#B89F72] hidden sm:block">{{ page.props.auth.user.name }} • Treinador Grau I IPDJ</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <a :href="route('alunos.export')" class="px-3 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-semibold transition">
                        Exportar CSV
                    </a>
                    <button @click="router.post(route('logout'))" class="px-3 py-2 rounded-lg bg-[#C81E1E] hover:bg-red-700 text-xs font-semibold transition">
                        Sair
                    </button>
                </div>
            </div>
        </header>

        <!-- Flash Notification -->
        <div v-if="page.props.flash?.success" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                {{ page.props.flash.success }}
            </div>
        </div>


        <!-- MODAL ALUNO -->
        <div v-if="modalAlunoAberto" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-4">
                <div class="flex justify-between items-center pb-3 border-b">
                    <h3 class="font-extrabold text-lg">{{ alunoEmEdicao ? `Editar — ${alunoEmEdicao.nome}` : 'Novo Praticante' }}</h3>
                    <button @click="modalAlunoAberto = false" class="text-xl font-bold text-gray-400">×</button>
                </div>

                <form @submit.prevent="submeterAluno" class="space-y-4 text-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold mb-1">Nome Completo *</label>
                            <input v-model="formAluno.nome" required class="w-full px-3 py-2 rounded-xl border border-gray-300">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Data de Nascimento</label>
                            <input type="date" v-model="formAluno.data_nascimento" class="w-full px-3 py-2 rounded-xl border border-gray-300">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Polo</label>
                            <select v-model="formAluno.polo" class="w-full px-3 py-2 rounded-xl border border-gray-300">
                                <option>Leiria Centro (Andrinos)</option>
                                <option>Polo Maceira</option>
                                <option>Escolas / ATL</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Escalão</label>
                            <select v-model="formAluno.escalao" class="w-full px-3 py-2 rounded-xl border border-gray-300">
                                <option>Infantil (4-6)</option>
                                <option>Jovem (7-13)</option>
                                <option>Adultos (+14)</option>
                                <option>Competição</option>
                                <option>Escolas / ATL</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Graduação</label>
                            <select v-model="form.graduacao_id" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 bg-white focus:border-obsidian focus:outline-none">
                                <option v-for="g in graduacoes" :key="g.id" :value="g.id">
                                    {{ g.nome }}
                                </option>
                            </select>
                            <p v-if="form.errors.graduacao_id" class="text-crimson mt-1 font-semibold">{{ form.errors.graduacao_id }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Telemóvel / WhatsApp *</label>
                            <input v-model="formAluno.telefone" required class="w-full px-3 py-2 rounded-xl border border-gray-300">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Encarregado de Educação</label>
                            <input v-model="formAluno.encarregado" class="w-full px-3 py-2 rounded-xl border border-gray-300">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">NIF (Futura Faturação)</label>
                            <input v-model="formAluno.nif" maxlength="9" class="w-full px-3 py-2 rounded-xl border border-gray-300">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Mensalidade (€) & Estado</label>
                            <div class="flex gap-2">
                                <input type="number" step="0.01" v-model="formAluno.mensalidade_valor" class="w-24 px-3 py-2 rounded-xl border border-gray-300">
                                <select v-model="formAluno.mensalidade_estado" class="flex-1 px-3 py-2 rounded-xl border border-gray-300">
                                    <option>Pago</option>
                                    <option>Pendente</option>
                                    <option>Isento</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Seguro FNK-P</label>
                            <select v-model="formAluno.seguro_estado" class="w-full px-3 py-2 rounded-xl border border-gray-300">
                                <option>Ativo</option>
                                <option>Por Renovar</option>
                                <option>Pendente</option>
                            </select>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-xs font-semibold">
                        <input type="checkbox" v-model="formAluno.apto_exame" class="rounded">
                        Atleta apto para o próximo exame de graduação
                    </label>

                    <div>
                        <label class="block text-xs font-bold mb-1">Notas Técnicas</label>
                        <textarea v-model="formAluno.notas" rows="2" class="w-full px-3 py-2 rounded-xl border border-gray-300"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <button type="button" @click="modalAlunoAberto = false" class="px-4 py-2 rounded-xl border text-xs font-bold">Cancelar</button>
                        <button type="submit" :disabled="formAluno.processing" class="px-5 py-2 rounded-xl bg-[#C81E1E] text-white text-xs font-bold">Guardar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL PLANO -->
        <div v-if="modalPlanoAberto" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                <div class="flex justify-between items-center pb-3 border-b">
                    <h3 class="font-extrabold text-lg">Novo Plano Técnico</h3>
                    <button @click="modalPlanoAberto = false" class="text-xl font-bold text-gray-400">×</button>
                </div>

                <form @submit.prevent="submeterPlano" class="space-y-4 text-sm">
                    <div>
                        <label class="block text-xs font-bold mb-1">Título *</label>
                        <input v-model="formPlano.titulo" required class="w-full px-3 py-2 rounded-xl border border-gray-300">
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold mb-1">Escalão</label>
                            <select v-model="formPlano.escalao" class="w-full px-3 py-2 rounded-xl border border-gray-300">
                                <option>Infantil (4-6)</option>
                                <option>Jovem (7-13)</option>
                                <option>Adultos (+14)</option>
                                <option>Competição</option>
                                <option>Escolas / ATL</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Duração</label>
                            <select v-model="formPlano.duracao_min" class="w-full px-3 py-2 rounded-xl border border-gray-300">
                                <option :value="30">30 min</option>
                                <option :value="45">45 min</option>
                                <option :value="60">60 min</option>
                                <option :value="90">90 min</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Foco</label>
                            <select v-model="formPlano.foco" class="w-full px-3 py-2 rounded-xl border border-gray-300">
                                <option>Kihon</option>
                                <option>Kata</option>
                                <option>Kumite</option>
                                <option>Psicomotricidade</option>
                                <option>Preparação Física</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Estrutura da Sessão *</label>
                        <textarea v-model="formPlano.conteudo" rows="4" required class="w-full px-3 py-2 rounded-xl border border-gray-300"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalPlanoAberto = false" class="px-4 py-2 rounded-xl border text-xs font-bold">Cancelar</button>
                        <button type="submit" :disabled="formPlano.processing" class="px-5 py-2 rounded-xl bg-[#0F1115] text-white text-xs font-bold">Guardar Plano</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>