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

/**
 * The four change types double as the filter. Reading the diff and narrowing
 * it are the same gesture, so the summary is the control — no separate pills.
 */
const slices = computed(() => {
    const total = props.counts.total;

    return (
        [
            {
                key: 'added' as ChangeType,
                mark: '+',
                label: 'Added',
                value: props.counts.added,
                bar: 'bg-added',
                tone: 'text-added',
            },
            {
                key: 'removed' as ChangeType,
                mark: '−',
                label: 'Removed',
                value: props.counts.removed,
                bar: 'bg-removed',
                tone: 'text-removed',
            },
            {
                key: 'modified' as ChangeType,
                mark: '~',
                label: 'Modified',
                value: props.counts.modified,
                bar: 'bg-modified',
                tone: 'text-modified',
            },
            {
                key: 'unchanged' as ChangeType,
                mark: '=',
                label: 'Unchanged',
                value: props.counts.unchanged,
                bar: 'bg-line-strong',
                tone: 'text-faint',
            },
        ] as const
    ).map((slice) => ({
        ...slice,
        share: total > 0 ? (slice.value / total) * 100 : 0,
    }));
});

const ribbonLabel = computed(
    () =>
        `Diff composition: ${slices.value
            .map((slice) => `${slice.label} ${slice.value}`)
            .join(', ')}`,
);

function toggle(type: ChangeType): void {
    emit('select', props.active === type ? null : type);
}

function submit(): void {
    emit('search', term.value.trim());
}
</script>

<template>
    <div>
        <!-- The composition of the diff, read as a single rule. -->
        <div
            class="flex h-1.5 w-full overflow-hidden"
            role="img"
            :aria-label="ribbonLabel"
        >
            <div
                v-for="slice in slices"
                :key="slice.key"
                class="h-full transition-opacity"
                :class="[
                    slice.bar,
                    active && active !== slice.key ? 'opacity-20' : '',
                ]"
                :style="{ width: `${slice.share}%` }"
            />
        </div>

        <div
            class="grid grid-cols-1 divide-y divide-line border-b border-line-strong sm:grid-cols-4 sm:divide-x sm:divide-y-0"
            role="group"
            aria-label="Filter by change type"
        >
            <button
                v-for="slice in slices"
                :key="slice.key"
                type="button"
                :aria-pressed="active === slice.key"
                class="border-t-2 border-transparent py-4 text-left transition-colors sm:py-5 sm:pl-6 sm:first:pl-0"
                :class="
                    active === slice.key
                        ? 'border-ink bg-sheet'
                        : 'hover:bg-sheet/60'
                "
                @click="toggle(slice.key)"
            >
                <span class="flex items-baseline gap-2">
                    <span
                        class="font-mono text-sm"
                        :class="slice.tone"
                        aria-hidden="true"
                        >{{ slice.mark }}</span
                    >
                    <span
                        class="eyebrow"
                        :class="active === slice.key ? 'text-ink' : ''"
                        >{{ slice.label }}</span
                    >
                </span>

                <span class="mt-2 flex items-baseline gap-2">
                    <span
                        class="font-mono text-2xl tabular-nums"
                        :class="
                            active === slice.key ? 'text-ink' : 'text-ink-soft'
                        "
                    >
                        {{ slice.value.toLocaleString() }}
                    </span>
                    <span class="font-mono text-xs text-faint tabular-nums">
                        {{ Math.round(slice.share) }}%
                    </span>
                </span>
            </button>
        </div>

        <div
            class="flex flex-wrap items-center justify-between gap-3 border-b border-line py-3"
        >
            <p class="flex items-center gap-3 text-xs text-muted">
                <span>
                    {{
                        active
                            ? `Filtered to ${active} records`
                            : 'Showing every record'
                    }}
                </span>
                <button
                    v-if="active"
                    type="button"
                    class="text-ink underline decoration-line-strong underline-offset-4 transition-colors hover:decoration-ink"
                    @click="emit('select', null)"
                >
                    Clear
                </button>
            </p>

            <form class="flex items-center gap-2" @submit.prevent="submit">
                <label for="record-search" class="sr-only">
                    Search by identifier
                </label>
                <input
                    id="record-search"
                    v-model="term"
                    type="search"
                    placeholder="Search identifier"
                    class="w-44 rounded-md border border-line-strong bg-surface px-2.5 py-1.5 font-mono text-xs text-ink transition-colors outline-none placeholder:text-faint focus:border-primary focus:ring-2 focus:ring-primary/15 sm:w-56"
                />
                <button
                    type="submit"
                    class="rounded-md border border-line-strong bg-surface px-3 py-1.5 text-xs font-medium text-ink transition-colors hover:bg-sheet"
                >
                    Search
                </button>
            </form>
        </div>
    </div>
</template>
