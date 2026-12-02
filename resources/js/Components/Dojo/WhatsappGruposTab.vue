<script setup>
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    grupos: { type: Array, default: () => [] },
    alunos: { type: Array, default: () => [] },
    alunosInativos: { type: Array, default: () => [] },
});

const { mostrarFeedback } = useToast();

const grupoSelecionadoId = ref(null);
const participantesJids = ref([]);
const carregandoMembros = ref(false);
const pesquisaMembro = ref('');
const mensagemTexto = ref('');
const numeroManual = ref('');

const gruposAtivos = computed(() => props.grupos.filter(g => g.ativo));

const grupoAtual = computed(() =>
    props.grupos.find(g => g.id === grupoSelecionadoId.value) || null
);

// Seleciona o primeiro grupo ativo automaticamente
watch(
    gruposAtivos,
    (lista) => {
        if (!grupoSelecionadoId.value && lista.length > 0) {
            selecionarGrupo(lista[0]);
        }
    },
    { immediate: true }
);

function normalizarTelefone(tel) {
    const limpo = String(tel || '').replace(/[^0-9]/g, '');
    if (limpo.length === 9 && limpo.startsWith('9')) return '351' + limpo;
    return limpo;
}

// Conjunto de números atualmente dentro do grupo selecionado
const numerosNoGrupo = computed(() => {
    const set = new Set();
    participantesJids.value.forEach((p) => {
        const candidatos = typeof p === 'string'
            ? [p]
            : [p.phoneNumber, p.jid, p.id].filter(Boolean);

        candidatos.forEach((raw) => {
            // Remove @s.whatsapp.net e :14 (multi-device) deixando só dígitos
            const apenasDigitos = String(raw).split('@')[0].split(':')[0].replace(/[^0-9]/g, '');
            if (apenasDigitos) {
                set.add(apenasDigitos);
                // Garante correspondência mesmo que o aluno esteja guardado sem 351
                if (apenasDigitos.startsWith('351') && apenasDigitos.length === 12) {
                    set.add(apenasDigitos.slice(3));
                }
            }
        });
    });
    return set;
});

// Lista cruzada de Alunos Ativos + Encarregados de Educação
const contactosAtivos = computed(() => {
    const termo = pesquisaMembro.value.toLowerCase().trim();

    return props.alunos
        .map((a) => {
            const telPrincipal = a.encarregado_telefone || a.telefone;
            const numNorm = normalizarTelefone(telPrincipal);
            return {
                id: a.id,
                nome: a.nome,
                responsavel: a.encarregado ? `${a.encarregado} (${a.encarregado_parentesco || 'EE'})` : null,
                polo: a.polo,
                telefone: telPrincipal,
                numNorm,
                noGrupo: numNorm ? numerosNoGrupo.value.has(numNorm) : false,
            };
        })
        .filter((item) => {
            if (!termo) return true;
            return item.nome.toLowerCase().includes(termo)
                || item.responsavel?.toLowerCase().includes(termo)
                || item.telefone?.includes(termo);
        });
});

// Ex-alunos que ainda se encontram dentro do grupo WhatsApp (para limpeza rápida)
const exAlunosAindaNoGrupo = computed(() => {
    return props.alunosInativos
        .map((a) => {
            const telPrincipal = a.encarregado_telefone || a.telefone;
            const numNorm = normalizarTelefone(telPrincipal);
            return {
                id: a.id,
                nome: a.nome,
                telefone: telPrincipal,
                noGrupo: numNorm ? numerosNoGrupo.value.has(numNorm) : false,
            };
        })
        .filter((item) => item.noGrupo);
});

async function selecionarGrupo(grupo) {
    grupoSelecionadoId.value = grupo.id;
    carregandoMembros.value = true;
    participantesJids.value = [];

    try {
        const res = await fetch(route('whatsapp.grupos.participantes', grupo.id));
        const json = await res.json();
        participantesJids.value = json.participantes || [];
    } catch {
        mostrarFeedback('Erro ao carregar participantes do grupo.', 'error');
    } finally {
        carregandoMembros.value = false;
    }
}

function sincronizarGrupos() {
    router.post(route('whatsapp.grupos.sincronizar'), {}, {
        preserveScroll: true,
        onSuccess: () => mostrarFeedback('Grupos sincronizados com o WhatsApp!'),
    });
}

function toggleGrupoVisivel(grupo) {
    router.patch(route('whatsapp.grupos.toggle', grupo.id), {}, {
        preserveScroll: true,
    });
}

function gerirParticipante(telefone, action) {
    if (!grupoAtual.value || !telefone) return;

    const numNorm = normalizarTelefone(telefone);

    router.post(route('whatsapp.grupos.gerir-participante', grupoAtual.value.id), {
        telefone,
        action,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            if (action === 'add' && numNorm) {
                participantesJids.value = [
                    ...participantesJids.value,
                    { id: `${numNorm}@s.whatsapp.net` },
                ];
            } else if (action === 'remove' && numNorm) {
                participantesJids.value = participantesJids.value.filter((p) => {
                    const raw = typeof p === 'string' ? p : (p.phoneNumber || p.jid || p.id || '');
                    const digitos = String(raw).split('@')[0].split(':')[0].replace(/[^0-9]/g, '');
                    return digitos !== numNorm;
                });
            }

            numeroManual.value = '';
            setTimeout(() => selecionarGrupo(grupoAtual.value), 1500);
        },
    });
}

function enviarComunicado() {
    if (!grupoAtual.value || !mensagemTexto.value.trim()) return;

    router.post(route('whatsapp.grupos.mensagem', grupoAtual.value.id), {
        mensagem: mensagemTexto.value,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            mensagemTexto.value = '';
            mostrarFeedback(`Mensagem enviada para ${grupoAtual.value.nome}!`);
        },
    });
}
</script>

<template>
    <div class="space-y-6">
        <!-- Cabeçalho e Seleção de Grupos Geridos -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-lg text-obsidian">Gestão de Grupos WhatsApp</h2>
                    <p class="text-xs text-gray-500">
                        Selecione os grupos do Dojo para gerir participantes (alunos/encarregados) e enviar avisos.
                    </p>
                </div>
                <button
                    type="button"
                    @click="sincronizarGrupos"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition cursor-pointer"
                >
                    ↻ Sincronizar Grupos do WhatsApp
                </button>
            </div>

            <!-- Lista de Grupos Disponíveis (Checkbox para ativar/desativar no CRM) -->
            <div v-if="!grupos.length" class="p-4 rounded-xl bg-gray-50 text-xs text-gray-500 text-center">
                Nenhum grupo sincronizado. Clique em "Sincronizar Grupos do WhatsApp" para importar os grupos da sua conta.
            </div>

            <div v-else class="flex flex-wrap gap-2">
                <label
                    v-for="g in grupos"
                    :key="g.id"
                    :class="g.ativo ? 'bg-emerald-50 border-emerald-300 text-emerald-900' : 'bg-gray-50 border-gray-200 text-gray-500'"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer transition"
                >
                    <input
                        type="checkbox"
                        :checked="g.ativo"
                        @change="toggleGrupoVisivel(g)"
                        class="rounded text-emerald-600 focus:ring-0"
                    >
                    <span>{{ g.nome }}</span>
                </label>
            </div>
        </div>

        <!-- Seletor de Abas dos Grupos Ativos -->
        <div v-if="gruposAtivos.length" class="space-y-4">
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="g in gruposAtivos"
                    :key="g.id"
                    @click="selecionarGrupo(g)"
                    :class="grupoSelecionadoId === g.id ? 'bg-obsidian text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50'"
                    class="px-4 py-2 rounded-xl text-xs font-display font-bold transition cursor-pointer"
                >
                    💬 {{ g.nome }}
                </button>
            </div>

            <div v-if="grupoAtual" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Coluna Esquerda (2/3): Gestão de Participantes do Grupo -->
                <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
                    <div class="p-5 border-b border-gray-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="font-display font-bold text-base text-obsidian">
                                    Membros de "{{ grupoAtual.nome }}"
                                </h3>
                                <p class="text-xs text-gray-500">
                                    {{ carregandoMembros ? 'A sincronizar membros...' : `${participantesJids.length} participante(s) no WhatsApp` }}
                                </p>
                            </div>
                        </div>

                        <!-- Adicionar número avulso + Pesquisa -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <input
                                type="text"
                                v-model="pesquisaMembro"
                                placeholder="Filtrar atleta ou encarregado..."
                                class="px-3.5 py-2 rounded-xl border border-gray-300 text-xs"
                            >
                            <div class="flex gap-2">
                                <input
                                    type="text"
                                    v-model="numeroManual"
                                    placeholder="Adicionar nº avulso (ex: 912345678)"
                                    class="flex-1 px-3 py-2 rounded-xl border border-gray-300 text-xs"
                                >
                                <button
                                    type="button"
                                    @click="gerirParticipante(numeroManual, 'add')"
                                    class="px-3 py-2 rounded-xl bg-obsidian text-white text-xs font-bold cursor-pointer"
                                >
                                    + Adicionar
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Alerta de Ex-Alunos que ainda estão no grupo -->
                    <div v-if="exAlunosAindaNoGrupo.length" class="p-4 bg-amber-50 border-b border-amber-200 space-y-2">
                        <p class="text-xs font-bold text-amber-900">
                            ⚠ Ex-alunos que ainda constam neste grupo WhatsApp ({{ exAlunosAindaNoGrupo.length }}):
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <div
                                v-for="ex in exAlunosAindaNoGrupo"
                                :key="ex.id"
                                class="inline-flex items-center gap-2 px-3 py-1 rounded-lg bg-white border border-amber-300 text-xs"
                            >
                                <span class="font-bold text-obsidian">{{ ex.nome }}</span>
                                <button
                                    @click="gerirParticipante(ex.telefone, 'remove')"
                                    class="text-crimson font-bold hover:underline cursor-pointer"
                                >
                                    Remover
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Lista de Ativos para Adicionar/Remover -->
                    <div class="divide-y divide-gray-100 max-h-[28rem] overflow-y-auto">
                        <div
                            v-for="item in contactosAtivos"
                            :key="item.id"
                            class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-gray-50"
                        >
                            <div>
                                <p class="font-bold text-xs text-obsidian">{{ item.nome }}</p>
                                <p class="text-[11px] text-gray-500">
                                    {{ item.responsavel ? `${item.responsavel} • ` : '' }}{{ item.telefone || 'Sem telemóvel' }} ({{ item.polo }})
                                </p>
                            </div>

                            <div class="shrink-0">
                                <button
                                    v-if="item.noGrupo"
                                    @click="gerirParticipante(item.telefone, 'remove')"
                                    class="px-3 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-crimson border border-red-200 text-[11px] font-bold transition cursor-pointer"
                                >
                                    ✓ No Grupo (Remover)
                                </button>
                                <button
                                    v-else
                                    :disabled="!item.telefone"
                                    @click="gerirParticipante(item.telefone, 'add')"
                                    class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-40 text-white text-[11px] font-bold transition cursor-pointer"
                                >
                                    + Adicionar ao Grupo
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Coluna Direita (1/3): Enviar Comunicado Rápido ao Grupo -->
                <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-xs space-y-4 h-fit">
                    <div>
                        <h3 class="font-display font-bold text-base text-obsidian">Enviar Comunicado</h3>
                        <p class="text-xs text-gray-500">Envia uma mensagem oficial para <strong>{{ grupoAtual.nome }}</strong>.</p>
                    </div>

                    <textarea
                        v-model="mensagemTexto"
                        rows="6"
                        placeholder="Escreva aqui o aviso de treino, exame de graduação ou feriado..."
                        class="w-full p-3 rounded-xl border border-gray-300 text-xs focus:border-obsidian focus:ring-0"
                    ></textarea>

                    <button
                        type="button"
                        @click="enviarComunicado"
                        :disabled="!mensagemTexto.trim()"
                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-display font-bold text-xs shadow-xs transition cursor-pointer"
                    >
                        Enviar para o Grupo WhatsApp
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>