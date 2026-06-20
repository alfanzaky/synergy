<script setup>
defineProps({
    tier: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <div
        v-if="tier === 'free'"
        class="bg-gradient-to-r from-purple-600 to-indigo-600 rounded-lg shadow-lg p-6 text-white"
    >
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-lg font-semibold">Upgrade to UltraTrader Pro</h3>
                <p class="mt-2 text-purple-100">
                    Unlock advanced analytics, multiple portfolios, automatic trade imports, and more!
                </p>
                <ul class="mt-3 text-sm text-purple-100 space-y-1">
                    <li>✓ Multiple Portfolios</li>
                    <li>✓ Advanced Analytics (Win Rate, Profit Factor, Sharpe Ratio)</li>
                    <li>✓ Automatic Trade Import from Brokers</li>
                    <li>✓ Unlimited Price Alerts</li>
                    <li>✓ Telegram Bot Integration</li>
                </ul>
            </div>
            <div class="hidden sm:block">
                <button
                    class="bg-white text-purple-600 px-6 py-3 rounded-lg font-semibold hover:bg-purple-50 transition-colors"
                >
                    Upgrade Now
                </button>
            </div>
        </div>
        <div class="mt-4 sm:hidden">
            <button
                class="w-full bg-white text-purple-600 px-6 py-3 rounded-lg font-semibold hover:bg-purple-50 transition-colors"
            >
                Upgrade Now
            </button>
        </div>
    </div>
</template>
