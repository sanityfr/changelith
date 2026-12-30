<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{
    title: string;
    description?: string;
}>();

const navLinks = [
    { label: 'Features', href: '#features' },
    { label: 'How it works', href: '#how-it-works' },
    { label: 'FAQ', href: '#faq' },
];

const mobileNavOpen = ref(false);
</script>

<template>
    <div class="flex min-h-screen flex-col bg-surface text-ink">
        <Head :title="title">
            <meta
                v-if="description"
                name="description"
                :content="description"
            />
        </Head>

        <header
            class="sticky top-0 z-40 border-b border-line/70 bg-surface/80 backdrop-blur-md"
        >
            <div
                class="mx-auto flex h-16 w-full max-w-6xl items-center gap-6 px-4 sm:px-6 lg:px-8"
            >
                <Link href="/" class="flex items-center gap-2.5">
                    <span
                        class="flex size-8 items-center justify-center rounded-lg text-sm font-semibold text-white shadow-xs"
                        style="
                            background-image: linear-gradient(
                                135deg,
                                #3b82f6,
                                #1d4ed8
                            );
                        "
                        aria-hidden="true"
                    >
                        C
                    </span>
                    <span class="text-base font-semibold tracking-tight">
                        Changelith
                    </span>
                </Link>

                <nav
                    class="hidden items-center gap-1 md:flex"
                    aria-label="Main"
                >
                    <a
                        v-for="link in navLinks"
                        :key="link.href"
                        :href="link.href"
                        class="rounded-lg px-3 py-2 text-sm font-medium text-muted transition hover:text-ink"
                    >
                        {{ link.label }}
                    </a>
                </nav>

                <div class="ml-auto hidden items-center gap-2 md:flex">
                    <Link
                        href="/login"
                        class="rounded-lg px-3.5 py-2 text-sm font-medium text-ink transition hover:bg-canvas"
                    >
                        Log in
                    </Link>
                    <Link
                        href="/register"
                        class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-white shadow-xs transition hover:bg-primary-strong"
                    >
                        Get started
                    </Link>
                </div>

                <button
                    type="button"
                    class="ml-auto rounded-md p-2 text-muted transition hover:text-ink md:hidden"
                    aria-label="Toggle navigation"
                    @click="mobileNavOpen = !mobileNavOpen"
                >
                    <svg
                        class="size-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        aria-hidden="true"
                    >
                        <path
                            :d="
                                mobileNavOpen
                                    ? 'M6 6l12 12M18 6L6 18'
                                    : 'M4 7h16M4 12h16M4 17h16'
                            "
                        />
                    </svg>
                </button>
            </div>

            <div
                v-if="mobileNavOpen"
                class="border-t border-line bg-surface px-4 py-3 md:hidden"
            >
                <a
                    v-for="link in navLinks"
                    :key="link.href"
                    :href="link.href"
                    class="block rounded-lg px-3 py-2.5 text-sm font-medium text-muted transition hover:bg-canvas hover:text-ink"
                    @click="mobileNavOpen = false"
                >
                    {{ link.label }}
                </a>
                <div class="mt-2 flex flex-col gap-2 border-t border-line pt-3">
                    <Link
                        href="/login"
                        class="rounded-lg border border-line px-4 py-2.5 text-center text-sm font-medium text-ink transition hover:bg-canvas"
                    >
                        Log in
                    </Link>
                    <Link
                        href="/register"
                        class="rounded-lg bg-primary px-4 py-2.5 text-center text-sm font-medium text-white transition hover:bg-primary-strong"
                    >
                        Get started
                    </Link>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="border-t border-line bg-canvas">
            <div
                class="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 py-12 sm:px-6 lg:flex-row lg:justify-between lg:px-8"
            >
                <div class="max-w-xs">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="flex size-8 items-center justify-center rounded-lg text-sm font-semibold text-white"
                            style="
                                background-image: linear-gradient(
                                    135deg,
                                    #3b82f6,
                                    #1d4ed8
                                );
                            "
                            aria-hidden="true"
                        >
                            C
                        </span>
                        <span class="text-base font-semibold tracking-tight">
                            Changelith
                        </span>
                    </div>
                    <p class="mt-3 text-sm leading-relaxed text-muted">
                        Compare two CSV files and see exactly what changed —
                        added, removed, modified or unchanged, down to the cell.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-8 sm:grid-cols-3">
                    <div>
                        <h2
                            class="text-xs font-semibold tracking-wide text-ink uppercase"
                        >
                            Product
                        </h2>
                        <ul class="mt-3 space-y-2 text-sm text-muted">
                            <li>
                                <a
                                    href="#features"
                                    class="transition hover:text-ink"
                                    >Features</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#how-it-works"
                                    class="transition hover:text-ink"
                                    >How it works</a
                                >
                            </li>
                            <li>
                                <a href="#faq" class="transition hover:text-ink"
                                    >FAQ</a
                                >
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h2
                            class="text-xs font-semibold tracking-wide text-ink uppercase"
                        >
                            Account
                        </h2>
                        <ul class="mt-3 space-y-2 text-sm text-muted">
                            <li>
                                <Link
                                    href="/login"
                                    class="transition hover:text-ink"
                                    >Log in</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/register"
                                    class="transition hover:text-ink"
                                    >Create an account</Link
                                >
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h2
                            class="text-xs font-semibold tracking-wide text-ink uppercase"
                        >
                            Source
                        </h2>
                        <ul class="mt-3 space-y-2 text-sm text-muted">
                            <li>
                                <a
                                    href="https://github.com/sanityfr/changelith"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="transition hover:text-ink"
                                    >GitHub</a
                                >
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="border-t border-line">
                <p
                    class="mx-auto w-full max-w-6xl px-4 py-5 text-xs text-muted sm:px-6 lg:px-8"
                >
                    © {{ new Date().getFullYear() }} Changelith. Compare files.
                    Understand every change.
                </p>
            </div>
        </footer>
    </div>
</template>
