<script setup lang="ts">
import { computed } from 'vue';

import BaseBadge from '@/components/ui/BaseBadge.vue';
import type { ChangeType } from '@/types';

const props = defineProps<{
    type: ChangeType;
}>();

const variants: Record<
    ChangeType,
    'neutral' | 'info' | 'added' | 'removed' | 'modified'
> = {
    added: 'added',
    removed: 'removed',
    modified: 'modified',
    unchanged: 'neutral',
};

const labels: Record<ChangeType, string> = {
    added: 'Added',
    removed: 'Removed',
    modified: 'Modified',
    unchanged: 'Unchanged',
};

const variant = computed(() => variants[props.type]);
const label = computed(() => labels[props.type]);
</script>

<template>
    <BaseBadge :variant="variant">{{ label }}</BaseBadge>
</template>
