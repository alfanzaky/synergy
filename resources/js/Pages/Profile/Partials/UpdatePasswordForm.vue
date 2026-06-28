<script setup>
import FormInput from '@/Components/Common/FormInput.vue';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <form @submit.prevent="updatePassword" class="space-y-5">
            <FormInput
                id="current_password"
                ref="currentPasswordInput"
                label="Current Password"
                type="password"
                v-model="form.current_password"
                :error="form.errors.current_password"
                autocomplete="current-password"
                required
            />

            <FormInput
                id="password"
                ref="passwordInput"
                label="New Password"
                type="password"
                v-model="form.password"
                :error="form.errors.password"
                autocomplete="new-password"
                required
            />

            <FormInput
                id="password_confirmation"
                label="Confirm New Password"
                type="password"
                v-model="form.password_confirmation"
                :error="form.errors.password_confirmation"
                autocomplete="new-password"
                required
            />

            <div class="flex items-center gap-4 pt-2">
                <PrimaryButton size="lg" :disabled="form.processing" :loading="form.processing">
                    Update Password
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-out duration-200"
                    enter-from-class="opacity-0 translate-x-2"
                    leave-active-class="transition ease-in duration-150"
                    leave-to-class="opacity-0 translate-x-2"
                >
                    <p v-if="form.recentlySuccessful" class="flex items-center gap-1.5 text-sm font-bold text-emerald-600 dark:text-emerald-400">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        Password updated.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
