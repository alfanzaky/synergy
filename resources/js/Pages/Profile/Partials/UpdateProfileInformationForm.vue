<script setup>
import FormInput from '@/Components/Common/FormInput.vue';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});
</script>

<template>
    <section>
        <header class="flex items-start gap-4 mb-8 pb-6 border-b border-gray-50 dark:border-slate-800/50 relative z-10">
            <div class="p-3 bg-blue-50/50 dark:bg-blue-900/30 rounded-2xl text-blue-600 dark:text-blue-400 transition-colors duration-300">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </div>
            <div>
                <h2 class="text-xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                    Profile Details
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-slate-400 font-medium">
                    Update your account's profile information and email address.
                </p>
            </div>
        </header>

        <form @submit.prevent="form.patch(route('profile.update'))" class="space-y-5">
            <FormInput
                id="name"
                label="Full Name"
                type="text"
                v-model="form.name"
                :error="form.errors.name"
                placeholder="Your name"
                required
                autofocus
                autocomplete="name"
            />

            <FormInput
                id="email"
                label="Email Address"
                type="email"
                v-model="form.email"
                :error="form.errors.email"
                placeholder="you@example.com"
                required
                autocomplete="username"
            />

            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="rounded-2xl bg-amber-50 dark:bg-amber-950/20 border border-amber-200/60 dark:border-amber-800/40 px-4 py-3">
                <p class="text-sm text-amber-800 dark:text-amber-300 font-medium">
                    Your email address is unverified.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="ml-1 font-bold underline decoration-dotted hover:decoration-solid transition-all focus:outline-none"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div v-show="status === 'verification-link-sent'" class="mt-2 text-sm font-bold text-emerald-600 dark:text-emerald-400">
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4 pt-2">
                <PrimaryButton size="lg" :disabled="form.processing" :loading="form.processing">
                    Save Changes
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-out duration-200"
                    enter-from-class="opacity-0 translate-x-2"
                    leave-active-class="transition ease-in duration-150"
                    leave-to-class="opacity-0 translate-x-2"
                >
                    <p v-if="form.recentlySuccessful" class="flex items-center gap-1.5 text-sm font-bold text-emerald-600 dark:text-emerald-400">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        Saved successfully.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
