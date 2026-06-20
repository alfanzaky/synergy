<script setup>
import { onMounted, ref, computed, useAttrs } from 'vue';
import { Eye, EyeOff } from 'lucide-vue-next';

defineOptions({
    inheritAttrs: false,
});

const props = defineProps({
    type: {
        type: String,
        default: 'text',
    },
});

const model = defineModel({
    type: String,
    required: true,
});

const attrs = useAttrs();
const input = ref(null);
const showPassword = ref(false);

const inputAttrs = computed(() => {
    const { class: _class, ...rest } = attrs;

    return rest;
});

const inputType = computed(() => {
    if (props.type === 'password') {
        return showPassword.value ? 'text' : 'password';
    }
    return props.type;
});

onMounted(() => {
    if (input.value?.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <div class="relative w-full">
        <input
            v-bind="inputAttrs"
            :type="inputType"
            :class="[
                'block h-14 w-full rounded-2xl border-none bg-gray-50 px-6 font-bold text-gray-900 transition-all placeholder-gray-400 focus:ring-2 focus:ring-indigo-100 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-slate-900 dark:text-white dark:placeholder-slate-600 dark:focus:ring-indigo-500/20',
                attrs.class,
            ]"
            v-model="model"
            ref="input"
        />
        
        <button
            v-if="type === 'password'"
            type="button"
            class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300 focus:outline-none transition-colors"
            @click="showPassword = !showPassword"
            tabindex="-1"
        >
            <EyeOff v-if="!showPassword" class="w-5 h-5" />
            <Eye v-else class="w-5 h-5" />
        </button>
    </div>
</template>
