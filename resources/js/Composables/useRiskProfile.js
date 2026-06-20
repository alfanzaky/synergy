import { ref } from 'vue';
import axios from 'axios';

export function useRiskProfile() {
    const activeProfile = ref(null);
    const isLoadingProfile = ref(false);
    const isUpdatingProfile = ref(false);
    const profileError = ref(null);
    const validationErrors = ref({});

    const unwrapProfile = (response) => response.data.data || response.data;

    const resetErrors = () => {
        profileError.value = null;
        validationErrors.value = {};
    };

    const fetchActiveProfile = async (portfolioId) => {
        if (!portfolioId) {
            activeProfile.value = null;
            return;
        }

        isLoadingProfile.value = true;
        resetErrors();

        try {
            const response = await axios.get('/api/risk/profile', {
                params: { portfolio_id: portfolioId },
            });

            activeProfile.value = unwrapProfile(response);
        } catch (error) {
            console.error('Failed to fetch active risk profile:', error);
            profileError.value = error.response?.data?.message || 'Failed to fetch active risk profile.';
            activeProfile.value = null;
        } finally {
            isLoadingProfile.value = false;
        }
    };

    const updateActiveProfile = async (payload) => {
        isUpdatingProfile.value = true;
        resetErrors();

        try {
            const response = await axios.patch('/api/risk/profile', payload);
            activeProfile.value = unwrapProfile(response);

            return { success: true, data: activeProfile.value };
        } catch (error) {
            console.error('Failed to update risk profile:', error);
            validationErrors.value = error.response?.data?.errors || {};
            profileError.value = error.response?.data?.message || 'Failed to update risk profile.';

            return {
                success: false,
                error: profileError.value,
                errors: validationErrors.value,
            };
        } finally {
            isUpdatingProfile.value = false;
        }
    };

    return {
        activeProfile,
        isLoadingProfile,
        isUpdatingProfile,
        profileError,
        validationErrors,
        fetchActiveProfile,
        updateActiveProfile,
    };
}
