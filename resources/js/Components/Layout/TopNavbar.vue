<script setup>
import { usePage, router, Link } from '@inertiajs/vue3';
import Dropdown from '@/Components/Common/Dropdown.vue';
import DropdownLink from '@/Components/Common/DropdownLink.vue';
import { computed, inject, ref } from 'vue';
import { Menu, X, Plus, Link2, Settings, HelpCircle, LogOut, ChevronDown, Sun, Moon, Zap } from 'lucide-vue-next';
import { useDarkMode } from '@/Composables/useDarkMode';
import { useLoadingState } from '@/Composables/useLoadingState';
import LiveClock from '@/Components/Common/LiveClock.vue';

const page = usePage();
const sidebarOpen = inject('sidebarOpen', ref(true));
const { showLoading } = useLoadingState();

const { isDark, toggleDarkMode } = useDarkMode();

const isPro = computed(() => page.props.auth.user?.tier === 'pro');
const user = computed(() => page.props.auth.user);
const currentPortfolio = computed(() => page.props.currentPortfolio);

const handleLogout = () => {
    showLoading(5000);
    router.post(route('logout'));
};

const goToSync = () => {
    if (currentPortfolio.value) {
        router.get(route('portfolios.show', currentPortfolio.value.id) + '?tab=connection');
    } else {
        router.get(route('portfolios.index'));
    }
};

const appName = 'Synergy';
</script>

<template>
  <nav class="h-[60px] lg:h-[70px] bg-white/80 dark:bg-slate-900/80 backdrop-blur-md border-b border-gray-200/50 dark:border-slate-800/50 z-40 flex-shrink-0 transition-colors duration-300">
    <div class="h-full flex items-center justify-between px-5">
      <!-- Left Section -->
      <div class="flex items-center gap-3">
        <button @click="sidebarOpen = !sidebarOpen" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors">
          <Menu class="w-6 h-6 text-gray-600 dark:text-slate-400" />
        </button>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ appName }}</h1>
      </div>

      <!-- Right Section -->
      <div class="flex items-center gap-3">
        <!-- Live Clock -->
        <LiveClock />

        <!-- Theme Toggle -->
        <button 
          @click="toggleDarkMode"
          class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-600 dark:text-slate-400 transition-colors"
          title="Toggle Theme"
        >
          <Sun v-if="isDark" class="w-5 h-5 text-amber-400" />
          <Moon v-else class="w-5 h-5" />
        </button>

        <!-- Add Trade Button -->
        <Link
          :href="route('trades.create')"
          class="group flex items-center bg-gray-900 text-white rounded-xl h-10 px-2.5 hover:px-4 transition-all duration-300 ease-out overflow-hidden"
          aria-label="Add Trade"
          title="Log manual trade"
        >
          <Plus class="w-5 h-5 flex-shrink-0" :stroke-width="2.5" />
          <span class="max-w-0 opacity-0 group-hover:max-w-[100px] group-hover:opacity-100 transition-all duration-300 ease-out whitespace-nowrap overflow-hidden">
            <span class="pl-2 font-semibold text-sm tracking-wide">Add Trade</span>
          </span>
        </Link>

        <!-- Connect MT5 Button -->
        <button
          @click="goToSync"
          class="group flex items-center bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-100 dark:border-indigo-500/20 text-indigo-600 dark:text-indigo-400 rounded-xl h-10 px-2.5 hover:px-4 transition-all duration-300 ease-out overflow-hidden cursor-pointer hover:bg-indigo-100 dark:hover:bg-indigo-900/50"
          aria-label="Connect to MT5"
        >
          <Zap class="w-5 h-5 flex-shrink-0" :stroke-width="2.5" />
          <span class="max-w-0 opacity-0 group-hover:max-w-[130px] group-hover:opacity-100 transition-all duration-300 ease-out whitespace-nowrap overflow-hidden">
            <span class="pl-2 font-semibold text-sm tracking-wide">Sync MT5</span>
          </span>
        </button>

        <!-- User Menu Dropdown -->
        <div class="relative">
          <Dropdown align="right" width="56">
            <template #trigger>
              <button class="flex items-center gap-2 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors">
                <div class="w-8 h-8 bg-gradient-to-br from-indigo-500 to-purple-500 rounded-full flex items-center justify-center text-white font-bold text-sm">
                  {{ user?.name?.charAt(0).toUpperCase() || 'U' }}
                </div>
                <ChevronDown class="w-4 h-4 text-gray-500 dark:text-slate-400" />
              </button>
            </template>

            <template #content>
              <div class="px-4 py-3 border-b border-gray-100 dark:border-slate-800">
                <div class="text-sm font-bold text-gray-900 dark:text-white">{{ user?.name }}</div>
                <div class="text-xs text-gray-500 dark:text-slate-400 truncate">{{ user?.email }}</div>
              </div>

              <DropdownLink :href="route('profile.edit')" class="flex items-center gap-2 dark:text-slate-300 dark:hover:bg-slate-800">
                <Settings class="w-4 h-4" /> Settings
              </DropdownLink>

              <DropdownLink :href="route('profile.edit')" class="flex items-center gap-2 dark:text-slate-300 dark:hover:bg-slate-800">
                <HelpCircle class="w-4 h-4" /> Help & Support
              </DropdownLink>

              <hr class="my-2 border-gray-100 dark:border-slate-800">

              <DropdownLink as="button" @click="handleLogout" class="flex items-center gap-2 w-full text-rose-600 dark:text-rose-400 dark:hover:bg-slate-800">
                <LogOut class="w-4 h-4" /> Logout
              </DropdownLink>
            </template>
          </Dropdown>
        </div>
      </div>
    </div>
  </nav>

</template>