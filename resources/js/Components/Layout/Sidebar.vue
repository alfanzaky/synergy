<script setup>
import { Link } from '@inertiajs/vue3';
import { useFormatter } from '@/Composables/useFormatter';
import { useSidebar } from '@/Composables/useSidebar';
import { 
    LayoutDashboard, 
    Zap, 
    ChevronDown,
    Plus,
    Check
} from 'lucide-vue-next';
import AddPortfolioModal from '@/Components/Domain/Portfolio/AddPortfolioModal.vue';

const { formatCurrency } = useFormatter();
const {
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
} = useSidebar();

</script>

<template>
  <aside
    :class="[sidebarOpen ? 'w-72' : 'w-20']"
    class="h-full bg-gradient-to-b from-slate-900 to-slate-800 dark:from-slate-950 dark:to-slate-900 text-white transition-all duration-500 ease-in-out z-50 flex-shrink-0 border-r border-white/5"
  >
    <!-- Portfolio Selector Section -->
    <div class="h-24 flex items-center justify-center border-b border-white/5 px-4 relative portfolio-selector">
      <button
        @click="togglePortfolioDropdown"
        class="flex items-center gap-3 w-full hover:bg-white/5 rounded-2xl p-2.5 transition-all duration-300 active:scale-[0.98] group"
        :class="{ 'justify-center': !sidebarOpen, 'bg-white/5 ring-1 ring-white/10': portfolioDropdownOpen }"
      >
        <div class="w-11 h-11 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl flex items-center justify-center flex-shrink-0 font-black text-xl group-hover:scale-105 transition-transform">
          {{ currentPortfolioInitial }}
        </div>
        <div v-if="sidebarOpen" class="flex-1 text-left min-w-0">
          <p class="font-bold text-sm truncate tracking-tight">{{ currentPortfolio?.name || 'Default Portfolio' }}</p>
          <p class="text-[10px] text-slate-400 font-mono tracking-tighter">{{ formatCurrency(currentPortfolio?.balance || 0, currentPortfolio?.currency || 'USD') }}</p>
        </div>
        <ChevronDown v-if="sidebarOpen" class="w-4 h-4 text-slate-500 transition-transform duration-500" :class="{ 'rotate-180 text-white': portfolioDropdownOpen }" />
      </button>

      <!-- Portfolio Dropdown -->
      <transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="transform scale-95 opacity-0 -translate-y-2"
        enter-to-class="transform scale-100 opacity-100 translate-y-0"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="transform scale-100 opacity-100 translate-y-0"
        leave-to-class="transform scale-95 opacity-0 -translate-y-2"
      >
        <div
            v-if="portfolioDropdownOpen && sidebarOpen"
            class="absolute top-[85%] left-4 right-4 bg-slate-800 dark:bg-slate-900 border border-white/10 rounded-2xl z-[60] overflow-hidden backdrop-blur-xl"
        >
            <div class="p-2 max-h-64 overflow-y-auto custom-scrollbar">
                <template v-if="portfolios.length > 0">
                    <button
                        v-for="portfolio in portfolios"
                        :key="portfolio.id"
                        @click="selectPortfolio(portfolio)"
                        :class="[currentPortfolio?.id === portfolio.id ? 'bg-indigo-600/20 text-indigo-100 ring-1 ring-indigo-500/30' : 'hover:bg-white/5 text-slate-400 hover:text-white']"
                        class="w-full flex items-center gap-3 p-2.5 rounded-xl transition-all group mb-1 last:mb-0"
                    >
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-xs flex-shrink-0 transition-colors" :class="[currentPortfolio?.id === portfolio.id ? 'bg-indigo-500 text-white' : 'bg-slate-700 text-slate-400 group-hover:bg-slate-600 group-hover:text-white']">
                            {{ getPortfolioInitial(portfolio) }}
                        </div>
                        <div class="flex-1 text-left min-w-0">
                            <p class="text-xs font-bold truncate">{{ portfolio.name }}</p>
                            <p class="text-[9px] text-slate-500 font-mono">{{ formatCurrency(portfolio.balance, portfolio.currency) }}</p>
                        </div>
                        <Check v-if="currentPortfolio?.id === portfolio.id" class="w-3.5 h-3.5 text-indigo-400" />
                    </button>
                </template>
            </div>
            <div class="p-2 bg-white/[0.02] border-t border-white/5">
                <button @click="openAddPortfolioModal" class="w-full flex items-center justify-center gap-2 py-2.5 rounded-xl text-indigo-400 hover:bg-indigo-500/10 transition-all text-xs font-bold">
                    <Plus class="w-4 h-4" />
                    Add Portfolio
                </button>
            </div>
        </div>
      </transition>
    </div>

    <!-- Menu Items -->
    <nav class="flex-1 px-3 py-6 space-y-2 overflow-y-auto custom-scrollbar">

      <!-- Menu Loop -->
      <template v-for="(item, index) in menuItems" :key="item.label">
        
        <!-- Dashboard Specific (First Item) -->
        <Link
          v-if="index === 0"
          :href="route(item.routeName)"
          :class="[item.isActive ? 'bg-gradient-to-r from-indigo-600 to-indigo-500 text-white  translate-x-1' : 'text-slate-400 hover:bg-white/5 hover:text-white hover:translate-x-1']"
          class="flex items-center gap-3 px-4 py-3.5 rounded-2xl transition-all duration-300 group"
        >
          <component :is="item.icon" class="w-5 h-5 flex-shrink-0" :stroke-width="item.isActive ? 2.5 : 2" />
          <span v-if="sidebarOpen" class="text-sm font-bold tracking-tight">{{ item.label }}</span>
        </Link>

        <!-- Trades Section with Submenu (Insert after Dashboard) -->
        <div v-if="index === 0">
            <button
                v-if="sidebarOpen"
                @click="toggleTradesMenu"
                :class="[isTradesSection ? 'bg-gradient-to-r from-indigo-600 to-indigo-500 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white hover:translate-x-1']"
                class="w-full flex items-center gap-3 px-4 py-3.5 rounded-2xl transition-all duration-300 group mt-2"
            >
                <Zap class="w-5 h-5 flex-shrink-0" :stroke-width="isTradesSection ? 2.5 : 2" />
                <span class="flex-1 text-left text-sm font-bold tracking-tight">Trades</span>
                <ChevronDown
                    class="w-4 h-4 text-slate-500 transition-transform duration-500"
                    :class="{ 'rotate-180 text-white': tradesOpen }"
                />
            </button>

            <!-- Submenu Expansion -->
            <transition
                enter-active-class="transition-all duration-300 ease-out"
                enter-from-class="opacity-0 -translate-y-2 max-h-0"
                enter-to-class="opacity-100 translate-y-0 max-h-40"
                leave-active-class="transition-all duration-200 ease-in"
                leave-from-class="opacity-100 translate-y-0 max-h-40"
                leave-to-class="opacity-0 -translate-y-2 max-h-0"
            >
                <div v-if="tradesOpen && sidebarOpen" class="overflow-hidden mt-1 ml-4 space-y-1 border-l border-white/10 pl-4 py-1">
                    <Link
                        v-for="sub in tradesSubmenu"
                        :key="sub.label"
                        :href="route(sub.routeName)"
                        :class="[sub.isActive ? 'text-indigo-400 font-bold' : 'text-slate-500 hover:text-slate-200']"
                        class="flex items-center gap-3 py-2 rounded-lg transition-all duration-200 text-[13px]"
                    >
                        <div v-if="sub.isActive" class="w-1 h-1 rounded-full bg-indigo-500"></div>
                        {{ sub.label }}
                    </Link>
                </div>
            </transition>

            <!-- Collapsed state Icons for Submenu -->
            <div v-if="!sidebarOpen" class="space-y-1 mt-2">
                <Link
                    v-for="sub in tradesSubmenu"
                    :key="sub.label"
                    :href="route(sub.routeName)"
                    :class="[sub.isActive ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white']"
                    class="flex items-center justify-center px-4 py-3.5 rounded-2xl transition-all duration-300"
                >
                    <component :is="sub.icon" class="w-5 h-5" :stroke-width="sub.isActive ? 2.5 : 2" />
                </Link>
            </div>
        </div>

        <!-- Other Menu Items (Skip first as it is handled above) -->
        <Link
          v-if="index > 0"
          :href="route(item.routeName)"
          :class="[item.isActive ? 'bg-gradient-to-r from-indigo-600 to-indigo-500 text-white  translate-x-1' : 'text-slate-400 hover:bg-white/5 hover:text-white hover:translate-x-1']"
          class="flex items-center gap-3 px-4 py-3.5 rounded-2xl transition-all duration-300 group"
        >
          <component :is="item.icon" class="w-5 h-5 flex-shrink-0" :stroke-width="item.isActive ? 2.5 : 2" />
          <span v-if="sidebarOpen" class="text-sm font-bold tracking-tight">{{ item.label }}</span>
        </Link>
      </template>

    </nav>

    <!-- Footer Branding -->
    <div class="p-6">
      <div v-if="sidebarOpen" class="rounded-2xl p-4 text-center relative overflow-hidden group transition-all" :class="[isPro ? 'bg-indigo-500/10 border border-indigo-500/20' : 'bg-white/5 border border-white/5']">
        <div v-if="isPro" class="absolute top-0 right-0 w-16 h-16 bg-indigo-500/10 rounded-full -mr-8 -mt-8 blur-2xl"></div>
        <div class="relative z-10">
          <p class="text-[9px] font-black uppercase tracking-[0.2em] text-indigo-400 mb-1.5">{{ isPro ? 'Pro Member' : 'Free Plan' }}</p>
          <p class="text-[11px] font-medium text-slate-400 leading-tight">{{ isPro ? 'Unlimited Access Active' : 'Upgrade to Pro for more' }}</p>
        </div>
      </div>
    </div>
  </aside>

  <!-- Add Portfolio Modal Extracted -->
  <AddPortfolioModal :show="showAddPortfolioModal" @close="closeAddPortfolioModal" />
</template>


