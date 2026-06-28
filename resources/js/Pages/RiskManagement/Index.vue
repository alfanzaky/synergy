<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { AlertTriangle, ShieldCheck } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useRiskProfile } from '@/Composables/useRiskProfile';

import RiskManagementHeader from '@/Components/Domain/Risk/RiskManagementHeader.vue';
import RiskProfileSummaryCards from '@/Components/Domain/Risk/RiskProfileSummaryCards.vue';
import RiskBudgetOverview from '@/Components/Domain/Risk/RiskBudgetOverview.vue';
import RiskRulesEditor from '@/Components/Domain/Risk/RiskRulesEditor.vue';
import RiskPolicyPreview from '@/Components/Domain/Risk/RiskPolicyPreview.vue';

const page = usePage();
const currentPortfolio = computed(() => page.props.currentPortfolio || page.props.portfolio || null);
const currentPortfolioId = computed(() => currentPortfolio.value?.id || null);
const successMessage = ref('');
let successTimer = null;

const {
    activeProfile,
    isLoadingProfile,
    isUpdatingProfile,
    profileError,
    validationErrors,
    fetchActiveProfile,
    updateActiveProfile,
} = useRiskProfile();

const loadCurrentProfile = () => {
    successMessage.value = '';

    if (!currentPortfolioId.value) {
        return;
    }

    fetchActiveProfile(currentPortfolioId.value);
};

onMounted(loadCurrentProfile);

watch(currentPortfolioId, (newId, oldId) => {
    if (newId && newId !== oldId) {
        loadCurrentProfile();
    }
});

const handleUpdateProfile = async (payload) => {
    if (!currentPortfolioId.value) {
        return;
    }

    successMessage.value = '';

    const result = await updateActiveProfile({
        ...payload,
        portfolio_id: currentPortfolioId.value,
    });

    if (result.success) {
        successMessage.value = 'Risk rules saved for this portfolio.';
        window.clearTimeout(successTimer);
        successTimer = window.setTimeout(() => {
            successMessage.value = '';
        }, 3200);
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Risk Management" />
        <template #header>
            <RiskManagementHeader
                :portfolio="currentPortfolio"
                :profile="activeProfile"
            />
        </template>
        <div class="space-y-6">

            <div
                v-if="profileError"
                class="flex items-start gap-3 rounded-3xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-700 shadow-sm dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-200"
            >
                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ profileError }}</span>
            </div>

            <div
                v-if="successMessage"
                class="flex items-center gap-3 rounded-3xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-700 shadow-sm dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200"
            >
                <ShieldCheck class="h-4 w-4 shrink-0" />
                <span>{{ successMessage }}</span>
            </div>

            <section
                v-if="!currentPortfolio"
                class="rounded-3xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm dark:border-slate-700 dark:bg-slate-900"
            >
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                    <ShieldCheck class="h-6 w-6" />
                </div>
                <h2 class="mt-4 text-base font-black text-slate-900 dark:text-white">
                    No portfolio selected
                </h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500 dark:text-slate-400">
                    Select a portfolio first so Ultrade can load the right account-level risk rules.
                </p>
            </section>

            <template v-else>
                <div
                    v-if="isLoadingProfile"
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <div
                        v-for="item in 4"
                        :key="item"
                        class="h-32 animate-pulse rounded-3xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
                    />
                </div>

                <template v-else-if="activeProfile">
                    <RiskProfileSummaryCards
                        :profile="activeProfile"
                        :portfolio="currentPortfolio"
                    />

                    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
                        <div class="space-y-6">
                            <RiskBudgetOverview
                                :profile="activeProfile"
                                :portfolio="currentPortfolio"
                            />

                            <RiskRulesEditor
                                :profile="activeProfile"
                                :errors="validationErrors"
                                :is-updating="isUpdatingProfile"
                                @update-profile="handleUpdateProfile"
                            />
                        </div>

                        <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
                            <RiskPolicyPreview
                                :profile="activeProfile"
                                :portfolio="currentPortfolio"
                            />
                        </aside>
                    </div>
                </template>
            </template>
        </div>
    </AuthenticatedLayout>
</template>
