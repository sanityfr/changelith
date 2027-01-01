<script setup lang="ts">
import { computed } from 'vue';

import type { ComparisonPreviewFile } from '@/types';
import { formatFileSize } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        file: ComparisonPreviewFile;
        label: string;
        /** Headers that exist only in this file — highlighted as structural. */
        uniqueColumns?: string[];
    }>(),
    {
        uniqueColumns: () => [],
    },
);

const remaining = computed(() =>
    Math.max(0, props.file.row_count - props.file.sample_rows.length),
);

function isUnique(header: string): boolean {
    return props.uniqueColumns.includes(header);
}

function isEmpty(cell: string | null): boolean {
    return cell === null || cell === '';
}
</script>

<template>
    <section>
        <header
            class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 border-b border-line-strong pb-3"
        >
            <div class="min-w-0">
                <p class="eyebrow">{{ label }}</p>
                <p
                    class="mt-2 truncate font-mono text-xs text-ink"
                    :title="file.name"
                >
                    {{ file.name }}
                </p>
            </div>

            <p class="font-mono text-[11px] text-muted tabular-nums">
                {{ formatFileSize(file.size) }} ·
                {{ file.row_count.toLocaleString() }} rows ·
                {{ file.column_count }} columns
            </p>
        </header>

        <div class="overflow-x-auto border-b border-line">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="border-b border-line">
                        <th
                            v-for="header in file.headers"
                            :key="header"
                            scope="col"
                            class="px-3 py-2 text-left font-mono text-[11px] tracking-wider whitespace-nowrap uppercase"
                            :class="
                                isUnique(header)
                                    ? 'text-modified'
                                    : 'text-muted'
                            "
                        >
                            {{ header }}
                            <span
                                v-if="isUnique(header)"
                                title="Only in this file"
                                >*</span
                            >
                        </th>
                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="(row, index) in file.sample_rows"
                        :key="index"
                        class="border-b border-line last:border-b-0"
                    >
                        <td
                            v-for="(cell, cellIndex) in row"
                            :key="cellIndex"
                            class="max-w-[12rem] truncate px-3 py-1.5 font-mono text-[11px]"
                            :class="
                                isEmpty(cell) ? 'text-faint' : 'text-ink-soft'
                            "
                        >
                            {{ isEmpty(cell) ? '—' : cell }}
                        </td>
                    </tr>

                    <tr v-if="file.sample_rows.length === 0">
                        <td
                            :colspan="file.headers.length"
                            class="px-3 py-5 text-sm text-muted"
                        >
                            No data rows.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <footer
            v-if="remaining > 0 || file.malformed_count > 0"
            class="flex flex-wrap gap-x-4 gap-y-1 py-3 text-xs text-muted"
        >
            <span v-if="remaining > 0" class="tabular-nums">
                Showing the first {{ file.sample_rows.length }} of
                {{ file.row_count.toLocaleString() }} rows.
            </span>
            <span v-if="file.malformed_count > 0" class="text-modified">
                {{ file.malformed_count }} row(s) have the wrong number of
                columns and will be skipped.
            </span>
        </footer>
    </section>
</template>
