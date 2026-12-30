<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

import ComparisonTable from '@/components/comparison/ComparisonTable.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ComparisonListItem, Paginated } from '@/types';

const props = defineProps<{
    comparisons: Paginated<ComparisonListItem>;
}>();

const deleting = ref<number | null>(null);

function visit(page: number): void {
    router.get('/comparisons', page > 1 ? { page } : {}, {
        preserveState: true,
        preserveScroll: true,
        only: ['comparisons'],
    });
}

function destroy(comparison: ComparisonListItem): void {
    if (
        !window.confirm(`Delete "${comparison.name}"? This cannot be undone.`)
    ) {
        return;
    }

    deleting.value = comparison.id;

    router.delete(`/comparisons/${comparison.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = null;
        },
    });
}
</script>

<template>
    <AppLayout title="All comparisons">
        <div class="mx-auto max-w-5xl space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-ink">
                        All comparisons
                    </h2>
                    <p class="mt-1 text-sm text-muted">
                        {{ comparisons.total.toLocaleString() }} saved
                        {{
                            comparisons.total === 1
                                ? 'comparison'
                                : 'comparisons'
                        }}.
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
                v-if="comparisons.data.length === 0"
                title="No comparisons yet"
                description="Compare two CSV files and they'll be listed here."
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
                <ComparisonTable :comparisons="comparisons.data">
                    <template #actions="{ comparison }">
                        <button
                            type="button"
                            class="rounded-md p-1.5 text-muted transition hover:text-removed disabled:opacity-50"
                            :disabled="deleting === comparison.id"
                            aria-label="Delete comparison"
                            @click="destroy(comparison)"
                        >
                            <svg
                                class="size-4"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path
                                    d="M4 7h16M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7m2 0v12a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1V7"
                                />
                            </svg>
                        </button>
                    </template>
                </ComparisonTable>

                <div
                    v-if="comparisons.last_page > 1"
                    class="flex items-center justify-between text-sm"
                >
                    <p class="text-muted">
                        Showing {{ comparisons.from }}–{{ comparisons.to }} of
                        {{ comparisons.total.toLocaleString() }}
                    </p>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            class="rounded-lg border border-line bg-surface px-3 py-1.5 font-medium text-ink transition hover:bg-canvas disabled:opacity-50"
                            :disabled="comparisons.current_page <= 1"
                            @click="visit(comparisons.current_page - 1)"
                        >
                            Previous
                        </button>
                        <span class="text-muted">
                            Page {{ comparisons.current_page }} of
                            {{ comparisons.last_page }}
                        </span>
                        <button
                            type="button"
                            class="rounded-lg border border-line bg-surface px-3 py-1.5 font-medium text-ink transition hover:bg-canvas disabled:opacity-50"
                            :disabled="
                                comparisons.current_page >=
                                comparisons.last_page
                            "
                            @click="visit(comparisons.current_page + 1)"
                        >
                            Next
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
