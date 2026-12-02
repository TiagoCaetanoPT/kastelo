<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout>
        <Head title="Recuperar Palavra-passe | K'astelo Karaté Leiria" />

        <div class="mb-5 text-center">
            <h1 class="font-display font-bold text-lg text-obsidian">Recuperar Acesso</h1>
            <p class="text-xs text-gray-500 mt-1">
                Indique o seu e-mail registado e enviaremos uma ligação para definir uma nova palavra-passe.
            </p>
        </div>

        <div v-if="status" class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 font-medium text-xs text-emerald-700">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                    E-mail
                </label>
                <input
                    id="email"
                    type="email"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="o-seu-email@exemplo.pt"
                    class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 text-obsidian text-sm focus:outline-none focus:border-obsidian focus:bg-white transition-colors"
                />
                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-3.5 px-6 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-sm tracking-wide transition-all shadow-lg shadow-crimson/20 disabled:opacity-50 cursor-pointer"
            >
                {{ form.processing ? 'A enviar...' : 'Enviar Ligação de Recuperação' }}
            </button>

            <div class="text-center pt-2">
                <Link :href="route('login')" class="text-xs font-semibold text-gray-500 hover:text-obsidian">
                    ← Voltar ao início de sessão
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>