<script setup>
defineProps({
    title: {
        type: String,
        required: true,
    },
    value: {
        type: Number,
        required: true,
    },
    currency: {
        type: String,
        default: 'USD',
    },
    trend: {
        type: Number,
        default: null,
    },
    trendLabel: {
        type: String,
        default: '',
    },
});

import { useFormatter } from '@/Composables/useFormatter';

const { formatCurrency } = useFormatter();
</script>

<template>
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
        <div class="text-sm font-medium text-gray-500">{{ title }}</div>
        <div class="mt-2 text-3xl font-bold text-gray-900">
            {{ formatCurrency(value, currency) }}
        </div>
        <div v-if="trend !== null" class="mt-2 flex items-center text-sm">
            <span
                :class="{
                    'text-green-600': trend > 0,
                    'text-red-600': trend < 0,
                    'text-gray-600': trend === 0,
                }"
            >
                {{ trend > 0 ? '+' : '' }}{{ trend }}%
            </span>
            <span v-if="trendLabel" class="ml-2 text-gray-500">{{ trendLabel }}</span>
        </div>
    </div>
</template>
