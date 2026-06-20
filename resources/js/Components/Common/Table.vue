<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronDown, SlidersHorizontal, ClipboardList } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
  title: {
    type: String,
    required: true,
  },
  dataQuery: {
    type: Object,
    required: true,
    default: () => ({ data: [], meta: null, links: [] })
  },
  emptyTitle: {
    type: String,
    default: 'No data found'
  },
  emptyMessage: {
    type: String,
    default: 'Content will appear here once available.'
  }
});

const showPagination = computed(() => {
  return props.dataQuery.data && props.dataQuery.data.length > 0 && (
    (props.dataQuery.meta && props.dataQuery.meta.last_page > 1) || 
    (props.dataQuery.last_page > 1)
  );
});

const getPaginationLinkClasses = (link) => {
  return [
    link.active 
      ? 'bg-indigo-600 text-white border-indigo-600' 
      : (link.url ? 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-700 hover:border-slate-300 dark:hover:border-slate-600' : 'bg-slate-50 dark:bg-slate-900 border-slate-100 dark:border-slate-800 text-slate-400 dark:text-slate-600 cursor-not-allowed opacity-50')
  ];
};
</script>

<template>
  <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col transition-colors duration-300">
    <!-- Table Header Actions -->
    <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 flex items-center justify-between bg-white dark:bg-slate-900 transition-colors duration-300">
      <h3 class="text-base font-semibold text-gray-800 dark:text-white">{{ title }}</h3>
      <div class="flex items-center gap-2">
        <slot name="table-actions">
          <!-- Default Action Trigger -->
          <button class="inline-flex items-center justify-center px-3 py-1.5 text-sm font-medium rounded-lg text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-900 focus:outline-none">
            Actions
            <ChevronDown class="w-4 h-4 ml-1.5 text-slate-400 dark:text-slate-500" />
          </button>
          
          <!-- Default Settings Icon -->
          <button class="inline-flex items-center justify-center p-2 rounded-lg text-slate-400 dark:text-slate-500 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 transition-colors focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-900 focus:outline-none" title="Table Settings">
            <SlidersHorizontal class="w-5 h-5" />
          </button>
        </slot>
      </div>
    </div>
    
    <!-- Table Scroller Wrapper -->
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-slate-50/50 dark:bg-slate-800/50 border-b border-gray-100 dark:border-slate-800 text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">
            <!-- Inject dynamic <th> columns here -->
            <slot name="header"></slot>
          </tr>
        </thead>
        
        <tbody class="divide-y divide-gray-100 dark:divide-slate-800 text-sm align-middle">
          
          <!-- Empty State -->
          <tr v-if="!dataQuery.data || dataQuery.data.length === 0">
            <td colspan="10" class="px-6 py-16 text-center text-slate-400 dark:text-slate-500">
              <div class="flex flex-col items-center justify-center">
                <slot name="empty-icon">
                    <ClipboardList class="w-12 h-12 mb-3 text-slate-200 dark:text-slate-800" :stroke-width="1.5" />
                </slot>
                <p class="font-medium text-slate-600 dark:text-slate-400">{{ emptyTitle }}</p>
                <p class="text-xs mt-1">{{ emptyMessage }}</p>
              </div>
            </td>
          </tr>
          
          <!-- Iterated Data -->
          <tr 
            v-for="(item, index) in dataQuery.data" 
            :key="item.id || index"
            class="hover:bg-slate-50/70 dark:hover:bg-slate-800/70 text-slate-700 dark:text-slate-300 transition-colors group"
          >
            <!-- Inject dynamic <td> structure here, item is exposed back to parent -->
            <slot name="row" :item="item"></slot>
          </tr>
        </tbody>
      </table>
    </div>
    
    <!-- Automatic Pagination Footer -->
    <div v-if="showPagination" class="px-6 py-4 border-t border-gray-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30 flex flex-col sm:flex-row gap-4 justify-between items-center text-sm text-slate-600 dark:text-slate-400">
      <div>
        Showing <span class="font-medium text-slate-900 dark:text-white">{{ dataQuery.meta?.from || dataQuery.from || 1 }}</span> to <span class="font-medium text-slate-900 dark:text-white">{{ dataQuery.meta?.to || dataQuery.to || dataQuery.data.length }}</span> of <span class="font-medium text-slate-900 dark:text-white">{{ dataQuery.meta?.total || dataQuery.total || dataQuery.data.length }}</span> items
      </div>
      
      <div class="flex flex-wrap gap-1.5">
        <Link 
          v-for="(link, i) in dataQuery.meta?.links || dataQuery.links || []" 
          :key="i"
          :href="link.url || '#'"
          class="px-3 py-1.5 rounded-md border text-xs font-medium transition-colors"
          :class="getPaginationLinkClasses(link)"
          v-html="link.label"
          preserve-scroll
        ></Link>
      </div>
    </div>

  </div>
</template>
