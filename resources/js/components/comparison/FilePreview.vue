<script setup lang="ts">
import { computed } from 'vue';

import type { ComparisonPreviewFile } from '@/types';
import { cn, formatFileSize } from '@/lib/utils';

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
</script>

<template>
    <section class="rounded-xl border border-line bg-surface">
        <header class="border-b border-line px-4 py-3">
            <p class="text-xs font-semibold tracking-wide text-muted uppercase">
                {{ label }}
            </p>
            <p class="mt-0.5 truncate text-sm font-medium text-ink">
                {{ file.name }}
            </p>
            <p class="mt-0.5 text-xs text-muted">
                {{ formatFileSize(file.size) }} ·
                {{ file.row_count.toLocaleString() }} rows ·
                {{ file.column_count }} columns
            </p>
        </header>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr class="border-b border-line">
                        <th
                            v-for="header in file.headers"
                            :key="header"
                            scope="col"
                            class="px-3 py-2 text-left font-medium whitespace-nowrap"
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
                            >
                                *
                            </span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(row, index) in file.sample_rows"
                        :key="index"
                        class="border-b border-line/60 last:border-0"
                    >
                        <td
                            v-for="(cell, cellIndex) in row"
                            :key="cellIndex"
                            class="max-w-[12rem] truncate px-3 py-1.5 text-ink"
                            :class="
                                cn(
                                    cell === null || cell === ''
                                        ? 'text-muted/60'
                                        : '',
                                )
                            "
                        >
                            {{ cell === null || cell === '' ? '—' : cell }}
                        </td>
                    </tr>

                    <tr v-if="file.sample_rows.length === 0">
                        <td
                            :colspan="file.headers.length"
                            class="px-3 py-4 text-center text-muted"
                        >
                            No data rows.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <footer
            v-if="remaining > 0 || file.malformed_count > 0"
            class="border-t border-line px-4 py-2 text-xs text-muted"
        >
            <span v-if="remaining > 0">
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
