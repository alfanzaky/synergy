<script setup>
defineProps({
    title: {
        type: String,
        default: ''
    },
    minWidth: {
        type: String,
        default: '160px'
    }
});
</script>

<template>
    <div class="absolute bottom-full mb-3 left-1/2 -translate-x-1/2 invisible group-hover:visible opacity-0 group-hover:opacity-100 transition-all duration-300 z-50 pointer-events-none scale-95 group-hover:scale-100">
        <div class="bg-slate-900/90 dark:bg-slate-800/95 backdrop-blur-md border border-slate-700/50 rounded-2xl p-4 shadow-2xl" :style="{ minWidth }">
            <!-- Header Slot / Title -->
            <div v-if="title || $slots.header" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 pb-2 border-b border-white/5 text-center">
                <slot name="header">
                    {{ title }}
                </slot>
            </div>
            
            <!-- Default Content Slot -->
            <slot></slot>

            <!-- Arrow Indicator -->
            <div class="absolute top-full left-1/2 -translate-x-1/2 border-8 border-transparent border-t-slate-900/90 dark:border-t-slate-800/95"></div>
        </div>
    </div>
</template>
