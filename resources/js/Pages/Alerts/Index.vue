<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { BellRing } from 'lucide-vue-next';
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Alerts" />
        <div class="text-center py-12">
            <h1 class="text-2xl font-bold text-gray-900 mb-4">Price Alerts</h1>
            <p class="text-gray-600 mb-8">Coming soon</p>
            <div class="bg-white rounded-lg border border-gray-200 p-8">
                <BellRing class="w-16 h-16 text-gray-300 mx-auto mb-4" :stroke-width="1.5" />
                <p class="text-gray-500">Alerts feature is coming soon</p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
