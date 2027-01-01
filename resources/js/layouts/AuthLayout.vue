<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    title: string;
    subtitle?: string;
}>();
</script>

<template>
    <div class="min-h-screen bg-canvas lg:grid lg:grid-cols-[1fr_1.15fr]">
        <Head :title="title" />

        <aside
            class="hidden flex-col justify-between border-r border-line bg-sheet p-10 lg:flex xl:p-14"
        >
            <Link href="/" class="flex items-baseline gap-2">
                <span
                    class="flex size-6 items-center justify-center rounded-sm bg-ink font-serif text-sm text-canvas"
                    aria-hidden="true"
                    >C</span
                >
                <span class="font-serif text-xl text-ink">Changelith</span>
            </Link>

            <div>
                <p class="eyebrow">CSV comparison</p>
                <p class="display mt-5 text-4xl text-ink xl:text-5xl">
                    Every change,<br />
                    <em class="text-primary">accounted for.</em>
                </p>
                <p class="mt-6 max-w-sm text-sm leading-relaxed text-muted">
                    Line up two versions of a CSV, keyed by any column, and read
                    exactly what was added, removed and edited — row by row.
                </p>
            </div>

            <p
                class="font-mono text-[10px] tracking-wider text-faint uppercase"
            >
                Local-first · Nothing leaves your server
            </p>
        </aside>

        <main class="flex items-center justify-center px-6 py-12 sm:px-10">
            <div class="w-full max-w-sm">
                <Link
                    href="/"
                    class="mb-10 flex items-baseline gap-2 lg:hidden"
                >
                    <span
                        class="flex size-6 items-center justify-center rounded-sm bg-ink font-serif text-sm text-canvas"
                        aria-hidden="true"
                        >C</span
                    >
                    <span class="font-serif text-xl text-ink">Changelith</span>
                </Link>

                <h1 class="display text-3xl text-ink">{{ title }}</h1>
                <p v-if="subtitle" class="mt-2 text-sm text-muted">
                    {{ subtitle }}
                </p>

                <div class="mt-8">
                    <slot />
                </div>
            </div>
        </main>
    </div>
</template>
