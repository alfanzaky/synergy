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
    tradesSubmenu
} = useSidebar();

</script>

<template>
  <aside
    :class="[sidebarOpen ? 'w-72' : 'w-20']"
    class="h-full bg-white/70 dark:bg-slate-950/70 backdrop-blur-2xl text-slate-800 dark:text-white transition-all duration-500 ease-in-out z-50 flex-shrink-0 border-r border-slate-200/50 dark:border-white/5 shadow-2xl"
  >
    <!-- Portfolio Selector Section -->
    <div class="h-24 flex items-center justify-center border-b border-slate-200/50 dark:border-white/5 px-4 relative portfolio-selector">
      <button
        @click="togglePortfolioDropdown"
        class="flex items-center gap-3 w-full hover:bg-slate-200/50 dark:hover:bg-white/5 p-2.5 transition-all duration-300 active:scale-[0.98] group"
        :class="{ 'justify-center': !sidebarOpen, 'bg-slate-100/80 ring-1 ring-slate-200 dark:bg-white/5 dark:ring-1 dark:ring-white/10': portfolioDropdownOpen }"
        style="border-radius: var(--ut-card-radius)"
      >
        <div 
          class="w-11 h-11 bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center flex-shrink-0 font-black text-white text-xl group-hover:scale-105 transition-transform"
          style="border-radius: var(--ut-control-radius)"
        >
          {{ currentPortfolioInitial }}
        </div>
        <div v-if="sidebarOpen" class="flex-1 text-left min-w-0">
          <p class="font-bold text-sm truncate tracking-tight">{{ currentPortfolio?.name || 'Default Portfolio' }}</p>
          <p class="text-[10px] text-slate-500 dark:text-slate-400 font-mono tracking-tighter">{{ formatCurrency(currentPortfolio?.balance || 0, currentPortfolio?.currency || 'USD') }}</p>
        </div>
        <ChevronDown v-if="sidebarOpen" class="w-4 h-4 text-slate-500 transition-transform duration-500" :class="{ 'rotate-180 text-slate-900 dark:text-white': portfolioDropdownOpen }" />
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
            class="absolute top-[85%] left-4 right-4 bg-white/90 dark:bg-slate-900/90 border border-slate-200/50 dark:border-white/10 z-[60] overflow-hidden backdrop-blur-xl shadow-lg"
            style="border-radius: var(--ut-card-radius)"
        >
            <div class="p-2 max-h-64 overflow-y-auto custom-scrollbar">
                <template v-if="portfolios.length > 0">
                    <button
                        v-for="portfolio in portfolios"
                        :key="portfolio.id"
                        @click="selectPortfolio(portfolio)"
                        :class="[currentPortfolio?.id === portfolio.id ? 'bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-500/20' : 'border border-transparent hover:bg-slate-100 dark:hover:bg-white/5 text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white']"
                        class="w-full flex items-center gap-3 p-2.5 transition-all group mb-1 last:mb-0"
                        style="border-radius: var(--ut-control-radius)"
                    >
                        <div 
                          class="w-8 h-8 flex items-center justify-center font-bold text-xs flex-shrink-0 transition-colors" 
                          :class="[currentPortfolio?.id === portfolio.id ? 'bg-indigo-500 text-white' : 'bg-slate-100 dark:bg-slate-700 text-slate-500 dark:text-slate-400 group-hover:bg-slate-200 dark:group-hover:bg-slate-600 group-hover:text-slate-900 dark:group-hover:text-white']"
                          style="border-radius: calc(var(--ut-control-radius) - 2px)"
                        >
                            {{ getPortfolioInitial(portfolio) }}
                        </div>
                        <div class="flex-1 text-left min-w-0">
                            <p class="text-xs font-bold truncate">{{ portfolio.name }}</p>
                            <p class="text-[9px] text-slate-500 font-mono">{{ formatCurrency(portfolio.balance, portfolio.currency) }}</p>
                        </div>
                        <Check v-if="currentPortfolio?.id === portfolio.id" class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" />
                    </button>
                </template>
            </div>
            <div class="p-2 bg-slate-50/50 dark:bg-white/[0.02] border-t border-slate-100 dark:border-white/5">
                <button 
                  @click="openAddPortfolioModal" 
                  class="w-full flex items-center justify-center gap-2 py-2.5 text-indigo-600 dark:text-indigo-400 hover:bg-slate-100 dark:hover:bg-white/5 transition-all text-xs font-bold"
                  style="border-radius: var(--ut-control-radius)"
                >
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
          :class="[item.isActive ? 'bg-gradient-to-r from-indigo-600 to-indigo-500 text-white translate-x-1' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white hover:translate-x-1']"
          class="flex items-center gap-3 px-4 py-3.5 transition-all duration-300 group"
          style="border-radius: var(--ut-control-radius)"
        >
          <component :is="item.icon" class="w-5 h-5 flex-shrink-0" :stroke-width="item.isActive ? 2.5 : 2" />
          <span v-if="sidebarOpen" class="text-sm font-bold tracking-tight">{{ item.label }}</span>
        </Link>

        <!-- Trades Section with Submenu (Insert after Dashboard) -->
        <div v-if="index === 0">
            <button
                v-if="sidebarOpen"
                @click="toggleTradesMenu"
                :class="[isTradesSection ? 'bg-gradient-to-r from-indigo-600 to-indigo-500 text-white' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white hover:translate-x-1']"
                class="w-full flex items-center gap-3 px-4 py-3.5 transition-all duration-300 group mt-2"
                style="border-radius: var(--ut-control-radius)"
            >
                <Zap class="w-5 h-5 flex-shrink-0" :stroke-width="isTradesSection ? 2.5 : 2" />
                <span class="flex-1 text-left text-sm font-bold tracking-tight">Trades</span>
                <ChevronDown
                    class="w-4 h-4 text-slate-500 transition-transform duration-500"
                    :class="{ 'rotate-180 text-slate-900 dark:text-white': tradesOpen }"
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
                <div v-if="tradesOpen && sidebarOpen" class="overflow-hidden mt-1 ml-4 space-y-1 border-l border-slate-200 dark:border-white/10 pl-4 py-1">
                    <Link
                        v-for="sub in tradesSubmenu"
                        :key="sub.label"
                        :href="route(sub.routeName)"
                        :class="[sub.isActive ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200']"
                        class="flex items-center gap-3 py-2 transition-all duration-200 text-[13px]"
                        style="border-radius: calc(var(--ut-control-radius) - 4px)"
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
                    :class="[sub.isActive ? 'bg-indigo-600 text-white' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white']"
                    class="flex items-center justify-center px-4 py-3.5 transition-all duration-300"
                    style="border-radius: var(--ut-control-radius)"
                >
                    <component :is="sub.icon" class="w-5 h-5" :stroke-width="sub.isActive ? 2.5 : 2" />
                </Link>
            </div>
        </div>

        <!-- Other Menu Items (Skip first as it is handled above) -->
        <Link
          v-if="index > 0"
          :href="route(item.routeName)"
          :class="[item.isActive ? 'bg-gradient-to-r from-indigo-600 to-indigo-500 text-white translate-x-1' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white hover:translate-x-1']"
          class="flex items-center gap-3 px-4 py-3.5 transition-all duration-300 group"
          style="border-radius: var(--ut-control-radius)"
        >
          <component :is="item.icon" class="w-5 h-5 flex-shrink-0" :stroke-width="item.isActive ? 2.5 : 2" />
          <span v-if="sidebarOpen" class="text-sm font-bold tracking-tight">{{ item.label }}</span>
        </Link>
      </template>

    </nav>


  </aside>

  <!-- Add Portfolio Modal Extracted -->
  <AddPortfolioModal :show="showAddPortfolioModal" @close="closeAddPortfolioModal" />
</template>
