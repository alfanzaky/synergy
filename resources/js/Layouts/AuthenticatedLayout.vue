<script setup>
import { ref, provide, watch } from 'vue';
import Sidebar from '@/Components/Layout/Sidebar.vue';
import TopNavbar from '@/Components/Layout/TopNavbar.vue';
import PageLoader from '@/Components/Common/PageLoader.vue';
import ToastNotification from '@/Components/Shared/ToastNotification.vue';
import { useLoadingState } from '@/Composables/useLoadingState';
import { useMt5 } from '@/Composables/useMt5';
import { useUiPreferences } from '@/Composables/useUiPreferences';
import AppearanceSettingsPanel from '@/Components/Layout/AppearanceSettingsPanel.vue';
import AppearanceFloatingButton from '@/Components/Layout/AppearanceFloatingButton.vue';

const SIDEBAR_KEY = 'synergy_sidebar_open';
const LEGACY_SIDEBAR_KEY = 'ultrader_sidebar_open';

// Inisialisasi Sinkronisasi MT5 Global (Exness Style)
// Berjalan terus selama user login, menjamin data live tetap mengalir saat pindah halaman.
useMt5();

// Initialize Global UI Preferences
const { initUiPreferences } = useUiPreferences();
initUiPreferences();

// Baca state terakhir dari localStorage; default true jika belum pernah disimpan
const legacyStored = localStorage.getItem(LEGACY_SIDEBAR_KEY);
const stored = localStorage.getItem(SIDEBAR_KEY) ?? legacyStored;
const sidebarOpen = ref(stored !== null ? stored === 'true' : true);

if (legacyStored !== null && localStorage.getItem(SIDEBAR_KEY) === null) {
    localStorage.setItem(SIDEBAR_KEY, legacyStored);
    localStorage.removeItem(LEGACY_SIDEBAR_KEY);
}

// Simpan setiap kali state berubah
watch(sidebarOpen, (val) => {
    localStorage.setItem(SIDEBAR_KEY, String(val));
});

const { isPageLoading } = useLoadingState();

provide('sidebarOpen', sidebarOpen);
</script>

<template>
    <div class="flex flex-col h-screen overflow-hidden relative bg-gray-50 dark:bg-slate-900 transition-colors duration-300">
        <!-- Global Page Loader Component -->
        <PageLoader :show="isPageLoading" />

        <!-- Dialog Portal Container -->
        <div class="z-[1000]"></div>

        <!-- Top Navbar -->
        <TopNavbar />

        <!-- Main Content Area with Sidebar -->
        <div class="flex flex-1 overflow-hidden">
            <!-- Sidebar -->
            <Sidebar />

            <!-- Content Area -->
            <div class="flex-1 flex flex-col overflow-hidden">
                <!-- Page specific header slot -->
                <div v-if="$slots.header" class="w-full z-20">
                    <slot name="header" />
                </div>
                
                <main class="flex-1 overflow-y-auto p-6 relative">
                    <slot />
                </main>
            </div>
        </div>

        <!-- Toast Notification -->
        <ToastNotification />

        <!-- Global Appearance Settings Panel -->
        <AppearanceSettingsPanel />

        <!-- Global Appearance Settings Floating Button -->
        <AppearanceFloatingButton />
    </div>
</template>