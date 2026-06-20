import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

export function useFilter(initialFilters = {}, routeName) {
    // Inisialisasi local state dengan props dari server
    const filters = ref({ ...initialFilters });

    const applyFilters = () => {
        // Bersihkan data filter yang kosong/null agar URL rapi
        const cleanFilters = Object.keys(filters.value).reduce((acc, key) => {
            if (filters.value[key] !== '' && filters.value[key] !== null && filters.value[key] !== undefined) {
                acc[key] = filters.value[key];
            }
            return acc;
        }, {});

        // Otomatis inject routing request
        router.get(route(routeName), cleanFilters, {
            preserveState: true,
            replace: true
        });
    };

    // Helper kalau mau set manual
    const updateFilter = (key, value) => {
        filters.value[key] = value;
    };

    const resetFilters = () => {
        filters.value = {};
        applyFilters();
    };

    return {
        filters,
        applyFilters,
        updateFilter,
        resetFilters
    };
}
