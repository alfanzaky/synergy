<script setup>
import { computed, ref, useAttrs } from 'vue';
import { Eye, EyeOff } from 'lucide-vue-next';
import DatePicker from './DatePicker.vue';

defineOptions({
    inheritAttrs: false,
});

const props = defineProps({
    /**
     * The id and name attribute for the input. Also links the label's `for` attribute.
     */
    id: {
        type: String,
        required: true,
    },

    /**
     * Input type: 'text', 'email', 'password', 'number', 'date', 'select', 'textarea', 'checkbox'
     */
    type: {
        type: String,
        default: 'text',
    },

    /**
     * The label text displayed above the input.
     */
    label: {
        type: String,
        default: null,
    },

    /**
     * The hint text displayed below the label.
     */
    hint: {
        type: String,
        default: null,
    },

    /**
     * Validation error message displayed below the input.
     */
    error: {
        type: String,
        default: null,
    },

    /**
     * For 'select' type: an array of option objects { value, label } or plain strings.
     */
    options: {
        type: Array,
        default: () => [],
    },

    /**
     * For 'select' type: placeholder option text shown as the first option.
     */
    placeholder: {
        type: String,
        default: null,
    },

    /**
     * Whether the field is required.
     */
    required: {
        type: Boolean,
        default: false,
    },

    /**
     * Whether the field is disabled.
     */
    disabled: {
        type: Boolean,
        default: false,
    },

    /**
     * Additional wrapper class.
     */
    wrapperClass: {
        type: String,
        default: '',
    },
});

const model = defineModel();
const attrs = useAttrs();
const showPassword = ref(false);

/**
 * Separate the `class` attr from the rest so we don't apply it twice.
 */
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

const baseInputClass = [
    'block w-full rounded-2xl border-none bg-gray-50 px-4 font-bold text-gray-900 transition-all',
    'placeholder-gray-400 focus:ring-2 focus:ring-indigo-100',
    'disabled:cursor-not-allowed disabled:opacity-60',
    'dark:bg-slate-800 dark:text-white dark:placeholder-slate-600 dark:focus:ring-indigo-500/20',
].join(' ');

/**
 * Normalise option into { value, label }.
 */
const normaliseOption = (opt) => {
    if (typeof opt === 'string' || typeof opt === 'number') {
        return { value: opt, label: opt };
    }
    return opt;
};
</script>

<template>
    <div :class="['group relative', wrapperClass]">

        <!-- Label -->
        <label
            v-if="label"
            :for="id"
            class="mb-2 ml-1 flex items-center gap-1.5 text-2xs font-black uppercase tracking-widest text-gray-400 dark:text-slate-500"
        >
            {{ label }}
            <span v-if="required" class="text-rose-400">*</span>
            <span v-if="hint" class="mt-0.5 block text-2xs font-semibold normal-case tracking-normal text-indigo-500 dark:text-indigo-400">
                {{ hint }}
            </span>
        </label>

        <!-- Slot for custom label -->
        <slot name="label" />

        <!-- Textarea -->
        <textarea
            v-if="type === 'textarea'"
            v-bind="inputAttrs"
            :id="id"
            :name="id"
            :required="required"
            :disabled="disabled"
            :class="[
                baseInputClass,
                'resize-none py-3 leading-relaxed',
                error ? 'ring-2 ring-rose-400/40 dark:ring-rose-500/30' : '',
                attrs.class,
            ]"
            v-model="model"
        />

        <!-- Select -->
        <select
            v-else-if="type === 'select'"
            v-bind="inputAttrs"
            :id="id"
            :name="id"
            :required="required"
            :disabled="disabled"
            :class="[
                baseInputClass,
                'h-14 appearance-none cursor-pointer',
                error ? 'ring-2 ring-rose-400/40 dark:ring-rose-500/30' : '',
                attrs.class,
            ]"
            v-model="model"
        >
            <option v-if="placeholder" :value="null">{{ placeholder }}</option>
            <option
                v-for="opt in options.map(normaliseOption)"
                :key="opt.value"
                :value="opt.value"
            >
                {{ opt.label }}
            </option>
            <slot name="options" />
        </select>

        <!-- Checkbox -->
        <div v-else-if="type === 'checkbox'" class="flex items-center gap-3">
            <input
                v-bind="inputAttrs"
                :id="id"
                :name="id"
                type="checkbox"
                :required="required"
                :disabled="disabled"
                :class="[
                    'h-5 w-5 cursor-pointer rounded-lg border-gray-300 text-indigo-600 transition-all',
                    'focus:ring-2 focus:ring-indigo-100 dark:border-slate-700 dark:bg-slate-800 dark:focus:ring-indigo-500/20',
                    attrs.class,
                ]"
                v-model="model"
            />
            <!-- Slot for checkbox label text -->
            <slot name="checkbox-label" />
        </div>

        <!-- Text / Email / Password / Number / Date -->
        <div v-else class="relative">
            <DatePicker
                v-if="['date', 'datetime-local'].includes(type)"
                v-model="model"
                :id="id"
                :type="type"
                :disabled="disabled"
                :error="!!error"
                :placeholder="attrs.placeholder || (type === 'date' ? 'Select Date' : 'Select Date & Time')"
                class="w-full"
            />
            <template v-else>
                <input
                    v-bind="inputAttrs"
                    :id="id"
                    :name="id"
                    :type="inputType"
                    :required="required"
                    :disabled="disabled"
                    :class="[
                        baseInputClass,
                        'h-14',
                        type === 'password' ? 'pr-12' : '',
                        error ? 'ring-2 ring-rose-400/40 dark:ring-rose-500/30' : '',
                        attrs.class,
                    ]"
                    v-model="model"
                />

                <!-- Password toggle -->
                <button
                    v-if="type === 'password'"
                    type="button"
                    tabindex="-1"
                    class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 transition-colors hover:text-gray-600 focus:outline-none dark:text-slate-500 dark:hover:text-slate-300"
                    @click="showPassword = !showPassword"
                >
                    <EyeOff v-if="!showPassword" class="h-5 w-5" />
                    <Eye v-else class="h-5 w-5" />
                </button>
            </template>
        </div>

        <!-- Slot for content below input (e.g. suggestions) -->
        <slot />

        <!-- Error Message -->
        <Transition
            enter-active-class="transition-all duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            leave-active-class="transition-all duration-150 ease-in"
            leave-to-class="opacity-0 -translate-y-1"
        >
            <p v-if="error" class="mt-2 ml-1 text-xs font-bold text-rose-500">
                {{ error }}
            </p>
        </Transition>

    </div>
</template>
