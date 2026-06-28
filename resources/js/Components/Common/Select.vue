<script setup>
import { computed, useAttrs } from 'vue';
import { ChevronDown } from 'lucide-vue-next';

defineOptions({
    inheritAttrs: false,
});

const props = defineProps({
    /**
     * The id and name attribute for the select. Also links the label's `for` attribute.
     */
    id: {
        type: String,
        default: null,
    },

    /**
     * Label text displayed above the select.
     */
    label: {
        type: String,
        default: null,
    },

    /**
     * Hint text displayed beside the label.
     */
    hint: {
        type: String,
        default: null,
    },

    /**
     * Validation error message.
     */
    error: {
        type: String,
        default: null,
    },

    /**
     * Array of options. Each item can be:
     *   - A plain string/number  → used as both value and label
     *   - An object { value, label, disabled? }
     *   - An object { group, items: [{ value, label }] }  → renders <optgroup>
     */
    options: {
        type: Array,
        default: () => [],
    },

    /**
     * Placeholder text shown as the first, unselectable option.
     */
    placeholder: {
        type: String,
        default: null,
    },

    /**
     * Size variant: 'sm' | 'md' | 'lg'
     */
    size: {
        type: String,
        default: 'md',
        validator: (v) => ['sm', 'md', 'lg'].includes(v),
    },

    /**
     * Whether this field is required.
     */
    required: {
        type: Boolean,
        default: false,
    },

    /**
     * Whether this field is disabled.
     */
    disabled: {
        type: Boolean,
        default: false,
    },

    /**
     * Extra class for the outer wrapper div.
     */
    wrapperClass: {
        type: String,
        default: '',
    },
});

const model = defineModel();
const attrs = useAttrs();

const inputAttrs = computed(() => {
    const { class: _class, ...rest } = attrs;
    return rest;
});

const sizeClass = computed(() => {
    switch (props.size) {
        case 'sm': return 'h-10 text-xs px-3 rounded-xl';
        case 'lg': return 'h-16 text-sm px-5 rounded-3xl';
        default:   return 'h-14 text-sm px-4 rounded-2xl';
    }
});

/**
 * Determine if an option is a group (has a `group` key).
 */
const isGroup = (opt) => typeof opt === 'object' && opt !== null && 'group' in opt;

/**
 * Normalise a flat option into { value, label, disabled }.
 */
const normalise = (opt) => {
    if (typeof opt === 'string' || typeof opt === 'number') {
        return { value: opt, label: String(opt), disabled: false };
    }
    return { value: opt.value, label: opt.label ?? String(opt.value), disabled: opt.disabled ?? false };
};
</script>

<template>
    <div :class="['relative', wrapperClass]">

        <!-- Label -->
        <label
            v-if="label"
            :for="id"
            class="mb-2 ml-1 flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500"
        >
            {{ label }}
            <span v-if="required" class="text-rose-400">*</span>
            <span v-if="hint" class="font-semibold normal-case tracking-normal text-indigo-500 dark:text-indigo-400">
                {{ hint }}
            </span>
        </label>
        <slot name="label" />

        <!-- Select Wrapper -->
        <div class="relative">
            <select
                v-bind="inputAttrs"
                :id="id"
                :name="id"
                :required="required"
                :disabled="disabled"
                :class="[
                    'block w-full appearance-none border-none bg-gray-50 font-bold text-gray-900 transition-all',
                    'focus:ring-2 focus:ring-indigo-100',
                    'disabled:cursor-not-allowed disabled:opacity-60',
                    'dark:bg-slate-800 dark:text-white dark:focus:ring-indigo-500/20',
                    // Add right padding to avoid text hiding behind chevron icon
                    'pr-10',
                    sizeClass,
                    error ? 'ring-2 ring-rose-400/40 dark:ring-rose-500/30' : '',
                    attrs.class,
                ]"
                v-model="model"
            >
                <!-- Placeholder option -->
                <option v-if="placeholder" :value="null" disabled>{{ placeholder }}</option>

                <!-- Grouped options -->
                <template v-for="opt in options" :key="isGroup(opt) ? opt.group : (opt.value ?? opt)">
                    <optgroup v-if="isGroup(opt)" :label="opt.group">
                        <option
                            v-for="item in opt.items.map(normalise)"
                            :key="item.value"
                            :value="item.value"
                            :disabled="item.disabled"
                        >
                            {{ item.label }}
                        </option>
                    </optgroup>

                    <option
                        v-else
                        :value="normalise(opt).value"
                        :disabled="normalise(opt).disabled"
                    >
                        {{ normalise(opt).label }}
                    </option>
                </template>

                <!-- Allow manual <option> via default slot -->
                <slot />
            </select>

            <!-- Chevron Icon -->
            <ChevronDown
                class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 transition-transform duration-200 dark:text-slate-500"
                :stroke-width="2.5"
            />
        </div>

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
