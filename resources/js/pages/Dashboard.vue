<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import ComparisonTable from '@/components/comparison/ComparisonTable.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ComparisonListItem, DashboardStats } from '@/types';

const props = defineProps<{
    stats: DashboardStats;
    recent: ComparisonListItem[];
}>();

const page = usePage();

const firstName = computed(
    () => (page.props.auth.user?.name ?? '').split(' ')[0] || 'there',
);

const hasComparisons = computed(() => props.stats.comparisons > 0);

const changed = computed(
    () => props.stats.added + props.stats.removed + props.stats.modified,
);

const kpis = computed(() => [
    {
        key: 'comparisons',
        label: 'Comparisons run',
        value: props.stats.comparisons,
        caption: 'Runs saved to your history',
        icon: 'M4 7h16M4 12h16M4 17h10',
        chip: 'bg-primary-soft text-primary',
    },
    {
        key: 'records',
        label: 'Records compared',
        value: props.stats.records,
        caption: 'Across every comparison',
        icon: 'M9 4H5v16h14V8h-6z',
        chip: 'bg-canvas text-ink',
    },
    {
        key: 'changed',
        label: 'Changes detected',
        value: changed.value,
        caption: 'Added, removed or modified',
        icon: 'M12 3v18M5 8l7-5 7 5M5 16l7 5 7-5',
        chip: 'bg-modified/10 text-modified',
    },
    {
        key: 'unchanged',
        label: 'Records unchanged',
        value: props.stats.unchanged,
        caption: 'Matched on every column',
        icon: 'M5 13l4 4L19 7',
        chip: 'bg-added/10 text-added',
    },
]);

/** The change composition, largest slice first, with each share of the total. */
const breakdown = computed(() => {
    const total = props.stats.records;
    const slices = [
        {
            key: 'added',
            label: 'Added',
            value: props.stats.added,
            bar: 'bg-added',
            chip: 'bg-added/10 text-added ring-added/20',
        },
        {
            key: 'removed',
            label: 'Removed',
            value: props.stats.removed,
            bar: 'bg-removed',
            chip: 'bg-removed/10 text-removed ring-removed/20',
        },
        {
            key: 'modified',
            label: 'Modified',
            value: props.stats.modified,
            bar: 'bg-modified',
            chip: 'bg-modified/10 text-modified ring-modified/20',
        },
        {
            key: 'unchanged',
            label: 'Unchanged',
            value: props.stats.unchanged,
            bar: 'bg-muted/40',
            chip: 'bg-canvas text-muted ring-line',
        },
    ];

    return slices.map((slice) => ({
        ...slice,
        percent: total > 0 ? (slice.value / total) * 100 : 0,
    }));
});

const matchRate = computed(() =>
    props.stats.records > 0
        ? Math.round((props.stats.unchanged / props.stats.records) * 100)
        : 0,
);
</script>

<template>
    <AppLayout title="Dashboard">
        <div class="mx-auto max-w-6xl space-y-6">
            <!-- Greeting -->
            <section
                class="relative overflow-hidden rounded-2xl border border-line bg-surface px-6 py-7 shadow-xs sm:px-8"
            >
                <div
                    class="pointer-events-none absolute -top-20 -right-16 size-56 rounded-full bg-primary-soft"
                    aria-hidden="true"
                />
                <div
                    class="relative flex flex-wrap items-end justify-between gap-6"
                >
                    <div>
                        <p
                            class="text-xs font-medium tracking-wide text-primary uppercase"
                        >
                            Dashboard
                        </p>
                        <h2
                            class="mt-1.5 text-2xl font-semibold tracking-tight text-ink"
                        >
                            Welcome back, {{ firstName }}
                        </h2>
                        <p class="mt-1 text-sm text-muted">
                            A snapshot of every CSV comparison you've run.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Link
                            href="/comparisons"
                            class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink transition hover:bg-canvas"
                        >
                            All comparisons
                        </Link>
                        <Link
                            href="/comparisons/create"
                            class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-white shadow-xs transition hover:bg-primary-strong"
                        >
                            <svg
                                class="size-4"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                aria-hidden="true"
                            >
                                <path d="M12 5v14M5 12h14" />
                            </svg>
                            New comparison
                        </Link>
                    </div>
                </div>
            </section>

            <EmptyState
                v-if="!hasComparisons"
                title="No comparisons yet"
                description="Compare two CSV files and every change will be listed here — added, removed, modified and unchanged."
            >
                <template #icon>
                    <span
                        class="flex size-12 items-center justify-center rounded-2xl bg-primary-soft text-primary"
                        aria-hidden="true"
                    >
                        <svg
                            class="size-6"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                    </span>
                </template>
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
                <!-- KPI cards -->
                <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div
                        v-for="kpi in kpis"
                        :key="kpi.key"
                        class="rounded-2xl border border-line bg-surface p-5 shadow-xs"
                    >
                        <div class="flex items-center justify-between">
                            <dt
                                class="text-xs font-medium tracking-wide text-muted uppercase"
                            >
                                {{ kpi.label }}
                            </dt>
                            <span
                                class="flex size-8 items-center justify-center rounded-lg"
                                :class="kpi.chip"
                                aria-hidden="true"
                            >
                                <svg
                                    class="size-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path :d="kpi.icon" />
                                </svg>
                            </span>
                        </div>
                        <dd
                            class="mt-3 text-3xl font-semibold tracking-tight text-ink tabular-nums"
                        >
                            {{ kpi.value.toLocaleString() }}
                        </dd>
                        <p class="mt-1 text-xs text-muted">{{ kpi.caption }}</p>
                    </div>
                </dl>

                <!-- Change composition -->
                <section
                    class="rounded-2xl border border-line bg-surface p-5 shadow-xs sm:p-6"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div>
                            <h3
                                class="text-sm font-semibold tracking-tight text-ink"
                            >
                                Change breakdown
                            </h3>
                            <p class="mt-1 text-xs text-muted">
                                {{ stats.records.toLocaleString() }} records
                                across
                                {{ stats.comparisons.toLocaleString() }}
                                {{
                                    stats.comparisons === 1
                                        ? 'comparison'
                                        : 'comparisons'
                                }}
                            </p>
                        </div>
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-canvas px-3 py-1 text-xs font-medium text-muted ring-1 ring-line ring-inset"
                        >
                            <span
                                class="size-1.5 rounded-full bg-added"
                                aria-hidden="true"
                            />
                            {{ matchRate }}% matched
                        </span>
                    </div>

                    <div
                        class="mt-5 flex h-3 w-full overflow-hidden rounded-full bg-canvas"
                        role="img"
                        :aria-label="`Change composition: ${breakdown
                            .map((slice) => `${slice.label} ${slice.value}`)
                            .join(', ')}`"
                    >
                        <div
                            v-for="slice in breakdown"
                            :key="slice.key"
                            class="h-full transition-[width] duration-500"
                            :class="slice.bar"
                            :style="{ width: `${slice.percent}%` }"
                        />
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <div
                            v-for="slice in breakdown"
                            :key="slice.key"
                            class="rounded-xl border border-line px-4 py-3"
                        >
                            <dt class="flex items-center gap-2">
                                <span
                                    class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                                    :class="slice.chip"
                                >
                                    {{ slice.label }}
                                </span>
                            </dt>
                            <dd
                                class="mt-2 text-xl font-semibold text-ink tabular-nums"
                            >
                                {{ slice.value.toLocaleString() }}
                            </dd>
                            <p class="text-xs text-muted">
                                {{ Math.round(slice.percent) }}% of records
                            </p>
                        </div>
                    </dl>
                </section>

                <!-- Recent comparisons -->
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
