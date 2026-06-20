import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';

/**
 * Composable untuk mengelola aksi Watchlist (Modal, Form, CRUD)
 */
export function useWatchlistActions(normalizedWatchlists, selectedWatchlistId) {
    
    // --- Modal & Form: Watchlist ---
    const showAddListModal = ref(false);
    const showEditListModal = ref(false);
    const addListForm = useForm({ name: '' });
    const editListForm = useForm({ name: '', id: null });

    const submitAddList = () => {
        addListForm.post(route('watchlists.store'), {
            preserveScroll: true,
            onSuccess: () => {
                showAddListModal.value = false;
                addListForm.reset();
            },
        });
    };

    const openEditList = (wl) => {
        editListForm.name = wl.name;
        editListForm.id = wl.id;
        showEditListModal.value = true;
    };

    const submitEditList = () => {
        if (!editListForm.id) return;
        editListForm.put(route('watchlists.update', { watchlist: editListForm.id }), {
            preserveScroll: true,
            onSuccess: () => {
                showEditListModal.value = false;
                editListForm.reset();
            },
        });
    };

    const deleteList = (watchlistId) => {
        if (!confirm('Hapus seluruh watchlist ini beserta koin di dalamnya?')) return;
        router.delete(route('watchlists.destroy', { watchlist: watchlistId }), {
            preserveScroll: true,
        });
    };

    // --- Modal & Form: Symbol ---
    const showAddSymbolModal = ref(false);
    const addSymbolForm = useForm({ 
        symbol: '', 
        notes: '',
        type: '',
        name: '',
        api_ticker: ''
    });
    const targetWatchlistId = ref(null);

    const openAddSymbol = (watchlistId = null) => {
        const list = normalizedWatchlists.value;
        const wl = list.find(w => w.id === (watchlistId || selectedWatchlistId.value)) || list[0];
        
        if (!wl) {
            showAddListModal.value = true;
            return;
        }
        
        targetWatchlistId.value = wl.id;
        addSymbolForm.reset();
        showAddSymbolModal.value = true;
    };

    const selectPopular = (sym) => {
        addSymbolForm.symbol = sym;
    };

    const submitAddSymbol = () => {
        if (!targetWatchlistId.value) return;
        addSymbolForm.post(route('watchlists.items.store', { watchlist: targetWatchlistId.value }), {
            preserveScroll: true,
            onSuccess: () => {
                showAddSymbolModal.value = false;
                addSymbolForm.reset();
            },
            onError: (errors) => {
                // Error dari backend (e.g. duplikat simbol) secara otomatis
                // di-assign ke addSymbolForm.errors oleh Inertia
                console.warn('Add symbol validation errors:', errors);
            },
        });
    };

    // --- Delete Action ---
    const deleteItem = (watchlistId, itemId) => {
        if (!confirm('Hapus simbol ini dari watchlist?')) return;
        router.delete(route('watchlists.items.destroy', { watchlist: watchlistId, item: itemId }), {
            preserveScroll: true,
        });
    };

    // --- Move Action ---
    const moveItem = (watchlistId, itemId, targetWlId) => {
        if (!targetWlId) return;
        router.post(route('watchlists.items.move', { watchlist: watchlistId, item: itemId }), {
            target_watchlist_id: targetWlId
        }, {
            preserveScroll: true,
        });
    };

    // --- Toggle Pin Action ---
    const togglePin = (watchlistId, itemId) => {
        router.post(route('watchlists.items.toggle-pin', { watchlist: watchlistId, item: itemId }), {}, {
            preserveScroll: true,
        });
    };

    return {
        // State & Forms
        showAddListModal,
        showEditListModal,
        addListForm,
        editListForm,
        showAddSymbolModal,
        addSymbolForm,
        
        // Actions
        submitAddList,
        openEditList,
        submitEditList,
        deleteList,
        openAddSymbol,
        submitAddSymbol,
        deleteItem,
        moveItem,
        togglePin
    };
}
