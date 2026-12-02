<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    role: String,
    utilizador: Object,
    meuPerfil: Object,
});

defineEmits(['fechar']);
const { mostrarFeedback } = useToast();

const formPerfil = useForm({
    name: props.utilizador?.name || '',
    email: props.utilizador?.email || '',
    telefone: props.meuPerfil?.telefone || '',
    morada: props.meuPerfil?.morada || '',
    codigo_postal: props.meuPerfil?.codigo_postal || '',
    localidade: props.meuPerfil?.localidade || '',
    faturacao_diferente: Boolean(props.meuPerfil?.faturacao_diferente),
    faturacao_nome: props.meuPerfil?.faturacao_nome || '',
    faturacao_nif: props.meuPerfil?.faturacao_nif || '',
    faturacao_morada: props.meuPerfil?.faturacao_morada || '',
    faturacao_codigo_postal: props.meuPerfil?.faturacao_codigo_postal || '',
    faturacao_localidade: props.meuPerfil?.faturacao_localidade || '',
});

watch(() => [props.utilizador, props.meuPerfil], ([u, p]) => {
    formPerfil.name = u?.name || '';
    formPerfil.email = p?.email || u?.email || '';
    formPerfil.telefone = p?.telefone || '';
    formPerfil.morada = p?.morada || '';
    formPerfil.codigo_postal = p?.codigo_postal || '';
    formPerfil.localidade = p?.localidade || '';
    formPerfil.faturacao_diferente = Boolean(p?.faturacao_diferente);
    formPerfil.faturacao_nome = p?.faturacao_nome || '';
    formPerfil.faturacao_nif = p?.faturacao_nif || '';
    formPerfil.faturacao_morada = p?.faturacao_morada || '';
    formPerfil.faturacao_codigo_postal = p?.faturacao_codigo_postal || '';
    formPerfil.faturacao_localidade = p?.faturacao_localidade || '';
}, { immediate: true });

const formPassword = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function guardarMeuPerfil() {
    formPerfil.post(route('meu-perfil.update'), {
        preserveScroll: true,
        onSuccess: () => mostrarFeedback('Os seus dados foram guardados com sucesso!'),
        onError: () => mostrarFeedback('Verifique os campos assinalados a vermelho.', 'error'),
    });
}

function guardarMinhaPassword() {
    formPassword.post(route('meu-perfil.password'), {
        preserveScroll: true,
        onSuccess: () => {
            formPassword.reset();
            mostrarFeedback('Palavra-passe atualizada com sucesso!');
        },
        onError: () => mostrarFeedback('Não foi possível alterar a palavra-passe.', 'error'),
    });
}
</script>

<template>
    <main class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="font-display font-bold text-2xl text-obsidian">A Minha Conta & Ficha de Praticante</h1>
                <p class="text-xs text-gray-500 mt-0.5">
                    {{ role === 'aluno'
                        ? 'Consulte todos os dados da sua inscrição e atualize os seus contactos ou dados de faturação.'
                        : 'Atualize os seus dados de acesso ou defina uma nova palavra-passe.' }}
                </p>
            </div>
            <button type="button" @click="$emit('fechar')" class="px-4 py-2 rounded-xl bg-gray-200 hover:bg-gray-300 text-xs font-bold text-obsidian cursor-pointer">
                Fechar
            </button>
        </div>

        <!-- =================================================================
             SECÇÃO DE CONSULTA (APENAS LEITURA) PARA O PERFIL ALUNO
             ================================================================= -->
        <section v-if="role === 'aluno' && meuPerfil" class="bg-white p-6 rounded-2xl border border-gray-200 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                <div>
                    <h2 class="font-display font-bold text-base text-obsidian">Dados Registados na Secretaria (Consulta)</h2>
                    <p class="text-[11px] text-gray-500">Para retificar dados de identificação ou encarregado, contacte a secretaria do dojo.</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-gray-100 text-[11px] font-bold text-gray-600">
                    Ficha #{{ meuPerfil.id }}
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                    <span class="block text-[10px] font-bold uppercase text-gray-400">Nome Completo</span>
                    <span class="font-bold text-obsidian text-sm mt-0.5 block">{{ meuPerfil.nome }}</span>
                </div>

                <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                    <span class="block text-[10px] font-bold uppercase text-gray-400">Género</span>
                    <span class="font-semibold text-obsidian text-sm mt-0.5 block">{{ meuPerfil.genero || '—' }}</span>
                </div>

                <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                    <span class="block text-[10px] font-bold uppercase text-gray-400">Data de Nascimento</span>
                    <span class="font-semibold text-obsidian text-sm mt-0.5 block">
                        {{ meuPerfil.data_nascimento ? new Date(meuPerfil.data_nascimento).toLocaleDateString('pt-PT') : '—' }}
                    </span>
                </div>

                <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                    <span class="block text-[10px] font-bold uppercase text-gray-400">Nº Identificação (CC)</span>
                    <span class="font-semibold text-obsidian text-sm mt-0.5 block">{{ meuPerfil.num_identificacao || '—' }}</span>
                </div>

                <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                    <span class="block text-[10px] font-bold uppercase text-gray-400">NIF do Atleta</span>
                    <span class="font-semibold text-obsidian text-sm mt-0.5 block">{{ meuPerfil.nif || '—' }}</span>
                </div>

                <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                    <span class="block text-[10px] font-bold uppercase text-gray-400">Polo & Escalão</span>
                    <span class="font-semibold text-obsidian text-sm mt-0.5 block">{{ meuPerfil.polo }} • {{ meuPerfil.escalao }}</span>
                </div>

                <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                    <span class="block text-[10px] font-bold uppercase text-gray-400">Graduação Atual</span>
                    <span class="font-semibold text-obsidian text-sm mt-0.5 block">{{ meuPerfil.graduacao }}</span>
                </div>

                <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                    <span class="block text-[10px] font-bold uppercase text-gray-400">Mensalidade & Seguro</span>
                    <span class="font-semibold text-obsidian text-sm mt-0.5 block">
                        {{ Number(meuPerfil.mensalidade_valor).toFixed(2) }}€ ({{ meuPerfil.mensalidade_estado }}) • Seguro {{ meuPerfil.seguro_estado }}
                    </span>
                </div>
            </div>

            <!-- Dados do Encarregado de Educação (se existirem na ficha) -->
            <div v-if="meuPerfil.encarregado || meuPerfil.encarregado_telefone || meuPerfil.encarregado_email" class="pt-2 border-t border-gray-100">
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2.5">Encarregado de Educação</h3>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-100">
                        <span class="block text-[10px] font-bold uppercase text-gray-400">Nome</span>
                        <span class="font-semibold text-obsidian mt-0.5 block">{{ meuPerfil.encarregado || '—' }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-100">
                        <span class="block text-[10px] font-bold uppercase text-gray-400">Parentesco</span>
                        <span class="font-semibold text-obsidian mt-0.5 block">{{ meuPerfil.encarregado_parentesco || '—' }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-100">
                        <span class="block text-[10px] font-bold uppercase text-gray-400">Email</span>
                        <span class="font-semibold text-obsidian mt-0.5 block">{{ meuPerfil.encarregado_email || '—' }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-100">
                        <span class="block text-[10px] font-bold uppercase text-gray-400">Telemóvel</span>
                        <span class="font-semibold text-obsidian mt-0.5 block">{{ meuPerfil.encarregado_telefone || '—' }}</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- =================================================================
             SECÇÃO EDITÁVEL & SEGURANÇA
             ================================================================= -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Cartão 1: Dados Editáveis (ocupa 2 colunas em ecrãs grandes) -->
            <form @submit.prevent="guardarMeuPerfil" class="lg:col-span-2 bg-white p-6 rounded-2xl border border-gray-200 shadow-sm space-y-4 text-sm">
                <h2 class="font-display font-bold text-base text-obsidian border-b border-gray-100 pb-2.5">
                    {{ role === 'aluno' ? 'Contactos, Endereço & Dados de Faturação (Editável)' : 'Dados Pessoais' }}
                </h2>

                <!-- Apenas Staff edita o próprio Nome aqui -->
                <div v-if="role !== 'aluno'">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Nome *</label>
                    <input type="text" v-model="formPerfil.name" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                    <p v-if="formPerfil.errors.name" class="text-xs text-crimson mt-1">{{ formPerfil.errors.name }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">
                            {{ role === 'aluno' ? 'Email do Atleta / Acesso *' : 'E-mail de Acesso *' }}
                        </label>
                        <input type="email" v-model="formPerfil.email" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                        <p v-if="formPerfil.errors.email" class="text-xs text-crimson mt-1">{{ formPerfil.errors.email }}</p>
                    </div>

                    <div v-if="role === 'aluno'">
                        <label class="block text-xs font-bold text-gray-600 mb-1">Telemóvel *</label>
                        <input type="text" v-model="formPerfil.telefone" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                        <p v-if="formPerfil.errors.telefone" class="text-xs text-crimson mt-1">{{ formPerfil.errors.telefone }}</p>
                    </div>
                </div>

                <!-- Campos exclusivos editáveis pelo Aluno -->
                <template v-if="role === 'aluno' && meuPerfil">
                    <div class="pt-2 border-t border-gray-100 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-crimson">Endereço de Residência</h3>

                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Morada (Rua, Nº, Andar) *</label>
                            <input type="text" v-model="formPerfil.morada" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                            <p v-if="formPerfil.errors.morada" class="text-xs text-crimson mt-1">{{ formPerfil.errors.morada }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold text-gray-600 mb-1">Código Postal</label>
                                <input type="text" v-model="formPerfil.codigo_postal" placeholder="2400-000" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-600 mb-1">Localidade *</label>
                                <input type="text" v-model="formPerfil.localidade" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                                <p v-if="formPerfil.errors.localidade" class="text-xs text-crimson mt-1">{{ formPerfil.errors.localidade }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-gray-100 space-y-3">
                        <div class="flex items-center gap-2">
                            <input type="checkbox" id="conta-faturacao-diferente" v-model="formPerfil.faturacao_diferente" class="rounded border-gray-300 text-crimson">
                            <label for="conta-faturacao-diferente" class="text-xs font-bold text-gray-700 cursor-pointer">
                                Utilizar endereço e NIF diferentes para faturação
                            </label>
                        </div>

                        <div v-if="formPerfil.faturacao_diferente" class="p-4 rounded-xl bg-gray-50 border border-gray-200 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-gray-600 mb-1">Nome / Entidade Fiscal</label>
                                    <input type="text" v-model="formPerfil.faturacao_nome" placeholder="Opcional" class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-600 mb-1">NIF de Faturação *</label>
                                    <input type="text" v-model="formPerfil.faturacao_nif" :required="formPerfil.faturacao_diferente" maxlength="9" placeholder="9 dígitos" class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-600 mb-1">Endereço de Faturação *</label>
                                <input type="text" v-model="formPerfil.faturacao_morada" :required="formPerfil.faturacao_diferente" class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-gray-600 mb-1">Código Postal</label>
                                    <input type="text" v-model="formPerfil.faturacao_codigo_postal" placeholder="2400-000" class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-600 mb-1">Localidade *</label>
                                    <input type="text" v-model="formPerfil.faturacao_localidade" :required="formPerfil.faturacao_diferente" class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white">
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <div class="pt-2">
                    <button type="submit" :disabled="formPerfil.processing" class="w-full py-3 rounded-xl bg-obsidian hover:bg-stoneGold hover:text-obsidian text-white font-display font-bold text-xs transition cursor-pointer">
                        {{ formPerfil.processing ? 'A guardar...' : 'Guardar Alterações' }}
                    </button>
                </div>
            </form>

            <!-- Cartão 2: Alterar Password -->
            <form @submit.prevent="guardarMinhaPassword" class="bg-white p-6 rounded-2xl border border-gray-200 shadow-sm space-y-4 text-sm h-fit">
                <h2 class="font-display font-bold text-base text-obsidian border-b border-gray-100 pb-2.5">
                    Segurança & Palavra-passe
                </h2>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Palavra-passe Atual *</label>
                    <input type="password" v-model="formPassword.current_password" required autocomplete="current-password" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                    <p v-if="formPassword.errors.current_password" class="text-xs text-crimson mt-1">{{ formPassword.errors.current_password }}</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Nova Palavra-passe (mín. 8 caracteres) *</label>
                    <input type="password" v-model="formPassword.password" required autocomplete="new-password" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                    <p v-if="formPassword.errors.password" class="text-xs text-crimson mt-1">{{ formPassword.errors.password }}</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Confirmar Nova Palavra-passe *</label>
                    <input type="password" v-model="formPassword.password_confirmation" required autocomplete="new-password" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300">
                    <p v-if="formPassword.errors.password_confirmation" class="text-xs text-crimson mt-1">{{ formPassword.errors.password_confirmation }}</p>
                </div>

                <div class="pt-2">
                    <button type="submit" :disabled="formPassword.processing" class="w-full py-3 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-xs transition cursor-pointer">
                        {{ formPassword.processing ? 'A atualizar...' : 'Alterar Palavra-passe' }}
                    </button>
                </div>
            </form>
        </div>
    </main>
</template>