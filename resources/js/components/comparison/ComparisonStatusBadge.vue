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

/** Only a running job earns motion; everything else is a static stamp. */
const running = computed(() => props.status === 'processing');
</script>

<template>
    <BaseBadge :variant="variant">
        <span
            class="size-1.5 rounded-full bg-current"
            :class="running ? 'animate-pulse' : ''"
            aria-hidden="true"
        />
        {{ label }}
    </BaseBadge>
</template>
