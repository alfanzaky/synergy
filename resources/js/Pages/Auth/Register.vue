<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/Common/InputError.vue';
import InputLabel from '@/Components/Common/InputLabel.vue';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import TextInput from '@/Components/Common/TextInput.vue';
import { useUiPreferences } from '@/Composables/useUiPreferences';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { onMounted } from 'vue';

const { initUiPreferences } = useUiPreferences();

onMounted(() => {
    initUiPreferences();
});

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Create Account" />

        <div class="mb-10">
            <h2 class="text-3xl font-black text-white tracking-tight">Join Synergy</h2>
            <p class="mt-2 text-slate-400 font-medium italic">Mulai dokumentasi perjalanan trading profesional Anda hari ini.</p>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div class="space-y-1">
                <InputLabel for="name" value="Full Name" class="text-slate-300 font-bold text-xs uppercase tracking-widest ml-1" />

                <TextInput
                    id="name"
                    type="text"
                    class="block w-full mt-1 bg-slate-800/40 border-slate-700/50 text-white placeholder-slate-600 focus:border-indigo-500 focus:ring-indigo-500/20 rounded-xl transition-all duration-200"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder="Nama Lengkap"
                />

                <InputError class="mt-1" :message="form.errors.name" />
            </div>

            <div class="space-y-1">
                <InputLabel for="email" value="Email Address" class="text-slate-300 font-bold text-xs uppercase tracking-widest ml-1" />

                <TextInput
                    id="email"
                    type="email"
                    class="block w-full mt-1 bg-slate-800/40 border-slate-700/50 text-white placeholder-slate-600 focus:border-indigo-500 focus:ring-indigo-500/20 rounded-xl transition-all duration-200"
                    v-model="form.email"
                    required
                    autocomplete="username"
                    placeholder="nama@email.com"
                />

                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div class="space-y-1">
                    <InputLabel for="password" value="Password" class="text-slate-300 font-bold text-xs uppercase tracking-widest ml-1" />

                    <TextInput
                        id="password"
                        type="password"
                        class="block w-full mt-1 bg-slate-800/40 border-slate-700/50 text-white placeholder-slate-600 focus:border-indigo-500 focus:ring-indigo-500/20 rounded-xl transition-all duration-200"
                        v-model="form.password"
                        required
                        autocomplete="new-password"
                        placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                    />

                    <InputError class="mt-1" :message="form.errors.password" />
                </div>

                <div class="space-y-1">
                    <InputLabel
                        for="password_confirmation"
                        value="Confirm Password"
                        class="text-slate-300 font-bold text-xs uppercase tracking-widest ml-1"
                    />

                    <TextInput
                        id="password_confirmation"
                        type="password"
                        class="block w-full mt-1 bg-slate-800/40 border-slate-700/50 text-white placeholder-slate-600 focus:border-indigo-500 focus:ring-indigo-500/20 rounded-xl transition-all duration-200"
                        v-model="form.password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                    />

                    <InputError
                        class="mt-1"
                        :message="form.errors.password_confirmation"
                    />
                </div>
            </div>

            <div class="pt-4">
                <PrimaryButton
                    variant="none"
                    class="w-full py-4 border-none bg-[var(--ut-accent-color)] text-white font-black text-sm uppercase tracking-widest rounded-xl shadow-xl transition-all duration-300 hover:-translate-y-0.5 hover:brightness-110 active:scale-95"
                    style="box-shadow: 0 22px 45px -18px rgba(var(--ut-accent-rgb), 0.72);"
                    :loading="form.processing"
                >
                    Create Free Account
                </PrimaryButton>
            </div>
        </form>

        <div class="mt-10 pt-8 border-t border-slate-800/60">
            <p class="text-sm text-slate-500 font-medium text-center italic">
                Sudah memiliki akun? 
                <Link
                    :href="route('login')"
                    class="ml-1 font-black text-[var(--ut-accent-color)] hover:opacity-80 transition uppercase text-xs tracking-tighter"
                >
                    Masuk di sini
                </Link>
            </p>
        </div>
    </GuestLayout>
</template>