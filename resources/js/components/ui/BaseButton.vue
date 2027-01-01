<script setup lang="ts">
withDefaults(
    defineProps<{
        type?: 'button' | 'submit' | 'reset';
        variant?: 'primary' | 'secondary' | 'ghost' | 'danger';
        size?: 'sm' | 'md';
        loading?: boolean;
        disabled?: boolean;
    }>(),
    {
        type: 'submit',
        variant: 'primary',
        size: 'md',
        loading: false,
        disabled: false,
    },
);

const variants: Record<
    'primary' | 'secondary' | 'ghost' | 'danger',
    string
> = {
    primary: 'bg-ink text-canvas hover:bg-ink-soft',
    secondary:
        'border border-line-strong bg-surface text-ink hover:bg-sheet hover:border-ink/25',
    ghost: 'text-muted hover:text-ink',
    danger: 'border border-removed/30 text-removed hover:bg-removed-soft',
};

const sizes: Record<'sm' | 'md', string> = {
    sm: 'px-3 py-1.5 text-xs',
    md: 'px-4 py-2.5 text-sm',
};
</script>

<template>
    <button
        :type="type"
        :disabled="disabled || loading"
        class="inline-flex items-center justify-center gap-2 rounded-md font-medium tracking-tight transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-50"
        :class="[variants[variant], sizes[size]]"
    >
        <svg
            v-if="loading"
            class="size-4 animate-spin"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
        >
            <circle
                class="opacity-25"
                cx="12"
                cy="12"
                r="10"
                stroke="currentColor"
                stroke-width="4"
            />
            <path
                class="opacity-75"
                fill="currentColor"
                d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"
            />
        </svg>

        <slot />
    </button>
</template>
