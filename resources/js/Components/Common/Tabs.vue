<script setup>
/**
 * Komponen Navigasi Tab Global.
 * Digunakan untuk berpindah antar panel atau section dalam satu halaman.
 */
defineProps({
    modelValue: {
        type: String,
        required: true
    },
    tabs: {
        type: Array,
        required: true,
        // format: [{ id: 'overview', label: 'Overview', icon: Component }]
    }
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div role="tablist" class="flex items-center p-1.5 bg-gray-100/50 dark:bg-slate-900/50 rounded-2xl gap-1 overflow-x-auto scrollbar-hide" aria-label="Navigation tabs">
        <button
            v-for="tab in tabs"
            :key="tab.id"
            @click="$emit('update:modelValue', tab.id)"
            :class="[
                modelValue === tab.id 
                ? 'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 ring-1 ring-black/5 dark:ring-white/10' 
                : 'text-gray-500 dark:text-slate-500 hover:text-gray-900 dark:hover:text-white hover:bg-gray-200/50 dark:hover:bg-slate-800/50'
            ]"
            class="px-4 py-2.5 rounded-xl font-extrabold flex items-center gap-2.5 transition-all duration-300 text-[13px] whitespace-nowrap"
            :aria-selected="modelValue === tab.id"
            role="tab"
        >
            <!-- Render Lucide Icon Component (Jika ada) -->
            <component 
                v-if="tab.icon" 
                :is="tab.icon" 
                class="w-4 h-4" 
                :stroke-width="modelValue === tab.id ? 2.5 : 2"
            />
            
            <span>{{ tab.label }}</span>
        </button>
    </div>
</template>

<style scoped>
.scrollbar-hide::-webkit-scrollbar {
    display: none;
}
.scrollbar-hide {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
