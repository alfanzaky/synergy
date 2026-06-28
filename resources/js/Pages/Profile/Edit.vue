<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';
import { User, Shield, AlertTriangle } from 'lucide-vue-next';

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
    <Head title="Profile Settings" />

    <AuthenticatedLayout>
        <div class="space-y-8 pb-16 max-w-full w-full mx-auto">
            
            <!-- Standardized Header with Glassmorphism -->
            <div class="sticky top-0 z-30 bg-white/70 backdrop-blur-xl -mx-6 -mt-6 mb-8 px-6 h-[76px] shadow-[0_2px_10px_rgba(0,0,0,0.02)] border-b border-gray-100 flex items-center justify-between transition-all duration-300">
                <div class="flex items-center gap-4">
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-gray-900 to-gray-800 flex items-center justify-center shadow-lg shadow-gray-200/50 ring-1 ring-gray-900/5">
                        <User class="w-5 h-5 text-white/90" :stroke-width="2.5" />
                    </div>
                    <div>
                        <h1 class="text-base font-extrabold text-gray-900 tracking-tight leading-none">Profile Settings</h1>
                        <p class="text-[11px] text-gray-500 font-bold mt-1.5 leading-none uppercase tracking-widest">
                            Manage your account & security
                        </p>
                    </div>
                </div>
            </div>

            <!-- Forms Container -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 px-2">
                
                <!-- Kiri: Profile Info -->
                <div class="xl:col-span-7">
                    <div class="bg-white rounded-[2rem] border border-gray-100/80 p-8 sm:p-10 shadow-[0_8px_30px_rgb(0,0,0,0.02)] hover:shadow-[0_8px_30px_rgb(0,0,0,0.06)] hover:border-gray-200/80 transition-all duration-500 h-full relative overflow-hidden group">
                        <!-- Decorative Background Gradient -->
                        <div class="absolute -top-24 -right-24 w-48 h-48 bg-blue-50 rounded-full blur-3xl opacity-50 group-hover:opacity-100 transition-opacity duration-700 pointer-events-none"></div>
                        
                        <div class="relative z-10">
                            <UpdateProfileInformationForm
                                :must-verify-email="mustVerifyEmail"
                                :status="status"
                                class="max-w-full"
                            />
                        </div>
                    </div>
                </div>

                <!-- Kanan: Keamanan (Password & Hapus Akun) -->
                <div class="xl:col-span-5 flex flex-col gap-8">
                    <!-- Update Password -->
                    <div class="bg-white rounded-[2rem] border border-gray-100/80 p-8 shadow-[0_8px_30px_rgb(0,0,0,0.02)] hover:shadow-[0_8px_30px_rgb(0,0,0,0.06)] hover:border-gray-200/80 transition-all duration-500 relative overflow-hidden group">
                        <div class="absolute -top-20 -right-20 w-40 h-40 bg-purple-50 rounded-full blur-3xl opacity-50 group-hover:opacity-100 transition-opacity duration-700 pointer-events-none"></div>
                        <div class="relative z-10 flex items-start gap-4 mb-6 pb-6 border-b border-gray-50">
                            <div class="p-3 bg-gray-50 rounded-2xl text-gray-700 group-hover:bg-purple-50 group-hover:text-purple-600 transition-colors duration-300">
                                <Shield class="w-5 h-5" :stroke-width="2.5" />
                            </div>
                            <div>
                                <h3 class="text-lg font-extrabold text-gray-900">Security</h3>
                                <p class="text-xs text-gray-500 font-medium mt-1">Update your password to stay secure.</p>
                            </div>
                        </div>
                        <UpdatePasswordForm class="max-w-full relative z-10" />
                    </div>

                    <!-- Delete Account -->
                    <div class="bg-white rounded-[2rem] border border-rose-100/50 p-8 shadow-[0_8px_30px_rgb(225,29,72,0.02)] hover:shadow-[0_8px_30px_rgb(225,29,72,0.08)] hover:border-rose-200 transition-all duration-500 relative overflow-hidden group">
                        <div class="absolute -bottom-24 -right-24 w-48 h-48 bg-rose-50 rounded-full blur-3xl opacity-50 group-hover:opacity-100 transition-opacity duration-700 pointer-events-none"></div>
                        <div class="relative z-10 flex items-start gap-4 mb-6 pb-6 border-b border-rose-50/50">
                            <div class="p-3 bg-rose-50 rounded-2xl text-rose-600 group-hover:bg-rose-100 transition-colors duration-300">
                                <AlertTriangle class="w-5 h-5" :stroke-width="2.5" />
                            </div>
                            <div>
                                <h3 class="text-lg font-extrabold text-gray-900">Danger Zone</h3>
                                <p class="text-xs text-gray-500 font-medium mt-1">Permanently delete your account.</p>
                            </div>
                        </div>
                        <DeleteUserForm class="max-w-full relative z-10" />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
