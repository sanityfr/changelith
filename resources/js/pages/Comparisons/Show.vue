<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';

import ComparisonFilters from '@/components/comparison/ComparisonFilters.vue';
import ComparisonResultsTable from '@/components/comparison/ComparisonResultsTable.vue';
import ComparisonSummaryCards from '@/components/comparison/ComparisonSummaryCards.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ChangeType, ComparisonResultRow, Paginated } from '@/types';

const props = defineProps<{
    comparison: {
        id: number;
        name: string;
        identifier_column: string;
        status: string;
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
                        · {{ total.toLocaleString() }} records ·
                        {{ createdAt }}
                    </p>
                </div>

                <a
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
                    @select="(type) => visit({ change_type: type, page: 1 })"
                    @search="(term) => visit({ search: term || null, page: 1 })"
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
                            @click="visit({ page: results.current_page - 1 })"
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
                            @click="visit({ page: results.current_page + 1 })"
                        >
                            Next
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
