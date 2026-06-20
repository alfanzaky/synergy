<script setup>
import { onMounted, onUnmounted } from 'vue';
import { X, RotateCcw } from 'lucide-vue-next';
import { useUiPreferences } from '@/Composables/useUiPreferences';

const {
  preferences,
  isAppearancePanelOpen,
  fontOptions,
  textScaleOptions,
  accentOptions,
  densityOptions,
  radiusOptions,
  setPreference,
  resetUiPreferences,
  closeAppearancePanel
} = useUiPreferences();

const handleKeydown = (e) => {
  if (e.key === 'Escape' && isAppearancePanelOpen.value) {
    closeAppearancePanel();
  }
};

onMounted(() => {
  window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
  <Transition
    enter-active-class="transition-opacity duration-300"
    enter-from-class="opacity-0"
    enter-to-class="opacity-100"
    leave-active-class="transition-opacity duration-300"
    leave-from-class="opacity-100"
    leave-to-class="opacity-0"
  >
    <div
      v-if="isAppearancePanelOpen"
      class="fixed inset-0 z-[890] bg-slate-900/20 backdrop-blur-sm"
      @click="closeAppearancePanel"
    ></div>
  </Transition>

  <Transition
    enter-active-class="transition-transform duration-300 ease-out"
    enter-from-class="translate-x-full"
    enter-to-class="translate-x-0"
    leave-active-class="transition-transform duration-300 ease-in"
    leave-from-class="translate-x-0"
    leave-to-class="translate-x-full"
  >
    <div
      v-if="isAppearancePanelOpen"
      class="fixed inset-y-0 right-0 z-[900] flex w-full max-w-sm flex-col border-l border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900 sm:max-w-md"
    >
      <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5 dark:border-slate-800">
        <div>
          <h2 class="text-lg font-bold text-slate-900 dark:text-white">Appearance</h2>
          <p class="text-sm text-slate-500 dark:text-slate-400">Customize how Synergy looks.</p>
        </div>
        <button
          type="button"
          @click="closeAppearancePanel"
          class="rounded-full p-2 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200"
          aria-label="Close appearance settings"
        >
          <X class="h-5 w-5" />
        </button>
      </div>

      <div class="custom-scrollbar flex-1 space-y-8 overflow-y-auto p-6">
        <section class="space-y-3">
          <label class="block text-sm font-semibold text-slate-900 dark:text-white">Font Family</label>
          <div class="grid grid-cols-2 gap-2">
            <button
              v-for="font in fontOptions"
              :key="font.value"
              type="button"
              @click="setPreference('fontFamily', font.value)"
              class="rounded-lg border px-3 py-2 text-center text-sm font-medium transition-colors"
              :class="preferences.fontFamily === font.value
                ? 'border-[var(--ut-accent-color)] bg-[var(--ut-accent-soft)] text-[var(--ut-accent-color)]'
                : 'border-slate-200 text-slate-600 hover:border-slate-300 dark:border-slate-700 dark:text-slate-400 dark:hover:border-slate-600'"
              :style="{ fontFamily: font.css }"
            >
              {{ font.label }}
            </button>
          </div>
        </section>

        <section class="space-y-3">
          <div class="flex items-end justify-between gap-4">
            <div>
              <label class="block text-sm font-semibold text-slate-900 dark:text-white">Font Size</label>
              <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Adjust the whole interface scale.</p>
            </div>
            <span class="rounded-full bg-[var(--ut-accent-soft)] px-2.5 py-1 text-xs font-semibold text-[var(--ut-accent-color)]">
              {{ textScaleOptions.find((size) => size.value === preferences.textScale)?.name || 'Small' }}
            </span>
          </div>

          <div class="grid grid-cols-5 gap-2">
            <button
              v-for="size in textScaleOptions"
              :key="size.value"
              type="button"
              @click="setPreference('textScale', size.value)"
              class="flex min-h-16 flex-col items-center justify-center rounded-xl border px-2 py-2 transition-all"
              :class="preferences.textScale === size.value
                ? 'border-[var(--ut-accent-color)] bg-[var(--ut-accent-soft)] text-[var(--ut-accent-color)] shadow-sm'
                : 'border-slate-200 text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:border-slate-700 dark:text-slate-400 dark:hover:border-slate-600 dark:hover:text-slate-300'"
            >
              <span class="font-bold leading-none" :class="size.previewClass">Aa</span>
              <span class="mt-1 text-[10px] font-semibold uppercase tracking-wide">{{ size.label }}</span>
            </button>
          </div>
        </section>

        <section class="space-y-3">
          <label class="block text-sm font-semibold text-slate-900 dark:text-white">Accent Color</label>
          <div class="flex flex-wrap gap-3">
            <button
              v-for="color in accentOptions"
              :key="color.value"
              type="button"
              @click="setPreference('accentColor', color.value)"
              class="flex h-8 w-8 items-center justify-center rounded-full transition-transform hover:scale-110 focus:outline-none focus:ring-2 focus:ring-offset-2 dark:focus:ring-offset-slate-900"
              :style="{ backgroundColor: color.hex, '--tw-ring-color': color.hex }"
              :class="{ 'ring-2 ring-offset-2 dark:ring-offset-slate-900': preferences.accentColor === color.value }"
              :title="color.label"
            >
              <span v-if="preferences.accentColor === color.value" class="h-3 w-3 rounded-full bg-white"></span>
            </button>
          </div>
        </section>

        <section class="space-y-3">
          <label class="block text-sm font-semibold text-slate-900 dark:text-white">Interface Density</label>
          <div class="flex rounded-lg bg-slate-100 p-1 dark:bg-slate-800">
            <button
              v-for="density in densityOptions"
              :key="density.value"
              type="button"
              @click="setPreference('density', density.value)"
              class="flex-1 rounded-md py-1.5 text-sm font-medium transition-all"
              :class="preferences.density === density.value
                ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white'
                : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-300'"
            >
              {{ density.label }}
            </button>
          </div>
        </section>

        <section class="space-y-3">
          <label class="block text-sm font-semibold text-slate-900 dark:text-white">Corners</label>
          <div class="flex rounded-lg bg-slate-100 p-1 dark:bg-slate-800">
            <button
              v-for="radius in radiusOptions"
              :key="radius.value"
              type="button"
              @click="setPreference('radius', radius.value)"
              class="flex-1 py-1.5 text-sm font-medium transition-all"
              :class="[
                preferences.radius === radius.value
                  ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white'
                  : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-300',
                radius.value === 'sharp' ? 'rounded-sm' : radius.value === 'rounded' ? 'rounded-md' : 'rounded-xl'
              ]"
            >
              {{ radius.label }}
            </button>
          </div>
        </section>

        <section class="flex items-center justify-between gap-4">
          <div>
            <label class="block text-sm font-semibold text-slate-900 dark:text-white">Reduce Motion</label>
            <p class="text-xs text-slate-500 dark:text-slate-400">Minimize animations and transitions.</p>
          </div>
          <button
            type="button"
            class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[var(--ut-accent-color)] focus:ring-offset-2 dark:focus:ring-offset-slate-900"
            :class="preferences.reduceMotion ? 'bg-[var(--ut-accent-color)]' : 'bg-slate-200 dark:bg-slate-700'"
            @click="setPreference('reduceMotion', !preferences.reduceMotion)"
          >
            <span class="sr-only">Use setting</span>
            <span
              class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
              :class="preferences.reduceMotion ? 'translate-x-5' : 'translate-x-0'"
            ></span>
          </button>
        </section>
      </div>

      <div class="flex items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 p-6 dark:border-slate-800 dark:bg-slate-900/50">
        <button
          type="button"
          @click="resetUiPreferences"
          class="flex w-full items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-slate-800"
        >
          <RotateCcw class="h-4 w-4" />
          Reset to default
        </button>
      </div>
    </div>
  </Transition>
</template>
