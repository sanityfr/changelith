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
    { key: 'record_key', label: 'Identifier', width: '34%' },
    { key: 'change_type', label: 'Change', width: '9rem' },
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
        return row.changed_fields.join('  ·  ');
    }

    return '—';
}
</script>

<template>
    <p
        v-if="results.length === 0"
        class="border-y border-line py-16 text-center"
    >
        <span class="display block text-2xl text-ink-soft">
            Nothing matches these filters.
        </span>
        <span class="mt-2 block text-sm text-muted">
            Widen the search or pick a different change type.
        </span>
    </p>

    <template v-else>
        <div class="hidden sm:block">
            <BaseTable :columns="tableColumns">
                <template v-for="row in results" :key="row.id">
                    <tr
                        class="border-b border-line transition-colors hover:bg-sheet/60"
                    >
                        <td class="px-4 py-2.5">
                            <button
                                type="button"
                                class="flex items-center gap-2 text-left transition-colors"
                                :aria-expanded="expanded.has(row.id)"
                                @click="toggle(row.id)"
                            >
                                <svg
                                    class="size-3 shrink-0 text-faint transition-transform"
                                    :class="{
                                        'rotate-90': expanded.has(row.id),
                                    }"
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
                                <!--
                                    Unchanged rows stay quiet: the eye should
                                    land on the records that actually differ.
                                -->
                                <span
                                    class="font-mono text-xs break-all"
                                    :class="
                                        row.change_type === 'unchanged'
                                            ? 'text-faint'
                                            : 'text-ink'
                                    "
                                >
                                    {{ row.record_key }}
                                </span>
                            </button>
                        </td>

                        <td class="px-4 py-2.5">
                            <ChangeTypeBadge :type="row.change_type" />
                        </td>

                        <td
                            class="px-4 py-2.5 font-mono text-xs break-all text-muted"
                        >
                            {{ changedSummary(row) }}
                        </td>
                    </tr>

                    <tr
                        v-if="expanded.has(row.id)"
                        class="border-b border-line"
                    >
                        <td colspan="3" class="p-0">
                            <RecordDifference
                                :columns="columns"
                                :result="row"
                            />
                        </td>
                    </tr>
                </template>
            </BaseTable>
        </div>

        <!--
            Below the `sm` breakpoint each record becomes a tappable entry so the
            three-column table never has to shrink or scroll sideways.
        -->
        <ul class="divide-y divide-line border-y border-line sm:hidden">
            <li v-for="row in results" :key="row.id">
                <button
                    type="button"
                    class="flex w-full items-start justify-between gap-3 py-4 text-left"
                    :aria-expanded="expanded.has(row.id)"
                    @click="toggle(row.id)"
                >
                    <span class="min-w-0">
                        <span
                            class="block font-mono text-xs break-all"
                            :class="
                                row.change_type === 'unchanged'
                                    ? 'text-faint'
                                    : 'text-ink'
                            "
                        >
                            {{ row.record_key }}
                        </span>
                        <span
                            class="mt-1.5 block font-mono text-[11px] text-muted"
                        >
                            {{ changedSummary(row) }}
                        </span>
                    </span>
                    <ChangeTypeBadge :type="row.change_type" />
                </button>

                <div v-if="expanded.has(row.id)" class="pb-4">
                    <RecordDifference :columns="columns" :result="row" />
                </div>
            </li>
        </ul>
    </template>
</template>
