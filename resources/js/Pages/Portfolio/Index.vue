<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import { useFormatter } from '@/Composables/useFormatter';
import { useToast } from '@/Composables/useToast';
import { Wallet, Copy, Plus } from 'lucide-vue-next';
import AddPortfolioModal from '@/Components/Domain/Portfolio/AddPortfolioModal.vue';

const props = defineProps({
    portfolios: {
        type: Array,
        default: () => [],
    },
});

const { formatCurrency, formatDateTime: formatDate } = useFormatter();
const toast = useToast();

const showToken = ref({});
const toggleToken = (id) => {
    showToken.value[id] = !showToken.value[id];
};

const showAddPortfolioModal = ref(false);
const openAddPortfolioModal = () => showAddPortfolioModal.value = true;
const closeAddPortfolioModal = () => showAddPortfolioModal.value = false;

const copyToken = (token) => {
    navigator.clipboard.writeText(token);
    toast.success('Webhook token berhasil disalin ke clipboard');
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
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-6 mt-6">
            <!-- Portfolio Card -->
            <div 
                v-for="portfolio in portfolios" 
                :key="portfolio.id"
                class="group bg-white dark:bg-slate-900 rounded-3xl border border-gray-200 dark:border-slate-800 p-6 shadow-sm flex flex-col h-full hover:border-indigo-200 dark:hover:border-indigo-500/30 transition-colors"
            >
                <!-- Header -->
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-gray-50 dark:bg-slate-800 flex items-center justify-center text-gray-400 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">
                            <Wallet class="w-6 h-6" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white leading-none">{{ portfolio.name }}</h3>
                            <span v-if="portfolio.is_default" class="text-[9px] font-bold text-indigo-500 uppercase tracking-widest mt-1.5 block">Primary</span>
                        </div>
                    </div>
                    <span 
                        class="px-2 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-widest border"
                        :class="portfolio.connection_type === 'broker' ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 border-emerald-100 dark:border-emerald-800/50' : 'bg-gray-50 dark:bg-slate-800 text-gray-500 dark:text-slate-500 border-gray-100 dark:border-slate-700'"
                    >
                        {{ portfolio.connection_type === 'broker' ? 'Sync' : 'Manual' }}
                    </span>
                </div>

                <!-- Balance Display -->
                <div class="bg-gray-50 dark:bg-slate-950 rounded-2xl p-5 mb-6 border border-gray-100/50 dark:border-slate-800">
                    <div class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500 mb-1">Equity</div>
                    <div class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">
                        {{ formatCurrency(portfolio.balance, portfolio.currency) }}
                    </div>
                </div>

                <!-- Details -->
                <div class="space-y-3 mb-6">
                    <!-- Platform Info (Only for Broker) -->
                    <div v-if="portfolio.connection_type === 'broker'" class="flex justify-between items-center text-[10px] font-bold uppercase tracking-widest">
                        <span class="text-gray-400 dark:text-slate-500">Platform</span>
                        <span class="text-gray-900 dark:text-white">{{ portfolio.broker_platform || 'MT5' }}</span>
                    </div>

                    <!-- Connection Status (Only for Broker) -->
                    <div v-if="portfolio.connection_type === 'broker'" class="flex justify-between items-center text-[10px] font-bold uppercase tracking-widest">
                        <span class="text-gray-400 dark:text-slate-500">Status</span>
                        <div class="flex items-center gap-1.5" :class="portfolio.connection_status === 'connected' ? 'text-emerald-500 dark:text-emerald-400' : 'text-amber-500 dark:text-amber-400'">
                            <div class="w-1 h-1 rounded-full" :class="portfolio.connection_status === 'connected' ? 'bg-emerald-500' : 'bg-amber-500'"></div>
                            {{ portfolio.connection_status === 'connected' ? 'Connected' : 'Waiting Connection' }}
                        </div>
                    </div>

                    <!-- Manual Mode Indicator -->
                    <div v-else class="flex justify-between items-center text-[10px] font-bold uppercase tracking-widest">
                        <span class="text-gray-400 dark:text-slate-500">Mode</span>
                        <span class="text-indigo-500">Manual Entry</span>
                    </div>

                    <!-- Sync Info / Broker TZ -->
                    <div class="flex justify-between items-center text-[10px] font-bold uppercase tracking-widest pt-3 border-t border-gray-50 dark:border-slate-800">
                        <span class="text-gray-400 dark:text-slate-500">
                            {{ portfolio.connection_type === 'broker' ? 'Last Sync' : 'Created At' }}
                        </span>
                        <span class="text-gray-900 dark:text-white">
                            {{ portfolio.connection_type === 'broker' ? (formatDate(portfolio.last_sync_at) || '-') : formatDate(portfolio.created_at) }}
                        </span>
                    </div>

                    <!-- Broker Timezone Info (New & Logical) -->
                    <div v-if="portfolio.connection_type === 'broker'" class="flex justify-between items-center text-[10px] font-bold uppercase tracking-widest">
                        <span class="text-gray-400 dark:text-slate-500">Server TZ</span>
                        <span class="text-gray-600 dark:text-slate-400">UTC {{ portfolio.broker_timezone >= 0 ? '+' : '' }}{{ portfolio.broker_timezone }}:00</span>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="mt-6 flex gap-2">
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

            <!-- Add Portfolio Card -->
            <button 
                @click="openAddPortfolioModal"
                class="group rounded-3xl border-2 border-dashed border-gray-200 dark:border-slate-800 p-8 flex flex-col items-center justify-center text-center hover:border-indigo-300 dark:hover:border-indigo-500/30 hover:bg-indigo-50/10 dark:hover:bg-indigo-900/10 transition-colors"
            >
                <div class="w-14 h-14 rounded-2xl bg-gray-50 dark:bg-slate-800 flex items-center justify-center text-gray-300 dark:text-slate-600 group-hover:bg-indigo-600 group-hover:text-white transition-colors mb-4">
                    <Plus class="w-7 h-7" />
                </div>
                <h4 class="text-sm font-bold text-gray-900 dark:text-white mb-1">Add Portfolio</h4>
                <p class="text-[10px] text-gray-400 dark:text-slate-500 font-bold uppercase tracking-widest opacity-60">Connect New Broker</p>
            </button>
        </div>

        <AddPortfolioModal :show="showAddPortfolioModal" @close="closeAddPortfolioModal" />
    </AuthenticatedLayout>
</template>
