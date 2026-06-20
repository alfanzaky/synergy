<script setup>
import { Search } from 'lucide-vue-next';

/**
 * Komponen Empty State Global.
 * Menampilkan ilustrasi artistik, judul, dan pesan instruksi menggunakan Lucide.
 */
defineProps({
    title: {
        type: String,
        default: 'No data found'
    },
    message: {
        type: String,
        default: 'Try adjusting your filters or adding new content.'
    },
    showAction: {
        type: Boolean,
        default: false
    }
});

defineEmits(['action']);
</script>

<template>
    <div class="flex flex-col items-center justify-center py-32 text-center">
        <!-- Lucide Illustration -->
        <div class="relative mb-8 transform hover:scale-105 transition-transform duration-500 cursor-default">
            <div class="w-32 h-32 bg-indigo-50 dark:bg-indigo-900/20 rounded-full flex items-center justify-center relative">
                <div class="absolute inset-0 bg-indigo-100 dark:bg-indigo-800 rounded-full animate-ping opacity-20"></div>
                <Search class="w-12 h-12 text-indigo-500 dark:text-indigo-400 relative z-10" :stroke-width="1.5" />
            </div>
            
            <!-- Small floating indicator circles -->
            <div class="absolute -top-2 -right-2 w-4 h-4 bg-rose-400 rounded-full border-2 border-white dark:border-slate-900 shadow-sm"></div>
            <div class="absolute -bottom-1 -left-2 w-3 h-3 bg-emerald-400 rounded-full border-2 border-white dark:border-slate-900 shadow-sm"></div>
        </div>
        
        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-3 tracking-tight antialiased">{{ title }}</h3>
        <p class="text-[11px] text-gray-400 dark:text-slate-500 font-extrabold mb-10 max-w-xs mx-auto antialiased uppercase tracking-widest leading-loose">
            {{ message }}
        </p>
        
        <slot v-if="showAction" name="action">
            <button 
                @click="$emit('action')"
                class="h-14 px-12 bg-indigo-600 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl hover:bg-indigo-700 transition-all active:scale-95"
            >
                Add Content
            </button>
        </slot>
    </div>
</template>
