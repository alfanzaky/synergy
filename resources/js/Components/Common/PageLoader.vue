<script setup>
import { TrendingUp } from 'lucide-vue-next';

defineProps({
    show: {
        type: Boolean,
        default: false
    }
});
</script>

<template>
    <Transition
        enter-active-class="transition duration-500 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-300 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div 
            v-if="show" 
            class="fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-gray-50/80 dark:bg-slate-950/80 backdrop-blur-md"
        >
            <div class="relative flex flex-col items-center">
                <!-- Outer Pulse Rings -->
                <div class="absolute inset-0 flex items-center justify-center">
                    <div class="w-24 h-24 bg-indigo-500/20 rounded-full animate-ping-slow"></div>
                </div>
                <div class="absolute inset-0 flex items-center justify-center">
                    <div class="w-32 h-32 border border-indigo-500/10 rounded-full animate-pulse-slow"></div>
                </div>

                <!-- Main Logo Container -->
                <div class="relative w-20 h-20 bg-indigo-600 rounded-2xl flex items-center justify-center shadow-2xl shadow-indigo-500/40 transform transition-transform animate-float">
                    <TrendingUp class="w-10 h-10 text-white" :stroke-width="2.5" />
                </div>

                <!-- Text Loading State -->
                <div class="mt-8 flex flex-col items-center">
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-[0.3em] ml-[0.3em]">
                        UltraTrader
                    </h3>
                    <div class="mt-3 flex gap-1.5">
                        <div class="w-1.5 h-1.5 bg-indigo-600 rounded-full animate-bounce [animation-delay:-0.3s]"></div>
                        <div class="w-1.5 h-1.5 bg-indigo-600 rounded-full animate-bounce [animation-delay:-0.15s]"></div>
                        <div class="w-1.5 h-1.5 bg-indigo-600 rounded-full animate-bounce"></div>
                    </div>
                </div>

                <!-- Pro Tip / Tagline -->
                <p class="absolute -bottom-24 w-64 text-center text-[10px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest leading-relaxed">
                    Analyzing Market Dynamics...
                </p>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
@keyframes ping-slow {
    0% { transform: scale(1); opacity: 0.8; }
    70%, 100% { transform: scale(2.5); opacity: 0; }
}
.animate-ping-slow {
    animation: ping-slow 2s cubic-bezier(0, 0, 0.2, 1) infinite;
}

@keyframes pulse-slow {
    0%, 100% { transform: scale(1); opacity: 0.3; }
    50% { transform: scale(1.1); opacity: 0.6; }
}
.animate-pulse-slow {
    animation: pulse-slow 3s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}
.animate-float {
    animation: float 3s ease-in-out infinite;
}
</style>
