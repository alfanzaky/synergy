<script setup>
import InputLabel from '@/Components/Common/InputLabel.vue';
import InputError from '@/Components/Common/InputError.vue';

defineProps({
    form: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <div class="space-y-6">
        <div>
            <InputLabel for="content" value="Note Content" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
            <textarea
                id="content"
                v-model="form.content"
                rows="12"
                class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-slate-300 rounded-2xl p-4 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-medium text-sm leading-relaxed"
                placeholder="Write general notes, ideas, strategies drafts, or general trading topics..."
                required
            ></textarea>
            <InputError class="mt-2" :message="form.errors.content" />
        </div>
    </div>
</template>
