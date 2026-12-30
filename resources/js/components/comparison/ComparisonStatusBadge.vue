<script setup lang="ts">
import { computed } from 'vue';

import BaseBadge from '@/components/ui/BaseBadge.vue';
import type { ComparisonStatus } from '@/types';

const props = defineProps<{
    status: ComparisonStatus;
}>();

const variants: Record<
    ComparisonStatus,
    'neutral' | 'info' | 'added' | 'removed'
> = {
    pending: 'neutral',
    processing: 'info',
    completed: 'added',
    failed: 'removed',
};

const labels: Record<ComparisonStatus, string> = {
    pending: 'Pending',
    processing: 'Processing',
    completed: 'Completed',
    failed: 'Failed',
};

const variant = computed(() => variants[props.status]);
const label = computed(() => labels[props.status]);
</script>

<template>
    <BaseBadge :variant="variant">{{ label }}</BaseBadge>
</template>
