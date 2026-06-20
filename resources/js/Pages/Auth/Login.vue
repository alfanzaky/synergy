<script setup>
import Checkbox from '@/Components/Common/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/Common/InputError.vue';
import InputLabel from '@/Components/Common/InputLabel.vue';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import TextInput from '@/Components/Common/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useLoadingState } from '@/Composables/useLoadingState';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const { showLoading } = useLoadingState();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    showLoading(5000); // 5 seconds interval
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Sign In" />

        <div class="mb-10">
            <h2 class="text-3xl font-black text-white tracking-tight">Welcome Back</h2>
            <p class="mt-2 text-slate-400 font-medium italic">Silakan masuk untuk melanjutkan ke dashboard trading Anda.</p>
        </div>

        <div v-if="status" class="mb-8 rounded-2xl bg-emerald-500/10 p-4 text-sm font-bold text-emerald-400 border border-emerald-500/20 shadow-sm shadow-emerald-500/5">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div class="space-y-1">
                <InputLabel for="email" value="Email Address" class="text-slate-300 font-bold text-xs uppercase tracking-widest ml-1" />

                <TextInput
                    id="email"
                    type="email"
                    class="block w-full mt-1 bg-slate-800/40 border-slate-700/50 text-white placeholder-slate-600 focus:border-indigo-500 focus:ring-indigo-500/20 rounded-xl transition-all duration-200"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="nama@email.com"
                />

                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <div class="space-y-1">
                <div class="flex items-center justify-between ml-1">
                    <InputLabel for="password" value="Password" class="text-slate-300 font-bold text-xs uppercase tracking-widest" />
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-[10px] font-black text-indigo-400 hover:text-indigo-300 uppercase tracking-tighter transition-colors"
                    >
                        Lupa Password?
                    </Link>
                </div>

                <TextInput
                    id="password"
                    type="password"
                    class="block w-full mt-1 bg-slate-800/40 border-slate-700/50 text-white placeholder-slate-600 focus:border-indigo-500 focus:ring-indigo-500/20 rounded-xl transition-all duration-200"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                    placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                />

                <InputError class="mt-1" :message="form.errors.password" />
            </div>

            <div class="flex items-center ml-1">
                <Checkbox name="remember" v-model:checked="form.remember" class="rounded-md border-slate-700 bg-slate-800 text-indigo-600 focus:ring-indigo-500/20" />
                <label for="remember" class="ml-3 text-sm font-bold text-slate-400 cursor-pointer select-none hover:text-slate-300 transition-colors italic">
                    Ingat saya di perangkat ini
                </label>
            </div>

            <div class="pt-4">
                <PrimaryButton
                    variant="none"
                    class="w-full py-4 bg-gradient-to-br from-indigo-600 to-violet-700 hover:from-indigo-500 hover:to-violet-600 border-none shadow-xl shadow-indigo-500/20 text-white font-black text-sm uppercase tracking-widest rounded-xl transition-all duration-300 hover:-translate-y-0.5 active:scale-95"
                    :loading="form.processing"
                >
                    Sign In to Dashboard
                </PrimaryButton>
            </div>
        </form>

        <div class="mt-10 pt-8 border-t border-slate-800/60">
            <p class="text-sm text-slate-500 font-medium text-center italic">
                Belum punya akun? 
                <Link
                    :href="route('register')"
                    class="ml-1 font-black text-indigo-400 hover:text-indigo-300 transition-colors uppercase text-xs tracking-tighter"
                >
                    Daftar Gratis Sekarang
                </Link>
            </p>
        </div>
    </GuestLayout>
</template>
