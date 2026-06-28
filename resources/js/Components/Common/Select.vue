<script setup>
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue';
import { ChevronDown, Check } from 'lucide-vue-next';

defineOptions({
    inheritAttrs: false,
});

const props = defineProps({
    id: { type: String, default: null },
    label: { type: String, default: null },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    /**
     * Array of options. Each can be:
     *   - Plain string/number → value & label are the same
     *   - { value, label, disabled? }
     *   - { group, items: [{ value, label }] } → renders a group header
     */
    options: { type: Array, default: () => [] },
    placeholder: { type: String, default: 'Select an option' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    wrapperClass: { type: String, default: '' },
});

const model = defineModel();
const isOpen = ref(false);
const dropdownRef = ref(null);
const triggerRef = ref(null);
const activeIndex = ref(-1);

/** Normalise a single option into { value, label, disabled } */
const normalise = (opt) => {
    if (typeof opt === 'string' || typeof opt === 'number') {
        return { value: opt, label: String(opt), disabled: false };
    }
    return { value: opt.value, label: opt.label ?? String(opt.value), disabled: opt.disabled ?? false };
};

/** Flat list of all selectable options (no groups) for keyboard nav */
const flatOptions = computed(() => {
    const list = [];
    for (const opt of props.options) {
        if (typeof opt === 'object' && opt !== null && 'group' in opt) {
            for (const item of opt.items ?? []) {
                list.push(normalise(item));
            }
        } else {
            list.push(normalise(opt));
        }
    }
    return list;
});

/** The label shown in the trigger button */
const selectedLabel = computed(() => {
    if (model.value === null || model.value === undefined || model.value === '') {
        return null;
    }
    const found = flatOptions.value.find(o => o.value == model.value);
    return found?.label ?? null;
});

const isSelected = (opt) => opt.value == model.value;

const select = (opt) => {
    if (opt.disabled) { return; }
    model.value = opt.value;
    close();
};

const toggle = () => {
    if (props.disabled) { return; }
    isOpen.value ? close() : open();
};

const open = () => {
    isOpen.value = true;
    const idx = flatOptions.value.findIndex(o => o.value == model.value);
    activeIndex.value = idx >= 0 ? idx : 0;
};

const close = () => {
    isOpen.value = false;
    activeIndex.value = -1;
    triggerRef.value?.focus();
};

const onKeydown = (e) => {
    if (!isOpen.value) {
        if (['Enter', ' ', 'ArrowDown', 'ArrowUp'].includes(e.key)) {
            e.preventDefault();
            open();
        }
        return;
    }

    const selectables = flatOptions.value.filter(o => !o.disabled);

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        activeIndex.value = Math.min(activeIndex.value + 1, selectables.length - 1);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        activeIndex.value = Math.max(activeIndex.value - 1, 0);
    } else if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        if (activeIndex.value >= 0) {
            select(selectables[activeIndex.value]);
        }
    } else if (e.key === 'Escape' || e.key === 'Tab') {
        close();
    }
};

/** Close when clicking outside */
const onClickOutside = (e) => {
    if (dropdownRef.value && !dropdownRef.value.contains(e.target)) {
        close();
    }
};

onMounted(() => document.addEventListener('mousedown', onClickOutside));
onBeforeUnmount(() => document.removeEventListener('mousedown', onClickOutside));

/** Expose a hidden native select for form submission */
</script>

<template>
    <div :class="['relative', wrapperClass]" ref="dropdownRef">

        <!-- Label -->
        <label
            v-if="label"
            :for="id"
            class="mb-2 ml-1 flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500 cursor-default"
        >
            {{ label }}
            <span v-if="required" class="text-rose-400">*</span>
            <span v-if="hint" class="font-semibold normal-case tracking-normal text-indigo-500 dark:text-indigo-400">
                {{ hint }}
            </span>
        </label>

        <!-- Hidden native select for form submission compatibility -->
        <select
            v-if="id"
            :name="id"
            :required="required"
            :disabled="disabled"
            :value="model"
            class="sr-only"
            tabindex="-1"
            aria-hidden="true"
        >
            <option v-for="opt in flatOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
        </select>

        <!-- Trigger Button -->
        <button
            :id="id"
            ref="triggerRef"
            type="button"
            role="combobox"
            :aria-expanded="isOpen"
            :aria-haspopup="true"
            :disabled="disabled"
            :class="[
                'relative flex h-14 w-full items-center justify-between rounded-2xl bg-gray-50 px-4 text-left font-bold transition-all',
                'focus:outline-none focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/20',
                'disabled:cursor-not-allowed disabled:opacity-60',
                'dark:bg-slate-800',
                error ? 'ring-2 ring-rose-400/40 dark:ring-rose-500/30' : '',
            ]"
            @click="toggle"
            @keydown="onKeydown"
        >
            <!-- Selected value or placeholder -->
            <span :class="selectedLabel ? 'text-gray-900 dark:text-white text-sm' : 'text-gray-400 dark:text-slate-500 text-sm font-medium'">
                {{ selectedLabel ?? placeholder }}
            </span>

            <!-- Chevron icon -->
            <ChevronDown
                class="h-4 w-4 shrink-0 text-gray-400 dark:text-slate-500 transition-transform duration-200"
                :class="{ 'rotate-180': isOpen }"
                :stroke-width="2.5"
            />
        </button>

        <!-- Dropdown Panel -->
        <Transition
            enter-active-class="transition ease-out duration-150"
            enter-from-class="opacity-0 translate-y-1 scale-95"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition ease-in duration-100"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 translate-y-1 scale-95"
        >
            <div
                v-if="isOpen"
                class="absolute left-0 right-0 z-50 mt-2 max-h-64 overflow-y-auto overscroll-contain rounded-2xl border border-gray-100 bg-white py-1.5 shadow-xl shadow-black/10 dark:border-slate-700/80 dark:bg-slate-900 dark:shadow-black/40"
            >
                <template v-for="opt in options" :key="typeof opt === 'object' && 'group' in opt ? opt.group : (opt.value ?? opt)">

                    <!-- Group Header -->
                    <template v-if="typeof opt === 'object' && 'group' in opt">
                        <p class="px-4 pb-1 pt-2 text-[9px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-600 first:pt-1">
                            {{ opt.group }}
                        </p>
                        <button
                            v-for="item in (opt.items ?? []).map(normalise)"
                            :key="item.value"
                            type="button"
                            :disabled="item.disabled"
                            :class="[
                                'flex w-full items-center justify-between px-4 py-2.5 text-sm font-semibold transition-colors duration-100',
                                item.disabled ? 'cursor-not-allowed opacity-40' : 'cursor-pointer',
                                isSelected(item)
                                    ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300'
                                    : 'text-gray-700 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800',
                            ]"
                            @click="select(item)"
                        >
                            <span>{{ item.label }}</span>
                            <Check v-if="isSelected(item)" class="h-3.5 w-3.5 text-indigo-600 dark:text-indigo-400" :stroke-width="3" />
                        </button>
                    </template>

                    <!-- Flat Option -->
                    <button
                        v-else
                        type="button"
                        :disabled="normalise(opt).disabled"
                        :class="[
                            'flex w-full items-center justify-between px-4 py-2.5 text-sm font-semibold transition-colors duration-100',
                            normalise(opt).disabled ? 'cursor-not-allowed opacity-40' : 'cursor-pointer',
                            isSelected(normalise(opt))
                                ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300'
                                : 'text-gray-700 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800',
                        ]"
                        @click="select(normalise(opt))"
                    >
                        <span>{{ normalise(opt).label }}</span>
                        <Check v-if="isSelected(normalise(opt))" class="h-3.5 w-3.5 text-indigo-600 dark:text-indigo-400" :stroke-width="3" />
                    </button>

                </template>
            </div>
        </Transition>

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
