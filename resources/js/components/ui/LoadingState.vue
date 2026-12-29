<script setup lang="ts">
withDefaults(
    defineProps<{
        label?: string;
        /** A short, true description of what is happening — never a fake percentage. */
        detail?: string;
    }>(),
    {
        label: 'Loading…',
    },
);
</script>

<template>
    <div
        role="status"
        aria-live="polite"
        class="flex flex-col items-center justify-center gap-3 px-6 py-14 text-center"
    >
        <svg
            class="size-6 animate-spin text-primary"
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

        <div>
            <p class="text-sm font-medium text-ink">{{ label }}</p>
            <p v-if="detail" class="mt-0.5 text-xs text-muted">{{ detail }}</p>
        </div>
    </div>
</template>
