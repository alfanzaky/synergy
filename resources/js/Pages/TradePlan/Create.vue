<script setup>
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PlannerWizard from '@/Components/Domain/Trade/PlannerWizard.vue';
import TradePlanTopBar from '@/Components/Domain/Trade/TradePlanTopBar.vue';

defineProps({
    portfolios:     { type: Array, default: () => [] },
    watchlistItems: { type: Array, default: () => [] },
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="New Trade Plan" />
        <template #header>
            <TradePlanTopBar
            title="New Trade Plan"
            subtitle="Answer each question carefully. The planner will guide your decision step by step."
            :back-href="route('trade-plans.index')"
            back-label="Back to Planner"
            :show-icon="true"
        />
        </template>

        <div class="space-y-6 mt-6">
            <PlannerWizard
                :portfolios="portfolios"
                :watchlist-items="watchlistItems"
                :is-edit="false"
            />
        </div>
    </AuthenticatedLayout>
</template>
