<script setup>
import Modal from '@/Components/Common/Modal.vue';

const props = defineProps({
    show: Boolean,
    form: Object,
});

const emit = defineEmits(['close', 'submit']);

const close = () => {
    emit('close');
};

const submit = () => {
    emit('submit');
};
</script>

<template>
    <Modal :show="show" max-width="sm" @close="close">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
            <h3 class="text-base font-bold text-gray-900">Ubah Nama Watchlist</h3>
        </div>
        
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-2">Nama Watchlist Baru</label>
                <input
                    v-model="form.name"
                    type="text"
                    placeholder="Contoh: Crypto Favs, Forex Main..."
                    class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all"
                    @keyup.enter="submit"
                    autofocus
                />
                <span v-if="form.errors.name" class="text-xs text-rose-500 mt-1 block">{{ form.errors.name }}</span>
            </div>
            
            <div class="flex gap-3">
                <button
                    @click="close"
                    type="button"
                    class="flex-1 px-4 py-2.5 text-sm font-semibold text-gray-600 bg-gray-100 rounded-xl hover:bg-gray-200 transition-colors"
                >
                    Batal
                </button>
                <button
                    @click="submit"
                    type="button"
                    :disabled="form.processing || !form.name"
                    class="flex-1 px-4 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 disabled:opacity-50 transition-colors"
                >
                    <span v-if="form.processing">Menyimpan...</span>
                    <span v-else>Simpan Perubahan</span>
                </button>
            </div>
        </div>
    </Modal>
</template>
