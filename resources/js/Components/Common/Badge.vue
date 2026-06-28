<script setup>
import { computed } from 'vue';

const props = defineProps({
    /**
     * The color variant of the badge.
     * Options: primary, accent, success, danger, warning, info, secondary
     */
    variant: {
        type: String,
        default: 'secondary',
    },
    /**
     * The size of the badge.
     * Options: xs, sm, md, lg
     */
    size: {
        type: String,
        default: 'sm',
    },
    /**
     * The visual appearance style.
     * Options: soft (glassmorphic/tinted), solid (filled), outline (bordered)
     */
    appearance: {
        type: String,
        default: 'soft',
    },
    /**
     * Show a status dot inside the badge.
     */
    dot: {
        type: Boolean,
        default: false,
    },
    /**
     * Make the status dot pulse (requires `dot: true`).
     */
    pulsing: {
        type: Boolean,
        default: false,
    },
});

const baseClasses = 'inline-flex items-center justify-center font-bold tracking-widest uppercase transition-all duration-200 whitespace-nowrap';

const sizeClasses = {
    xs: 'px-1.5 py-0.5 text-[0.625rem] rounded-md gap-1',
    sm: 'px-2.5 py-0.5 text-2xs rounded-lg gap-1.5',
    md: 'px-3 py-1 text-xs rounded-xl gap-2',
    lg: 'px-4 py-1.5 text-sm rounded-xl gap-2',
};

const appearanceClasses = {
    soft: {
        primary: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-400 border border-indigo-200/50 dark:border-indigo-500/20',
        accent: 'bg-[var(--ut-accent-soft)] text-[var(--ut-accent-color)] border border-[var(--ut-accent-color)]/20',
        success: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 border border-emerald-200/50 dark:border-emerald-500/20',
        danger: 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400 border border-rose-200/50 dark:border-rose-500/20',
        warning: 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400 border border-amber-200/50 dark:border-amber-500/20',
        info: 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-400 border border-sky-200/50 dark:border-sky-500/20',
        secondary: 'bg-slate-100 text-slate-700 dark:bg-slate-800/60 dark:text-slate-300 border border-slate-200 dark:border-slate-700',
    },
    solid: {
        primary: 'bg-indigo-600 text-white dark:bg-indigo-500 border border-transparent shadow-sm',
        accent: 'bg-[var(--ut-accent-color)] text-white border border-transparent shadow-sm',
        success: 'bg-emerald-600 text-white dark:bg-emerald-500 border border-transparent shadow-sm',
        danger: 'bg-rose-600 text-white dark:bg-rose-500 border border-transparent shadow-sm',
        warning: 'bg-amber-500 text-amber-950 border border-transparent shadow-sm',
        info: 'bg-sky-500 text-white dark:bg-sky-400 border border-transparent shadow-sm',
        secondary: 'bg-slate-700 text-white dark:bg-slate-600 border border-transparent shadow-sm',
    },
    outline: {
        primary: 'bg-transparent text-indigo-600 dark:text-indigo-400 border border-indigo-300 dark:border-indigo-600',
        accent: 'bg-transparent text-[var(--ut-accent-color)] border border-[var(--ut-accent-color)]',
        success: 'bg-transparent text-emerald-600 dark:text-emerald-400 border border-emerald-300 dark:border-emerald-600',
        danger: 'bg-transparent text-rose-600 dark:text-rose-400 border border-rose-300 dark:border-rose-600',
        warning: 'bg-transparent text-amber-600 dark:text-amber-400 border border-amber-300 dark:border-amber-600',
        info: 'bg-transparent text-sky-600 dark:text-sky-400 border border-sky-300 dark:border-sky-600',
        secondary: 'bg-transparent text-slate-600 dark:text-slate-400 border border-slate-300 dark:border-slate-600',
    },
};

const dotColor = {
    primary: 'bg-indigo-500',
    accent: 'bg-[var(--ut-accent-color)]',
    success: 'bg-emerald-500',
    danger: 'bg-rose-500',
    warning: 'bg-amber-500',
    info: 'bg-sky-500',
    secondary: 'bg-slate-500',
};

const computedClass = computed(() => {
    return [
        baseClasses,
        sizeClasses[props.size] || sizeClasses.sm,
        appearanceClasses[props.appearance]?.[props.variant] || appearanceClasses.soft.secondary,
    ].join(' ');
});

const dotClass = computed(() => {
    // If it's a solid appearance, the dot might need to be white for contrast
    if (props.appearance === 'solid') {
        return 'bg-white/80';
    }
    return dotColor[props.variant] || dotColor.secondary;
});
</script>

<template>
    <span :class="computedClass">
        <!-- Status Dot -->
        <span v-if="dot" class="relative flex" :class="[size === 'xs' ? 'h-1 w-1' : 'h-1.5 w-1.5']">
            <span 
                v-if="pulsing" 
                :class="dotClass" 
                class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-75"
            ></span>
            <span 
                :class="dotClass" 
                class="relative inline-flex rounded-full w-full h-full"
            ></span>
        </span>
        
        <!-- Badge Content -->
        <slot />
    </span>
</template>
