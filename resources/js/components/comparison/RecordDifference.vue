<script setup lang="ts">
import { computed } from 'vue';

import type { ComparisonResultRow } from '@/types';

const props = defineProps<{
    columns: string[];
    result: ComparisonResultRow;
}>();

const changed = computed(() => new Set(props.result.changed_fields ?? []));

const changedCount = computed(
    () => props.columns.filter((column) => changed.value.has(column)).length,
);

function oldValue(column: string): string | null {
    return props.result.old_values?.[column] ?? null;
}

function newValue(column: string): string | null {
    return props.result.new_values?.[column] ?? null;
}

function display(value: string | null): string {
    return value === null || value === '' ? '—' : value;
}
</script>

<template>
    <div class="bg-sheet">
        <div
            class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 border-b border-line px-4 py-2"
        >
            <p class="eyebrow">Field detail</p>
            <p class="font-mono text-[11px] text-muted tabular-nums">
                {{ changedCount }} of {{ columns.length }} changed
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="border-b border-line">
                        <th
                            scope="col"
                            class="eyebrow px-4 py-2 text-left whitespace-nowrap"
                        >
                            Column
                        </th>
                        <th scope="col" class="eyebrow px-4 py-2 text-left">
                            Before
                        </th>
                        <th scope="col" class="eyebrow px-4 py-2 text-left">
                            After
                        </th>
                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="column in columns"
                        :key="column"
                        class="border-b border-line last:border-b-0"
                    >
                        <td
                            class="px-4 py-2 align-top font-mono text-[11px] break-all text-muted"
                        >
                            {{ column }}
                        </td>
                        <td
                            class="px-4 py-2 align-top font-mono text-xs break-all"
                            :class="
                                changed.has(column)
                                    ? 'bg-removed-soft/50 text-removed'
                                    : 'text-ink-soft'
                            "
                        >
                            {{ display(oldValue(column)) }}
                        </td>
                        <td
                            class="px-4 py-2 align-top font-mono text-xs break-all"
                            :class="
                                changed.has(column)
                                    ? 'bg-added-soft/50 text-added'
                                    : 'text-ink-soft'
                            "
                        >
                            {{ display(newValue(column)) }}
                        </td>
                    </tr>

                    <tr v-if="columns.length === 0">
                        <td colspan="3" class="px-4 py-4 text-sm text-muted">
                            No columns were compared for this record.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
