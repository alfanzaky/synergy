import { usePage } from '@inertiajs/vue3';

export function useToast() {
    const page = usePage();

    const show = (message, type = 'info') => {
        // Reset the toast state briefly to trigger reactivity 
        // in case the exact same message is sent consecutively
        page.props.toast = null;
        
        setTimeout(() => {
            page.props.toast = {
                type,
                message
            };
        }, 10);
    };

    const success = (message) => show(message, 'success');
    const error = (message) => show(message, 'error');
    const warning = (message) => show(message, 'warning');
    const info = (message) => show(message, 'info');

    return {
        show,
        success,
        error,
        warning,
        info
    };
}
