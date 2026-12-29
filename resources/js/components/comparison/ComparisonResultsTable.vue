<script setup lang="ts">
import { ref } from 'vue';

import ChangeTypeBadge from '@/components/comparison/ChangeTypeBadge.vue';
import RecordDifference from '@/components/comparison/RecordDifference.vue';
import BaseTable, { type TableColumn } from '@/components/ui/BaseTable.vue';
import type { ComparisonResultRow } from '@/types';

defineProps<{
    results: ComparisonResultRow[];
    columns: string[];
}>();

const tableColumns: TableColumn[] = [
    { key: 'record_key', label: 'Identifier' },
    { key: 'change_type', label: 'Change' },
    { key: 'changed_fields', label: 'Changed columns' },
];

const expanded = ref<Set<number>>(new Set());

function toggle(id: number): void {
    const next = new Set(expanded.value);

    if (next.has(id)) {
        next.delete(id);
    } else {
        next.add(id);
    }

    expanded.value = next;
}

function changedSummary(row: ComparisonResultRow): string {
    if (row.changed_fields && row.changed_fields.length > 0) {
        return row.changed_fields.join(', ');
    }

    return '—';
}
</script>

<template>
    <BaseTable :columns="tableColumns">
        <template v-for="row in results" :key="row.id">
            <tr class="border-b border-line/60 last:border-0">
                <td class="px-4 py-2.5">
                    <button
                        type="button"
                        class="flex items-center gap-2 text-left font-medium text-ink transition hover:text-primary"
                        :aria-expanded="expanded.has(row.id)"
                        @click="toggle(row.id)"
                    >
                        <svg
                            class="size-3.5 text-muted transition-transform"
                            :class="{ 'rotate-90': expanded.has(row.id) }"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M9 6l6 6-6 6" />
                        </svg>
                        <span class="break-all">{{ row.record_key }}</span>
                    </button>
                </td>

                <td class="px-4 py-2.5">
                    <ChangeTypeBadge :type="row.change_type" />
                </td>

                <td class="px-4 py-2.5 text-muted">
                    {{ changedSummary(row) }}
                </td>
            </tr>

            <tr v-if="expanded.has(row.id)" class="border-b border-line">
                <td colspan="3" class="bg-canvas/60 p-0">
                    <RecordDifference :columns="columns" :result="row" />
                </td>
            </tr>
        </template>

        <template #empty>
            <p
                v-if="results.length === 0"
                class="px-4 py-10 text-center text-sm text-muted"
            >
                No records match these filters.
            </p>
        </template>
    </BaseTable>
</template>
