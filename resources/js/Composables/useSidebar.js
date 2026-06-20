import { ref, computed, watch, onMounted, onUnmounted, inject } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { 
    LayoutDashboard, 
    Zap, 
    Clock3, 
    BookOpen, 
    Eye, 
    Search,
    Wallet, 
    ArrowLeftRight, 
    BellRing,
    Target,
    ShieldCheck
} from 'lucide-vue-next';

export function useSidebar() {
    const page = usePage();
    const sidebarOpen = inject('sidebarOpen', ref(true));
    
    // --- Portfolio Management ---
    const portfolios = computed(() => page.props.portfolios || []);
    const currentPortfolio = computed(() => page.props.currentPortfolio);
    const portfolioDropdownOpen = ref(false);
    
    const togglePortfolioDropdown = () => {
        portfolioDropdownOpen.value = !portfolioDropdownOpen.value;
    };

    const portfolioScopedPaths = [
        '/dashboard',
        '/trades',
        '/trades/history',
        '/journal',
        '/transactions',
        '/balance-ledger',
        '/watchlists',
        '/symbols',
        '/sync',
        '/risk-management',
    ];

    const pathUsesPortfolioScope = (path) => portfolioScopedPaths.some((prefix) => (
        path === prefix || path.startsWith(`${prefix}/`)
    ));

    const buildPortfolioScopedUrl = (portfolioId) => {
        const rawUrl = page.url || '/dashboard';
        const [withoutHash, hash] = rawUrl.split('#');
        const [path, queryString] = withoutHash.split('?');

        if (!pathUsesPortfolioScope(path)) {
            return null;
        }

        const query = new URLSearchParams(queryString || '');
        query.set('portfolio_id', portfolioId);

        const queryText = query.toString();
        const hashText = hash ? `#${hash}` : '';

        return `${path}${queryText ? `?${queryText}` : ''}${hashText}`;
    };

    const selectPortfolio = (portfolio) => {
        portfolioDropdownOpen.value = false;

        const nextScopedUrl = buildPortfolioScopedUrl(portfolio.id);

        router.post(route('portfolios.switch'), {
            portfolio_id: portfolio.id
        }, {
            preserveState: false,
            preserveScroll: true,
            onSuccess: () => {
                if (!nextScopedUrl) {
                    return;
                }

                router.visit(nextScopedUrl, {
                    preserveState: false,
                    preserveScroll: true,
                    replace: true,
                });
            },
        });
    };

    const getPortfolioInitial = (portfolio) => portfolio.name.charAt(0).toUpperCase();
    const currentPortfolioInitial = computed(() => currentPortfolio.value?.name?.charAt(0).toUpperCase() || 'U');

    // --- Add Portfolio Modal ---
    const showAddPortfolioModal = ref(false);
    const openAddPortfolioModal = () => {
        portfolioDropdownOpen.value = false;
        showAddPortfolioModal.value = true;
    };
    const closeAddPortfolioModal = () => {
        showAddPortfolioModal.value = false;
    };

    // --- Real-time Balance Sync (Echo) ---
    watch(() => currentPortfolio.value?.id, (newId, oldId) => {
        if (oldId && window.Echo) {
            window.Echo.leave(`portfolio-${oldId}`);
        }
        
        if (newId && window.Echo) {
            window.Echo.private(`portfolio-${newId}`)
                .listen('.financial.snapshot', (e) => {
                    page.props.currentPortfolio.balance = e.balance;
                });
        }
    }, { immediate: true });

    // --- Navigation Logic ---
    const currentUrl = computed(() => page.url || '/');
    const isTradesSection = computed(() => currentUrl.value.startsWith('/trades'));
    const tradesOpen = ref(false);

    const toggleTradesMenu = () => {
        tradesOpen.value = !tradesOpen.value;
    };

    const syncTradesOpen = () => {
        tradesOpen.value = isTradesSection.value;
    };

    const menuItems = computed(() => {
        const url = currentUrl.value;
        return [
            {
                label: 'Dashboard',
                routeName: 'dashboard',
                icon: LayoutDashboard,
                isActive: url === '/' || url.startsWith('/dashboard'),
            },
            {
                label: 'Watchlist',
                routeName: 'watchlists.index',
                icon: Eye,
                isActive: url.startsWith('/watchlists'),
            },
            {
                label: 'Symbols',
                routeName: 'symbols.index',
                icon: Search,
                isActive: url.startsWith('/symbols'),
            },
            {
                label: 'Journal',
                routeName: 'journal.index',
                icon: BookOpen,
                isActive: url.startsWith('/journal'),
            },
            {
                label: 'Trade Planner',
                routeName: 'trade-plans.index',
                icon: Target,
                isActive: url.startsWith('/trade-plans'),
            },
            {
                label: 'Risk Management',
                routeName: 'risk-management.index',
                icon: ShieldCheck,
                isActive: url.startsWith('/risk-management'),
            },
            {
                label: 'Portfolio',
                routeName: 'portfolios.index',
                icon: Wallet,
                isActive: url.startsWith('/portfolios'),
            },
            {
                label: 'Transactions',
                routeName: 'transactions.index',
                icon: ArrowLeftRight,
                isActive: url.startsWith('/transactions'),
            },
            {
                label: 'Alerts',
                routeName: 'alerts.index',
                icon: BellRing,
                isActive: url.startsWith('/alerts'),
            },
        ];
    });

    const tradesSubmenu = computed(() => {
        const url = currentUrl.value;
        return [
            {
                label: 'Live Trades',
                routeName: 'trades.index',
                icon: Zap,
                isActive: url.startsWith('/trades') && !url.startsWith('/trades/history'),
            },
            {
                label: 'History',
                routeName: 'trades.history',
                icon: Clock3,
                isActive: url.startsWith('/trades/history'),
            },
        ];
    });

    // --- Lifecycle Hooks ---
    const closeDropdownOnClickOutside = (event) => {
        if (!event.target.closest('.portfolio-selector')) {
            portfolioDropdownOpen.value = false;
        }
    };

    onMounted(() => {
        document.addEventListener('click', closeDropdownOnClickOutside);
        syncTradesOpen();
    });

    onUnmounted(() => {
        document.removeEventListener('click', closeDropdownOnClickOutside);
        if (currentPortfolio.value?.id && window.Echo) {
            window.Echo.leave(`portfolio-${currentPortfolio.value.id}`);
        }
    });

    const isPro = computed(() => page.props.auth?.user?.tier === 'pro');

    return {
        sidebarOpen,
        portfolios,
        currentPortfolio,
        portfolioDropdownOpen,
        togglePortfolioDropdown,
        selectPortfolio,
        getPortfolioInitial,
        currentPortfolioInitial,
        showAddPortfolioModal,
        openAddPortfolioModal,
        closeAddPortfolioModal,
        isTradesSection,
        tradesOpen,
        toggleTradesMenu,
        menuItems,
        tradesSubmenu,
        isPro
    };
}