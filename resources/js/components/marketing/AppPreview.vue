<script setup lang="ts">
/**
 * A mock of a finished comparison, drawn in markup rather than shipped as a
 * screenshot: it stays crisp at any size, needs no image asset, and can never
 * drift into showing a product that no longer exists.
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

const badge: Record<PreviewRow['status'], { label: string; class: string }> = {
    added: { label: 'Added', class: 'bg-added/10 text-added ring-added/20' },
    removed: {
        label: 'Removed',
        class: 'bg-removed/10 text-removed ring-removed/20',
    },
    modified: {
        label: 'Modified',
        class: 'bg-modified/10 text-modified ring-modified/20',
    },
    unchanged: { label: 'Unchanged', class: 'bg-canvas text-muted ring-line' },
};
</script>

<template>
    <div
        class="overflow-hidden rounded-2xl border border-line bg-surface shadow-xl shadow-ink/5"
    >
        <!-- Window chrome -->
        <div
            class="flex items-center gap-2 border-b border-line bg-canvas/60 px-4 py-3"
        >
            <span
                class="size-2.5 rounded-full bg-removed/50"
                aria-hidden="true"
            />
            <span
                class="size-2.5 rounded-full bg-modified/50"
                aria-hidden="true"
            />
            <span
                class="size-2.5 rounded-full bg-added/50"
                aria-hidden="true"
            />
            <p class="ml-1 truncate text-xs font-medium text-muted">
                users-v1.csv&nbsp;→&nbsp;users-v2.csv
            </p>
        </div>

        <!-- Summary chips -->
        <div class="flex flex-wrap items-center gap-2 px-4 pt-4 sm:px-5">
            <span
                class="inline-flex items-center gap-1 rounded-full bg-added/10 px-2.5 py-0.5 text-xs font-medium text-added ring-1 ring-added/20 ring-inset"
                >+1 added</span
            >
            <span
                class="inline-flex items-center gap-1 rounded-full bg-removed/10 px-2.5 py-0.5 text-xs font-medium text-removed ring-1 ring-removed/20 ring-inset"
                >−1 removed</span
            >
            <span
                class="inline-flex items-center gap-1 rounded-full bg-modified/10 px-2.5 py-0.5 text-xs font-medium text-modified ring-1 ring-modified/20 ring-inset"
                >~1 modified</span
            >
            <span
                class="inline-flex items-center gap-1 rounded-full bg-canvas px-2.5 py-0.5 text-xs font-medium text-muted ring-1 ring-line ring-inset"
                >=1 unchanged</span
            >
        </div>

        <!-- Result table -->
        <div class="p-4 sm:p-5">
            <div class="overflow-hidden rounded-xl border border-line">
                <table class="w-full text-left text-sm">
                    <thead class="bg-canvas/70 text-xs text-muted">
                        <tr>
                            <th class="px-3 py-2 font-medium">id</th>
                            <th class="px-3 py-2 font-medium">name</th>
                            <th class="px-3 py-2 font-medium">email</th>
                            <th class="px-3 py-2 text-right font-medium">
                                change
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in rows"
                            :key="row.key"
                            class="border-t border-line/70"
                        >
                            <td
                                class="px-3 py-2.5 font-mono text-xs text-muted"
                            >
                                {{ row.key }}
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap text-ink">
                                {{ row.name }}
                            </td>
                            <td class="px-3 py-2.5">
                                <template v-if="row.status === 'modified'">
                                    <span
                                        class="text-removed line-through decoration-removed/40"
                                        >{{ row.before }}</span
                                    >
                                    <span class="mx-1.5 text-muted">→</span>
                                    <span class="text-added">{{
                                        row.after
                                    }}</span>
                                </template>
                                <span v-else class="text-muted">{{
                                    row.email
                                }}</span>
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                <span
                                    class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                                    :class="badge[row.status].class"
                                >
                                    {{ badge[row.status].label }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="mt-2.5 text-xs text-muted">
                4 records · matched on <span class="font-medium">id</span> ·
                exported as CSV
            </p>
        </div>
    </div>
</template>
