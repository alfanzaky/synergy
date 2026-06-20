<script setup>
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    trades: {
        type: Array,
        required: true,
    },
});

const formatCurrency = (value) => {
    if (value === null || value === undefined) return '-';
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(value);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
    });
};
</script>

<template>
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Recently Closed Trades</h3>
            
            <div v-if="trades.length === 0" class="text-gray-500 text-center py-8">
                No closed trades yet.
            </div>
            
            <div v-else class="space-y-4">
                <div
                    v-for="trade in trades"
                    :key="trade.id"
                    class="flex items-center justify-between p-4 bg-gray-50 rounded-lg"
                >
                    <div class="flex items-center space-x-4">
                        <div
                            :class="{
                                'bg-green-100 text-green-800': trade.profit_loss > 0,
                                'bg-red-100 text-red-800': trade.profit_loss < 0,
                                'bg-gray-100 text-gray-800': trade.profit_loss === 0,
                            }"
                            class="px-2 py-1 text-xs font-semibold rounded-full"
                        >
                            {{ trade.profit_loss > 0 ? '+' : '' }}{{ formatCurrency(trade.profit_loss) }}
                        </div>
                        <div>
                            <div class="font-medium text-gray-900">{{ trade.symbol }}</div>
                            <div class="text-sm text-gray-500">
                                {{ trade.type.toUpperCase() }} • {{ formatDate(trade.closed_at) }}
                            </div>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm text-gray-900">{{ trade.volume }} units</div>
                        <div class="text-sm text-gray-500">
                            {{ formatCurrency(trade.entry_price) }} → {{ formatCurrency(trade.exit_price) }}
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mt-4 text-center">
                <Link
                    :href="route('trades.history')"
                    class="text-sm text-blue-600 hover:text-blue-800 font-medium"
                >
                    View All Trades →
                </Link>
            </div>
        </div>
    </div>
</template>
