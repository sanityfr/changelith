<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{
    title: string;
    subtitle?: string;
}>();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-canvas">
        <Head :title="title" />

        <main
            class="flex flex-1 flex-col items-center justify-center px-4 py-10 sm:px-6"
        >
            <div class="w-full max-w-md">
                <div class="mb-6 flex flex-col items-center text-center">
                    <span
                        class="flex size-11 items-center justify-center rounded-xl bg-primary text-lg font-semibold text-white"
                        aria-hidden="true"
                    >
                        C
                    </span>
                    <h1
                        class="mt-4 text-xl font-semibold tracking-tight text-ink"
                    >
                        {{ title }}
                    </h1>
                    <p v-if="subtitle" class="mt-1 text-sm text-muted">
                        {{ subtitle }}
                    </p>
                </div>

                <div
                    class="rounded-2xl border border-line bg-surface p-6 shadow-xs sm:p-8"
                >
                    <slot />
                </div>

                <p class="mt-6 text-center text-xs text-muted">
                    Compare files. Understand every change.
                </p>
            </div>
        </main>
    </div>
</template>
