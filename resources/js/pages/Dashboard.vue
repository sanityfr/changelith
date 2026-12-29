<script setup lang="ts">
import EmptyState from '@/components/ui/EmptyState.vue';
import AppLayout from '@/layouts/AppLayout.vue';
</script>

<template>
    <AppLayout title="Dashboard">
        <div class="mx-auto max-w-5xl">
            <h2 class="text-lg font-semibold tracking-tight text-ink">
                Your comparisons
            </h2>
            <p class="mt-1 text-sm text-muted">
                Compare two CSV files and every change will be listed here.
            </p>

            <div class="mt-8">
                <EmptyState
                    title="No comparisons yet"
                    description="Once you compare two CSV files, the results will be listed here."
                />
            </div>
        </div>
    </AppLayout>
</template>
