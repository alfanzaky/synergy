<script setup>
import { ref, watch } from 'vue';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import { Loader2, Save, ShieldCheck, SlidersHorizontal } from 'lucide-vue-next';

const props = defineProps({
    profile: {
        type: Object,
        required: true,
    },
    isUpdating: {
        type: Boolean,
        default: false,
    },
    errors: {
        type: Object,
        default: () => ({}),
    },
});

const emit = defineEmits(['update-profile']);

const form = ref({
    risk_per_trade_percent: '',
    max_daily_loss_percent: '',
    max_weekly_loss_percent: '',
    max_open_risk_percent: '',
    max_trades_per_day: '',
    min_risk_reward_ratio: '',
    require_stop_loss: true,
    cooldown_after_losses: '',
});

const fields = [
    {
        key: 'risk_per_trade_percent',
        label: 'Risk per trade',
        suffix: '%',
        step: '0.01',
        min: '0.01',
        max: '10',
    },
    {
        key: 'max_daily_loss_percent',
        label: 'Max daily loss',
        suffix: '%',
        step: '0.01',
        min: '0.01',
        max: '50',
    },
    {
        key: 'max_weekly_loss_percent',
        label: 'Max weekly loss',
        suffix: '%',
        step: '0.01',
        min: '0.01',
        max: '80',
    },
    {
        key: 'max_open_risk_percent',
        label: 'Max open risk',
        suffix: '%',
        step: '0.01',
        min: '0.01',
        max: '100',
    },
    {
        key: 'max_trades_per_day',
        label: 'Max trades per day',
        suffix: 'trades',
        step: '1',
        min: '1',
        max: '100',
    },
    {
        key: 'min_risk_reward_ratio',
        label: 'Minimum R:R',
        suffix: 'R',
        step: '0.1',
        min: '0',
        max: '20',
    },
    {
        key: 'cooldown_after_losses',
        label: 'Cooldown after losses',
        suffix: 'losses',
        step: '1',
        min: '0',
        max: '20',
    },
];

watch(() => props.profile, (newProfile) => {
    if (!newProfile) {
        return;
    }

    form.value = {
        risk_per_trade_percent: newProfile.risk_per_trade_percent ?? '',
        max_daily_loss_percent: newProfile.max_daily_loss_percent ?? '',
        max_weekly_loss_percent: newProfile.max_weekly_loss_percent ?? '',
        max_open_risk_percent: newProfile.max_open_risk_percent ?? '',
        max_trades_per_day: newProfile.max_trades_per_day ?? '',
        min_risk_reward_ratio: newProfile.min_risk_reward_ratio ?? '',
        require_stop_loss: Boolean(newProfile.require_stop_loss),
        cooldown_after_losses: newProfile.cooldown_after_losses ?? '',
    };
}, { immediate: true, deep: true });

const fieldError = (key) => {
    const value = props.errors?.[key];

    if (Array.isArray(value)) {
        return value[0];
    }

    return value || '';
};

const submit = () => {
    emit('update-profile', { ...form.value });
};
</script>

<template>
    <section class="rounded-3xl border border-slate-100 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-4 border-b border-slate-100 pb-5 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 dark:text-slate-500">
                    Rule Editor
                </p>
                <h2 class="mt-2 text-lg font-black text-slate-900 dark:text-white">
                    Portfolio risk profile
                </h2>
            </div>

            <div class="inline-flex w-fit items-center gap-2 rounded-2xl bg-slate-100 px-3 py-2 text-[10px] font-black uppercase tracking-widest text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                <SlidersHorizontal class="h-3.5 w-3.5" :stroke-width="2.5" />
                Account rules
            </div>
        </div>

        <form class="mt-6 space-y-6" @submit.prevent="submit">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                <label
                    v-for="field in fields"
                    :key="field.key"
                    class="block"
                >
                    <span class="text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400">
                        {{ field.label }}
                    </span>
                    <div class="mt-2 flex overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950">
                        <input
                            v-model="form[field.key]"
                            type="text"
                            :inputmode="field.step === '1' ? 'numeric' : 'decimal'"
                            :step="field.step"
                            :min="field.min"
                            :max="field.max"
                            class="h-12 min-w-0 flex-1 border-0 bg-transparent px-4 text-sm font-bold text-slate-900 placeholder:text-slate-300 focus:ring-0 dark:text-white"
                        />
                        <span class="flex items-center border-l border-slate-200 px-3 text-[11px] font-black uppercase tracking-widest text-slate-400 dark:border-slate-700 dark:text-slate-500">
                            {{ field.suffix }}
                        </span>
                    </div>
                    <span v-if="fieldError(field.key)" class="mt-1 block text-xs font-semibold text-rose-600 dark:text-rose-300">
                        {{ fieldError(field.key) }}
                    </span>
                </label>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                <label class="flex cursor-pointer items-start justify-between gap-4">
                    <span>
                        <span class="flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white">
                            <ShieldCheck class="h-4 w-4 text-indigo-500" :stroke-width="2.5" />
                            Require stop loss in plans
                        </span>
                        <span class="mt-1 block text-xs font-semibold leading-5 text-slate-500 dark:text-slate-400">
                            Trade Planner should treat plans without stop loss as invalid risk planning.
                        </span>
                    </span>

                    <input
                        v-model="form.require_stop_loss"
                        type="checkbox"
                        class="mt-1 h-5 w-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900"
                    />
                </label>
            </div>

            <div class="flex justify-end border-t border-slate-100 pt-5 dark:border-slate-800">
                <PrimaryButton
                    type="submit"
                    size="lg"
                    :loading="isUpdating"
                    :disabled="isUpdating"
                >
                    <Loader2 v-if="isUpdating" class="h-4 w-4 animate-spin" />
                    <Save v-else class="h-4 w-4" />
                    {{ isUpdating ? 'Saving...' : 'Save Rules' }}
                </PrimaryButton>
            </div>
        </form>
    </section>
</template>
