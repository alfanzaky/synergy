<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const props = defineProps({
    as: {
        type: [String, Object],
        default: null,
    },
    href: {
        type: String,
        default: null,
    },
    type: {
        type: String,
        default: 'submit',
    },
    variant: {
        type: String,
        default: 'primary',
        validator: (v) => ['primary', 'secondary', 'danger', 'success', 'warning', 'outline', 'ghost', 'none'].includes(v),
    },
    size: {
        type: String,
        default: 'md',
        validator: (v) => ['xs', 'sm', 'md', 'lg', 'icon'].includes(v),
    },
    loading: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const isLink = computed(() => props.href !== null);

const componentToRender = computed(() => {
    if (props.as) return props.as;
    if (isLink.value) {
        if (props.href.startsWith('http') || props.href.startsWith('mailto')) {
            return 'a';
        }
        return Link;
    }
    return 'button';
});

const baseClasses = 'inline-flex items-center justify-center font-bold transition-all duration-200 focus:outline-none focus:ring-2 disabled:opacity-60 disabled:cursor-not-allowed';

const variantClasses = computed(() => {
    switch (props.variant) {
        case 'primary':
            return 'bg-indigo-600 text-white hover:bg-indigo-700 focus:ring-indigo-500/50 shadow-sm';
        case 'secondary':
            return 'bg-slate-100 text-slate-700 hover:bg-slate-200 focus:ring-slate-500/50 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 shadow-sm';
        case 'danger':
            return 'bg-rose-600 text-white hover:bg-rose-700 focus:ring-rose-500/50 shadow-sm';
        case 'success':
            return 'bg-emerald-600 text-white hover:bg-emerald-700 focus:ring-emerald-500/50 shadow-sm';
        case 'warning':
            return 'bg-amber-500 text-white hover:bg-amber-600 focus:ring-amber-500/50 shadow-sm';
        case 'outline':
            return 'border border-gray-200/80 bg-white/90 text-slate-700 hover:bg-slate-50 hover:text-indigo-600 focus:ring-slate-500/50 dark:border-slate-800 dark:bg-slate-900/90 dark:text-slate-400 dark:hover:bg-slate-800 shadow-sm backdrop-blur-xl';
        case 'ghost':
            return 'bg-transparent text-slate-500 hover:bg-slate-100 hover:text-slate-900 focus:ring-slate-500/50 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white';
        case 'none':
            return '';
        default:
            return '';
    }
});

const sizeClasses = computed(() => {
    switch (props.size) {
        case 'xs':
            return 'px-3 py-1.5 text-[10px] uppercase tracking-widest rounded-lg gap-1.5';
        case 'sm':
            return 'px-3 py-1.5 text-xs rounded-xl gap-1.5';
        case 'md':
            return 'px-4 py-2 text-xs rounded-xl gap-2';
        case 'lg':
            return 'px-6 py-3 text-sm rounded-2xl gap-2';
        case 'icon':
            return 'p-2 rounded-xl flex items-center justify-center';
        default:
            return '';
    }
});

const isInteractiveDisabled = computed(() => props.disabled || props.loading);
</script>

<template>
    <component
        :is="componentToRender"
        :href="isLink && !isInteractiveDisabled ? href : undefined"
        :type="!isLink ? type : undefined"
        :disabled="isInteractiveDisabled"
        :class="[baseClasses, variantClasses, sizeClasses]"
    >
        <LoaderCircle v-if="loading" class="h-4 w-4 animate-spin shrink-0" />
        <slot />
    </component>
</template>
