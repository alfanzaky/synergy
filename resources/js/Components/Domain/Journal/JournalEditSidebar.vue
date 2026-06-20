<script setup>
import InputError from '@/Components/Common/InputError.vue';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    form: {
        type: Object,
        required: true,
    },
    screenshotPreview: {
        type: String,
        default: null,
    },
});

defineEmits(['handle-screenshot-change', 'clear-screenshot', 'delete-entry']);
</script>

<template>
    <aside class="space-y-6 xl:sticky xl:top-24">
        <!-- Review Checklist -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-bold uppercase tracking-widest text-indigo-600 dark:text-indigo-400">
                Review Checklist
            </p>

            <div class="mt-4 space-y-3">
                <div class="rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-600 dark:bg-slate-950/60 dark:text-slate-300">
                    Did I follow the setup?
                </div>
                <div class="rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-600 dark:bg-slate-950/60 dark:text-slate-300">
                    Did I respect risk?
                </div>
                <div class="rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-600 dark:bg-slate-950/60 dark:text-slate-300">
                    Did I wait for confirmation?
                </div>
                <div class="rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-600 dark:bg-slate-950/60 dark:text-slate-300">
                    What lesson should I repeat?
                </div>
            </div>
        </div>

        <!-- Chart Screenshot -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Chart Screenshot</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-slate-400">
                Attach the chart context for this review.
            </p>

            <div
                @click="$refs.fileInput.click()"
                class="mt-4 relative group cursor-pointer border-2 border-dashed border-gray-200 dark:border-slate-800 hover:border-indigo-300 dark:hover:border-indigo-500/30 bg-gray-50/50 dark:bg-slate-950/30 hover:bg-white dark:hover:bg-slate-900 rounded-2xl p-4 transition-all text-center"
            >
                <input
                    type="file"
                    ref="fileInput"
                    class="hidden"
                    @change="$emit('handle-screenshot-change', $event)"
                    accept="image/*"
                />

                <div v-if="!screenshotPreview" class="flex flex-col items-center justify-center py-4">
                    <div class="w-10 h-10 bg-white dark:bg-slate-800 rounded-xl shadow-sm flex items-center justify-center text-gray-400 dark:text-slate-500 group-hover:text-indigo-500 group-hover:scale-105 transition-all duration-300 mb-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <p class="text-[11px] font-bold text-gray-400 dark:text-slate-500 group-hover:text-gray-600 dark:group-hover:text-slate-400 transition-colors uppercase tracking-widest">Upload Chart Screenshot</p>
                    <p class="text-[9px] text-gray-300 dark:text-slate-600 mt-0.5">PNG/JPG up to 5MB</p>
                </div>

                <div v-else class="relative inline-block mx-auto max-w-full">
                    <img :src="screenshotPreview" class="rounded-xl max-h-[220px] object-contain shadow-lg" />
                    <button
                        type="button"
                        @click.stop="$emit('clear-screenshot')"
                        class="absolute -top-2 -right-2 w-6 h-6 bg-rose-500 text-white rounded-full flex items-center justify-center shadow hover:bg-rose-600 transition-colors"
                    >
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </button>
                </div>
            </div>
            <InputError class="mt-2" :message="form.errors.screenshot" />
        </div>

        <!-- Actions -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-3">
                <PrimaryButton
                    type="submit"
                    class="h-11 w-full justify-center rounded-xl text-xs font-bold"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    {{ form.processing ? 'Updating...' : 'Update Review' }}
                </PrimaryButton>

                <button
                    type="button"
                    @click="$emit('delete-entry')"
                    class="w-full h-11 inline-flex items-center justify-center rounded-xl border border-rose-200 dark:border-rose-500/20 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10 text-xs font-bold transition-all uppercase tracking-widest"
                >
                    Delete Review
                </button>

                <Link
                    :href="route('journal.index')"
                    class="inline-flex h-11 w-full items-center justify-center rounded-xl border border-gray-200 text-xs font-bold text-gray-700 hover:bg-gray-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800 transition-colors uppercase tracking-widest"
                >
                    Cancel
                </Link>
            </div>
        </div>
    </aside>
</template>
