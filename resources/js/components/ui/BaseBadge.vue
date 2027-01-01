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
    neutral: 'bg-sunken text-ink-soft',
    info: 'bg-primary-soft text-primary',
    added: 'bg-added-soft text-added',
    removed: 'bg-removed-soft text-removed',
    modified: 'bg-modified-soft text-modified',
};
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-sm px-1.5 py-1 font-mono text-[11px] leading-none font-medium tracking-wider uppercase"
        :class="variants[variant]"
    >
        <slot />
    </span>
</template>
