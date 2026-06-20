<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import { useFormatter } from '@/Composables/useFormatter';
import { Wallet } from 'lucide-vue-next';
import AddPortfolioModal from '@/Components/Domain/Portfolio/AddPortfolioModal.vue';

const props = defineProps({
    portfolios: {
        type: Array,
        default: () => [],
    },
});

const { formatCurrency, formatDateTime: formatDate } = useFormatter();

const showAddPortfolioModal = ref(false);
const openAddPortfolioModal = () => showAddPortfolioModal.value = true;
const closeAddPortfolioModal = () => showAddPortfolioModal.value = false;

const emptyValue = '—';

const valueOrFallback = (value) => {
    if (value === null || value === undefined || value === '') {
        return emptyValue;
    }

    return value;
};

const humanize = (value) => {
    if (!value) {
        return emptyValue;
    }

    return String(value)
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase());
};

const statusLabel = (status) => humanize(status || 'waiting');

const statusClasses = (status) => {
    const normalized = String(status || '').toLowerCase();

    if (['connected', 'completed', 'success', 'healthy', 'synced'].includes(normalized)) {
        return 'bg-emerald-50 text-emerald-600 border-emerald-100 dark:bg-emerald-900/20 dark:text-emerald-400 dark:border-emerald-800/50';
    }

    if (['failed', 'error', 'disconnected', 'stale'].includes(normalized)) {
        return 'bg-rose-50 text-rose-600 border-rose-100 dark:bg-rose-900/20 dark:text-rose-400 dark:border-rose-800/50';
    }

    if (['running', 'processing', 'pending', 'queued', 'syncing'].includes(normalized)) {
        return 'bg-sky-50 text-sky-600 border-sky-100 dark:bg-sky-900/20 dark:text-sky-400 dark:border-sky-800/50';
    }

    return 'bg-amber-50 text-amber-600 border-amber-100 dark:bg-amber-900/20 dark:text-amber-400 dark:border-amber-800/50';
};

const brokerTimezoneText = (portfolio) => {
    if (portfolio.broker_timezone_label) {
        return portfolio.broker_timezone_label;
    }

    const offset = portfolio.broker_timezone_offset ?? portfolio.broker_timezone;

    if (offset === null || offset === undefined || offset === '') {
        return emptyValue;
    }

    return `UTC ${Number(offset) >= 0 ? '+' : ''}${offset}:00`;
};

const connectionModeLabel = (portfolio) => portfolio.connection_type === 'broker' ? 'Broker Sync' : 'Manual Entry';

const lastSyncText = (portfolio) => {
    if (portfolio.last_sync_at) {
        return formatDate(portfolio.last_sync_at);
    }

    return portfolio.connection_type === 'broker' ? 'Not synced yet' : formatDate(portfolio.created_at);
};

// --- Live Data Refresh Section ---
let refreshInterval = null;
onMounted(() => {
    refreshInterval = setInterval(() => {
        router.reload({ 
            only: ['portfolios', 'currentPortfolio'],
            preserveScroll: true,
            preserveState: true
        });
    }, 3000);
});

onUnmounted(() => {
    if (refreshInterval) clearInterval(refreshInterval);
});
</script>

<template>
    <Head title="Portfolio Management" />

    <AuthenticatedLayout>
        <!-- Standardized Header -->
        <div class="sticky -top-0 sm:-top-6 z-30 bg-white/70 dark:bg-slate-950/70 backdrop-blur-xl -mx-6 -mt-6 mb-8 px-4 sm:px-6 h-auto sm:h-[72px] py-4 sm:py-0 shadow-[0_1px_3px_rgba(0,0,0,0.05)] border-b border-gray-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300">
            <div class="flex items-center gap-3 mr-6 flex-shrink-0">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center shadow-lg shadow-indigo-100 dark:shadow-indigo-950/30">
                    <Wallet class="w-5 h-5 text-white" :stroke-width="2.5" />
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white leading-none">Portfolio Management</h2>
                    <p class="text-[10px] text-gray-400 dark:text-slate-500 font-bold mt-1.5 leading-none uppercase tracking-widest">Unified Account Control</p>
                </div>
            </div>

            <PrimaryButton 
                @click="openAddPortfolioModal"
                class="h-10 px-5"
            >
                New Portfolio
            </PrimaryButton>
        </div>

        <!-- Portfolio Grid (Removing max-w limit to match Dashboard) -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-6 mt-6">
            <!-- Portfolio Card -->
            <div 
                v-for="portfolio in portfolios" 
                :key="portfolio.id"
                class="group bg-white dark:bg-slate-900 rounded-3xl border border-gray-200 dark:border-slate-800 p-6 shadow-sm flex flex-col h-full hover:border-indigo-200 dark:hover:border-indigo-500/30 transition-colors"
            >
                <!-- Header -->
                <div class="flex items-start justify-between gap-4 mb-5">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-12 h-12 rounded-2xl bg-gray-50 dark:bg-slate-800 flex items-center justify-center text-gray-400 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors shrink-0">
                            <Wallet class="w-6 h-6" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white leading-none truncate">{{ portfolio.name }}</h3>
                            <p class="text-[10px] text-gray-400 dark:text-slate-500 font-bold mt-1.5 uppercase tracking-widest truncate">
                                {{ portfolio.broker_name || portfolio.broker_server || portfolio.currency }}
                            </p>
                            <span v-if="portfolio.is_default" class="text-[9px] font-bold text-indigo-500 uppercase tracking-widest mt-1.5 block">Primary</span>
                        </div>
                    </div>
                    <span 
                        class="px-2 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-widest border shrink-0"
                        :class="portfolio.connection_type === 'broker' ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 border-emerald-100 dark:border-emerald-800/50' : 'bg-gray-50 dark:bg-slate-800 text-gray-500 dark:text-slate-500 border-gray-100 dark:border-slate-700'"
                    >
                        {{ connectionModeLabel(portfolio) }}
                    </span>
                </div>

                <!-- Financial Snapshot -->
                <div class="bg-gray-50 dark:bg-slate-950 rounded-2xl p-5 mb-5 border border-gray-100/50 dark:border-slate-800">
                    <div class="flex items-start justify-between gap-4 mb-4">
                        <div>
                            <div class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500 mb-1">Balance</div>
                            <div class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">
                                {{ formatCurrency(portfolio.balance ?? 0, portfolio.currency) }}
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500 mb-1">Currency</div>
                            <div class="text-sm font-black text-gray-900 dark:text-white uppercase">{{ portfolio.currency }}</div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 pt-4 border-t border-gray-100 dark:border-slate-800">
                        <div>
                            <div class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500 mb-1">Equity</div>
                            <div class="text-xs font-bold text-gray-700 dark:text-slate-200">
                                {{ formatCurrency(portfolio.equity ?? portfolio.balance ?? 0, portfolio.currency) }}
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500 mb-1">Credit</div>
                            <div class="text-xs font-bold text-gray-700 dark:text-slate-200">
                                {{ formatCurrency(portfolio.credit ?? 0, portfolio.currency) }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Broker Profile -->
                <div class="mb-5 rounded-2xl border border-gray-100 dark:border-slate-800 overflow-hidden">
                    <div class="px-4 py-3 bg-gray-50/70 dark:bg-slate-950/60 border-b border-gray-100 dark:border-slate-800">
                        <div class="text-[9px] uppercase tracking-widest font-black text-gray-400 dark:text-slate-500">Broker Profile</div>
                    </div>
                    <div class="divide-y divide-gray-100 dark:divide-slate-800">
                        <div class="flex justify-between gap-4 px-4 py-3 text-[10px] font-bold uppercase tracking-widest">
                            <span class="text-gray-400 dark:text-slate-500">Broker</span>
                            <span class="text-gray-900 dark:text-white text-right truncate">{{ valueOrFallback(portfolio.broker_name) }}</span>
                        </div>
                        <div class="flex justify-between gap-4 px-4 py-3 text-[10px] font-bold uppercase tracking-widest">
                            <span class="text-gray-400 dark:text-slate-500">Server</span>
                            <span class="text-gray-900 dark:text-white text-right truncate">{{ valueOrFallback(portfolio.broker_server) }}</span>
                        </div>
                        <div class="flex justify-between gap-4 px-4 py-3 text-[10px] font-bold uppercase tracking-widest">
                            <span class="text-gray-400 dark:text-slate-500">Platform</span>
                            <span class="text-gray-900 dark:text-white text-right">{{ valueOrFallback(portfolio.broker_platform || (portfolio.connection_type === 'broker' ? 'MT5' : null)) }}</span>
                        </div>
                        <div class="flex justify-between gap-4 px-4 py-3 text-[10px] font-bold uppercase tracking-widest">
                            <span class="text-gray-400 dark:text-slate-500">Account Ref</span>
                            <span class="text-gray-900 dark:text-white text-right truncate">{{ valueOrFallback(portfolio.meta_api_account_id) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Sync & Time Details -->
                <div class="space-y-3 mb-6">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <div class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500 mb-1">Connection</div>
                            <span class="inline-flex max-w-full items-center rounded-full border px-2 py-1 text-[9px] font-black uppercase tracking-widest" :class="statusClasses(portfolio.connection_status)">
                                {{ statusLabel(portfolio.connection_status) }}
                            </span>
                        </div>
                        <div class="text-right">
                            <div class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500 mb-1">MT5 Sync</div>
                            <span class="inline-flex max-w-full items-center rounded-full border px-2 py-1 text-[9px] font-black uppercase tracking-widest" :class="statusClasses(portfolio.mt5_sync_status)">
                                {{ statusLabel(portfolio.mt5_sync_status) }}
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <div class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500 mb-1">Symbol Specs</div>
                            <span class="inline-flex max-w-full items-center rounded-full border px-2 py-1 text-[9px] font-black uppercase tracking-widest" :class="statusClasses(portfolio.symbol_specs_status)">
                                {{ statusLabel(portfolio.symbol_specs_status) }}
                            </span>
                        </div>
                        <div class="text-right">
                            <div class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500 mb-1">Server TZ</div>
                            <div class="text-[10px] font-bold text-gray-700 dark:text-slate-200 uppercase tracking-widest">{{ brokerTimezoneText(portfolio) }}</div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-gray-100 dark:border-slate-800 space-y-2">
                        <div class="flex justify-between gap-4 text-[10px] font-bold uppercase tracking-widest">
                            <span class="text-gray-400 dark:text-slate-500">Last Sync</span>
                            <span class="text-gray-900 dark:text-white text-right">{{ lastSyncText(portfolio) }}</span>
                        </div>
                        <div class="flex justify-between gap-4 text-[10px] font-bold uppercase tracking-widest">
                            <span class="text-gray-400 dark:text-slate-500">Last Deal</span>
                            <span class="text-gray-600 dark:text-slate-300 text-right truncate">
                                {{ valueOrFallback(portfolio.last_synced_deal_ticket) }}
                            </span>
                        </div>
                        <div class="flex justify-between gap-4 text-[10px] font-bold uppercase tracking-widest">
                            <span class="text-gray-400 dark:text-slate-500">Deal Time</span>
                            <span class="text-gray-600 dark:text-slate-300 text-right">
                                {{ portfolio.last_synced_deal_time ? formatDate(portfolio.last_synced_deal_time) : emptyValue }}
                            </span>
                        </div>
                        <div v-if="portfolio.last_sync_error" class="rounded-xl border border-rose-100 bg-rose-50 px-3 py-2 text-[10px] font-bold text-rose-600 dark:border-rose-800/50 dark:bg-rose-900/20 dark:text-rose-300">
                            {{ portfolio.last_sync_error }}
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="mt-auto flex gap-2">
                    <Link 
                        :href="route('portfolios.show', portfolio.id)"
                        class="flex-1 h-10 bg-gray-50 dark:bg-slate-800 text-gray-500 dark:text-slate-400 text-[10px] font-bold uppercase tracking-widest rounded-xl hover:bg-gray-100 dark:hover:bg-slate-700 flex items-center justify-center transition-colors"
                    >
                        Manage
                    </Link>
                    <Link 
                        v-if="!portfolio.is_default"
                        :href="route('portfolios.switch')" 
                        method="post" 
                        :data="{ portfolio_id: portfolio.id }"
                        as="button"
                        preserve-scroll
                        class="flex-1 h-10 bg-gray-900 dark:bg-indigo-600 text-white text-[10px] font-bold uppercase tracking-widest rounded-xl hover:bg-black dark:hover:bg-indigo-700 transition-colors"
                    >
                        Activate
                    </Link>
                </div>
            </div>
        </div>

        <AddPortfolioModal :show="showAddPortfolioModal" @close="closeAddPortfolioModal" />
    </AuthenticatedLayout>
</template>