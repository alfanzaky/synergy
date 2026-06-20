<script setup>
import { computed } from 'vue';

const props = defineProps({
    modelValue: { type: Object, default: () => ({ selected: [], custom: '' }) },
});

const emit = defineEmits(['update:modelValue']);

const triggers = [
    { value: 'candle_close',    label: 'Candle Close' },
    { value: 'breakout',        label: 'Breakout' },
    { value: 'retest_success',  label: 'Retest Success' },
    { value: 'retest_fail',     label: 'Retest Fail' },
    { value: 'rejection',       label: 'Rejection' },
    { value: 'engulfing',       label: 'Engulfing' },
    { value: 'bos_m15',         label: 'BOS M15' },
    { value: 'choch_m15',       label: 'CHOCH M15' },
    { value: 'volume_increase', label: 'Volume Increase' },
    { value: 'session_open',    label: 'Session Open' },
    { value: 'custom',          label: 'Custom…' },
];

const selected = computed(() => props.modelValue?.selected ?? []);
const custom   = computed(() => props.modelValue?.custom   ?? '');

const toggle = (value) => {
    const current = [...selected.value];
    const idx = current.indexOf(value);
    if (idx === -1) current.push(value); else current.splice(idx, 1);
    emit('update:modelValue', { selected: current, custom: custom.value });
};

const setCustom = (text) => {
    emit('update:modelValue', { selected: selected.value, custom: text });
};

const showCustom = computed(() => selected.value.includes('custom'));
</script>

<template>
    <div class="space-y-5">
        <!-- Reminder -->
        <div class="rounded-2xl border border-indigo-200 bg-indigo-50 px-4 py-3 dark:border-indigo-500/20 dark:bg-indigo-500/5">
            <p class="text-sm font-black text-indigo-700 dark:text-indigo-300">I will only enter if…</p>
            <p class="mt-0.5 text-xs leading-5 text-indigo-600 dark:text-indigo-400/60">Be specific. The more precise the trigger, the better your discipline.</p>
        </div>

        <!-- Checklist -->
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
            <button
                v-for="trigger in triggers"
                :key="trigger.value"
                type="button"
                @click="toggle(trigger.value)"
                class="flex items-center gap-2.5 rounded-xl border px-3 py-2.5 text-left text-xs font-bold transition-all"
                :class="selected.includes(trigger.value)
                    ? 'border-indigo-400 bg-indigo-50 text-indigo-700 dark:border-indigo-500 dark:bg-indigo-500/10 dark:text-indigo-300'
                    : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300 hover:bg-white dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:hover:border-slate-600 dark:hover:text-slate-200'"
            >
                <span
                    class="flex h-4 w-4 shrink-0 items-center justify-center rounded border text-[8px] transition-all"
                    :class="selected.includes(trigger.value)
                        ? 'border-indigo-500 bg-indigo-600 text-white'
                        : 'border-slate-300 bg-white dark:border-slate-600 dark:bg-slate-700'"
                >
                    <svg v-if="selected.includes(trigger.value)" viewBox="0 0 12 12" class="h-2.5 w-2.5" fill="none">
                        <path d="M2 6l3 3 5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                {{ trigger.label }}
            </button>
        </div>

        <!-- Custom textarea -->
        <Transition name="slide">
            <div v-if="showCustom" class="flex flex-col gap-1.5">
                <label class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">Describe your custom trigger</label>
                <textarea
                    :value="custom"
                    @input="setCustom($event.target.value)"
                    rows="3"
                    placeholder='Example: "If 4550 cannot break for 2 hours, I will sell."'
                    class="resize-y rounded-2xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm leading-6 text-indigo-700 placeholder-indigo-300 transition focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-200 dark:border-indigo-500/30 dark:bg-indigo-500/5 dark:text-indigo-200 dark:placeholder-indigo-900 dark:focus:ring-indigo-500/20"
                />
            </div>
        </Transition>

        <!-- No trigger empty state -->
        <Transition name="fade">
            <div v-if="selected.length === 0" class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-3 text-center dark:border-slate-700 dark:bg-slate-800/30">
                <p class="text-xs text-slate-400 dark:text-slate-600">No trigger selected. You will need at least one to proceed.</p>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.fade-enter-active,  .fade-leave-active  { transition: opacity 0.2s; }
.fade-enter-from,    .fade-leave-to      { opacity: 0; }
.slide-enter-active, .slide-leave-active { transition: opacity 0.25s, transform 0.25s; }
.slide-enter-from,   .slide-leave-to     { opacity: 0; transform: translateY(-8px); }
</style>
