<script setup lang="ts">
withDefaults(
    defineProps<{
        variant?: 'neutral' | 'info' | 'added' | 'removed' | 'modified';
    }>(),
    {
        variant: 'neutral',
    },
);

const variants: Record<
    'neutral' | 'info' | 'added' | 'removed' | 'modified',
    string
> = {
    neutral: 'bg-canvas text-muted ring-line',
    info: 'bg-primary-soft text-primary ring-primary/20',
    added: 'bg-added/10 text-added ring-added/20',
    removed: 'bg-removed/10 text-removed ring-removed/20',
    modified: 'bg-modified/10 text-modified ring-modified/20',
};
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
        :class="variants[variant]"
    >
        <slot />
    </span>
</template>
