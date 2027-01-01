<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import ComparisonTable from '@/components/comparison/ComparisonTable.vue';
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

/** One ruled band of four figures — a ledger, not four cards. */
const ledger = computed(() => [
    {
        key: 'comparisons',
        label: 'Comparisons run',
        value: props.stats.comparisons,
    },
    { key: 'records', label: 'Records read', value: props.stats.records },
    { key: 'changed', label: 'Changes found', value: changed.value },
    {
        key: 'unchanged',
        label: 'Records unchanged',
        value: props.stats.unchanged,
    },
]);

/** The same four marks the results table uses, so the colours stay learnable. */
const breakdown = computed(() => {
    const total = props.stats.records;

    const slices = [
        {
            key: 'added',
            mark: '+',
            label: 'Added',
            value: props.stats.added,
            bar: 'bg-added',
            tone: 'text-added',
        },
        {
            key: 'removed',
            mark: '−',
            label: 'Removed',
            value: props.stats.removed,
            bar: 'bg-removed',
            tone: 'text-removed',
        },
        {
            key: 'modified',
            mark: '~',
            label: 'Modified',
            value: props.stats.modified,
            bar: 'bg-modified',
            tone: 'text-modified',
        },
        {
            key: 'unchanged',
            mark: '=',
            label: 'Unchanged',
            value: props.stats.unchanged,
            bar: 'bg-line-strong',
            tone: 'text-faint',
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

const compositionLabel = computed(
    () =>
        `Change composition: ${breakdown.value
            .map((slice) => `${slice.label} ${slice.value}`)
            .join(', ')}`,
);

const steps = [
    {
        number: '01',
        title: 'Upload two CSVs',
        body: 'An earlier export and its next version, up to 10 MB each.',
    },
    {
        number: '02',
        title: 'Choose the key column',
        body: 'The field that identifies a record — an ID, a code, an email.',
    },
    {
        number: '03',
        title: 'Read the diff',
        body: 'Added, removed and modified rows, with the changed fields opened up.',
    },
];
</script>

<template>
    <AppLayout title="Overview">
        <div class="mx-auto max-w-6xl">
            <!--
                Same page-header treatment as every other screen: a hairline
                rule with vertical padding under the intro, and the text held to
                a 2xl measure inside a full-width header so the rule matches the
                rules below it.
            -->
            <header class="border-b border-line-strong pb-7">
                <div class="max-w-2xl">
                    <p class="eyebrow">Overview</p>
                    <h1 class="display mt-4 text-4xl text-ink sm:text-5xl">
                        Welcome back,
                        <em class="text-primary">{{ firstName }}</em>
                    </h1>
                    <p class="mt-5 text-sm leading-relaxed text-muted">
                        Everything you have compared, kept in one place. Open a
                        run to read it row by row, or start a new one from the
                        toolbar above.
                    </p>
                </div>
            </header>

            <!--
                First run: teach the workflow instead of showing empty charts.
                No top rule here — the page header already supplies one.
            -->
            <section v-if="!hasComparisons" class="mt-14">
                <div class="max-w-2xl">
                    <h2 class="display text-3xl text-ink sm:text-4xl">
                        Compare your first two files.
                    </h2>
                    <p class="mt-4 text-sm leading-relaxed text-muted">
                        Changelith keys every record by a column you choose,
                        then reports exactly what was added, removed and
                        modified between the two versions.
                    </p>

                    <Link
                        href="/comparisons/create"
                        class="mt-8 inline-flex items-center gap-2 rounded-md bg-ink px-4 py-2.5 text-sm font-medium tracking-tight text-canvas transition-colors hover:bg-ink-soft"
                    >
                        <svg
                            class="size-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.75"
                            stroke-linecap="round"
                            aria-hidden="true"
                        >
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                        Start a comparison
                    </Link>

                    <ol class="mt-14 border-t border-line">
                        <li
                            v-for="step in steps"
                            :key="step.number"
                            class="grid grid-cols-[3rem_1fr] gap-x-4 border-b border-line py-5"
                        >
                            <span
                                class="font-mono text-xs text-faint"
                                aria-hidden="true"
                                >{{ step.number }}</span
                            >
                            <div>
                                <h3 class="text-sm font-medium text-ink">
                                    {{ step.title }}
                                </h3>
                                <p class="mt-1 text-sm text-muted">
                                    {{ step.body }}
                                </p>
                            </div>
                        </li>
                    </ol>
                </div>
            </section>

            <template v-else>
                <!-- Ledger -->
                <dl
                    class="mt-12 grid grid-cols-2 gap-x-6 gap-y-8 border-y border-line-strong py-7 sm:grid-cols-4 sm:gap-x-0 sm:gap-y-0 sm:divide-x sm:divide-line"
                >
                    <div
                        v-for="item in ledger"
                        :key="item.key"
                        class="sm:pl-7 sm:first:pl-0"
                    >
                        <dt class="eyebrow">{{ item.label }}</dt>
                        <dd
                            class="mt-3 font-mono text-2xl text-ink tabular-nums sm:text-3xl"
                        >
                            {{ item.value.toLocaleString() }}
                        </dd>
                    </div>
                </dl>

                <div
                    class="mt-14 grid gap-12 xl:grid-cols-[minmax(0,1.9fr)_minmax(0,1fr)] xl:gap-10"
                >
                    <section>
                        <div
                            class="flex items-baseline justify-between gap-4 border-b border-line-strong pb-3"
                        >
                            <h2 class="eyebrow">Recent comparisons</h2>
                            <Link
                                href="/comparisons"
                                class="text-xs text-muted transition-colors hover:text-ink"
                            >
                                All comparisons →
                            </Link>
                        </div>

                        <ComparisonTable :comparisons="recent" />
                    </section>

                    <!-- Composition: the only chart, and it answers a real question. -->
                    <section
                        class="xl:border-l xl:border-line xl:pl-10"
                        aria-labelledby="composition-heading"
                    >
                        <h2 id="composition-heading" class="eyebrow">
                            Change composition
                        </h2>

                        <p
                            class="mt-4 font-mono text-3xl text-ink tabular-nums"
                        >
                            {{ matchRate
                            }}<span
                                class="text-lg text-faint"
                                aria-hidden="true"
                                >%</span
                            >
                        </p>
                        <p class="mt-1 text-xs leading-relaxed text-muted">
                            matched on every compared column, across
                            {{ stats.records.toLocaleString() }} records
                        </p>

                        <div
                            class="mt-7 flex h-2 overflow-hidden"
                            role="img"
                            :aria-label="compositionLabel"
                        >
                            <div
                                v-for="slice in breakdown"
                                :key="slice.key"
                                class="h-full"
                                :class="slice.bar"
                                :style="{ width: `${slice.percent}%` }"
                            />
                        </div>

                        <dl class="mt-6 space-y-3">
                            <div
                                v-for="slice in breakdown"
                                :key="slice.key"
                                class="flex items-baseline gap-3"
                            >
                                <span
                                    class="w-3 shrink-0 font-mono text-sm"
                                    :class="slice.tone"
                                    aria-hidden="true"
                                    >{{ slice.mark }}</span
                                >
                                <dt class="flex-1 text-sm text-muted">
                                    {{ slice.label }}
                                </dt>
                                <dd
                                    class="font-mono text-sm text-ink tabular-nums"
                                >
                                    {{ slice.value.toLocaleString() }}
                                </dd>
                                <dd
                                    class="w-11 text-right font-mono text-xs text-faint tabular-nums"
                                >
                                    {{ Math.round(slice.percent) }}%
                                </dd>
                            </div>
                        </dl>
                    </section>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
