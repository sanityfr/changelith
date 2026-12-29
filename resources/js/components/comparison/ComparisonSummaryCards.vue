<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    added: number;
    removed: number;
    modified: number;
    unchanged: number;
}>();

const cards = computed(() => [
    { key: 'added', label: 'Added', value: props.added, tone: 'text-added' },
    {
        key: 'removed',
        label: 'Removed',
        value: props.removed,
        tone: 'text-removed',
    },
    {
        key: 'modified',
        label: 'Modified',
        value: props.modified,
        tone: 'text-modified',
    },
    {
        key: 'unchanged',
        label: 'Unchanged',
        value: props.unchanged,
        tone: 'text-muted',
    },
]);
</script>

<template>
    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div
            v-for="card in cards"
            :key="card.key"
            class="rounded-xl border border-line bg-surface px-4 py-3"
        >
            <dt class="text-xs font-medium tracking-wide text-muted uppercase">
                {{ card.label }}
            </dt>
            <dd
                class="mt-1 text-2xl font-semibold tabular-nums"
                :class="card.tone"
            >
                {{ card.value.toLocaleString() }}
            </dd>
        </div>
    </dl>
</template>
