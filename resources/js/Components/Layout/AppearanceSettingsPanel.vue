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
  <!-- Backdrop -->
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
      class="fixed inset-0 bg-slate-900/20 backdrop-blur-sm z-[890]"
      @click="closeAppearancePanel"
    ></div>
  </Transition>

  <!-- Panel -->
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
      class="fixed inset-y-0 right-0 z-[900] w-full max-w-sm sm:max-w-md bg-white dark:bg-slate-900 border-l border-slate-200 dark:border-slate-800 shadow-2xl flex flex-col"
    >
      <!-- Header -->
      <div class="px-6 py-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
        <div>
          <h2 class="text-lg font-bold text-slate-900 dark:text-white">Appearance</h2>
          <p class="text-sm text-slate-500 dark:text-slate-400">Customize how Synergy looks.</p>
        </div>
        <button 
          @click="closeAppearancePanel"
          class="p-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 rounded-full hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Scrollable Content -->
      <div class="flex-1 overflow-y-auto custom-scrollbar p-6 space-y-8">
        
        <!-- Font Family -->
        <div class="space-y-3">
          <label class="block text-sm font-semibold text-slate-900 dark:text-white">Font Family</label>
          <div class="grid grid-cols-2 gap-2">
            <button
              v-for="font in fontOptions"
              :key="font.value"
              @click="setPreference('fontFamily', font.value)"
              class="px-3 py-2 text-sm border rounded-lg transition-colors text-center font-medium"
              :class="preferences.fontFamily === font.value 
                ? 'border-[var(--ut-accent-color)] text-[var(--ut-accent-color)] bg-[var(--ut-accent-soft)]' 
                : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:border-slate-300 dark:hover:border-slate-600'"
              :style="{ fontFamily: font.css }"
            >
              {{ font.label }}
            </button>
          </div>
        </div>

        <!-- Text Size -->
        <div class="space-y-3">
          <label class="block text-sm font-semibold text-slate-900 dark:text-white">Text Size</label>
          <div class="flex p-1 bg-slate-100 dark:bg-slate-800 rounded-lg">
            <button
              v-for="size in textScaleOptions"
              :key="size.value"
              @click="setPreference('textScale', size.value)"
              class="flex-1 py-1.5 text-sm font-medium rounded-md transition-all"
              :class="preferences.textScale === size.value
                ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm'
                : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-300'"
            >
              {{ size.label }}
            </button>
          </div>
        </div>

        <!-- Accent Color -->
        <div class="space-y-3">
          <label class="block text-sm font-semibold text-slate-900 dark:text-white">Accent Color</label>
          <div class="flex flex-wrap gap-3">
            <button
              v-for="color in accentOptions"
              :key="color.value"
              @click="setPreference('accentColor', color.value)"
              class="w-8 h-8 rounded-full flex items-center justify-center transition-transform hover:scale-110 focus:outline-none focus:ring-2 focus:ring-offset-2 dark:focus:ring-offset-slate-900"
              :style="{ backgroundColor: color.hex, '--tw-ring-color': color.hex }"
              :class="{ 'ring-2 ring-offset-2 dark:ring-offset-slate-900': preferences.accentColor === color.value }"
              :title="color.label"
            >
              <div v-if="preferences.accentColor === color.value" class="w-3 h-3 bg-white rounded-full"></div>
            </button>
          </div>
        </div>

        <!-- Density -->
        <div class="space-y-3">
          <label class="block text-sm font-semibold text-slate-900 dark:text-white">Interface Density</label>
          <div class="flex p-1 bg-slate-100 dark:bg-slate-800 rounded-lg">
            <button
              v-for="density in densityOptions"
              :key="density.value"
              @click="setPreference('density', density.value)"
              class="flex-1 py-1.5 text-sm font-medium rounded-md transition-all"
              :class="preferences.density === density.value
                ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm'
                : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-300'"
            >
              {{ density.label }}
            </button>
          </div>
        </div>

        <!-- Corners -->
        <div class="space-y-3">
          <label class="block text-sm font-semibold text-slate-900 dark:text-white">Corners</label>
          <div class="flex p-1 bg-slate-100 dark:bg-slate-800 rounded-lg">
            <button
              v-for="radius in radiusOptions"
              :key="radius.value"
              @click="setPreference('radius', radius.value)"
              class="flex-1 py-1.5 text-sm font-medium transition-all"
              :class="[
                preferences.radius === radius.value
                  ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm'
                  : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-300',
                radius.value === 'sharp' ? 'rounded-sm' : radius.value === 'rounded' ? 'rounded-md' : 'rounded-xl'
              ]"
            >
              {{ radius.label }}
            </button>
          </div>
        </div>

        <!-- Reduce Motion -->
        <div class="flex items-center justify-between">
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
        </div>

      </div>

      <!-- Footer -->
      <div class="p-6 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50 flex items-center justify-between gap-3">
        <button 
          @click="resetUiPreferences"
          class="flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-800 rounded-lg transition-colors w-full"
        >
          <RotateCcw class="w-4 h-4" />
          Reset to default
        </button>
      </div>

    </div>
  </Transition>
</template>