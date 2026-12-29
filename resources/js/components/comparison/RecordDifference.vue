<script setup lang="ts">
import { computed } from 'vue';

import type { ComparisonResultRow } from '@/types';

const props = defineProps<{
    columns: string[];
    result: ComparisonResultRow;
}>();

const changed = computed(() => new Set(props.result.changed_fields ?? []));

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
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs">
            <thead>
                <tr class="border-b border-line text-muted">
                    <th class="px-4 py-2 text-left font-medium">Column</th>
                    <th class="px-4 py-2 text-left font-medium">Old</th>
                    <th class="px-4 py-2 text-left font-medium">New</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="column in columns"
                    :key="column"
                    class="border-b border-line/60 last:border-0"
                >
                    <td
                        class="max-w-[10rem] truncate px-4 py-1.5 font-medium text-muted"
                    >
                        {{ column }}
                    </td>
                    <td
                        class="max-w-[16rem] truncate px-4 py-1.5"
                        :class="
                            changed.has(column) ? 'text-removed' : 'text-ink'
                        "
                    >
                        {{ display(oldValue(column)) }}
                    </td>
                    <td
                        class="max-w-[16rem] truncate px-4 py-1.5"
                        :class="changed.has(column) ? 'text-added' : 'text-ink'"
                    >
                        {{ display(newValue(column)) }}
                    </td>
                </tr>

                <tr v-if="columns.length === 0">
                    <td colspan="3" class="px-4 py-3 text-center text-muted">
                        No columns were compared for this record.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
