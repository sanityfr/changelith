<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="rounded-2xl border border-dashed border-line bg-surface px-6 py-14 text-center"
    >
        <div v-if="$slots.icon" class="mb-3 flex justify-center text-muted">
            <slot name="icon" />
        </div>

        <h2 class="text-sm font-medium text-ink">{{ title }}</h2>

        <p v-if="description" class="mx-auto mt-1 max-w-sm text-sm text-muted">
            {{ description }}
        </p>

        <div v-if="$slots.action" class="mt-5 flex justify-center">
            <slot name="action" />
        </div>
    </div>
</template>
