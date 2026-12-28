<script setup lang="ts">
withDefaults(
    defineProps<{
        type?: 'button' | 'submit' | 'reset';
        variant?: 'primary' | 'secondary' | 'ghost';
        loading?: boolean;
        disabled?: boolean;
    }>(),
    {
        type: 'submit',
        variant: 'primary',
        loading: false,
        disabled: false,
    },
);

const variants: Record<'primary' | 'secondary' | 'ghost', string> = {
    primary: 'bg-primary text-white hover:bg-primary-strong focus-visible:outline-primary',
    secondary: 'border border-line bg-surface text-ink hover:bg-canvas focus-visible:outline-primary',
    ghost: 'text-muted hover:text-ink focus-visible:outline-primary',
};
</script>

<template>
    <button
        :type="type"
        :disabled="disabled || loading"
        class="inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
        :class="variants[variant]"
    >
        <svg
            v-if="loading"
            class="size-4 animate-spin"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
        >
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z" />
        </svg>

        <slot />
    </button>
</template>
