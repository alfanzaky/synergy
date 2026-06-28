<script setup>
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PlannerWizard from '@/Components/Domain/Trade/PlannerWizard.vue';
import TradePlanTopBar from '@/Components/Domain/Trade/TradePlanTopBar.vue';

defineProps({
    tradePlan:      { type: Object, required: true },
    portfolios:     { type: Array, default: () => [] },
    watchlistItems: { type: Array, default: () => [] },
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Edit Trade Plan" />
        <template #header>
            <TradePlanTopBar
            title="Edit Trade Plan"
            subtitle="Refine your setup before execution."
            :back-href="route('trade-plans.show', tradePlan.id)"
            back-label="Back to Plan"
            :show-icon="true"
        />
        </template>

        <div class="space-y-6 mt-6">
            <PlannerWizard
                :initial-data="tradePlan"
                :portfolios="portfolios"
                :watchlist-items="watchlistItems"
                :is-edit="true"
            />
        </div>
    </AuthenticatedLayout>
</template>
