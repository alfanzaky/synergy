<script setup>
defineProps({
    message: {
        type: String,
    },
});
</script>

<template>
    <div v-show="message" class="mt-2 ml-1 text-xs font-bold text-rose-500">
        {{ message }}
    </div>
</template>
