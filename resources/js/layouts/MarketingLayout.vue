<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{
    title: string;
    description?: string;
}>();

const navLinks = [
    { label: 'How it works', href: '#how-it-works' },
    { label: 'Features', href: '#features' },
    { label: 'The four marks', href: '#marks' },
    { label: 'FAQ', href: '#faq' },
];

const mobileNavOpen = ref(false);
</script>

<template>
    <div class="flex min-h-screen flex-col bg-canvas text-ink">
        <Head :title="title">
            <meta
                v-if="description"
                name="description"
                :content="description"
            />
        </Head>

        <header
            class="sticky top-0 z-40 border-b border-line bg-canvas/85 backdrop-blur-md"
        >
            <div
                class="mx-auto flex h-16 w-full max-w-7xl items-center gap-8 px-4 sm:px-6 lg:px-10"
            >
                <Link href="/" class="flex items-baseline gap-2">
                    <span
                        class="flex size-6 items-center justify-center rounded-sm bg-ink font-serif text-sm text-canvas"
                        aria-hidden="true"
                        >C</span
                    >
                    <span class="font-serif text-xl text-ink">Changelith</span>
                </Link>

                <nav
                    class="hidden items-center gap-x-7 text-sm text-muted md:flex"
                    aria-label="Main"
                >
                    <a
                        v-for="link in navLinks"
                        :key="link.href"
                        :href="link.href"
                        class="transition-colors hover:text-ink"
                    >
                        {{ link.label }}
                    </a>
                </nav>

                <div class="ml-auto hidden items-center gap-x-6 md:flex">
                    <Link
                        href="/login"
                        class="text-sm text-muted transition-colors hover:text-ink"
                    >
                        Log in
                    </Link>
                    <Link
                        href="/register"
                        class="inline-flex items-center rounded-md bg-ink px-3.5 py-2 text-sm font-medium tracking-tight text-canvas transition-colors hover:bg-ink-soft"
                    >
                        Start comparing
                    </Link>
                </div>

                <button
                    type="button"
                    class="ml-auto p-1.5 text-muted transition-colors hover:text-ink md:hidden"
                    aria-label="Toggle navigation"
                    @click="mobileNavOpen = !mobileNavOpen"
                >
                    <svg
                        class="size-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.75"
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
                class="border-t border-line bg-canvas px-4 py-4 sm:px-6 md:hidden"
            >
                <a
                    v-for="link in navLinks"
                    :key="link.href"
                    :href="link.href"
                    class="block border-b border-line py-3 text-sm text-muted transition-colors hover:text-ink"
                    @click="mobileNavOpen = false"
                >
                    {{ link.label }}
                </a>

                <div class="mt-5 flex items-center gap-x-6">
                    <Link
                        href="/login"
                        class="text-sm text-muted transition-colors hover:text-ink"
                    >
                        Log in
                    </Link>
                    <Link
                        href="/register"
                        class="inline-flex items-center rounded-md bg-ink px-3.5 py-2 text-sm font-medium tracking-tight text-canvas"
                    >
                        Start comparing
                    </Link>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="border-t border-line-strong bg-surface">
            <div
                class="mx-auto grid w-full max-w-7xl gap-x-14 gap-y-10 px-4 py-14 sm:px-6 lg:grid-cols-12 lg:px-10"
            >
                <div class="lg:col-span-5">
                    <span class="flex items-baseline gap-2">
                        <span
                            class="flex size-6 items-center justify-center rounded-sm bg-ink font-serif text-sm text-canvas"
                            aria-hidden="true"
                            >C</span
                        >
                        <span class="font-serif text-xl text-ink">
                            Changelith
                        </span>
                    </span>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-muted">
                        A CSV comparison workspace. Two files in, an honest
                        account of what changed out — added, removed, modified
                        or untouched, down to the cell.
                    </p>
                </div>

                <nav
                    class="grid gap-x-10 gap-y-8 sm:grid-cols-3 lg:col-span-7"
                    aria-label="Footer"
                >
                    <div>
                        <h2 class="eyebrow">Product</h2>
                        <ul class="mt-4 space-y-2.5 text-sm text-muted">
                            <li>
                                <a
                                    href="#how-it-works"
                                    class="transition-colors hover:text-ink"
                                    >How it works</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#features"
                                    class="transition-colors hover:text-ink"
                                    >Features</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#marks"
                                    class="transition-colors hover:text-ink"
                                    >The four marks</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#faq"
                                    class="transition-colors hover:text-ink"
                                    >FAQ</a
                                >
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h2 class="eyebrow">Account</h2>
                        <ul class="mt-4 space-y-2.5 text-sm text-muted">
                            <li>
                                <Link
                                    href="/login"
                                    class="transition-colors hover:text-ink"
                                    >Log in</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/register"
                                    class="transition-colors hover:text-ink"
                                    >Create an account</Link
                                >
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h2 class="eyebrow">Source</h2>
                        <ul class="mt-4 space-y-2.5 text-sm text-muted">
                            <li>
                                <a
                                    href="https://github.com/sanityfr/changelith"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="transition-colors hover:text-ink"
                                    >GitHub</a
                                >
                            </li>
                        </ul>
                    </div>
                </nav>
            </div>

            <div class="border-t border-line">
                <p
                    class="mx-auto w-full max-w-7xl px-4 py-5 font-mono text-[11px] tracking-wider text-faint uppercase sm:px-6 lg:px-10"
                >
                    © {{ new Date().getFullYear() }} Changelith — compare files,
                    understand every change
                </p>
            </div>
        </footer>
    </div>
</template>
