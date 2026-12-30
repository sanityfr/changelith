<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

import BaseBadge from '@/components/ui/BaseBadge.vue';
import BaseTable, { type TableColumn } from '@/components/ui/BaseTable.vue';
import type { ComparisonListItem } from '@/types';

defineProps<{
    comparisons: ComparisonListItem[];
}>();

const columns: TableColumn[] = [
    { key: 'comparison', label: 'Comparison' },
    { key: 'changes', label: 'Changes' },
    { key: 'created', label: 'Created' },
    { key: 'actions', label: '', align: 'right', width: '1%' },
];

function formatDate(value: string | null): string {
    return value ? new Date(value).toLocaleString() : '—';
}
</script>

<template>
    <div class="hidden sm:block">
        <BaseTable :columns="columns">
            <tr
                v-for="comparison in comparisons"
                :key="comparison.id"
                class="border-b border-line/60 last:border-0"
            >
                <td class="px-4 py-3">
                    <Link
                        :href="`/comparisons/${comparison.id}`"
                        class="block font-medium text-ink transition hover:text-primary"
                    >
                        {{ comparison.name }}
                    </Link>
                    <p class="mt-0.5 truncate text-xs text-muted">
                        {{ comparison.old_file_name }} →
                        {{ comparison.new_file_name }}
                    </p>
                </td>

                <td class="px-4 py-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <BaseBadge variant="added">
                            +{{ comparison.total_added.toLocaleString() }}
                        </BaseBadge>
                        <BaseBadge variant="removed">
                            −{{ comparison.total_removed.toLocaleString() }}
                        </BaseBadge>
                        <BaseBadge variant="modified">
                            ~{{ comparison.total_modified.toLocaleString() }}
                        </BaseBadge>
                    </div>
                </td>

                <td class="px-4 py-3 whitespace-nowrap text-muted">
                    {{ formatDate(comparison.created_at) }}
                </td>

                <td class="px-4 py-3 text-right">
                    <slot name="actions" :comparison="comparison" />
                </td>
            </tr>
        </BaseTable>
    </div>

    <!--
        Below the `sm` breakpoint a wide table would shrink or scroll, so each
        comparison becomes a stacked card instead.
    -->
    <ul class="space-y-3 sm:hidden">
        <li
            v-for="comparison in comparisons"
            :key="comparison.id"
            class="rounded-xl border border-line bg-surface p-4"
        >
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <Link
                        :href="`/comparisons/${comparison.id}`"
                        class="block truncate font-medium text-ink"
                    >
                        {{ comparison.name }}
                    </Link>
                    <p class="mt-0.5 truncate text-xs text-muted">
                        {{ comparison.old_file_name }} →
                        {{ comparison.new_file_name }}
                    </p>
                </div>

                <slot name="actions" :comparison="comparison" />
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-1.5">
                <BaseBadge variant="added">
                    +{{ comparison.total_added.toLocaleString() }}
                </BaseBadge>
                <BaseBadge variant="removed">
                    −{{ comparison.total_removed.toLocaleString() }}
                </BaseBadge>
                <BaseBadge variant="modified">
                    ~{{ comparison.total_modified.toLocaleString() }}
                </BaseBadge>
            </div>

            <p class="mt-2 text-xs text-muted">
                {{ formatDate(comparison.created_at) }}
            </p>
        </li>
    </ul>
</template>
