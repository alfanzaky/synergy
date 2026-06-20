<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';
import { useWatchlistActions } from '@/Composables/useWatchlistActions';
import EditWatchlistModal from './EditWatchlistModal.vue';
import AddWatchlistModal from './AddWatchlistModal.vue';

// Global Components
import Table from '@/Components/Common/Table.vue';
import StatCard from '@/Components/Common/StatCard.vue';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import DangerButton from '@/Components/Common/DangerButton.vue';

const props = defineProps({
    watchlists: {
        type: Object,
        default: () => ({ data: [] }),
    },
});

// Normalized data
const normalizedWatchlists = computed(() => props.watchlists?.data || []);
const selectedWatchlistId = ref(null);

// State & Actions
const {
    showAddListModal,
    showEditListModal,
    addListForm,
    editListForm,
    submitAddList,
    openEditList,
    submitEditList,
    deleteList,
    deleteItem,
    moveItem
} = useWatchlistActions(normalizedWatchlists, selectedWatchlistId);

// Computed selected watchlist
const selectedWatchlist = computed(() => {
    return normalizedWatchlists.value.find(wl => wl.id === selectedWatchlistId.value) || null;
});

// Format data for Table component (Symbols in selected watchlist)
const symbolsTableData = computed(() => ({
    data: selectedWatchlist.value?.items || [],
    meta: null,
    links: []
}));

// Statistics for selected watchlist
const selectedSymbolsCount = computed(() => selectedWatchlist.value?.items?.length || 0);

// Initialize selection
onMounted(() => {
    if (normalizedWatchlists.value.length > 0 && !selectedWatchlistId.value) {
        selectedWatchlistId.value = normalizedWatchlists.value[0].id;
    }
});

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
};
</script>

<template>
    <Head title="Manage Watchlists" />

    <AuthenticatedLayout>
        <!-- ─────────────────────────────────────────────────────────────── -->
        <!-- STICKY HEADER (Glassmorphism)                                 -->
        <!-- ─────────────────────────────────────────────────────────────── -->
        <div class="sticky -top-6 z-20 bg-gray-50/95 dark:bg-slate-950/95 backdrop-blur-md -mx-6 -mt-6 mb-0 px-4 sm:px-6 h-[60px] lg:h-[70px] shadow-sm border-b border-gray-200 dark:border-slate-800 flex items-center transition-all duration-300">
            <div class="flex items-center gap-3 mr-6 flex-shrink-0">
                <div class="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center shadow-lg shadow-indigo-200 dark:shadow-indigo-900/40">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M5 5a2 2 0 012-2h6a2 2 0 012 2v12a2 2 0 01-2 2H7a2 2 0 01-2-2V5z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white tracking-tight">Manage Watchlists</h2>
                    <p class="text-[10px] text-gray-400 dark:text-slate-500 font-medium uppercase tracking-widest hidden sm:block">Master-Detail View</p>
                </div>
            </div>

            <div class="flex-1"></div>

            <div class="flex-shrink-0 pl-3 sm:pl-4 border-l border-gray-200 dark:border-slate-800 ml-2 flex items-center gap-2">
                <Link
                    :href="route('watchlists.index')"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-xl text-xs font-bold text-gray-700 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-700 transition-all shadow-sm"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Back to Charts
                </Link>
            </div>
        </div>

        <!-- ─────────────────────────────────────────────────────────────── -->
        <!-- MAIN CONTENT (Split Dual-Pane)                                  -->
        <!-- ─────────────────────────────────────────────────────────────── -->
        <div class="-mx-6 flex h-[calc(100vh-124px)] lg:h-[calc(100vh-134px)] overflow-hidden bg-gray-50 dark:bg-slate-950 border-t border-gray-200 dark:border-slate-800">
            
            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- PANEL KIRI (Watchlist List)                                 -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <div class="w-[300px] lg:w-[350px] flex-shrink-0 flex flex-col bg-white dark:bg-slate-900 border-r border-gray-200 dark:border-slate-800 overflow-hidden">
                <div class="p-4 border-b border-gray-100 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-800/50">
                    <PrimaryButton @click="showAddListModal = true" class="w-full justify-center py-2.5">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                        </svg>
                        New Watchlist
                    </PrimaryButton>
                </div>

                <div class="flex-1 overflow-y-auto p-3 space-y-1 custom-scrollbar">
                    <div
                        v-for="wl in normalizedWatchlists"
                        :key="wl.id"
                        @click="selectedWatchlistId = wl.id"
                        :class="[
                            selectedWatchlistId === wl.id 
                                ? 'bg-indigo-50 dark:bg-indigo-900/20 border-indigo-100 dark:border-indigo-800 ring-1 ring-indigo-200/50 dark:ring-indigo-700/30' 
                                : 'hover:bg-gray-50 dark:hover:bg-slate-800/50 border-transparent text-gray-900 dark:text-white'
                        ]"
                        class="group relative flex flex-col p-4 rounded-2xl border transition-all cursor-pointer"
                    >
                        <div class="flex items-center justify-between">
                            <h4 :class="selectedWatchlistId === wl.id ? 'text-indigo-700 dark:text-indigo-400 font-black' : 'text-gray-900 dark:text-slate-100 font-bold'" class="text-sm tracking-tight truncate pr-16 text-ellipsis">
                                {{ wl.name }}
                            </h4>
                            <span class="text-[10px] font-black px-2 py-0.5 rounded-full bg-white dark:bg-slate-800 border border-gray-100 dark:border-slate-700 shadow-sm text-gray-500 dark:text-slate-400">
                                {{ wl.items?.length || 0 }} 
                            </span>
                        </div>

                        <!-- Aksi Cepat (Hover Only) -->
                        <div class="absolute right-3 bottom-3 flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                            <button 
                                @click.stop="openEditList(wl)"
                                class="p-1.5 rounded-lg bg-white dark:bg-slate-800 border border-gray-100 dark:border-slate-700 text-gray-400 dark:text-slate-500 hover:text-indigo-600 dark:hover:text-indigo-400 shadow-sm"
                                title="Rename"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </button>
                            <button 
                                @click.stop="deleteList(wl.id)"
                                class="p-1.5 rounded-lg bg-white dark:bg-slate-800 border border-gray-100 dark:border-slate-700 text-gray-400 dark:text-slate-500 hover:text-rose-600 dark:hover:text-rose-400 shadow-sm"
                                title="Delete"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- PANEL KANAN (Symbols Management)                            -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <div class="flex-1 overflow-y-auto p-8 custom-scrollbar bg-gray-50/50 dark:bg-slate-950/50">
                <template v-if="selectedWatchlist">
                    <!-- Detail Header Card -->
                    <div class="mb-8">
                        <div class="flex items-center justify-between mb-6">
                            <div>
                                <h3 class="text-2xl font-black text-gray-900 dark:text-white tracking-tight flex items-center gap-3">
                                    {{ selectedWatchlist.name }}
                                    <span class="text-sm font-medium text-gray-400 dark:text-slate-500 px-3 py-1 rounded-full bg-gray-100 dark:bg-slate-800">
                                        {{ selectedSymbolsCount }} Symbols
                                    </span>
                                </h3>
                                <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Kelola koin dan simbol di dalam kategori ini</p>
                            </div>
                        </div>

                        <!-- Mini Stats for the selected category -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
                            <StatCard
                                title="Last Updated"
                                :value="formatDate(selectedWatchlist.updated_at)"
                                value-class="text-sm font-bold dark:text-white"
                            />
                            <StatCard
                                title="Category ID"
                                :value="`#${selectedWatchlist.id}`"
                                value-class="text-sm font-mono dark:text-white"
                            />
                        </div>
                    </div>

                    <!-- Symbols Table -->
                    <Table
                        :title="`Symbols in ${selectedWatchlist.name}`"
                        :data-query="symbolsTableData"
                        empty-title="Tidak ada simbol"
                        empty-message="Tambahkan simbol dari halaman utama untuk melihatnya di sini."
                    >
                        <template #header>
                            <th class="px-6 py-4">Symbol</th>
                            <th class="px-6 py-4">Ticker</th>
                            <th class="px-6 py-4">Category</th>
                            <th class="px-6 py-4">Date Added</th>
                            <th class="px-6 py-4 text-right">Action</th>
                        </template>

                        <template #row="{ item }">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <!-- Symbol Logo -->
                                    <div v-if="item.source_logo" class="w-8 h-8 rounded-lg bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 flex items-center justify-center p-1 flex-shrink-0 shadow-sm">
                                        <img :src="item.source_logo" class="w-full h-full object-contain" :alt="item.source">
                                    </div>
                                    <div v-else class="w-8 h-8 rounded-lg bg-gray-100 dark:bg-slate-800 flex items-center justify-center text-[10px] font-black text-gray-400 dark:text-slate-500 flex-shrink-0">
                                        {{ (item.symbol || '').slice(0, 2) }}
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span class="font-black text-gray-900 dark:text-white leading-tight uppercase truncate">{{ item.name || item.symbol }}</span>
                                        <span class="text-[9px] text-gray-400 dark:text-slate-500 font-bold uppercase tracking-widest truncate">{{ item.source || 'unknown' }} feed</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs font-bold text-indigo-600">
                                {{ item.symbol }}
                            </td>
                            <td class="px-6 py-4">
                                <span 
                                    :class="{
                                        'bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 border-orange-200/50 dark:border-orange-800/50': item.type === 'crypto',
                                        'bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400 border-amber-200/50 dark:border-amber-800/50': item.type === 'metal',
                                        'bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 border-blue-200/50 dark:border-blue-800/50': item.type === 'forex',
                                        'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 border-emerald-200/50 dark:border-emerald-800/50': item.type === 'stock',
                                        'bg-rose-50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-400 border-rose-200/50 dark:border-rose-800/50': item.type === 'commodity',
                                        'bg-gray-100 dark:bg-slate-800 text-gray-500 dark:text-slate-400 border-gray-200/50 dark:border-slate-700': !['crypto','metal','forex','stock','commodity'].includes(item.type),
                                    }"
                                    class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-widest border"
                                >
                                    {{ item.type || 'UNKNOWN' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-500 dark:text-slate-400 font-medium">
                                {{ formatDate(item.created_at) }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <!-- Move dropdown -->
                                    <select 
                                        v-if="normalizedWatchlists.length > 1"
                                        @change="(e) => { if (e.target.value) { moveItem(selectedWatchlist.id, item.id, parseInt(e.target.value)); e.target.value = ''; } }"
                                        class="text-[10px] font-bold bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-lg px-2 py-1 text-gray-500 dark:text-slate-400 hover:border-indigo-300 dark:hover:border-indigo-600 focus:ring-1 focus:ring-indigo-200 outline-none cursor-pointer"
                                    >
                                        <option value="">Move to...</option>
                                        <template v-for="targetWl in normalizedWatchlists" :key="targetWl.id">
                                            <option v-if="targetWl.id !== selectedWatchlist.id" :value="targetWl.id">
                                                {{ targetWl.name }}
                                            </option>
                                        </template>
                                    </select>
                                    <DangerButton @click="deleteItem(selectedWatchlist.id, item.id)" class="py-1 px-3 text-[10px] tracking-tighter uppercase font-black">
                                        Remove
                                    </DangerButton>
                                </div>
                            </td>
                        </template>
                    </Table>
                </template>

                <!-- Empty Selection State -->
                <div v-else class="h-full flex flex-col items-center justify-center text-center p-12">
                    <div class="w-24 h-24 rounded-full bg-white dark:bg-slate-900 shadow-xl shadow-gray-200/50 dark:shadow-black/50 flex items-center justify-center mb-8 border border-gray-100 dark:border-slate-800">
                        <svg class="w-12 h-12 text-gray-300 dark:text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-black text-gray-900 dark:text-white tracking-tight">Pilih Watchlist</h3>
                    <p class="text-gray-500 dark:text-slate-400 mt-2 max-w-sm mx-auto font-medium">Silakan pilih kategori di panel kiri untuk mengelola simbol dan koin di dalamnya.</p>
                </div>
            </div>
        </div>

        <!-- Modals -->
        <AddWatchlistModal
            :show="showAddListModal"
            :form="addListForm"
            @close="showAddListModal = false"
            @submit="submitAddList"
        />

        <EditWatchlistModal
            :show="showEditListModal"
            :form="editListForm"
            @close="showEditListModal = false"
            @submit="submitEditList"
        />
    </AuthenticatedLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #e2e8f0;
    border-radius: 10px;
}
.dark .custom-scrollbar::-webkit-scrollbar-thumb {
    background: #1e293b;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #cbd5e1;
}
.dark .custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #334155;
}
</style>
