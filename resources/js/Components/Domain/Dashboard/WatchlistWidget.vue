<script setup>
import { ref, watch } from 'vue';
import { useMt5 } from '@/Composables/useMt5';
import { TrendingUp } from 'lucide-vue-next';

const { symbols, isConnected, isStale } = useMt5();

// Store previous prices to compute up/down color ticks
const previousPrices = ref({});

watch(symbols, (newSymbols) => {
    newSymbols.forEach(sym => {
        if (!previousPrices.value[sym.symbol]) {
            previousPrices.value[sym.symbol] = {
                bid: sym.bid,
                ask: sym.ask,
                status: 'neutral'
            };
        } else {
            const prev = previousPrices.value[sym.symbol];
            if (sym.bid > prev.bid) {
                prev.status = 'up';
            } else if (sym.bid < prev.bid) {
                prev.status = 'down';
            } else {
                prev.status = 'neutral';
            }
            prev.bid = sym.bid;
            prev.ask = sym.ask;
        }
    });
}, { deep: true });

const getStatusColor = (symbolName) => {
    const status = previousPrices.value[symbolName]?.status || 'neutral';
    if (status === 'up') return 'text-emerald-500 bg-emerald-500/10 border-emerald-250 dark:border-emerald-500/30';
    if (status === 'down') return 'text-rose-500 bg-rose-500/10 border-rose-250 dark:border-rose-500/30';
    return 'text-slate-600 bg-slate-100 border-slate-200 dark:text-slate-300 dark:bg-slate-800 dark:border-slate-700';
};

const getTextColor = (symbolName) => {
    const status = previousPrices.value[symbolName]?.status || 'neutral';
    if (status === 'up') return 'text-emerald-600 dark:text-emerald-400';
    if (status === 'down') return 'text-rose-600 dark:text-rose-400';
    return 'text-slate-900 dark:text-slate-100';
};
</script>

<template>
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-800 shadow-sm hover:shadow-md transition-shadow h-full flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/50 dark:bg-slate-950/20">
            <div class="flex items-center gap-3">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                    Market Watch 
                    <span 
                        class="flex items-center h-2 w-2 relative ml-1 rounded-full transition-colors duration-500"
                        :class="isStale ? 'bg-amber-500 shadow-[0_0_8px_rgba(245,158,11,0.8)]' : 'bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.8)]'"
                    >
                        <span v-if="!isStale" class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    </span>
                </h3>
                
                <span v-if="isStale" class="text-[10px] font-black uppercase tracking-widest text-amber-600 bg-amber-50 px-2 py-0.5 rounded border border-amber-100 dark:text-amber-400 dark:bg-amber-500/10 dark:border-amber-500/20">
                    Stale
                </span>
            </div>
            
            <span class="text-xs font-bold px-2.5 py-1 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 rounded-md shadow-sm">{{ symbols.length }}</span>
        </div>
        
        <div class="flex-1 overflow-y-auto max-h-[350px] custom-scrollbar">
            <table class="w-full text-left border-collapse" v-if="symbols.length > 0">
                <thead class="bg-white dark:bg-slate-900 sticky top-0 z-10 shadow-sm">
                    <tr>
                        <th class="px-4 py-2 text-[10px] sm:text-xs font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider bg-white dark:bg-slate-900">Symbol</th>
                        <th class="px-4 py-2 text-[10px] sm:text-xs font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider text-right bg-white dark:bg-slate-900">Bid</th>
                        <th class="px-4 py-2 text-[10px] sm:text-xs font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider text-right bg-white dark:bg-slate-900">Ask</th>
                        <th class="px-4 py-2 text-[10px] sm:text-xs font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider text-right hidden xl:table-cell bg-white dark:bg-slate-900">Spd</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-slate-800/50">
                    <tr v-for="sym in symbols" :key="sym.symbol" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition-colors group">
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <div class="px-2 py-1 rounded-md text-[11px] font-bold tracking-tight border transition-colors duration-300 shadow-sm" :class="getStatusColor(sym.symbol)">
                                    {{ sym.symbol }}
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-2.5 whitespace-nowrap text-right font-mono text-sm font-semibold tracking-tight transition-colors duration-300" :class="getTextColor(sym.symbol)">
                            {{ sym.bid }}
                        </td>
                        <td class="px-4 py-2.5 whitespace-nowrap text-right font-mono text-sm font-medium tracking-tight text-slate-500 group-hover:text-slate-700 dark:text-slate-400 dark:group-hover:text-slate-200">
                            {{ sym.ask }}
                        </td>
                        <td class="px-4 py-2.5 whitespace-nowrap text-right font-mono text-xs text-slate-400 dark:text-slate-500 font-medium hidden xl:table-cell">
                            {{ sym.spread }}
                        </td>
                    </tr>
                </tbody>
            </table>
            
            <div v-else class="flex flex-col items-center justify-center py-12 px-6 text-center h-full">
                <TrendingUp class="w-8 h-8 text-gray-300 dark:text-slate-700 mb-3" :stroke-width="1.5" />
                <p class="text-sm font-medium text-gray-800 dark:text-slate-200">Tidak ada simbol terpantau</p>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-1.5 leading-relaxed max-w-[200px]">Pastikan MT5 Anda mengirimkan data simbol. Cek parameter <span class="font-mono bg-gray-100 dark:bg-slate-800 text-pink-600 dark:text-pink-400 px-1 py-0.5 rounded">InpIncludeSymbols</span>.</p>
            </div>
        </div>
    </div>
</template>
