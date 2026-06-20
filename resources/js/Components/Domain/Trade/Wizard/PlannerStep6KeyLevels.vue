<script setup>
const props = defineProps({
    resistanceLevel: { type: [String, Number], default: '' },
    supportLevel:    { type: [String, Number], default: '' },
    supplyZone:      { type: [String, Number], default: '' },
    demandZone:      { type: [String, Number], default: '' },
    liquidityZone:   { type: [String, Number], default: '' },
    keyLevelsNote:   { type: String, default: '' },
});

const emit = defineEmits([
    'update:resistanceLevel',
    'update:supportLevel',
    'update:supplyZone',
    'update:demandZone',
    'update:liquidityZone',
    'update:keyLevelsNote',
]);

const levels = [
    {
        key:         'resistanceLevel',
        label:       'Resistance',
        placeholder: '4550.00',
        dotClass:    'bg-rose-500',
        labelClass:  'text-rose-600 dark:text-rose-400',
        cardActive:  'border-rose-200 bg-rose-50 dark:border-rose-900/40 dark:bg-rose-950/20',
        inputClass:  'focus:ring-rose-200 focus:border-rose-400 dark:focus:ring-rose-500/20 dark:focus:border-rose-500/40',
        event:       'update:resistanceLevel',
        description: 'Key resistance where price may reject',
    },
    {
        key:         'supportLevel',
        label:       'Support',
        placeholder: '4500.00',
        dotClass:    'bg-emerald-500',
        labelClass:  'text-emerald-600 dark:text-emerald-400',
        cardActive:  'border-emerald-200 bg-emerald-50 dark:border-emerald-900/40 dark:bg-emerald-950/20',
        inputClass:  'focus:ring-emerald-200 focus:border-emerald-400 dark:focus:ring-emerald-500/20 dark:focus:border-emerald-500/40',
        event:       'update:supportLevel',
        description: 'Key support where price may bounce',
    },
    {
        key:         'supplyZone',
        label:       'Supply Zone',
        placeholder: '4555.00',
        dotClass:    'bg-orange-500',
        labelClass:  'text-orange-600 dark:text-orange-400',
        cardActive:  'border-orange-200 bg-orange-50 dark:border-orange-900/40 dark:bg-orange-950/20',
        inputClass:  'focus:ring-orange-200 focus:border-orange-400 dark:focus:ring-orange-500/20 dark:focus:border-orange-500/40',
        event:       'update:supplyZone',
        description: 'Overhead supply area (sellers active)',
    },
    {
        key:         'demandZone',
        label:       'Demand Zone',
        placeholder: '4490.00',
        dotClass:    'bg-sky-500',
        labelClass:  'text-sky-600 dark:text-sky-400',
        cardActive:  'border-sky-200 bg-sky-50 dark:border-sky-900/40 dark:bg-sky-950/20',
        inputClass:  'focus:ring-sky-200 focus:border-sky-400 dark:focus:ring-sky-500/20 dark:focus:border-sky-500/40',
        event:       'update:demandZone',
        description: 'Demand area below (buyers active)',
    },
    {
        key:         'liquidityZone',
        label:       'Liquidity',
        placeholder: '4480.00',
        dotClass:    'bg-violet-500',
        labelClass:  'text-violet-600 dark:text-violet-400',
        cardActive:  'border-violet-200 bg-violet-50 dark:border-violet-900/40 dark:bg-violet-950/20',
        inputClass:  'focus:ring-violet-200 focus:border-violet-400 dark:focus:ring-violet-500/20 dark:focus:border-violet-500/40',
        event:       'update:liquidityZone',
        description: 'Liquidity pool / stop-hunt zone',
    },
];

const getValue = (key) => props[key];
</script>

<template>
    <div class="space-y-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <div
                v-for="level in levels"
                :key="level.key"
                class="rounded-2xl border p-4 transition-all"
                :class="getValue(level.key) ? level.cardActive : 'border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800/30'"
            >
                <div class="mb-2 flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full" :class="level.dotClass" />
                    <span class="text-xs font-black" :class="getValue(level.key) ? level.labelClass : 'text-slate-500 dark:text-slate-400'">
                        {{ level.label }}
                    </span>
                </div>
                <input
                    type="text"
                    inputmode="decimal"
                    step="any"
                    :value="getValue(level.key)"
                    @input="emit(level.event, $event.target.value)"
                    :placeholder="level.placeholder"
                    class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 font-mono text-sm font-bold text-slate-950 placeholder-slate-300 transition focus:outline-none focus:ring-2 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:placeholder-slate-700"
                    :class="level.inputClass"
                />
                <p class="mt-1.5 text-[10px] text-slate-400 dark:text-slate-600">{{ level.description }}</p>
            </div>
        </div>

        <!-- Notes -->
        <div class="flex flex-col gap-1.5">
            <label class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">
                Level Notes <span class="font-normal normal-case text-slate-400 dark:text-slate-600">(optional)</span>
            </label>
            <textarea
                :value="keyLevelsNote"
                @input="emit('update:keyLevelsNote', $event.target.value)"
                rows="2"
                placeholder="Additional context about these levels..."
                class="resize-y rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm leading-6 text-slate-700 placeholder-slate-300 transition focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300 dark:placeholder-slate-700 dark:focus:ring-indigo-500/20"
            />
        </div>

        <p class="text-center text-[10px] text-slate-300 dark:text-slate-700">
            🔗 Chart integration coming soon — levels will be marked automatically
        </p>
    </div>
</template>
