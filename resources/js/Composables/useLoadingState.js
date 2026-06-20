import { ref } from 'vue';

const isPageLoading = ref(false);

export function useLoadingState() {
    const showLoading = (duration = 5000) => {
        isPageLoading.value = true;
        setTimeout(() => {
            isPageLoading.value = false;
        }, duration);
    };

    const stopLoading = () => {
        isPageLoading.value = false;
    };

    return {
        isPageLoading,
        showLoading,
        stopLoading
    };
}
