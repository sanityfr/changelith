<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';

import BaseButton from '../components/ui/BaseButton.vue';
import type { Auth } from '../types';

defineProps<{
    auth: Auth;
}>();

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="min-h-screen bg-canvas">
        <header class="border-b border-line bg-surface">
            <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <div class="flex items-center gap-2.5">
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-primary text-sm font-semibold text-white"
                        aria-hidden="true"
                    >
                        C
                    </span>
                    <span class="text-sm font-semibold tracking-tight text-ink">Changelith</span>
                </div>

                <div class="flex items-center gap-3">
                    <span class="hidden text-sm text-muted sm:inline">{{ auth.user?.name }}</span>
                    <BaseButton type="button" variant="secondary" @click="logout">Log out</BaseButton>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
            <h1 class="text-lg font-semibold tracking-tight text-ink">
                Welcome, {{ auth.user?.name }}
            </h1>
            <p class="mt-1 text-sm text-muted">Your comparisons live here.</p>

            <div
                class="mt-8 rounded-2xl border border-dashed border-line bg-surface px-6 py-14 text-center"
            >
                <h2 class="text-sm font-medium text-ink">No comparisons yet</h2>
                <p class="mx-auto mt-1 max-w-sm text-sm text-muted">
                    Once you compare two CSV files, the results will be listed here.
                </p>
            </div>
        </main>
    </div>
</template>
