<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';

import ComparisonResultsTable from '@/components/comparison/ComparisonResultsTable.vue';
import ComparisonSummary from '@/components/comparison/ComparisonSummary.vue';
import type {
    ChangeType,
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
    share_token: string;
}>();

const exportUrl = computed(() => `/share/${props.share_token}/export`);

const isCompleted = computed(() => props.comparison.status === 'completed');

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

/** Filter, search and page through the shared results via the token URL. */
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

    router.get(`/share/${props.share_token}`, query, {
        preserveState: true,
        preserveScroll: true,
        only: ['results', 'filters'],
    });
}
</script>

<template>
    <Head :title="comparison.name" />

    <div class="min-h-screen bg-canvas">
        <header class="border-b border-line">
            <div
                class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-10"
            >
                <span class="flex items-baseline gap-2">
                    <span
                        class="flex size-6 items-center justify-center rounded-sm bg-ink font-serif text-sm text-canvas"
                        aria-hidden="true"
                        >C</span
                    >
                    <span class="font-serif text-xl text-ink">Changelith</span>
                </span>

                <p
                    class="font-mono text-[11px] tracking-wider text-muted uppercase"
                >
                    Read-only · shared link
                </p>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-10 lg:py-14">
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

                    <a
                        v-if="isCompleted"
                        :href="exportUrl"
                        class="inline-flex shrink-0 items-center gap-2 rounded-md border border-line-strong bg-surface px-3.5 py-2 text-sm font-medium tracking-tight text-ink transition-colors hover:bg-sheet"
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
                        Download
                    </a>
                </div>

                <p class="mt-6 text-xs text-muted">
                    Matched on
                    <span class="font-mono text-ink-soft">{{
                        comparison.identifier_column
                    }}</span>
                    ·
                    <span class="font-mono tabular-nums">{{
                        total.toLocaleString()
                    }}</span>
                    records ·
                    <span class="font-mono tabular-nums">{{ createdAt }}</span>
                </p>
            </header>

            <section
                v-if="!isCompleted"
                class="border-b border-line py-14 text-sm text-muted"
            >
                These results are not available.
            </section>

            <template v-else>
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
            </template>
        </main>

        <footer class="border-t border-line">
            <div
                class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-8 sm:px-6 lg:px-10"
            >
                <p class="text-sm text-muted">
                    You are reading a shared, read-only comparison.
                </p>
                <Link
                    href="/"
                    class="text-sm text-ink underline decoration-line-strong underline-offset-4 transition-colors hover:decoration-ink"
                >
                    Compare your own CSV files
                </Link>
            </div>
        </footer>
    </div>
</template>
