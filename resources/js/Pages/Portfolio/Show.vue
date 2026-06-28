<script setup>
import { computed, onMounted, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Tabs from '@/Components/Common/Tabs.vue';
import { useMt5 } from '@/Composables/useMt5';
import {
    Link2,
    Settings,
    ArrowLeft
} from 'lucide-vue-next';

// Partials
import PortfolioMt5Overview from './Partials/PortfolioMt5Overview.vue';
import PortfolioSettings from './Partials/PortfolioSettings.vue';

const props = defineProps({
    portfolio: {
        type: Object,
        required: true,
    },
    mt5Overview: {
        type: Object,
        required: true,
    },
    brokerTimeObservation: {
        type: Object,
        default: () => ({
            available: false,
            status: 'unknown',
            message: 'No broker server time observation has been received from MT5 yet.',
        }),
    },
});

const { isConnected } = useMt5();
const activeTab = ref('connection');

const mt5StatusText = computed(() => isConnected.value ? 'MT5 Live' : 'MT5 Offline');
const mt5StatusLedClass = computed(() => isConnected.value ? 'bg-emerald-500' : 'bg-rose-500');

onMounted(() => {
    const tab = new URLSearchParams(window.location.search).get('tab');

    if (tab === 'settings') {
        activeTab.value = tab;
    }
});

const backToIndex = () => {
    router.get(route('portfolios.index'));
};

</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Portfolio: ${portfolio.name}`" />
        <!-- Header & Tabs (Dashboard Style) -->
        <template #header>
 <div class="sticky top-0 z-30 bg-white/70 dark:bg-slate-950/70 backdrop-blur-xl mb-0 px-4 sm:px-6 h-auto sm:h-[72px] py-4 sm:py-0 border-b border-gray-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300">
            <div class="flex items-center gap-4 sm:gap-6">
                <button @click="backToIndex" class="group p-2 rounded-xl bg-gray-50 dark:bg-slate-900 border border-gray-100 dark:border-slate-800 hover:border-indigo-500/50 transition-all text-gray-400 hover:text-gray-900 dark:hover:text-white">
                    <ArrowLeft class="w-4 h-4" />
                </button>
                <Tabs
                    v-model="activeTab"
                    :tabs="[
                        { id: 'connection', icon: Link2, label: 'MT5 Connection' },
                        { id: 'settings', icon: Settings, label: 'Settings' }
                    ]"
                />
            </div>

            <!-- MT5 Status (Dashboard Style) -->
            <div class="hidden sm:flex items-center gap-2">
                <Link :href="route('balance-ledger.index', { portfolio_id: portfolio.id })" class="rounded-xl border border-gray-100 bg-gray-50 px-3 py-2 text-2xs font-black uppercase tracking-widest text-slate-500 hover:text-emerald-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                    Ledger
                </Link>
                <Link :href="route('sync.diagnostics', { portfolio_id: portfolio.id })" class="rounded-xl border border-gray-100 bg-gray-50 px-3 py-2 text-2xs font-black uppercase tracking-widest text-slate-500 hover:text-indigo-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                    Diagnostics
                </Link>
                <div v-if="portfolio.connection_type === 'broker'" class="flex items-center gap-2.5 px-3 py-1.5 bg-gray-50 dark:bg-slate-900/50 rounded-xl border border-gray-100 dark:border-slate-800">
                    <div class="relative flex h-2.5 w-2.5">
                        <span v-if="isConnected" class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5" :class="mt5StatusLedClass"></span>
                    </div>
                    <span class="text-xs font-bold tracking-tight uppercase" :class="isConnected ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">
                        {{ mt5StatusText }}
                    </span>
                </div>
            </div>
        </div>
        </template>

        <!-- Content -->
        <div>
            <!-- Tab: MT5 Connection -->
            <PortfolioMt5Overview
                v-if="activeTab === 'connection'"
                :portfolio="portfolio"
                :overview="mt5Overview"
            />

            <!-- Tab: Settings -->
            <PortfolioSettings
                v-if="activeTab === 'settings'"
                :portfolio="portfolio"
                :broker-time-observation="brokerTimeObservation"
            />
        </div>
    </AuthenticatedLayout>
</template>