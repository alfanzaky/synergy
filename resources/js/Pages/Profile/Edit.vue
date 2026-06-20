<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';
import { User } from 'lucide-vue-next';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});
</script>

<template>
    <Head title="Profile" />

    <AuthenticatedLayout>
        <div class="space-y-6 pb-12">
            
            <!-- Standardized Header -->
            <div class="sticky -top-6 z-30 bg-white/70 backdrop-blur-xl -mx-6 -mt-6 mb-8 px-4 sm:px-6 h-[72px] shadow-[0_1px_3px_rgba(0,0,0,0.05)] border-b border-gray-100 flex items-center justify-between transition-all duration-300">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gray-900 flex items-center justify-center shadow-lg shadow-gray-200">
                        <User class="w-5 h-5 text-white" :stroke-width="2.5" />
                    </div>
                    <div>
                        <h1 class="text-sm font-bold text-gray-900 leading-none">Profile Settings</h1>
                        <p class="text-[10px] text-gray-400 font-bold mt-1.5 leading-none uppercase tracking-widest">
                            Manage your account information and security
                        </p>
                    </div>
                </div>
            </div>

            <!-- Forms Container -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 w-full">
                
                <!-- Kiri: Profile Info -->
                <div class="lg:col-span-7">
                    <div class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-8 shadow-sm hover:border-gray-200 transition-colors h-full">
                        <UpdateProfileInformationForm
                            :must-verify-email="mustVerifyEmail"
                            :status="status"
                            class="max-w-full"
                        />
                    </div>
                </div>

                <!-- Kanan: Keamanan (Password & Hapus Akun) -->
                <div class="lg:col-span-5 flex flex-col gap-6">
                    <div class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-8 shadow-sm hover:border-gray-200 transition-colors">
                        <UpdatePasswordForm class="max-w-full" />
                    </div>

                    <div class="bg-white rounded-3xl border border-rose-100 p-6 sm:p-8 shadow-sm ring-1 ring-rose-500/5 hover:border-rose-200 transition-colors">
                        <DeleteUserForm class="max-w-full" />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
