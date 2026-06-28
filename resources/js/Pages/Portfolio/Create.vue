<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { ChevronLeft, Search } from 'lucide-vue-next';

const searchQuery = ref('');

const brokers = [
    { name: 'MetaTrader 5', icon: '5', active: true, features: ['Auto-sync', 'File upload'] },
    { name: 'MetaTrader 4', icon: '4', active: false, features: ['Auto-sync', 'File upload'] },
    { name: 'Blofin', icon: 'B', active: false, features: ['Auto-sync'] },
    { name: 'TradeLocker', icon: 'T', active: false, features: ['Auto-sync'] },
    { name: 'BYBIT', icon: 'BY', active: false, features: ['Auto-sync'] },
    { name: 'Binance', icon: 'BN', active: false, features: ['Auto-sync'] },
    { name: 'MEXC', icon: 'M', active: false, features: ['Auto-sync'] },
    { name: 'cTrader', icon: 'C', active: false, features: ['Auto-sync'] },
    { name: 'KuCoin', icon: 'K', active: false, features: ['Auto-sync'] },
    { name: 'OKX', icon: 'O', active: false, features: ['Auto-sync'] },
    { name: 'Bitget', icon: 'BG', active: false, features: ['Auto-sync'] },
    { name: 'Exness', icon: 'EX', active: false, features: ['File upload'] },
];
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Create Portfolio" />
        <!-- Standardized Header (Matching Dashboard) -->
        <template #header>
 <div class="sticky top-0 z-30 bg-white/70 dark:bg-slate-950/70 backdrop-blur-xl mb-0 px-4 sm:px-6 h-auto sm:h-[72px] py-4 sm:py-0 shadow-[0_1px_3px_rgba(0,0,0,0.05)] border-b border-gray-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300">
            <div class="flex items-center gap-3">
                <Link :href="route('portfolios.index')" class="w-10 h-10 rounded-xl bg-gray-100 dark:bg-slate-800 flex items-center justify-center text-gray-500 dark:text-slate-400 hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                    <ChevronLeft class="w-5 h-5" :stroke-width="2" />
                </Link>
                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white leading-none">Create Portfolio</h2>
                    <p class="text-2xs text-gray-400 dark:text-slate-500 font-bold mt-1.5 leading-none uppercase tracking-widest">Connect Broker</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <!-- Short link to Manual if needed -->
                <button class="text-2xs font-black text-gray-400 dark:text-slate-500 hover:text-indigo-600 dark:hover:text-indigo-400 uppercase tracking-widest transition-colors">
                    Manual Mode
                </button>
            </div>
        </div>
        </template>

        <!-- Search Bar -->
        <div class="mb-8">
            <div class="relative group">
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Search broker"
                    class="w-full h-14 pl-12 pr-6 bg-gray-50 dark:bg-slate-900 border-none rounded-2xl text-sm font-bold dark:text-white focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-900/30 transition-all placeholder:text-gray-300 dark:placeholder:text-slate-600"
                />
                <Search class="w-5 h-5 text-gray-300 dark:text-slate-600 absolute left-4 top-1/2 -translate-y-1/2" :stroke-width="2.5" />
            </div>
        </div>

        <!-- Broker Grid -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-6">
            <div
                v-for="broker in brokers"
                :key="broker.name"
                class="group relative bg-white dark:bg-slate-900 rounded-3xl border border-gray-100 dark:border-slate-800 p-6 flex flex-col items-center text-center transition-all hover:border-indigo-100 dark:hover:border-indigo-500/30 hover:shadow-sm"
                :class="{ 'opacity-50 grayscale': !broker.active }"
            >
                <!-- Broker Logo/Icon -->
                <div class="w-16 h-16 mb-4 bg-gray-50 dark:bg-slate-950 rounded-2xl flex items-center justify-center text-xl font-bold text-gray-300 dark:text-slate-700 transition-colors group-hover:text-indigo-600 dark:group-hover:text-indigo-400">
                    <span v-if="broker.name === 'MetaTrader 5'">5</span>
                    <span v-else-if="broker.name === 'MetaTrader 4'">4</span>
                    <span v-else>{{ broker.icon }}</span>
                </div>

                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-1">{{ broker.name }}</h3>
                <p class="text-2xs text-gray-400 dark:text-slate-500 font-bold uppercase tracking-widest mb-6">Live & Finished</p>

                <!-- Features/Buttons -->
                <div class="flex flex-col gap-2 w-full mt-auto">
                    <template v-for="feature in broker.features" :key="feature">
                        <Link
                            v-if="feature === 'Auto-sync'"
                            :href="broker.active ? route('sync.index') : '#'"
                            class="flex items-center justify-center gap-1.5 py-1.5 rounded-lg text-2xs font-bold uppercase tracking-widest transition-all"
                            :class="broker.active ? 'bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 hover:bg-indigo-600 dark:hover:bg-indigo-600 hover:text-white' : 'bg-gray-50 dark:bg-slate-800 text-gray-400 dark:text-slate-600 border border-transparent'"
                        >
                            Sync
                        </Link>
                        <button
                            v-if="feature === 'File upload'"
                            class="flex items-center justify-center gap-1.5 py-1.5 rounded-lg text-2xs font-bold uppercase tracking-widest transition-all"
                            :class="broker.active ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-800/50' : 'bg-gray-50 dark:bg-slate-800 text-gray-400 dark:text-slate-600 border border-transparent'"
                            :disabled="!broker.active"
                        >
                            Upload
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <!-- Request Broker Footer -->
        <div class="mt-12 flex items-center justify-center gap-4 py-8 border-t border-gray-50 dark:border-slate-800">
            <p class="text-xs text-gray-400 dark:text-slate-500 font-medium">Can't find your broker?</p>
            <button class="text-xs font-bold text-gray-900 dark:text-white border-b-2 border-gray-900 dark:border-white pb-0.5 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-600 dark:hover:border-indigo-400 transition-colors uppercase tracking-widest">
                Request Broker
            </button>
        </div>
    </AuthenticatedLayout>
</template>
