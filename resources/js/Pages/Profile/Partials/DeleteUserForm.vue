<script setup>
import FormInput from '@/Components/Common/FormInput.vue';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import Modal from '@/Components/Common/Modal.vue';
import SecondaryButton from '@/Components/Common/SecondaryButton.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;
    nextTick(() => passwordInput.value?.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;
    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="space-y-4">
        <p class="text-sm text-gray-500 dark:text-slate-400 font-medium leading-relaxed">
            Once your account is deleted, all of its resources and data will be permanently removed.
            Before deleting your account, please download any data or information that you wish to retain.
        </p>

        <PrimaryButton variant="danger" size="lg" @click="confirmUserDeletion">
            Delete Account
        </PrimaryButton>

        <Modal :show="confirmingUserDeletion" @close="closeModal">
            <div class="p-8 space-y-6">
                <div class="space-y-2">
                    <h2 class="text-xl font-extrabold text-gray-900 dark:text-white">
                        Are you absolutely sure?
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-slate-400 font-medium leading-relaxed">
                        This action is irreversible. Your account and all associated data will be permanently deleted.
                        Please enter your password to confirm.
                    </p>
                </div>

                <FormInput
                    id="delete-confirm-password"
                    ref="passwordInput"
                    label="Confirm your password"
                    type="password"
                    v-model="form.password"
                    :error="form.errors.password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    @keyup.enter="deleteUser"
                />

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100 dark:border-slate-800">
                    <SecondaryButton @click="closeModal">
                        Cancel
                    </SecondaryButton>

                    <PrimaryButton
                        variant="danger"
                        :loading="form.processing"
                        :disabled="form.processing"
                        @click="deleteUser"
                    >
                        Yes, Delete My Account
                    </PrimaryButton>
                </div>
            </div>
        </Modal>
    </section>
</template>
