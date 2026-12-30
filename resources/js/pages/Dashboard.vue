<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

import ComparisonSummaryCards from '@/components/comparison/ComparisonSummaryCards.vue';
import ComparisonTable from '@/components/comparison/ComparisonTable.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ComparisonListItem, DashboardStats } from '@/types';

const props = defineProps<{
    stats: DashboardStats;
    recent: ComparisonListItem[];
}>();

const hasComparisons = computed(() => props.stats.comparisons > 0);

const statCards = computed(() => [
    {
        key: 'comparisons',
        label: 'Comparisons',
        value: props.stats.comparisons,
    },
    { key: 'records', label: 'Records compared', value: props.stats.records },
]);
</script>

<template>
    <AppLayout title="Dashboard">
        <div class="mx-auto max-w-5xl space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-ink">
                        Dashboard
                    </h2>
                    <p class="mt-1 text-sm text-muted">
                        A snapshot of every CSV comparison you've run.
                    </p>
                </div>

                <Link
                    href="/comparisons/create"
                    class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-white transition hover:bg-primary-strong"
                >
                    New comparison
                </Link>
            </div>

            <EmptyState
                v-if="!hasComparisons"
                title="No comparisons yet"
                description="Compare two CSV files and every change will be listed here."
            >
                <template #action>
                    <Link
                        href="/comparisons/create"
                        class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-white transition hover:bg-primary-strong"
                    >
                        Start your first comparison
                    </Link>
                </template>
            </EmptyState>

            <template v-else>
                <dl class="grid grid-cols-2 gap-3">
                    <div
                        v-for="card in statCards"
                        :key="card.key"
                        class="rounded-xl border border-line bg-surface px-4 py-3"
                    >
                        <dt
                            class="text-xs font-medium tracking-wide text-muted uppercase"
                        >
                            {{ card.label }}
                        </dt>
                        <dd
                            class="mt-1 text-2xl font-semibold text-ink tabular-nums"
                        >
                            {{ card.value.toLocaleString() }}
                        </dd>
                    </div>
                </dl>

                <ComparisonSummaryCards
                    :added="stats.added"
                    :removed="stats.removed"
                    :modified="stats.modified"
                    :unchanged="stats.unchanged"
                />

                <section class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h3
                            class="text-sm font-semibold tracking-tight text-ink"
                        >
                            Recent comparisons
                        </h3>
                        <Link
                            href="/comparisons"
                            class="text-xs font-medium text-muted transition hover:text-ink"
                        >
                            View all →
                        </Link>
                    </div>

                    <ComparisonTable :comparisons="recent" />
                </section>
            </template>
        </div>
    </AppLayout>
</template>
