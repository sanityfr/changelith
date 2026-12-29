<script setup lang="ts">
import { computed, ref, watch } from 'vue';

import type { ChangeType } from '@/types';

const props = defineProps<{
    active: ChangeType | null;
    search: string;
    counts: {
        total: number;
        added: number;
        removed: number;
        modified: number;
        unchanged: number;
    };
}>();

const emit = defineEmits<{
    select: [type: ChangeType | null];
    search: [term: string];
}>();

const term = ref(props.search);

watch(
    () => props.search,
    (value) => {
        term.value = value;
    },
);

const tabs = computed(
    (): { key: ChangeType | null; label: string; count: number }[] => [
        { key: null, label: 'All', count: props.counts.total },
        { key: 'added', label: 'Added', count: props.counts.added },
        { key: 'removed', label: 'Removed', count: props.counts.removed },
        { key: 'modified', label: 'Modified', count: props.counts.modified },
        { key: 'unchanged', label: 'Unchanged', count: props.counts.unchanged },
    ],
);
</script>

<template>
    <div
        class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
    >
        <div class="flex flex-wrap gap-1.5" role="tablist" aria-label="Filter">
            <button
                v-for="tab in tabs"
                :key="tab.label"
                type="button"
                role="tab"
                :aria-selected="active === tab.key"
                class="rounded-full px-3 py-1 text-xs font-medium transition"
                :class="
                    active === tab.key
                        ? 'bg-primary-soft text-primary'
                        : 'bg-canvas text-muted hover:text-ink'
                "
                @click="emit('select', tab.key)"
            >
                {{ tab.label }}
                <span class="tabular-nums opacity-70">
                    {{ tab.count.toLocaleString() }}
                </span>
            </button>
        </div>

        <form class="flex gap-2" @submit.prevent="emit('search', term.trim())">
            <input
                v-model="term"
                type="search"
                placeholder="Search identifier"
                aria-label="Search by identifier"
                class="w-full rounded-lg border border-line bg-surface px-3 py-1.5 text-sm text-ink outline-none placeholder:text-muted/60 focus:border-primary focus:ring-2 focus:ring-primary/20 sm:w-56"
            />
            <button
                type="submit"
                class="rounded-lg border border-line bg-surface px-3 py-1.5 text-sm font-medium text-ink transition hover:bg-canvas"
            >
                Search
            </button>
        </form>
    </div>
</template>
