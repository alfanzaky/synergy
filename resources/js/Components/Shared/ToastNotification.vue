<script setup>
import { computed, watch, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { CheckCircle2, AlertCircle, Info, X } from 'lucide-vue-next';

const page = usePage();
const flash = computed(() => page.props.flash || {});

const show = ref(false);
const currentMessage = ref('');
const currentType = ref('info');

const backgroundColor = computed(() => {
    switch (currentType.value) {
        case 'success': return 'bg-emerald-500';
        case 'error': return 'bg-rose-500';
        case 'warning': return 'bg-amber-500';
        default: return 'bg-indigo-500';
    }
});

watch(flash, (val) => {
    if (val.success) {
        currentMessage.value = val.success;
        currentType.value = 'success';
        triggerToast();
    } else if (val.error) {
        currentMessage.value = val.error;
        currentType.value = 'error';
        triggerToast();
    } else if (val.warning) {
        currentMessage.value = val.warning;
        currentType.value = 'warning';
        triggerToast();
    } else if (val.info) {
        currentMessage.value = val.info;
        currentType.value = 'info';
        triggerToast();
    }
}, { deep: true, immediate: true });

function triggerToast() {
    show.value = true;
    setTimeout(() => {
        show.value = false;
    }, 5000);
}
</script>

<template>
    <Transition
        enter-active-class="transform ease-out duration-300 transition"
        enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
        enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
        leave-active-class="transition ease-in duration-100"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="show && currentMessage"
            :class="backgroundColor"
            class="fixed top-4 right-4 z-[100] max-w-sm w-full shadow-2xl rounded-2xl pointer-events-auto overflow-hidden animate-in fade-in slide-in-from-top-2 duration-300"
        >
            <div class="p-4">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <CheckCircle2 v-if="currentType === 'success'" class="h-6 w-6 text-white" />
                        <AlertCircle v-else-if="currentType === 'error'" class="h-6 w-6 text-white" />
                        <Info v-else class="h-6 w-6 text-white" />
                    </div>
                    <div class="ml-3 w-0 flex-1 pt-0.5">
                        <p class="text-sm font-bold text-white">
                            {{ currentMessage }}
                        </p>
                    </div>
                    <div class="ml-4 flex-shrink-0 flex">
                        <button
                            @click="show = false"
                            class="bg-transparent rounded-md inline-flex text-white hover:bg-white/20 focus:outline-none transition-colors"
                        >
                            <span class="sr-only">Close</span>
                            <X class="h-5 w-5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Transition>
</template>
