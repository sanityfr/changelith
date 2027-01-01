<script setup lang="ts">
/**
 * A preview of the results surface, drawn in markup rather than shipped as a
 * screenshot: it stays crisp at any size, needs no image asset, and can never
 * drift into showing a product that no longer exists.
 *
 * It deliberately borrows the real product's language — the composition
 * ribbon, the + − ~ = marks, the mono identifiers — so the marketing page and
 * the application teach the same vocabulary.
 */
type PreviewRow = {
    key: string;
    name: string;
    email: string;
    status: 'unchanged' | 'modified' | 'added' | 'removed';
    before?: string;
    after?: string;
};

const rows: PreviewRow[] = [
    {
        key: '1001',
        name: 'Ada Lovelace',
        email: 'ada@example.com',
        status: 'unchanged',
    },
    {
        key: '1002',
        name: 'Alan Turing',
        email: 'alan@example.org',
        status: 'modified',
        before: 'alan@example.org',
        after: 'a.turing@example.org',
    },
    {
        key: '1003',
        name: 'Grace Hopper',
        email: 'grace@example.com',
        status: 'added',
    },
    {
        key: '1004',
        name: 'Katherine Johnson',
        email: 'katherine@example.org',
        status: 'removed',
    },
];

const marks: Record<
    PreviewRow['status'],
    { mark: string; label: string; tone: string }
> = {
    added: { mark: '+', label: 'Added', tone: 'text-added' },
    removed: { mark: '−', label: 'Removed', tone: 'text-removed' },
    modified: { mark: '~', label: 'Modified', tone: 'text-modified' },
    unchanged: { mark: '=', label: 'Unchanged', tone: 'text-faint' },
};

/** Four records, four outcomes — one of each, so every mark is legible. */
const composition = [
    { key: 'added', bar: 'bg-added', share: 25 },
    { key: 'removed', bar: 'bg-removed', share: 25 },
    { key: 'modified', bar: 'bg-modified', share: 25 },
    { key: 'unchanged', bar: 'bg-line-strong', share: 25 },
] as const;

const tally = [
    { key: 'added', value: 1 },
    { key: 'removed', value: 1 },
    { key: 'modified', value: 1 },
    { key: 'unchanged', value: 1 },
] as const;
</script>

<template>
    <div class="border border-line-strong bg-surface">
        <!-- Title bar: which two files are being read. -->
        <div
            class="flex items-center gap-3 border-b border-line bg-sheet px-4 py-2.5"
        >
            <span
                class="flex size-5 shrink-0 items-center justify-center rounded-[2px] bg-ink font-serif text-[11px] leading-none text-canvas"
                aria-hidden="true"
                >C</span
            >
            <p class="truncate font-mono text-[11px] text-muted">
                users-v1.csv <span class="text-faint">→</span> users-v2.csv
            </p>
            <p
                class="ml-auto hidden font-mono text-[10px] tracking-wider text-faint uppercase sm:block"
            >
                Completed
            </p>
        </div>

        <!-- The composition of the diff, read as a single rule. -->
        <div class="flex h-1.5 w-full overflow-hidden" aria-hidden="true">
            <div
                v-for="slice in composition"
                :key="slice.key"
                class="h-full"
                :class="slice.bar"
                :style="{ width: `${slice.share}%` }"
            />
        </div>

        <!-- The four marks, doubling as the filter. -->
        <div
            class="grid grid-cols-4 divide-x divide-line border-b border-line-strong"
        >
            <div
                v-for="item in tally"
                :key="item.key"
                class="px-3 py-3 sm:px-4"
            >
                <span class="flex items-baseline gap-1.5">
                    <span
                        class="font-mono text-xs"
                        :class="marks[item.key].tone"
                        aria-hidden="true"
                        >{{ marks[item.key].mark }}</span
                    >
                    <span
                        class="truncate text-[10px] tracking-[0.12em] text-muted uppercase"
                        >{{ marks[item.key].label }}</span
                    >
                </span>
                <span
                    class="mt-1.5 block font-mono text-xl text-ink tabular-nums"
                    >{{ item.value }}</span
                >
            </div>
        </div>

        <!-- Records -->
        <table class="w-full table-fixed text-left">
            <thead>
                <tr class="border-b border-line">
                    <th
                        class="w-14 px-3 py-2 font-mono text-[10px] font-normal tracking-wider text-faint uppercase sm:px-4"
                    >
                        id
                    </th>
                    <th
                        class="hidden px-3 py-2 font-mono text-[10px] font-normal tracking-wider text-faint uppercase sm:table-cell"
                    >
                        name
                    </th>
                    <th
                        class="px-3 py-2 font-mono text-[10px] font-normal tracking-wider text-faint uppercase"
                    >
                        email
                    </th>
                    <th
                        class="w-10 px-3 py-2 text-right font-mono text-[10px] font-normal tracking-wider text-faint uppercase sm:px-4"
                    >
                        <span class="sr-only">Change</span>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="row in rows"
                    :key="row.key"
                    class="border-b border-line last:border-0"
                >
                    <td
                        class="px-3 py-2.5 font-mono text-xs text-faint sm:px-4"
                    >
                        {{ row.key }}
                    </td>
                    <td
                        class="hidden truncate px-3 py-2.5 text-xs whitespace-nowrap sm:table-cell"
                        :class="
                            row.status === 'unchanged'
                                ? 'text-faint'
                                : 'text-ink'
                        "
                    >
                        {{ row.name }}
                    </td>
                    <td class="px-3 py-2.5 font-mono text-xs break-all">
                        <template v-if="row.status === 'modified'">
                            <span class="text-removed line-through">{{
                                row.before
                            }}</span>
                            <span class="mx-1 text-muted">→</span>
                            <span class="text-added">{{ row.after }}</span>
                        </template>
                        <span
                            v-else
                            :class="
                                row.status === 'unchanged'
                                    ? 'text-faint'
                                    : 'text-ink-soft'
                            "
                            >{{ row.email }}</span
                        >
                    </td>
                    <td
                        class="px-3 py-2.5 text-right font-mono text-sm sm:px-4"
                        :class="marks[row.status].tone"
                    >
                        {{ marks[row.status].mark }}
                    </td>
                </tr>
            </tbody>
        </table>

        <p
            class="border-t border-line bg-sheet px-4 py-2.5 font-mono text-[11px] text-muted"
        >
            4 records · matched on
            <span class="text-ink-soft">id</span>
        </p>
    </div>
</template>
