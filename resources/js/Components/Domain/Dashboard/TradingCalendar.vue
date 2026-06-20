<script setup>
import { ref, computed, watch } from 'vue';
import { useDarkMode } from '@/Composables/useDarkMode';
import { ChevronLeft, ChevronRight, Calendar as CalendarIcon, LayoutGrid, Clock, TrendingUp } from 'lucide-vue-next';
import Table from '@/Components/Common/Table.vue';
import PremiumTooltip from '@/Components/Common/PremiumTooltip.vue';

const props = defineProps({
    events: {
        type: Array,
        default: () => []
    },
    weeklyStats: {
        type: Array,
        default: () => []
    },
    monthlyStats: {
        type: Array,
        default: () => []
    },
    currency: {
        type: String,
        default: 'USD'
    },
    /**
     * IANA timezone string for this portfolio's display timezone.
     * Used for calendar initialisation and tooltip formatting.
     */
    displayTimezone: {
        type: String,
        default: 'Asia/Jakarta',
    },
    /**
     * 'opened_at' = Trade Entry Date  |  'closed_at' = Realized PnL Date
     * Drives the header subtitle and is kept in sync with the server payload.
     */
    dateBasis: {
        type: String,
        default: 'opened_at',
    },
});

const emit = defineEmits(['update:dateBasis']);

const { isDark } = useDarkMode();
const viewType = ref('yearly');

/**
 * Derive the current year/month from the portfolio display timezone, not from
 * the browser's local time.  This prevents the calendar from opening on the
 * wrong month when the user's browser timezone differs from the portfolio TZ.
 */
const nowInDisplayTz = () => {
    const tz = props.displayTimezone ?? 'Asia/Jakarta';
    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: tz,
        year: 'numeric',
        month: '2-digit',
    }).formatToParts(new Date());
    const year = parseInt(parts.find(p => p.type === 'year')?.value ?? new Date().getFullYear(), 10);
    const month = parseInt(parts.find(p => p.type === 'month')?.value ?? (new Date().getMonth() + 1), 10) - 1;
    return { year, month };
};

const { year: initYear, month: initMonth } = nowInDisplayTz();
const currentYear = ref(initYear);
const currentMonth = ref(initMonth); // 0-indexed

// If the display timezone changes (e.g. user switches portfolio), re-initialise.
watch(() => props.displayTimezone, () => {
    const { year, month } = nowInDisplayTz();
    currentYear.value = year;
    currentMonth.value = month;
});

// Month names for display
const months = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];

const monthsAbbr = months.map(m => m.substring(0, 3));

// ─── Header label derived from dateBasis ───────────────────────────────────

const basisLabel = computed(() =>
    props.dateBasis === 'closed_at'
        ? 'Grouped by Realized PnL Date'
        : 'Grouped by Trade Entry Date'
);

// ─── Toggle handler ────────────────────────────────────────────────────────

const onBasisToggle = (basis) => {
    emit('update:dateBasis', basis);
};

// ─── Navigation ───────────────────────────────────────────────────────────

const next = () => {
    if (viewType.value === 'yearly') {
        currentYear.value++;
    } else {
        if (currentMonth.value === 11) {
            currentMonth.value = 0;
            currentYear.value++;
        } else {
            currentMonth.value++;
        }
    }
};

const prev = () => {
    if (viewType.value === 'yearly') {
        currentYear.value--;
    } else {
        if (currentMonth.value === 0) {
            currentMonth.value = 11;
            currentYear.value--;
        } else {
            currentMonth.value--;
        }
    }
};

// ─── Day generation ───────────────────────────────────────────────────────

const getDaysInMonth = (month, year) => {
    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    const days = [];
    const startingDay = firstDay.getDay(); // 0 = Sunday

    for (let i = 0; i < startingDay; i++) {
        days.push({ day: '', fullDate: null });
    }
    for (let i = 1; i <= lastDay.getDate(); i++) {
        const fullDate = `${year}-${String(month + 1).padStart(2, '0')}-${String(i).padStart(2, '0')}`;
        days.push({ day: i, fullDate });
    }
    return days;
};

const getEventForDate = (date) => {
    if (!date) return null;
    return props.events.find(e => e.start === date);
};

// ─── Timezone-aware date formatting ───────────────────────────────────────

/**
 * Format a YYYY-MM-DD string into a human-readable label such as
 * "Monday, Jun 16" using the portfolio display timezone.
 *
 * We append T12:00:00 so the date-only string is treated as local noon,
 * avoiding any off-by-one when the UTC representation would land a day before.
 */
const formatDateLabel = (dateStr) => {
    if (!dateStr) return '';
    try {
        return new Intl.DateTimeFormat('en-US', {
            timeZone: props.displayTimezone ?? 'Asia/Jakarta',
            weekday: 'long',
            month: 'short',
            day: 'numeric',
        }).format(new Date(`${dateStr}T12:00:00`));
    } catch {
        return dateStr;
    }
};

// ─── Table configuration ──────────────────────────────────────────────────

const statsData = computed(() => ({
    data: viewType.value === 'monthly' ? props.weeklyStats : props.monthlyStats
}));

const tableTitle = computed(() =>
    viewType.value === 'monthly' ? 'Weekly Info' : 'Monthly Info'
);

const labelColumnHeader = computed(() =>
    viewType.value === 'monthly' ? 'Week' : 'Month'
);
</script>

<template>
    <div class="space-y-8 animate-in fade-in duration-700">
        <!-- Premium Header Control -->
        <div class="flex flex-col sm:flex-row items-start justify-between gap-4 px-2">
            <div class="flex flex-col gap-1.5">
                <!-- Date Display + Navigation -->
                <div class="flex items-center gap-4">
                    <h2 class="text-2xl font-black text-gray-900 dark:text-white tracking-tighter">
                        {{ viewType === 'yearly' ? currentYear : `${months[currentMonth]} ${currentYear}` }}
                    </h2>
                    <!-- Navigation -->
                    <div class="flex items-center bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 rounded-2xl overflow-hidden p-1 shadow-sm">
                        <button class="p-2 hover:bg-gray-50 dark:hover:bg-slate-800 text-gray-500 rounded-xl transition-colors" @click="prev">
                            <ChevronLeft class="w-5 h-5" />
                        </button>
                        <button class="p-2 hover:bg-gray-50 dark:hover:bg-slate-800 text-gray-500 rounded-xl transition-colors" @click="next">
                            <ChevronRight class="w-5 h-5" />
                        </button>
                    </div>
                </div>

                <!-- Timezone and basis subtitle -->
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-800/50 px-2.5 py-0.5 rounded-full">
                        <TrendingUp class="w-3 h-3" />
                        {{ basisLabel }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400 bg-gray-50 dark:bg-slate-800/60 border border-gray-200 dark:border-slate-700 px-2.5 py-0.5 rounded-full">
                        <Clock class="w-3 h-3" />
                        {{ displayTimezone }}
                    </span>
                </div>
            </div>

            <!-- Right-side controls: Date-Basis Toggle + View Toggle -->
            <div class="flex flex-wrap items-center gap-3">
                <!-- Date Basis Segmented Control (triggers real server reload) -->
                <div class="flex p-1 bg-gray-100/70 dark:bg-slate-950/60 rounded-2xl border border-gray-200 dark:border-slate-800">
                    <button
                        @click="onBasisToggle('opened_at')"
                        :class="dateBasis === 'opened_at'
                            ? 'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 shadow-sm border border-gray-100 dark:border-slate-700'
                            : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-300'"
                        class="flex items-center gap-1.5 px-4 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all"
                        title="Group trades by the date they were opened (entry date)"
                    >
                        Entry Date
                    </button>
                    <button
                        @click="onBasisToggle('closed_at')"
                        :class="dateBasis === 'closed_at'
                            ? 'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 shadow-sm border border-gray-100 dark:border-slate-700'
                            : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-300'"
                        class="flex items-center gap-1.5 px-4 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all"
                        title="Group trades by the date they were closed (realized PnL date)"
                    >
                        Realized Date
                    </button>
                </div>

                <!-- Monthly / Yearly View Toggle -->
                <div class="flex p-1.5 bg-gray-100/50 dark:bg-slate-950/50 rounded-2xl border border-gray-100 dark:border-slate-800">
                    <button
                        @click="viewType = 'monthly'"
                        :class="viewType === 'monthly' ? 'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 shadow-sm border border-gray-100 dark:border-slate-700' : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-300'"
                        class="flex items-center gap-2 px-5 py-2 rounded-xl text-[11px] font-black uppercase tracking-wider transition-all"
                    >
                        <CalendarIcon class="w-3.5 h-3.5" /> Monthly
                    </button>
                    <button
                        @click="viewType = 'yearly'"
                        :class="viewType === 'yearly' ? 'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 shadow-sm border border-gray-100 dark:border-slate-700' : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-300'"
                        class="flex items-center gap-2 px-5 py-2 rounded-xl text-[11px] font-black uppercase tracking-wider transition-all"
                    >
                        <LayoutGrid class="w-3.5 h-3.5" /> Yearly
                    </button>
                </div>
            </div>
        </div>

        <!-- Monthly View -->
        <div v-if="viewType === 'monthly'" class="animate-in fade-in slide-in-from-bottom-4 duration-500">
            <!-- Day Labels -->
            <div class="grid grid-cols-7 gap-4 mb-4 px-2">
                <div v-for="day in ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']" :key="day"
                    class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest text-center"
                >
                    {{ day }}
                </div>
            </div>

            <div class="grid grid-cols-7 gap-2 sm:gap-4">
                <div v-for="(dayObj, dIdx) in getDaysInMonth(currentMonth, currentYear)" :key="dIdx"
                    class="min-h-[100px] sm:min-h-[140px] p-4 rounded-2xl border transition-all duration-300 group relative"
                    :class="[
                        dayObj.day
                        ? 'bg-white dark:bg-slate-900 border-gray-100 dark:border-slate-800 hover:border-indigo-200 dark:hover:border-indigo-500/30'
                        : 'bg-transparent border-transparent pointer-events-none'
                    ]"
                >
                    <span v-if="dayObj.day" class="text-xs font-bold text-slate-400 dark:text-slate-500">{{ dayObj.day }}</span>

                    <!-- Trade Content -->
                    <div v-if="getEventForDate(dayObj.fullDate)" class="mt-auto pt-4 flex flex-col gap-1.5">
                        <div class="text-sm sm:text-base font-black tracking-tight"
                            :class="getEventForDate(dayObj.fullDate).extendedProps.pnl >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                        >
                            {{ getEventForDate(dayObj.fullDate).title }}
                        </div>
                        <div class="flex flex-wrap gap-1 items-center">
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest bg-gray-50 dark:bg-slate-800/50 px-1.5 py-0.5 rounded">
                                {{ getEventForDate(dayObj.fullDate).extendedProps.count }}T
                            </span>
                            <span class="text-[8px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/30 px-1 py-0.5 rounded">
                                {{ getEventForDate(dayObj.fullDate).extendedProps.win_count }}W
                            </span>
                            <span class="text-[8px] font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/30 px-1 py-0.5 rounded">
                                {{ getEventForDate(dayObj.fullDate).extendedProps.loss_count }}L
                            </span>
                        </div>
                        <div class="text-[8px] font-bold mt-1">
                            <span v-if="getEventForDate(dayObj.fullDate).extendedProps.has_daily_note" class="text-emerald-600 dark:text-emerald-400">
                                ✓ Reviewed
                            </span>
                            <span v-else class="text-amber-600 dark:text-amber-400">
                                ⚠ No Review
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Yearly View -->
        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 animate-in fade-in slide-in-from-bottom-4 duration-500">
            <div v-for="(monthName, mIdx) in monthsAbbr" :key="monthName"
                class="bg-white dark:bg-slate-900 rounded-[32px] border border-gray-100 dark:border-slate-800 p-6 hover:border-indigo-200 dark:hover:border-indigo-500/30 transition-all duration-300"
            >
                <div class="flex items-center justify-between mb-5">
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-widest">{{ monthName }}</h3>
                    <div class="w-1.5 h-1.5 rounded-full bg-gray-100 dark:bg-slate-800"></div>
                </div>

                <div class="grid grid-cols-7 gap-1.5 w-full">
                    <div v-for="(dayObj, dIdx) in getDaysInMonth(mIdx, currentYear)" :key="dIdx"
                        class="aspect-square flex items-center justify-center relative group rounded-lg transition-all duration-300"
                        :class="[
                            dayObj.day && getEventForDate(dayObj.fullDate)
                            ? (getEventForDate(dayObj.fullDate).extendedProps.pnl >= 0
                                ? 'bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-100/50 dark:border-emerald-500/20'
                                : 'bg-rose-50 dark:bg-rose-500/10 border border-rose-100/50 dark:border-rose-500/20')
                            : ''
                        ]"
                    >
                        <span class="text-[10px] font-bold"
                            :class="[
                                dayObj.day
                                ? (getEventForDate(dayObj.fullDate)
                                    ? (getEventForDate(dayObj.fullDate).extendedProps.pnl >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400')
                                    : 'text-gray-900 dark:text-slate-400')
                                : 'text-transparent'
                            ]"
                        >
                            {{ dayObj.day }}
                        </span>

                        <!-- Mini Indicator Dot -->
                        <div v-if="getEventForDate(dayObj.fullDate)"
                            class="absolute top-1 right-1 w-1 h-1 rounded-full"
                            :class="getEventForDate(dayObj.fullDate).extendedProps.pnl >= 0 ? 'bg-emerald-500' : 'bg-rose-500'"
                        ></div>

                        <!-- Timezone-aware tooltip -->
                        <PremiumTooltip
                            v-if="dayObj.day && getEventForDate(dayObj.fullDate)"
                            :title="formatDateLabel(dayObj.fullDate)"
                        >
                            <div class="flex flex-col gap-1.5">
                                <div class="flex justify-between items-center text-xs font-black">
                                    <span class="text-white">PNL</span>
                                    <span :class="getEventForDate(dayObj.fullDate).extendedProps.pnl >= 0 ? 'text-emerald-400' : 'text-rose-400'">
                                        {{ (getEventForDate(dayObj.fullDate).extendedProps.pnl >= 0 ? '+' : '') + getEventForDate(dayObj.fullDate).extendedProps.pnl.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}
                                        <span class="text-[9px] ml-0.5 opacity-60 uppercase">{{ currency }}</span>
                                    </span>
                                </div>
                                <div class="flex justify-between items-center text-[10px] font-bold text-slate-400">
                                    <span>TRADES</span>
                                    <span class="text-white">{{ getEventForDate(dayObj.fullDate).extendedProps.count }}</span>
                                </div>
                                <div class="flex justify-between items-center text-[10px] font-bold text-slate-400">
                                    <span>W / L</span>
                                    <span class="text-white">
                                        {{ getEventForDate(dayObj.fullDate).extendedProps.win_count }}W / {{ getEventForDate(dayObj.fullDate).extendedProps.loss_count }}L
                                    </span>
                                </div>
                                <div class="flex justify-between items-center text-[10px] font-bold text-slate-400">
                                    <span>DAILY REVIEW</span>
                                    <span :class="getEventForDate(dayObj.fullDate).extendedProps.has_daily_note ? 'text-emerald-400' : 'text-amber-400'">
                                        {{ getEventForDate(dayObj.fullDate).extendedProps.has_daily_note ? 'Completed' : 'Missing' }}
                                    </span>
                                </div>
                            </div>
                        </PremiumTooltip>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Table (Weekly or Monthly Info) -->
        <div class="mt-12">
            <Table :title="tableTitle" :data-query="statsData" :empty-title="'No stats available'" :empty-message="'Trade data will appear here once summarized.'">
                <template #header>
                    <th class="px-8 py-4">{{ labelColumnHeader }}</th>
                    <th class="px-6 py-4 text-center">Trades</th>
                    <th class="px-6 py-4 text-center">Win %</th>
                    <th class="px-6 py-4 text-right">Avg Gain</th>
                    <th class="px-6 py-4 text-right">Avg Loss</th>
                    <th class="px-6 py-4 text-right">Biggest Gain</th>
                    <th class="px-6 py-4 text-right">Biggest Loss</th>
                    <th class="px-6 py-4 text-right">PNL</th>
                </template>
                <template #row="{ item }">
                    <td class="px-8 py-4 font-bold"
                        :class="[
                            item.label === 'Total' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-700 dark:text-slate-300',
                            item.label === 'Average' ? 'italic' : ''
                        ]"
                    >
                        {{ item.label }}
                    </td>
                    <td class="px-6 py-4 text-center font-bold text-slate-500">{{ item.trades }}</td>
                    <td class="px-6 py-4 text-center font-black text-slate-900 dark:text-white">{{ item.win_rate }}</td>
                    <td class="px-6 py-4 text-right">
                        <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ item.avg_gain }}</span>
                        <span v-if="item.avg_gain !== '-'" class="ml-1 text-[10px] font-bold text-slate-400 uppercase">{{ currency }}</span>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <span class="font-bold text-rose-600 dark:text-rose-400">{{ item.avg_loss }}</span>
                        <span v-if="item.avg_loss !== '-'" class="ml-1 text-[10px] font-bold text-slate-400 uppercase">{{ currency }}</span>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <span class="font-bold text-emerald-500">{{ item.biggest_gain }}</span>
                        <span v-if="item.biggest_gain !== '-'" class="ml-1 text-[10px] font-bold text-slate-400 uppercase">{{ currency }}</span>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <span class="font-bold text-rose-500">{{ item.biggest_loss }}</span>
                        <span v-if="item.biggest_loss !== '-'" class="ml-1 text-[10px] font-bold text-slate-400 uppercase">{{ currency }}</span>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <span class="font-black" :class="parseFloat(item.pnl.replace(/,/g, '')) >= 0 ? 'text-emerald-600' : 'text-rose-600'">{{ item.pnl }}</span>
                        <span v-if="item.pnl !== '-'" class="ml-1 text-[10px] font-bold text-slate-400 uppercase">{{ currency }}</span>
                    </td>
                </template>
                <template #table-actions>
                    <!-- Hide default actions if not needed -->
                    <span></span>
                </template>
            </Table>
        </div>
    </div>
</template>

<style scoped>
/* Clean layout */
</style>
