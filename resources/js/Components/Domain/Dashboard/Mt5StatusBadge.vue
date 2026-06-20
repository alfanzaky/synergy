<script setup>
import { computed } from 'vue';
import { useMt5 } from '@/Composables/useMt5';

const props = defineProps({
    health: {
        type: Object,
        default: () => ({
            status: 'never_connected',
            label: 'Belum Terhubung',
            lastSyncAt: null,
            lastError: null,
            syncStatus: null,
            hasSyncedBefore: false,
            showBadge: false,
        }),
    },
});

const { isConnected, lastSync } = useMt5();

const healthValue = (...keys) => {
    for (const key of keys) {
        if (props.health?.[key] !== undefined && props.health?.[key] !== null) {
            return props.health[key];
        }
    }

    return null;
};

const normalizedStatus = computed(() => (
    String(healthValue('status', 'state') || 'never_connected').toLowerCase()
));

const lastSyncAt = computed(() => healthValue(
    'lastSyncAt',
    'last_sync_at',
    'last_synced_at',
));

const displayLastSyncAt = computed(() => (
    isConnected.value && lastSync.value
        ? lastSync.value
        : lastSyncAt.value
));

const formattedDateTime = (value) => {
    if (!value) return null;

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return String(value);
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date);
};

const formattedLastSync = computed(() => formattedDateTime(displayLastSyncAt.value));

const lastError = computed(() => healthValue(
    'lastError',
    'last_error',
    'error',
    'message',
));

const hasLastSync = computed(() => Boolean(lastSyncAt.value));

const statusState = computed(() => {
    if (isConnected.value) {
        return 'live';
    }

    if (['syncing', 'importing', 'processing'].includes(normalizedStatus.value)) {
        return 'syncing';
    }

    if (['error', 'failed', 'invalid', 'unauthorized'].includes(normalizedStatus.value)) {
        return hasLastSync.value ? 'disconnected' : 'error';
    }

    if (['stale', 'expired'].includes(normalizedStatus.value)) {
        return 'stale';
    }

    if (['disconnected', 'offline', 'timeout', 'closed'].includes(normalizedStatus.value) && hasLastSync.value) {
        return 'disconnected';
    }

    if (['online', 'connected', 'active'].includes(normalizedStatus.value)) {
        return hasLastSync.value ? 'synced-before' : 'never-connected';
    }

    if (['synced', 'synced_before', 'history_synced'].includes(normalizedStatus.value) || hasLastSync.value) {
        return 'synced-before';
    }

    return 'never-connected';
});

const statusConfig = computed(() => {
    const configs = {
        'never-connected': {
            label: 'Belum Terhubung',
            description: 'MT5 belum pernah mengirim data.',
            ledClass: 'bg-slate-400',
            textClass: 'text-slate-600 dark:text-slate-300',
            borderClass: 'border-gray-100 dark:border-slate-700/70',
            bgClass: 'bg-gray-50 dark:bg-slate-800/70',
        },
        'synced-before': {
            label: 'Pernah Sync',
            description: formattedLastSync.value
                ? `Terakhir sync ${formattedLastSync.value}`
                : 'MT5 pernah berhasil sinkron.',
            ledClass: 'bg-sky-500',
            textClass: 'text-sky-700 dark:text-sky-300',
            borderClass: 'border-sky-100 dark:border-sky-500/30',
            bgClass: 'bg-sky-50 dark:bg-sky-500/10',
        },
        live: {
            label: 'MT5 Live',
            description: formattedLastSync.value
                ? `Live aktif · update terakhir ${formattedLastSync.value}`
                : 'Sinkronisasi realtime aktif.',
            ledClass: 'bg-emerald-500',
            textClass: 'text-emerald-700 dark:text-emerald-300',
            borderClass: 'border-emerald-100 dark:border-emerald-500/30',
            bgClass: 'bg-emerald-50 dark:bg-emerald-500/10',
        },
        syncing: {
            label: 'Sedang Sync',
            description: formattedLastSync.value
                ? `Update terakhir ${formattedLastSync.value}`
                : 'Sedang menerima data MT5.',
            ledClass: 'bg-amber-500 animate-pulse',
            textClass: 'text-amber-700 dark:text-amber-300',
            borderClass: 'border-amber-100 dark:border-amber-500/30',
            bgClass: 'bg-amber-50 dark:bg-amber-500/10',
        },
        disconnected: {
            label: 'Sync Terputus',
            description: formattedLastSync.value
                ? `Terakhir sync ${formattedLastSync.value}`
                : 'MT5 pernah sync, tapi sekarang terputus.',
            ledClass: 'bg-rose-500',
            textClass: 'text-rose-700 dark:text-rose-300',
            borderClass: 'border-rose-100 dark:border-rose-500/30',
            bgClass: 'bg-rose-50 dark:bg-rose-500/10',
        },
        stale: {
            label: 'Data Lama',
            description: formattedLastSync.value
                ? `Update terakhir ${formattedLastSync.value}`
                : 'Data MT5 belum update lagi.',
            ledClass: 'bg-orange-500',
            textClass: 'text-orange-700 dark:text-orange-300',
            borderClass: 'border-orange-100 dark:border-orange-500/30',
            bgClass: 'bg-orange-50 dark:bg-orange-500/10',
        },
        error: {
            label: 'Setup Error',
            description: lastError.value || 'Cek token, URL WebRequest, atau EA MT5.',
            ledClass: 'bg-rose-500',
            textClass: 'text-rose-700 dark:text-rose-300',
            borderClass: 'border-rose-100 dark:border-rose-500/30',
            bgClass: 'bg-rose-50 dark:bg-rose-500/10',
        },
    };

    return configs[statusState.value] || configs['never-connected'];
});

const pingClass = computed(() => {
    if (statusState.value !== 'live') return '';

    return 'animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75';
});

const tooltipText = computed(() => {
    const parts = [
        statusConfig.value.label,
        statusConfig.value.description,
    ];

    if (lastError.value && statusState.value !== 'error') {
        parts.push(`Error: ${lastError.value}`);
    }

    return parts.filter(Boolean).join(' — ');
});
</script>

<template>
    <div
        class="flex items-center gap-2.5 rounded-xl border px-3 py-1.5 transition-colors duration-200"
        :class="[statusConfig.borderClass, statusConfig.bgClass]"
        :title="tooltipText"
    >
        <div class="relative flex h-2.5 w-2.5 shrink-0">
            <span
                v-if="statusState === 'live'"
                :class="pingClass"
            />

            <span
                class="relative inline-flex h-2.5 w-2.5 rounded-full"
                :class="statusConfig.ledClass"
            />
        </div>

        <div class="min-w-0 leading-none">
            <span
                class="block text-[11px] font-black uppercase tracking-tight"
                :class="statusConfig.textClass"
            >
                {{ statusConfig.label }}
            </span>

            <span
                class="mt-1 hidden max-w-[180px] truncate text-[10px] font-semibold text-slate-500 dark:text-slate-300 lg:block"
            >
                {{ statusConfig.description }}
            </span>
        </div>
    </div>
</template>
