<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

import AppPreview from '@/components/marketing/AppPreview.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';

const steps = [
    {
        title: 'Upload two files',
        body: 'Drop in a "before" and an "after" CSV. Changelith checks they are readable, counts the rows and flags anything malformed before you compare.',
    },
    {
        title: 'Choose how to match',
        body: 'Pick the identifier column that ties records together, tick the columns that matter, and turn normalization rules on or off.',
    },
    {
        title: 'Review every change',
        body: 'Scan a summary of added, removed, modified and unchanged records, drill into each cell, then export the report or share it with a link.',
    },
];

const features = [
    {
        title: 'Precise diffing',
        body: 'Records are matched on the identifier you choose, so a reordered file is not reported as thousands of changes.',
        icon: 'diff',
    },
    {
        title: 'Real-world normalization',
        body: 'Trim whitespace, equate 1,000 with 1000, and match date formats like 02/01/2024 with 2024-01-02 — on your terms.',
        icon: 'normalize',
    },
    {
        title: 'Honest results',
        body: 'Summary cards, a filterable and searchable table, and an expandable old-versus-new view for every record.',
        icon: 'results',
    },
    {
        title: 'CSV export',
        body: 'Download the whole comparison as a report that follows RFC 4180 and opens cleanly in any spreadsheet.',
        icon: 'export',
    },
    {
        title: 'Shareable links',
        body: 'Hand a finished comparison to anyone with an unguessable read-only link — and revoke it whenever you like.',
        icon: 'share',
    },
    {
        title: 'Private by default',
        body: 'Comparisons, results and uploads belong to your account. The only way out is a link you deliberately create.',
        icon: 'lock',
    },
];

const changeTypes = [
    {
        label: 'Added',
        tone: 'text-added',
        chip: 'bg-added/10 text-added ring-added/20',
        body: 'Records in the new file that have no match in the old one.',
    },
    {
        label: 'Removed',
        tone: 'text-removed',
        chip: 'bg-removed/10 text-removed ring-removed/20',
        body: 'Records in the old file that are gone from the new one.',
    },
    {
        label: 'Modified',
        tone: 'text-modified',
        chip: 'bg-modified/10 text-modified ring-modified/20',
        body: 'Records that exist in both but whose compared values differ.',
    },
    {
        label: 'Unchanged',
        tone: 'text-muted',
        chip: 'bg-canvas text-muted ring-line',
        body: 'Records that match on every column you chose to compare.',
    },
];

const faqs = [
    {
        q: 'What kinds of files can I compare?',
        a: 'Two CSV files. Changelith reads a header row and positional data rows, strips a UTF-8 byte-order mark, and converts common single-byte encodings to UTF-8 for you.',
    },
    {
        q: 'How are records matched up?',
        a: 'You choose one column to identify each record — an id, an email, a SKU. Matching is keyed on that column, so the files do not have to be in the same order.',
    },
    {
        q: 'Do I need an account?',
        a: 'To run a comparison, yes — that is how your history stays yours. To view a comparison someone shares with you, no: the read-only link works without signing in.',
    },
    {
        q: 'What happens to my uploads?',
        a: 'They live on a private disk and are only served through pages gated to their owner. Deleting a comparison removes its archived files too.',
    },
];

const iconPaths: Record<string, string> = {
    diff: 'M4 6h16M4 12h7m0 0 3-3m-3 3 3 3M4 18h16',
    normalize: 'M4 7h10M4 17h10M17 5v6m0 0 2.5-2.5M17 11l-2.5-2.5',
    results: 'M4 5h16M4 12h16M4 19h10',
    export: 'M12 4v10m0 0 4-4m-4 4-4-4M5 19h14',
    share: 'M14 6a2 2 0 1 0 0-.01M6 12a2 2 0 1 0 0-.01M14 18a2 2 0 1 0 0-.01M8 11l4-3m0 8-4-3',
    lock: 'M7 10V7a5 5 0 0 1 10 0v3M5 10h14v10H5z',
};
</script>

<template>
    <MarketingLayout
        title="Compare CSV files"
        description="Changelith compares two CSV files and shows exactly what changed — added, removed, modified or unchanged, down to the cell."
    >
        <!-- Hero -->
        <section class="relative overflow-hidden">
            <div
                class="pointer-events-none absolute inset-x-0 -top-24 h-72 bg-linear-to-b from-primary-soft to-transparent"
                aria-hidden="true"
            />
            <div
                class="relative mx-auto grid w-full max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:gap-10 lg:px-8 lg:py-24"
            >
                <div>
                    <span
                        class="inline-flex items-center gap-2 rounded-full border border-line bg-surface px-3 py-1 text-xs font-medium text-muted shadow-xs"
                    >
                        <span
                            class="size-1.5 rounded-full bg-added"
                            aria-hidden="true"
                        />
                        CSV comparison, done honestly
                    </span>

                    <h1
                        class="mt-5 text-4xl font-semibold tracking-tight text-balance text-ink sm:text-5xl"
                    >
                        Compare files. Understand
                        <span class="text-primary">every change.</span>
                    </h1>

                    <p class="mt-5 max-w-xl text-lg leading-relaxed text-muted">
                        Upload a "before" and an "after" CSV and Changelith
                        tells you exactly which records were added, removed,
                        modified or unchanged — right down to the individual
                        cell.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <Link
                            href="/register"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-medium text-white shadow-sm transition hover:bg-primary-strong"
                        >
                            Start comparing free
                        </Link>
                        <a
                            href="#how-it-works"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-line bg-surface px-5 py-3 text-sm font-medium text-ink transition hover:bg-canvas"
                        >
                            See how it works
                        </a>
                    </div>

                    <p class="mt-5 text-sm text-muted">
                        No credit card · Private by default · Export to CSV
                    </p>
                </div>

                <div class="relative">
                    <AppPreview />
                </div>
            </div>
        </section>

        <!-- How it works -->
        <section
            id="how-it-works"
            class="scroll-mt-20 border-y border-line bg-canvas"
        >
            <div
                class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20"
            >
                <div class="max-w-2xl">
                    <h2
                        class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl"
                    >
                        Three steps to a clean diff
                    </h2>
                    <p class="mt-3 text-lg text-muted">
                        No setup, no spreadsheet gymnastics — just the answer to
                        "what changed?".
                    </p>
                </div>

                <ol class="mt-12 grid gap-8 sm:grid-cols-3">
                    <li
                        v-for="(step, index) in steps"
                        :key="step.title"
                        class="relative"
                    >
                        <span
                            class="flex size-10 items-center justify-center rounded-xl bg-primary-soft text-sm font-semibold text-primary"
                            aria-hidden="true"
                        >
                            {{ index + 1 }}
                        </span>
                        <h3 class="mt-4 text-base font-semibold text-ink">
                            {{ step.title }}
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">
                            {{ step.body }}
                        </p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- Features -->
        <section id="features" class="scroll-mt-20">
            <div
                class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24"
            >
                <div class="max-w-2xl">
                    <h2
                        class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl"
                    >
                        Everything you need to compare with confidence
                    </h2>
                    <p class="mt-3 text-lg text-muted">
                        Built for the messy CSVs that real work produces — and
                        for answers you can trust.
                    </p>
                </div>

                <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="feature in features"
                        :key="feature.title"
                        class="rounded-2xl border border-line bg-surface p-6 transition hover:border-primary/30 hover:shadow-md hover:shadow-ink/5"
                    >
                        <span
                            class="flex size-10 items-center justify-center rounded-xl bg-primary-soft text-primary"
                            aria-hidden="true"
                        >
                            <svg
                                class="size-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path :d="iconPaths[feature.icon]" />
                            </svg>
                        </span>
                        <h3 class="mt-4 text-base font-semibold text-ink">
                            {{ feature.title }}
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">
                            {{ feature.body }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Change types -->
        <section class="border-y border-line bg-canvas">
            <div
                class="mx-auto grid w-full max-w-6xl gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:items-center lg:px-8 lg:py-24"
            >
                <div>
                    <h2
                        class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl"
                    >
                        Four outcomes, no ambiguity
                    </h2>
                    <p class="mt-3 text-lg text-muted">
                        Every record lands in exactly one bucket, so the summary
                        always adds up to the whole file.
                    </p>

                    <dl class="mt-8 space-y-4">
                        <div
                            v-for="type in changeTypes"
                            :key="type.label"
                            class="flex gap-4"
                        >
                            <span
                                class="mt-0.5 inline-flex h-fit items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
                                :class="type.chip"
                            >
                                {{ type.label }}
                            </span>
                            <p class="text-sm leading-relaxed text-muted">
                                {{ type.body }}
                            </p>
                        </div>
                    </dl>
                </div>

                <div class="lg:pl-6">
                    <AppPreview />
                </div>
            </div>
        </section>

        <!-- Privacy -->
        <section>
            <div
                class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24"
            >
                <div
                    class="relative overflow-hidden rounded-3xl border border-line bg-surface px-6 py-12 sm:px-12 lg:px-16"
                >
                    <div
                        class="pointer-events-none absolute -top-16 -right-16 size-64 rounded-full bg-primary-soft"
                        aria-hidden="true"
                    />
                    <div class="relative max-w-2xl">
                        <h2
                            class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl"
                        >
                            Your data stays yours
                        </h2>
                        <p class="mt-3 text-lg text-muted">
                            Comparisons are private to the account that created
                            them. Uploads live on a private disk and are only
                            ever served through pages gated to their owner.
                        </p>
                        <ul class="mt-8 space-y-3">
                            <li class="flex items-start gap-3 text-sm text-ink">
                                <span
                                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-added/10 text-added"
                                    aria-hidden="true"
                                >
                                    <svg
                                        class="size-3"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                Owner-only access to every comparison and result
                            </li>
                            <li class="flex items-start gap-3 text-sm text-ink">
                                <span
                                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-added/10 text-added"
                                    aria-hidden="true"
                                >
                                    <svg
                                        class="size-3"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                Shareable links you mint — and can revoke at any
                                time
                            </li>
                            <li class="flex items-start gap-3 text-sm text-ink">
                                <span
                                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-added/10 text-added"
                                    aria-hidden="true"
                                >
                                    <svg
                                        class="size-3"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                Deleting a comparison removes its files as well
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <section id="faq" class="scroll-mt-20 border-t border-line bg-canvas">
            <div
                class="mx-auto w-full max-w-3xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24"
            >
                <h2
                    class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl"
                >
                    Frequently asked questions
                </h2>

                <div class="mt-10 divide-y divide-line">
                    <details
                        v-for="item in faqs"
                        :key="item.q"
                        class="group py-5"
                    >
                        <summary
                            class="flex cursor-pointer list-none items-center justify-between gap-4 text-base font-medium text-ink"
                        >
                            {{ item.q }}
                            <svg
                                class="size-4 shrink-0 text-muted transition group-open:rotate-45"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                aria-hidden="true"
                            >
                                <path d="M12 5v14M5 12h14" />
                            </svg>
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-muted">
                            {{ item.a }}
                        </p>
                    </details>
                </div>
            </div>
        </section>

        <!-- Final CTA -->
        <section class="border-t border-line">
            <div
                class="mx-auto w-full max-w-6xl px-4 py-16 text-center sm:px-6 lg:px-8 lg:py-24"
            >
                <h2
                    class="text-3xl font-semibold tracking-tight text-balance text-ink sm:text-4xl"
                >
                    Ready to see what changed?
                </h2>
                <p class="mx-auto mt-3 max-w-xl text-lg text-muted">
                    Create an account and run your first comparison in under a
                    minute.
                </p>
                <div class="mt-8 flex justify-center gap-3">
                    <Link
                        href="/register"
                        class="inline-flex items-center justify-center rounded-lg bg-primary px-5 py-3 text-sm font-medium text-white shadow-sm transition hover:bg-primary-strong"
                    >
                        Get started free
                    </Link>
                    <Link
                        href="/login"
                        class="inline-flex items-center justify-center rounded-lg border border-line bg-surface px-5 py-3 text-sm font-medium text-ink transition hover:bg-canvas"
                    >
                        Log in
                    </Link>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
