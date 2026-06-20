<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { ArrowLeft, Download, ExternalLink } from 'lucide-vue-next';

const props = defineProps({
    portfolio: Object,
    readme: {
        type: String,
        default: '',
    },
    downloadUrl: String,
    rawReadmeUrl: String,
    syncUrl: String,
});

const escapeHtml = (value) => String(value)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');

const renderInline = (value) => escapeHtml(value)
    .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
    .replace(/\*(.*?)\*/g, '<em>$1</em>')
    .replace(/`([^`]+)`/g, '<code>$1</code>');

const flushTable = (blocks, tableLines) => {
    if (!tableLines.length) return;

    blocks.push({
        type: 'table',
        content: tableLines.join('\n'),
    });

    tableLines.length = 0;
};

const readmeBlocks = computed(() => {
    const blocks = [];
    const tableLines = [];
    let codeFence = null;
    let codeLines = [];

    props.readme.split(/\r?\n/).forEach((line) => {
        const fence = line.match(/^```(.*)$/);
        if (fence) {
            flushTable(blocks, tableLines);

            if (codeFence !== null) {
                blocks.push({
                    type: 'code',
                    language: codeFence,
                    content: codeLines.join('\n'),
                });
                codeFence = null;
                codeLines = [];
            } else {
                codeFence = fence[1].trim() || 'text';
            }

            return;
        }

        if (codeFence !== null) {
            codeLines.push(line);
            return;
        }

        if (line.trim().startsWith('|')) {
            tableLines.push(line);
            return;
        }

        flushTable(blocks, tableLines);

        if (!line.trim()) {
            blocks.push({ type: 'space' });
            return;
        }

        const heading = line.match(/^(#{1,3})\s+(.*)$/);
        if (heading) {
            blocks.push({
                type: `h${heading[1].length}`,
                content: renderInline(heading[2]),
            });
            return;
        }

        const bullet = line.match(/^\s*[-*]\s+(.*)$/);
        if (bullet) {
            blocks.push({
                type: 'bullet',
                content: renderInline(bullet[1]),
            });
            return;
        }

        const step = line.match(/^\s*(\d+)\.\s+(.*)$/);
        if (step) {
            blocks.push({
                type: 'step',
                number: step[1],
                content: renderInline(step[2]),
            });
            return;
        }

        blocks.push({
            type: 'paragraph',
            content: renderInline(line.trim()),
        });
    });

    flushTable(blocks, tableLines);

    if (codeFence !== null) {
        blocks.push({
            type: 'code',
            language: codeFence,
            content: codeLines.join('\n'),
        });
    }

    return blocks;
});
</script>

<template>
    <Head title="UltraSync v2 README" />

    <AuthenticatedLayout>
        <div class="mx-auto w-full max-w-screen-2xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <Link
                        :href="syncUrl"
                        class="inline-flex items-center gap-2 text-xs font-black uppercase tracking-widest text-slate-500 hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-300"
                    >
                        <ArrowLeft class="h-4 w-4" />
                        MT5 Connection Center
                    </Link>
                    <h1 class="mt-3 text-3xl font-black text-slate-950 dark:text-white">
                        UltraSync v2 README
                    </h1>
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                        {{ portfolio ? `Setup guide for ${portfolio.name}` : 'Setup guide for the MT5 UltraSync package.' }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a
                        :href="downloadUrl"
                        download
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 text-xs font-black uppercase tracking-widest text-white hover:bg-indigo-700"
                    >
                        <Download class="h-4 w-4" />
                        Download EA
                    </a>
                    <a
                        :href="rawReadmeUrl"
                        target="_blank"
                        rel="noreferrer"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 text-xs font-black uppercase tracking-widest text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <ExternalLink class="h-4 w-4" />
                        Raw Markdown
                    </a>
                </div>
            </div>

            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8">
                <template v-for="(block, index) in readmeBlocks" :key="`${block.type}-${index}`">
                    <h1
                        v-if="block.type === 'h1'"
                        class="mb-5 text-2xl font-black text-slate-950 dark:text-white"
                        v-html="block.content"
                    />
                    <h2
                        v-else-if="block.type === 'h2'"
                        class="mb-3 mt-8 border-t border-slate-100 pt-6 text-xl font-black text-slate-950 dark:border-slate-800 dark:text-white"
                        v-html="block.content"
                    />
                    <h3
                        v-else-if="block.type === 'h3'"
                        class="mb-3 mt-6 text-base font-black text-slate-950 dark:text-white"
                        v-html="block.content"
                    />
                    <div v-else-if="block.type === 'bullet'" class="mb-2 flex gap-3 text-sm leading-7 text-slate-600 dark:text-slate-300">
                        <span class="mt-3 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span>
                        <p v-html="block.content"></p>
                    </div>
                    <div v-else-if="block.type === 'step'" class="mb-3 flex gap-3 text-sm leading-7 text-slate-600 dark:text-slate-300">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-xs font-black text-white">
                            {{ block.number }}
                        </span>
                        <p v-html="block.content"></p>
                    </div>
                    <pre
                        v-else-if="block.type === 'table'"
                        class="mb-5 overflow-x-auto rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs leading-6 text-slate-700 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300"
                    >{{ block.content }}</pre>
                    <pre
                        v-else-if="block.type === 'code'"
                        class="mb-5 overflow-x-auto rounded-xl bg-slate-950 p-4 text-xs font-semibold leading-6 text-slate-100"
                    ><code>{{ block.content }}</code></pre>
                    <div v-else-if="block.type === 'space'" class="h-2"></div>
                    <p
                        v-else
                        class="mb-3 text-sm leading-7 text-slate-600 dark:text-slate-300"
                        v-html="block.content"
                    />
                </template>
            </article>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(code) {
    border-radius: 0.375rem;
    background: rgb(241 245 249);
    padding: 0.125rem 0.375rem;
    color: rgb(79 70 229);
    font-size: 0.85em;
    font-weight: 700;
}

:global(.dark) :deep(code) {
    background: rgb(15 23 42);
    color: rgb(199 210 254);
}

:deep(pre code) {
    background: transparent;
    padding: 0;
    color: inherit;
    font-size: inherit;
}
</style>
