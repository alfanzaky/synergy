<script setup>
import { Palette } from 'lucide-vue-next';
import { useUiPreferences } from '@/Composables/useUiPreferences';

const { isAppearancePanelOpen, toggleAppearancePanel } = useUiPreferences();
</script>

<template>
  <button
    type="button"
    class="fixed bottom-5 right-5 sm:bottom-6 sm:right-6 z-[850] inline-flex h-12 w-12 items-center justify-center rounded-full border border-slate-200/70 bg-white/90 text-slate-700 shadow-xl shadow-slate-900/10 backdrop-blur transition hover:-translate-y-0.5 hover:text-slate-950 dark:border-slate-700/70 dark:bg-slate-900/90 dark:text-slate-200 dark:shadow-black/30"
    :class="isAppearancePanelOpen ? 'bg-[var(--ut-accent-color)] text-white border-transparent hover:text-white dark:bg-[var(--ut-accent-color)] dark:hover:text-white' : ''"
    aria-label="Open appearance settings"
    @click="toggleAppearancePanel"
  >
    <Palette class="h-5 w-5" />
  </button>
</template>
