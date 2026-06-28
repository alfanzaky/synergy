<script setup>
import { computed } from 'vue';
import { VueDatePicker } from '@vuepic/vue-datepicker';
import '@vuepic/vue-datepicker/dist/main.css';
import { useDarkMode } from '@/Composables/useDarkMode';

const props = defineProps({
    modelValue: {
        type: [String, Date, Number, Array, Object],
        default: null
    },
    type: {
        type: String,
        default: 'date' // 'date' or 'datetime-local'
    },
    disabled: {
        type: Boolean,
        default: false
    },
    error: {
        type: Boolean,
        default: false
    },
    placeholder: {
        type: String,
        default: 'Select date'
    },
    id: {
        type: String,
        default: null
    }
});

const emit = defineEmits(['update:modelValue']);
const { isDark } = useDarkMode();

const enableTime = computed(() => props.type === 'datetime-local');
const format = computed(() => enableTime.value ? 'yyyy-MM-dd HH:mm' : 'yyyy-MM-dd');

const updateValue = (value) => {
    emit('update:modelValue', value);
};
</script>

<template>
    <VueDatePicker
        :model-value="modelValue"
        @update:model-value="updateValue"
        :enable-time-picker="enableTime"
        :dark="isDark"
        :disabled="disabled"
        :format="format"
        :placeholder="placeholder"
        :auto-apply="!enableTime"
        :uid="id"
        model-type="format"
        class="custom-datepicker"
        :class="{ 'has-error': error }"
    >
        <!-- Custom Input Slot to match FormInput styling perfectly -->
        <template #dp-input="{ value, onInput, onEnter, onTab, onClear, onBlur, onKeypress, onPaste, isMenuOpen }">
            <input 
                :id="id"
                type="text" 
                :value="value"
                readonly
                :disabled="disabled"
                :placeholder="placeholder"
                class="block w-full rounded-2xl border-none bg-gray-50 px-4 h-14 font-bold text-gray-900 transition-all placeholder-gray-400 focus:ring-2 focus:ring-indigo-100 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-slate-800 dark:text-white dark:placeholder-slate-600 dark:focus:ring-indigo-500/20"
                :class="[
                    error ? 'ring-2 ring-rose-400/40 dark:ring-rose-500/30' : '',
                    isMenuOpen ? 'ring-2 ring-indigo-100 dark:ring-indigo-500/20' : ''
                ]"
            />
        </template>
    </VueDatePicker>
</template>

<style>
/* 
 * Synergy Custom Theme for VueDatePicker
 * This overrides the default variables to match the glassmorphism and accent aesthetic.
 */
:root {
    /* Light Theme Overrides */
    --dp-font-family: var(--ut-font-family);
    --dp-border-radius: var(--ut-control-radius); 
    --dp-cell-border-radius: 8px;
    
    --dp-background-color: #ffffff;
    --dp-text-color: #111827;
    --dp-hover-color: #f3f4f6;
    --dp-hover-text-color: #111827;
    --dp-hover-icon-color: #4b5563;
    --dp-primary-color: var(--ut-accent-color);
    --dp-primary-disabled-color: var(--ut-accent-soft);
    --dp-primary-text-color: #ffffff;
    --dp-secondary-color: #6b7280;
    --dp-border-color: #e5e7eb;
    --dp-menu-border-color: #f3f4f6;
    --dp-border-color-hover: #d1d5db;
    --dp-disabled-color: #f9fafb;
    --dp-scroll-bar-background: #f3f4f6;
    --dp-scroll-bar-color: #d1d5db;
    --dp-success-color: #10b981;
    --dp-success-color-disabled: #6ee7b7;
    --dp-icon-color: #6b7280;
    --dp-danger-color: #f43f5e;
    --dp-marker-color: #f43f5e;
    --dp-tooltip-color: #f9fafb;
}

.dp__theme_dark {
    /* Dark Theme Overrides */
    --dp-background-color: #0f172a; /* slate-900 */
    --dp-text-color: #ffffff;
    --dp-hover-color: #1e293b; /* slate-800 */
    --dp-hover-text-color: #ffffff;
    --dp-hover-icon-color: #cbd5e1;
    --dp-primary-color: var(--ut-accent-color);
    --dp-primary-disabled-color: var(--ut-accent-soft);
    --dp-primary-text-color: #ffffff;
    --dp-secondary-color: #94a3b8;
    --dp-border-color: #1e293b;
    --dp-menu-border-color: #1e293b;
    --dp-border-color-hover: #334155;
    --dp-disabled-color: #020617; /* slate-950 */
    --dp-scroll-bar-background: #1e293b;
    --dp-scroll-bar-color: #475569;
    --dp-success-color: #10b981;
    --dp-success-color-disabled: #064e3b;
    --dp-icon-color: #94a3b8;
    --dp-danger-color: #f43f5e;
    --dp-marker-color: #f43f5e;
    --dp-tooltip-color: #020617;
}

/* Custom Tweaks for beautiful UI */
.custom-datepicker .dp__menu {
    border-radius: 1.5rem !important; /* Match Form rounded-3xl / 2xl */
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important;
    border: 1px solid var(--dp-menu-border-color) !important;
    padding: 0.5rem;
    font-weight: 600;
}

.custom-datepicker .dp__action_buttons {
    padding: 0.5rem;
    gap: 0.5rem;
}

.custom-datepicker .dp__action_button {
    border-radius: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    font-size: 0.75rem;
}

.custom-datepicker .dp__action_select {
    background-color: var(--dp-primary-color);
}
</style>
