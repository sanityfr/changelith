<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, watch } from 'vue';

import ComparisonFilters from '@/components/comparison/ComparisonFilters.vue';
import ComparisonResultsTable from '@/components/comparison/ComparisonResultsTable.vue';
import ComparisonSharePanel from '@/components/comparison/ComparisonSharePanel.vue';
import ComparisonStatusBadge from '@/components/comparison/ComparisonStatusBadge.vue';
import ComparisonSummaryCards from '@/components/comparison/ComparisonSummaryCards.vue';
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

/** Record count and timestamp under the title; the count only exists once run. */
const meta = computed(() =>
    isCompleted.value
        ? `${total.value.toLocaleString()} records · ${createdAt.value}`
        : createdAt.value,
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
    <AppLayout :title="comparison.name">
        <div class="mx-auto max-w-5xl space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <Link
                        href="/dashboard"
                        class="text-xs font-medium text-muted hover:text-ink"
                    >
                        ← Dashboard
                    </Link>
                    <h2
                        class="mt-1 truncate text-lg font-semibold tracking-tight text-ink"
                    >
                        {{ comparison.name }}
                    </h2>
                    <p class="mt-1 text-xs text-muted">
                        Matched by
                        <span class="font-medium text-ink">
                            {{ comparison.identifier_column }}
                        </span>
                        · {{ meta }}
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <ComparisonStatusBadge :status="comparison.status" />

                    <a
                        v-if="isCompleted"
                        :href="exportUrl"
                        class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink transition hover:bg-canvas"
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
                        Export CSV
                    </a>
                </div>
            </div>

            <!--
                Hand off a finished comparison with a read-only link (G6).
                Only completed runs have results worth sharing.
            -->
            <ComparisonSharePanel
                v-if="isCompleted"
                :comparison-id="comparison.id"
                :share-token="comparison.share_token"
            />

            <!--
                A queued comparison has no results yet: the worker either has
                not started (pending) or is comparing the files (processing).
            -->
            <div
                v-if="!isCompleted && !isFailed"
                class="flex flex-col items-center gap-3 rounded-xl border border-line bg-surface px-6 py-12 text-center"
            >
                <svg
                    class="size-6 animate-spin text-primary"
                    viewBox="0 0 24 24"
                    fill="none"
                    aria-hidden="true"
                >
                    <circle
                        cx="12"
                        cy="12"
                        r="9"
                        stroke="currentColor"
                        stroke-width="2"
                        class="opacity-20"
                    />
                    <path
                        d="M21 12a9 9 0 0 0-9-9"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                    />
                </svg>

                <div class="w-full max-w-sm">
                    <p class="text-sm font-medium text-ink">
                        Comparison in progress
                    </p>

                    <!--
                        Once the worker has a real count, show it — a true
                        current/total, never a client-side guess (G3).
                    -->
                    <template v-if="progress.label">
                        <div
                            class="mt-3 flex items-center justify-between text-xs text-muted"
                        >
                            <span>{{ progress.label }}</span>
                            <span>
                                {{ progress.current.toLocaleString() }} /
                                {{ progress.total.toLocaleString() }}
                            </span>
                        </div>
                        <div
                            class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-canvas"
                            role="progressbar"
                            :aria-valuenow="progress.current"
                            :aria-valuemin="0"
                            :aria-valuemax="progress.total"
                        >
                            <div
                                class="h-full rounded-full bg-primary transition-all duration-500"
                                :style="{ width: `${progress.percent}%` }"
                            />
                        </div>
                    </template>
                    <p v-else class="mt-1 text-sm text-muted">
                        {{ statusMessage }}
                    </p>
                </div>

                <button
                    type="button"
                    class="rounded-lg border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition hover:bg-canvas"
                    @click="refresh"
                >
                    Refresh
                </button>
            </div>

            <!-- The worker gave up; show why rather than an empty results table. -->
            <div
                v-else-if="isFailed"
                class="rounded-xl border border-removed/30 bg-removed/5 px-6 py-8"
            >
                <p class="text-sm font-semibold text-removed">
                    This comparison could not be completed
                </p>
                <p class="mt-2 text-sm text-muted">
                    {{
                        comparison.failure_reason ??
                        'Something went wrong while comparing the files.'
                    }}
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <!--
                        The uploads are still archived under the comparison, so
                        a retry re-runs it with the configuration it already has.
                    -->
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-white transition hover:bg-primary-strong"
                        @click="retry"
                    >
                        Try again
                    </button>
                    <Link
                        href="/comparisons/create"
                        class="text-sm font-medium text-muted transition hover:text-ink"
                    >
                        Start a new comparison
                    </Link>
                </div>
            </div>

            <template v-else>
                <ComparisonSummaryCards
                    :added="comparison.total_added"
                    :removed="comparison.total_removed"
                    :modified="comparison.total_modified"
                    :unchanged="comparison.total_unchanged"
                />

                <div class="space-y-4">
                    <ComparisonFilters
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

                    <ComparisonResultsTable
                        :results="results.data"
                        :columns="columns"
                    />

                    <div
                        v-if="results.last_page > 1"
                        class="flex items-center justify-between text-sm"
                    >
                        <p class="text-muted">
                            Showing {{ results.from }}–{{ results.to }} of
                            {{ results.total.toLocaleString() }}
                        </p>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="rounded-lg border border-line bg-surface px-3 py-1.5 font-medium text-ink transition hover:bg-canvas disabled:opacity-50"
                                :disabled="results.current_page <= 1"
                                @click="
                                    visit({ page: results.current_page - 1 })
                                "
                            >
                                Previous
                            </button>
                            <span class="text-muted">
                                Page {{ results.current_page }} of
                                {{ results.last_page }}
                            </span>
                            <button
                                type="button"
                                class="rounded-lg border border-line bg-surface px-3 py-1.5 font-medium text-ink transition hover:bg-canvas disabled:opacity-50"
                                :disabled="
                                    results.current_page >= results.last_page
                                "
                                @click="
                                    visit({ page: results.current_page + 1 })
                                "
                            >
                                Next
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
