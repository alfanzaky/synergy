<script setup>
defineProps({
    modeCards: { type: Array, required: true },
    activeMode: { type: String, required: true },
    liveSyncUrl: String,
});

const emit = defineEmits(['update:activeMode']);
</script>

<template>
    <section class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <button
            v-for="mode in modeCards"
            :key="mode.id"
            type="button"
            class="rounded-2xl border p-5 text-left transition-all"
            :class="activeMode === mode.id
                ? 'border-indigo-300 bg-indigo-50 shadow-sm dark:border-indigo-500/40 dark:bg-indigo-500/10'
                : 'border-slate-200 bg-white hover:border-slate-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700'"
            @click="emit('update:activeMode', mode.id)"
        >
            <div class="flex items-start gap-4">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white text-indigo-600 dark:bg-slate-950 dark:text-indigo-300">
                    <component :is="mode.icon" class="h-5 w-5" />
                </div>
                <div>
                    <p class="text-base font-black text-slate-950 dark:text-white">{{ mode.title }}</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ mode.description }}</p>
                    <p class="mt-3 text-[10px] font-black uppercase tracking-widest text-slate-400">{{ mode.endpointLabel }}</p>
                    <p class="mt-1 break-all font-mono text-xs font-semibold text-slate-700 dark:text-slate-300">
                        {{ liveSyncUrl }}
                    </p>
                </div>
            </div>
        </button>
    </section>
</template>
