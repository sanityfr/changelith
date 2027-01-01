<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import ComparisonTable from '@/components/comparison/ComparisonTable.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ComparisonListItem, Paginated } from '@/types';

const props = defineProps<{
    comparisons: Paginated<ComparisonListItem>;
}>();

const deleting = ref<number | null>(null);

const count = computed(() => props.comparisons.total);

const heading = computed(() =>
    count.value === 0
        ? 'Nothing here yet.'
        : `${count.value.toLocaleString()} ${
              count.value === 1 ? 'comparison' : 'comparisons'
          }`,
);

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
    <AppLayout title="Comparisons">
        <div class="mx-auto max-w-6xl">
            <header class="border-b border-line-strong pb-7">
                <p class="eyebrow">Workspace</p>

                <h1
                    class="display mt-4 text-4xl text-ink sm:text-5xl lg:text-[3.25rem]"
                >
                    {{ heading }}
                </h1>

                <p class="mt-4 max-w-xl text-sm text-muted">
                    <template v-if="count === 0">
                        Upload two CSV files and their differences land here —
                        ready to read, filter, export or share.
                    </template>
                    <template v-else>
                        Newest first. Open one to read its diff, narrow it by
                        change type, or hand it over with a read-only link.
                    </template>
                </p>
            </header>

            <div v-if="count === 0" class="mt-10">
                <Link
                    href="/comparisons/create"
                    class="inline-flex items-center gap-2 rounded-md bg-ink px-4 py-2.5 text-sm font-medium tracking-tight text-canvas transition-colors hover:bg-ink-soft"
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
                    Compare two files
                </Link>
            </div>

            <template v-else>
                <div class="mt-8">
                    <ComparisonTable :comparisons="comparisons.data">
                        <template #actions="{ comparison }">
                            <button
                                type="button"
                                class="p-1.5 text-faint transition-colors hover:text-removed disabled:opacity-50"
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
                </div>

                <div
                    v-if="comparisons.last_page > 1"
                    class="mt-8 flex flex-wrap items-center justify-between gap-x-8 gap-y-3 border-t border-line pt-5"
                >
                    <p class="font-mono text-xs text-muted tabular-nums">
                        Showing {{ comparisons.from }}–{{ comparisons.to }} of
                        {{ count.toLocaleString() }}
                    </p>

                    <div class="flex items-center gap-x-5">
                        <button
                            type="button"
                            class="text-sm text-ink-soft transition-colors hover:text-ink disabled:cursor-not-allowed disabled:text-faint"
                            :disabled="comparisons.current_page <= 1"
                            @click="visit(comparisons.current_page - 1)"
                        >
                            ← Previous
                        </button>

                        <span class="font-mono text-xs text-faint tabular-nums">
                            {{ comparisons.current_page }} /
                            {{ comparisons.last_page }}
                        </span>

                        <button
                            type="button"
                            class="text-sm text-ink-soft transition-colors hover:text-ink disabled:cursor-not-allowed disabled:text-faint"
                            :disabled="
                                comparisons.current_page >=
                                comparisons.last_page
                            "
                            @click="visit(comparisons.current_page + 1)"
                        >
                            Next →
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
