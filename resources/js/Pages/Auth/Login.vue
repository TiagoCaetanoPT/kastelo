<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: true,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Área Técnica — Iniciar Sessão | K'astelo Karaté Leiria" />

        <div class="mb-6 text-center">
            <h1 class="font-display font-bold text-xl text-obsidian">Gestão de Treinos & Dojo</h1>
            <p class="text-xs text-gray-500 mt-1">Acesso reservado à equipa técnica</p>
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
                    placeholder="exemplo@kastelo.pt"
                    class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 text-obsidian text-sm focus:outline-none focus:border-obsidian focus:ring-1 focus:ring-obsidian focus:bg-white transition-colors"
                />
                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <div>
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                    Palavra-passe
                </label>
                <input
                    id="password"
                    type="password"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••••••"
                    class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 text-obsidian text-sm focus:outline-none focus:border-obsidian focus:ring-1 focus:ring-obsidian focus:bg-white transition-colors"
                />
                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <div class="flex items-center justify-between pt-1">
                <label class="flex items-center cursor-pointer">
                    <Checkbox name="remember" v-model:checked="form.remember" class="text-crimson focus:ring-crimson rounded" />
                    <span class="ms-2 text-xs text-gray-600">Manter sessão iniciada</span>
                </label>

                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="text-xs font-medium text-gray-500 hover:text-crimson transition-colors"
                >
                    Esqueceu a palavra-passe?
                </Link>
            </div>

            <div class="pt-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full py-3.5 px-6 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-sm tracking-wide transition-all shadow-lg shadow-crimson/20 active:scale-[0.99] disabled:opacity-50 cursor-pointer"
                >
                    {{ form.processing ? 'A entrar...' : 'Entrar no Painel do Dojo' }}
                </button>
            </div>
        </form>
    </GuestLayout>
</template>