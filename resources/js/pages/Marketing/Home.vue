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
        body: 'Read the composition of the diff, filter to one kind of change, drill into each row, then export the report or share a read-only link.',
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
        body: 'A filterable, searchable table with an expandable before-versus-after view for every record, so nothing has to be taken on trust.',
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
];

const changeTypes = [
    {
        label: 'Added',
        mark: '+',
        plate: 'bg-added-soft text-added',
        body: 'Records in the new file that have no match in the old one. Present now, absent before.',
    },
    {
        label: 'Removed',
        mark: '−',
        plate: 'bg-removed-soft text-removed',
        body: 'Records in the old file with no counterpart in the new one — gone from the data set.',
    },
    {
        label: 'Modified',
        mark: '~',
        plate: 'bg-modified-soft text-modified',
        body: 'Records that exist in both files, but whose compared values differ in at least one column.',
    },
    {
        label: 'Unchanged',
        mark: '=',
        plate: 'bg-sunken text-faint',
        body: 'Records that match on every column you asked to compare. Present in both, identical.',
    },
];

const privacy = [
    'Every comparison and its results belong to the account that created it.',
    'Uploads sit on a private disk and are served only through pages gated to their owner.',
    'A read-only link exists only because you minted it — and stops the moment you revoke it.',
    'Deleting a comparison deletes its archived files along with it.',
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
};

/** Four records, four outcomes — the ribbon the preview renders. */
const ribbon = [
    { key: 'added', bar: 'bg-added' },
    { key: 'removed', bar: 'bg-removed' },
    { key: 'modified', bar: 'bg-modified' },
    { key: 'unchanged', bar: 'bg-line-strong' },
];
</script>

<template>
    <MarketingLayout
        title="Compare CSV files"
        description="Changelith compares two CSV files and shows exactly what changed — added, removed, modified or unchanged, down to the cell."
    >
        <!-- Hero: the product itself is the centrepiece. -->
        <section class="border-b border-line">
            <div
                class="mx-auto grid w-full max-w-7xl gap-y-12 px-4 pt-14 pb-16 sm:px-6 lg:grid-cols-12 lg:gap-x-16 lg:px-10 lg:pt-20 lg:pb-24"
            >
                <div class="lg:col-span-5 lg:pt-3">
                    <p class="eyebrow">CSV comparison</p>

                    <h1
                        class="display mt-5 text-5xl text-ink sm:text-6xl lg:text-[4rem]"
                    >
                        Compare two files.<br />
                        <em class="text-primary">Understand every change.</em>
                    </h1>

                    <p
                        class="mt-6 max-w-lg text-base leading-relaxed text-muted sm:text-lg"
                    >
                        Upload a before and an after CSV. Changelith lines the
                        records up on the identifier you choose and tells you
                        what was added, removed, modified or left untouched —
                        down to the individual cell.
                    </p>

                    <div
                        class="mt-8 flex flex-wrap items-center gap-x-8 gap-y-4"
                    >
                        <Link
                            href="/register"
                            class="inline-flex items-center rounded-md bg-ink px-5 py-3 text-sm font-medium tracking-tight text-canvas transition-colors hover:bg-ink-soft"
                        >
                            Start comparing
                        </Link>
                        <a
                            href="#how-it-works"
                            class="text-sm text-ink underline decoration-line-strong underline-offset-4 transition-colors hover:decoration-ink"
                        >
                            See how it works
                        </a>
                    </div>

                    <p
                        class="mt-10 border-t border-line pt-4 font-mono text-[11px] tracking-wider text-faint uppercase"
                    >
                        No credit card · Private by default · Export to CSV
                    </p>
                </div>

                <div class="lg:col-span-7">
                    <AppPreview />
                    <p
                        class="mt-4 font-mono text-[11px] tracking-wider text-faint uppercase"
                    >
                        A finished comparison — four records, every mark visible
                    </p>
                </div>
            </div>
        </section>

        <!-- How it works: a sequence, so it reads as one. -->
        <section
            id="how-it-works"
            class="scroll-mt-20 border-b border-line bg-sheet"
        >
            <div
                class="mx-auto w-full max-w-7xl px-4 py-14 sm:px-6 lg:px-10 lg:py-20"
            >
                <div
                    class="flex flex-wrap items-end justify-between gap-x-10 gap-y-4 border-b border-line-strong pb-6"
                >
                    <div class="max-w-2xl">
                        <p class="eyebrow">The workflow</p>
                        <h2 class="display mt-3 text-3xl text-ink sm:text-4xl">
                            Two files in, an account of what changed out.
                        </h2>
                    </div>
                    <p
                        class="font-mono text-[11px] tracking-wider text-faint uppercase"
                    >
                        Three steps · no setup
                    </p>
                </div>

                <ol
                    class="grid divide-y divide-line sm:grid-cols-3 sm:divide-x sm:divide-y-0"
                >
                    <li
                        v-for="(step, index) in steps"
                        :key="step.title"
                        class="py-8 sm:px-8 sm:first:pl-0 sm:last:pr-0"
                    >
                        <p class="font-mono text-xs text-primary">
                            {{ String(index + 1).padStart(2, '0') }}
                        </p>
                        <h3 class="mt-4 font-serif text-2xl text-ink">
                            {{ step.title }}
                        </h3>
                        <p class="mt-3 text-sm leading-relaxed text-muted">
                            {{ step.body }}
                        </p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- Features: an editorial list, not a grid of cards. -->
        <section id="features" class="scroll-mt-20">
            <div
                class="mx-auto grid w-full max-w-7xl gap-x-16 gap-y-10 px-4 py-16 sm:px-6 lg:grid-cols-12 lg:px-10 lg:py-24"
            >
                <div class="lg:col-span-4">
                    <p class="eyebrow">What is inside</p>
                    <h2 class="display mt-4 text-4xl text-ink sm:text-5xl">
                        Built for the files real work produces.
                    </h2>
                    <p
                        class="mt-5 max-w-md text-base leading-relaxed text-muted"
                    >
                        Exports from three systems, hand-edited half way
                        through, opened once in Excel. Changelith assumes the
                        mess and reports it faithfully.
                    </p>
                </div>

                <dl class="border-t border-line-strong lg:col-span-8">
                    <div
                        v-for="feature in features"
                        :key="feature.title"
                        class="grid gap-x-10 gap-y-2 border-b border-line py-6 sm:grid-cols-12"
                    >
                        <dt class="sm:col-span-5">
                            <span class="flex items-start gap-2.5">
                                <svg
                                    class="mt-1.5 size-4 shrink-0 text-primary"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <path :d="iconPaths[feature.icon]" />
                                </svg>
                                <span class="font-serif text-xl text-ink">
                                    {{ feature.title }}
                                </span>
                            </span>
                        </dt>
                        <dd
                            class="text-sm leading-relaxed text-muted sm:col-span-7"
                        >
                            {{ feature.body }}
                        </dd>
                    </div>
                </dl>
            </div>
        </section>

        <!-- The four marks: the dominant band on the page. -->
        <section
            id="marks"
            class="scroll-mt-20 border-y border-line-strong bg-surface"
        >
            <div
                class="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-10 lg:py-24"
            >
                <div class="max-w-3xl">
                    <p class="eyebrow">The four marks</p>
                    <h2
                        class="display mt-4 text-4xl text-ink sm:text-5xl lg:text-6xl"
                    >
                        Every record lands in exactly
                        <em class="text-primary">one</em> of four buckets.
                    </h2>
                    <p class="mt-5 text-base leading-relaxed text-muted">
                        So the summary always adds up to the whole file, and a
                        mark beside a row tells you its fate before you read a
                        word of it.
                    </p>
                </div>

                <div
                    class="mt-10 flex h-2 w-full overflow-hidden"
                    role="img"
                    aria-label="Diff composition: added, removed, modified and unchanged records"
                >
                    <div
                        v-for="slice in ribbon"
                        :key="slice.key"
                        class="h-full flex-1"
                        :class="slice.bar"
                    />
                </div>

                <ul
                    class="mt-10 grid gap-px border-t border-line bg-line sm:grid-cols-2 lg:grid-cols-4"
                >
                    <li
                        v-for="type in changeTypes"
                        :key="type.label"
                        class="bg-surface py-7 sm:pr-8"
                    >
                        <span class="flex items-center gap-3">
                            <span
                                class="flex size-8 items-center justify-center rounded-[2px] font-mono text-lg leading-none"
                                :class="type.plate"
                                aria-hidden="true"
                                >{{ type.mark }}</span
                            >
                            <span class="eyebrow">{{ type.label }}</span>
                        </span>
                        <p class="mt-4 text-sm leading-relaxed text-muted">
                            {{ type.body }}
                        </p>
                    </li>
                </ul>
            </div>
        </section>

        <!-- Privacy, stated plainly. -->
        <section>
            <div
                class="mx-auto grid w-full max-w-7xl gap-x-16 gap-y-8 px-4 py-16 sm:px-6 lg:grid-cols-12 lg:px-10 lg:py-24"
            >
                <div class="lg:col-span-5">
                    <p class="eyebrow">Where your files live</p>
                    <h2 class="display mt-4 text-4xl text-ink sm:text-5xl">
                        Private until you
                        <em class="text-primary">decide</em> otherwise.
                    </h2>
                </div>

                <div class="lg:col-span-7">
                    <p class="max-w-xl text-base leading-relaxed text-muted">
                        A comparison is a working document, not a public post.
                        Nothing leaves your account unless you deliberately hand
                        it out.
                    </p>

                    <ul class="mt-8 border-t border-line-strong">
                        <li
                            v-for="(item, index) in privacy"
                            :key="item"
                            class="flex gap-6 border-b border-line py-4"
                        >
                            <span class="font-mono text-xs text-faint">
                                {{ String(index + 1).padStart(2, '0') }}
                            </span>
                            <span class="text-sm leading-relaxed text-ink-soft">
                                {{ item }}
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- FAQ: two columns, so it does not echo the list above. -->
        <section id="faq" class="scroll-mt-20 border-y border-line bg-sheet">
            <div
                class="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-10 lg:py-24"
            >
                <div
                    class="flex flex-wrap items-end justify-between gap-x-10 gap-y-4 border-b border-line-strong pb-6"
                >
                    <div class="max-w-2xl">
                        <p class="eyebrow">Questions</p>
                        <h2 class="display mt-3 text-3xl text-ink sm:text-4xl">
                            The things people ask first.
                        </h2>
                    </div>
                    <p class="max-w-xs text-sm leading-relaxed text-muted">
                        Anything missing? The
                        <a
                            href="https://github.com/sanityfr/changelith"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="text-ink underline decoration-line-strong underline-offset-4 transition-colors hover:decoration-ink"
                            >source is on GitHub</a
                        >.
                    </p>
                </div>

                <div class="sm:grid sm:grid-cols-2 sm:gap-x-14">
                    <div
                        v-for="item in faqs"
                        :key="item.q"
                        class="border-b border-line"
                    >
                        <details class="group py-5">
                            <summary
                                class="flex cursor-pointer list-none items-start justify-between gap-4 text-base font-medium text-ink"
                            >
                                {{ item.q }}
                                <svg
                                    class="mt-1 size-4 shrink-0 text-muted transition group-open:rotate-45"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.75"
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
            </div>
        </section>

        <!-- Final call: left-aligned, at the foot of the page. -->
        <section>
            <div
                class="mx-auto flex w-full max-w-7xl flex-col gap-10 px-4 py-16 sm:px-6 lg:flex-row lg:items-end lg:justify-between lg:px-10 lg:py-20"
            >
                <div class="max-w-2xl">
                    <p class="eyebrow">Get started</p>
                    <h2 class="display mt-4 text-4xl text-ink sm:text-5xl">
                        Ready to see what
                        <em class="text-primary">actually changed?</em>
                    </h2>
                    <p
                        class="mt-4 max-w-xl text-base leading-relaxed text-muted"
                    >
                        Create an account and run your first comparison in under
                        a minute.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-x-8 gap-y-4">
                    <Link
                        href="/register"
                        class="inline-flex items-center rounded-md bg-ink px-5 py-3 text-sm font-medium tracking-tight text-canvas transition-colors hover:bg-ink-soft"
                    >
                        Start comparing
                    </Link>
                    <Link
                        href="/login"
                        class="text-sm text-ink underline decoration-line-strong underline-offset-4 transition-colors hover:decoration-ink"
                    >
                        Log in
                    </Link>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
