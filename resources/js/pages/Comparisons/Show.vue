<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, watch } from 'vue';

import ComparisonResultsTable from '@/components/comparison/ComparisonResultsTable.vue';
import ComparisonSharePanel from '@/components/comparison/ComparisonSharePanel.vue';
import ComparisonStatusBadge from '@/components/comparison/ComparisonStatusBadge.vue';
import ComparisonSummary from '@/components/comparison/ComparisonSummary.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type {
    ChangeType,
    ComparisonPhase,
    ComparisonResultRow,
    ComparisonStatus,
    Paginated,
} from '@/types';

const props = defineProps<{
    comparison: {
        id: number;
        name: string;
        identifier_column: string;
        status: ComparisonStatus;
        failure_reason: string | null;
        share_token: string | null;
        progress_phase: ComparisonPhase | null;
        progress_current: number;
        progress_total: number;
        old_file_name: string;
        new_file_name: string;
        total_added: number;
        total_removed: number;
        total_modified: number;
        total_unchanged: number;
        created_at: string | null;
    };
    columns: string[];
    results: Paginated<ComparisonResultRow>;
    filters: {
        change_type: ChangeType | null;
        search: string | null;
    };
}>();

const exportUrl = computed(() => `/comparisons/${props.comparison.id}/export`);

/** Results, summary and export only mean anything once the worker has run. */
const isCompleted = computed(() => props.comparison.status === 'completed');
const isFailed = computed(() => props.comparison.status === 'failed');
const isProcessing = computed(() => !isCompleted.value && !isFailed.value);

const statusMessage = computed(() =>
    props.comparison.status === 'pending'
        ? 'Your comparison is queued and will start shortly.'
        : 'Your files are being compared now.',
);

/**
 * Real progress for a running comparison (G3). The worker reports the step it
 * is on and the rows it has handled, so this shows true counts — never a
 * percentage invented on the client. Before any count exists the phase is
 * `null` and only a plain status line is shown.
 */
const progress = computed(() => {
    const total = props.comparison.progress_total;
    const current = props.comparison.progress_current;

    if (props.comparison.progress_phase === null || total === 0) {
        return {
            label: null as string | null,
            current: 0,
            total: 0,
            percent: 0,
        };
    }

    return {
        label:
            props.comparison.progress_phase === 'storing'
                ? 'Storing results'
                : 'Comparing records',
        current,
        total,
        percent: Math.min(100, Math.round((current / total) * 100)),
    };
});

const total = computed(
    () =>
        props.comparison.total_added +
        props.comparison.total_removed +
        props.comparison.total_modified +
        props.comparison.total_unchanged,
);

const filterCounts = computed(() => ({
    total: total.value,
    added: props.comparison.total_added,
    removed: props.comparison.total_removed,
    modified: props.comparison.total_modified,
    unchanged: props.comparison.total_unchanged,
}));

const createdAt = computed(() =>
    props.comparison.created_at
        ? new Date(props.comparison.created_at).toLocaleString()
        : '—',
);

function visit(overrides: {
    change_type?: ChangeType | null;
    search?: string | null;
    page?: number;
}): void {
    const changeType =
        overrides.change_type !== undefined
            ? overrides.change_type
            : props.filters.change_type;
    const search =
        overrides.search !== undefined
            ? overrides.search
            : props.filters.search;

    const query: Record<string, string | number> = {};

    if (changeType) {
        query.change_type = changeType;
    }

    if (search) {
        query.search = search;
    }

    if (overrides.page && overrides.page > 1) {
        query.page = overrides.page;
    }

    router.get(`/comparisons/${props.comparison.id}`, query, {
        preserveState: true,
        preserveScroll: true,
        only: ['results', 'filters'],
    });
}

/** Re-read the page so a queued comparison's new status shows up. */
function refresh(): void {
    router.reload({ only: ['comparison', 'columns', 'results'] });
}

/** Run a failed comparison again from the files that are already stored. */
function retry(): void {
    router.post(`/comparisons/${props.comparison.id}/retry`);
}

/**
 * Poll while the comparison is still running, so its progress and its final
 * state appear on their own and the user does not have to press Refresh. The
 * interval stops the moment the run settles or the screen is left.
 */
let poller: number | undefined;

function stopPolling(): void {
    if (poller === undefined) {
        return;
    }

    window.clearInterval(poller);
    poller = undefined;
}

function startPolling(): void {
    poller ??= window.setInterval(refresh, 2000);
}

onMounted(() => {
    if (isProcessing.value) {
        startPolling();
    }
});

watch(isProcessing, (active) => (active ? startPolling() : stopPolling()));

onBeforeUnmount(stopPolling);
</script>

<template>
    <AppLayout title="Comparisons">
        <div class="mx-auto max-w-6xl">
            <!--
                Declared inside the layout's slot on purpose: Inertia keeps the
                last-mounted `Head` title, so this has to come after the
                layout's own, or the tab would read "Comparisons".
            -->
            <Head :title="comparison.name" />

            <!--
                The header carries the identity of this run: which two files were
                compared, on what key, and how the worker is doing.
            -->
            <header class="border-b border-line-strong pb-7">
                <div
                    class="flex flex-wrap items-start justify-between gap-x-10 gap-y-6"
                >
                    <div class="min-w-0 flex-1">
                        <h1
                            class="display text-4xl text-ink sm:text-5xl lg:text-[3.25rem]"
                        >
                            {{ comparison.name }}
                        </h1>

                        <p
                            class="mt-5 flex flex-wrap items-center gap-x-2.5 gap-y-1 font-mono text-xs text-muted"
                        >
                            <span class="truncate">{{
                                comparison.old_file_name
                            }}</span>
                            <span class="text-faint" aria-hidden="true">→</span>
                            <span class="truncate">{{
                                comparison.new_file_name
                            }}</span>
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-3">
                        <ComparisonStatusBadge :status="comparison.status" />

                        <a
                            v-if="isCompleted"
                            :href="exportUrl"
                            class="inline-flex items-center gap-2 rounded-md border border-line-strong bg-surface px-3.5 py-2 text-sm font-medium tracking-tight text-ink transition-colors hover:bg-sheet"
                        >
                            <svg
                                class="size-4 text-muted"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M12 4v12m0 0-4-4m4 4 4-4" />
                                <path d="M4 20h16" />
                            </svg>
                            Export
                        </a>
                    </div>
                </div>

                <p class="mt-6 text-xs text-muted">
                    Matched on
                    <span class="font-mono text-ink-soft">{{
                        comparison.identifier_column
                    }}</span>
                    <template v-if="isCompleted">
                        ·
                        <span class="font-mono tabular-nums">{{
                            total.toLocaleString()
                        }}</span>
                        records
                    </template>
                    ·
                    <span class="font-mono tabular-nums">{{ createdAt }}</span>
                </p>
            </header>

            <!--
                A queued comparison has no results yet, so the page shows the
                run itself rather than an empty table.
            -->
            <section
                v-if="!isCompleted && !isFailed"
                class="border-b border-line py-12"
            >
                <p class="eyebrow">
                    {{ comparison.status === 'pending' ? 'Queued' : 'Running' }}
                </p>

                <div
                    class="mt-5 flex flex-wrap items-end justify-between gap-x-10 gap-y-6"
                >
                    <div class="max-w-xl">
                        <p class="display text-3xl text-ink sm:text-4xl">
                            {{ progress.label ?? 'Comparison in progress' }}
                        </p>
                        <p class="mt-3 text-sm text-muted">
                            {{ statusMessage }}
                        </p>
                    </div>

                    <!-- An honest count of rows handled, straight from the worker. -->
                    <p
                        v-if="progress.label"
                        class="font-mono text-3xl text-ink tabular-nums sm:text-4xl"
                    >
                        {{ progress.current.toLocaleString() }}
                        <span class="text-faint"
                            >/ {{ progress.total.toLocaleString() }}</span
                        >
                    </p>
                </div>

                <div v-if="progress.label" class="mt-8 max-w-2xl">
                    <div
                        class="h-px w-full bg-line-strong"
                        role="progressbar"
                        :aria-valuenow="progress.current"
                        :aria-valuemin="0"
                        :aria-valuemax="progress.total"
                    >
                        <div
                            class="h-px bg-ink transition-all duration-500"
                            :style="{ width: `${progress.percent}%` }"
                        />
                    </div>
                    <div
                        class="mt-3 flex items-center justify-between font-mono text-[11px] tracking-wider text-faint uppercase"
                    >
                        <span>{{ progress.label }}</span>
                        <span class="tabular-nums"
                            >{{ progress.percent }}%</span
                        >
                    </div>
                </div>

                <button
                    type="button"
                    class="mt-8 text-sm text-muted underline decoration-line-strong underline-offset-4 transition-colors hover:text-ink hover:decoration-ink"
                    @click="refresh"
                >
                    Refresh now
                </button>
            </section>

            <!-- The worker gave up; show why rather than an empty results table. -->
            <section
                v-else-if="isFailed"
                class="mt-8 border-l-2 border-removed bg-removed-soft/40 py-6 pr-6 pl-6"
            >
                <p class="eyebrow text-removed">Failed</p>

                <p class="display mt-4 text-3xl text-ink">
                    This comparison could not be completed.
                </p>

                <p class="mt-4 max-w-2xl font-mono text-xs text-removed">
                    {{
                        comparison.failure_reason ??
                        'Something went wrong while comparing the files.'
                    }}
                </p>

                <div class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-3">
                    <!--
                        The uploads are still archived under the comparison, so
                        a retry re-runs it with the configuration it already has.
                    -->
                    <button
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-md bg-ink px-4 py-2.5 text-sm font-medium tracking-tight text-canvas transition-colors hover:bg-ink-soft"
                        @click="retry"
                    >
                        Run it again
                    </button>
                    <Link
                        href="/comparisons/create"
                        class="text-sm text-muted underline decoration-line-strong underline-offset-4 transition-colors hover:text-ink hover:decoration-ink"
                    >
                        Start a new comparison
                    </Link>
                </div>
            </section>

            <template v-else>
                <!--
                    Reading the diff and narrowing it are the same gesture, so
                    the summary figures are themselves the filter.
                -->
                <div class="mt-10">
                    <ComparisonSummary
                        :active="filters.change_type"
                        :search="filters.search ?? ''"
                        :counts="filterCounts"
                        @select="
                            (type) => visit({ change_type: type, page: 1 })
                        "
                        @search="
                            (term) => visit({ search: term || null, page: 1 })
                        "
                    />
                </div>

                <div
                    v-if="columns.length > 0"
                    class="mt-7 flex flex-wrap items-baseline gap-x-3 gap-y-1"
                >
                    <span class="eyebrow shrink-0">Columns</span>
                    <p class="font-mono text-xs break-all text-muted">
                        {{ columns.join('  ·  ') }}
                    </p>
                </div>

                <div class="mt-5">
                    <ComparisonResultsTable
                        :results="results.data"
                        :columns="columns"
                    />
                </div>

                <div
                    v-if="results.last_page > 1"
                    class="mt-8 flex flex-wrap items-center justify-between gap-x-8 gap-y-3 border-t border-line pt-5"
                >
                    <p class="font-mono text-xs text-muted tabular-nums">
                        Showing {{ results.from }}–{{ results.to }} of
                        {{ results.total.toLocaleString() }}
                    </p>

                    <div class="flex items-center gap-x-5">
                        <button
                            type="button"
                            class="text-sm text-ink-soft transition-colors hover:text-ink disabled:cursor-not-allowed disabled:text-faint"
                            :disabled="results.current_page <= 1"
                            @click="visit({ page: results.current_page - 1 })"
                        >
                            ← Previous
                        </button>

                        <span class="font-mono text-xs text-faint tabular-nums">
                            {{ results.current_page }} / {{ results.last_page }}
                        </span>

                        <button
                            type="button"
                            class="text-sm text-ink-soft transition-colors hover:text-ink disabled:cursor-not-allowed disabled:text-faint"
                            :disabled="
                                results.current_page >= results.last_page
                            "
                            @click="visit({ page: results.current_page + 1 })"
                        >
                            Next →
                        </button>
                    </div>
                </div>

                <!--
                    Hand off a finished comparison with a read-only link (G6).
                    Secondary to the results, so it stays at the foot of the page.
                -->
                <div class="mt-12">
                    <ComparisonSharePanel
                        :comparison-id="comparison.id"
                        :share-token="comparison.share_token"
                    />
                </div>
            </template>
        </div>
    </AppLayout>
</template>
