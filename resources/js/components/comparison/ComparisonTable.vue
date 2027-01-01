<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

import ComparisonStatusBadge from '@/components/comparison/ComparisonStatusBadge.vue';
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
                class="border-b border-line"
            >
                <td class="px-4 py-3">
                    <div class="flex items-center gap-2">
                        <Link
                            :href="`/comparisons/${comparison.id}`"
                            class="font-medium text-ink transition-colors hover:text-primary"
                        >
                            {{ comparison.name }}
                        </Link>
                        <!-- Completed is the norm; only flag the other states. -->
                        <ComparisonStatusBadge
                            v-if="comparison.status !== 'completed'"
                            :status="comparison.status"
                        />
                    </div>
                    <p class="mt-1 truncate font-mono text-xs text-muted">
                        {{ comparison.old_file_name }} →
                        {{ comparison.new_file_name }}
                    </p>
                </td>

                <td class="px-4 py-3">
                    <!--
                        A comparison that has not finished has no counts to show,
                        so it reads as a dash rather than a row of zeroes.
                    -->
                    <div
                        v-if="comparison.status === 'completed'"
                        class="flex flex-wrap items-center gap-1.5"
                    >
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
                    <span v-else class="text-muted">—</span>
                </td>

                <td
                    class="px-4 py-3 font-mono text-xs whitespace-nowrap text-muted tabular-nums"
                >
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
        comparison becomes a ruled entry instead.
    -->
    <ul class="divide-y divide-line sm:hidden">
        <li v-for="comparison in comparisons" :key="comparison.id" class="py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <Link
                            :href="`/comparisons/${comparison.id}`"
                            class="truncate font-medium text-ink"
                        >
                            {{ comparison.name }}
                        </Link>
                        <ComparisonStatusBadge
                            v-if="comparison.status !== 'completed'"
                            :status="comparison.status"
                        />
                    </div>
                    <p class="mt-1 truncate font-mono text-xs text-muted">
                        {{ comparison.old_file_name }} →
                        {{ comparison.new_file_name }}
                    </p>
                </div>

                <slot name="actions" :comparison="comparison" />
            </div>

            <div
                v-if="comparison.status === 'completed'"
                class="mt-3 flex flex-wrap items-center gap-1.5"
            >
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

            <p class="mt-3 font-mono text-xs text-faint tabular-nums">
                {{ formatDate(comparison.created_at) }}
            </p>
        </li>
    </ul>
</template>
