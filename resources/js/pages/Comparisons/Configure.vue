<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

import FilePreview from '@/components/comparison/FilePreview.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ComparisonPreview } from '@/types';

const props = defineProps<{
    draft: {
        id: string;
        old: { name: string; size: number };
        new: { name: string; size: number };
    };
    preview: ComparisonPreview;
}>();

/** Every column that appears in either file, in old-file order. */
const availableColumns = computed(() => {
    const seen = new Set<string>();
    const columns: string[] = [];

    for (const header of [
        ...props.preview.old.headers,
        ...props.preview.new.headers,
    ]) {
        if (!seen.has(header)) {
            seen.add(header);
            columns.push(header);
        }
    }

    return columns;
});

/** The identifier must exist in both files, so only shared columns qualify. */
const identifierOptions = computed(() => props.preview.common_columns);

const form = useForm<{
    identifier_column: string;
    columns: string[];
    options: {
        trim_whitespace: boolean;
        empty_as_null: boolean;
        normalize_numbers: boolean;
        normalize_dates: boolean;
    };
}>({
    identifier_column:
        props.preview.common_columns[0] ?? props.preview.old.headers[0] ?? '',
    columns: [...availableColumns.value],
    options: {
        trim_whitespace: true,
        empty_as_null: true,
        normalize_numbers: false,
        normalize_dates: false,
    },
});

/** Columns offered as comparable: everything except the chosen identifier. */
const comparedOptions = computed(() =>
    availableColumns.value.filter(
        (column) => column !== form.identifier_column,
    ),
);

const structuralWarning = computed(
    () =>
        props.preview.columns_only_in_old.length > 0 ||
        props.preview.columns_only_in_new.length > 0,
);

function selectAll(): void {
    form.columns = [...comparedOptions.value];
}

function selectNone(): void {
    form.columns = [];
}

function submit(): void {
    form.post('/comparisons/run');
}
</script>

<template>
    <AppLayout title="Configure comparison">
        <div class="mx-auto max-w-5xl">
            <header class="border-b border-line-strong pb-7">
                <ol class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <li class="eyebrow text-faint">01 Upload</li>
                    <li class="eyebrow text-ink">02 Configure</li>
                    <li class="eyebrow text-faint">03 Results</li>
                </ol>

                <h1
                    class="display mt-6 text-4xl text-ink sm:text-5xl lg:text-[3.25rem]"
                >
                    How should these files
                    <em class="text-primary">be lined up?</em>
                </h1>

                <p class="mt-5 max-w-xl text-sm text-muted">
                    Pick the column that identifies a record, then decide which
                    columns count as comparable.
                </p>
            </header>

            <!-- What was uploaded, shown as it will be read. -->
            <div class="mt-10 grid gap-8 lg:grid-cols-2">
                <FilePreview
                    :file="preview.old"
                    label="Old file"
                    :unique-columns="preview.columns_only_in_old"
                />
                <FilePreview
                    :file="preview.new"
                    label="New file"
                    :unique-columns="preview.columns_only_in_new"
                />
            </div>

            <div
                v-if="structuralWarning"
                class="mt-8 border-l-2 border-modified bg-modified-soft/40 py-4 pr-5 pl-5"
            >
                <p class="eyebrow text-modified">Structure differs</p>
                <p class="mt-3 text-sm text-ink-soft">
                    The two files do not carry the same columns.
                </p>
                <p
                    v-if="preview.columns_only_in_old.length > 0"
                    class="mt-2 text-xs text-muted"
                >
                    Only in the old file:
                    <span class="font-mono text-ink">
                        {{ preview.columns_only_in_old.join(', ') }}
                    </span>
                    — these read as a change on every matching record.
                </p>
                <p
                    v-if="preview.columns_only_in_new.length > 0"
                    class="mt-2 text-xs text-muted"
                >
                    Only in the new file:
                    <span class="font-mono text-ink">
                        {{ preview.columns_only_in_new.join(', ') }}
                    </span>
                    — these read as a change on every matching record.
                </p>
            </div>

            <form class="mt-14" @submit.prevent="submit">
                <section
                    class="grid gap-y-5 border-t border-line pt-8 lg:grid-cols-[minmax(0,15rem)_minmax(0,1fr)] lg:gap-x-12"
                >
                    <div>
                        <h3 class="display text-2xl text-ink">
                            Match records by
                        </h3>
                        <p class="mt-2 text-xs text-muted">
                            Each record needs a unique value here so the two
                            files can be lined up row for row.
                        </p>
                    </div>

                    <div class="max-w-md">
                        <label for="identifier-column" class="sr-only">
                            Identifier column
                        </label>
                        <select
                            id="identifier-column"
                            v-model="form.identifier_column"
                            class="block w-full cursor-pointer rounded-md border border-line-strong bg-surface px-3 py-2 font-mono text-xs text-ink transition-colors outline-none focus:border-primary focus:ring-2 focus:ring-primary/15"
                        >
                            <option
                                v-for="column in identifierOptions"
                                :key="column"
                                :value="column"
                            >
                                {{ column }}
                            </option>
                        </select>

                        <p
                            v-if="form.errors.identifier_column"
                            class="mt-2 text-sm text-removed"
                        >
                            {{ form.errors.identifier_column }}
                        </p>
                        <p
                            v-else-if="identifierOptions.length === 0"
                            class="mt-2 text-sm text-removed"
                        >
                            The two files share no columns, so there is nothing
                            to match records by. Check that both files have a
                            header row.
                        </p>
                    </div>
                </section>

                <section
                    class="mt-8 grid gap-y-5 border-t border-line pt-8 lg:grid-cols-[minmax(0,15rem)_minmax(0,1fr)] lg:gap-x-12"
                >
                    <div>
                        <h3 class="display text-2xl text-ink">
                            Columns to compare
                        </h3>
                        <p class="mt-2 text-xs text-muted">
                            The identifier column is always excluded.
                        </p>

                        <div class="mt-3 flex gap-x-4 text-xs">
                            <button
                                type="button"
                                class="text-ink underline decoration-line-strong underline-offset-4 transition-colors hover:decoration-ink"
                                @click="selectAll"
                            >
                                Select all
                            </button>
                            <button
                                type="button"
                                class="text-muted transition-colors hover:text-ink"
                                @click="selectNone"
                            >
                                None
                            </button>
                        </div>
                    </div>

                    <div>
                        <div
                            class="grid gap-x-8 border-t border-line sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <label
                                v-for="column in comparedOptions"
                                :key="column"
                                class="flex cursor-pointer items-center gap-2.5 border-b border-line py-2.5"
                            >
                                <input
                                    v-model="form.columns"
                                    type="checkbox"
                                    :value="column"
                                    class="size-4 shrink-0 cursor-pointer accent-primary"
                                />
                                <span
                                    class="truncate font-mono text-xs text-ink"
                                    :title="column"
                                >
                                    {{ column }}
                                </span>
                            </label>
                        </div>

                        <p
                            v-if="comparedOptions.length === 0"
                            class="text-sm text-muted"
                        >
                            There are no other columns to compare.
                        </p>
                    </div>
                </section>

                <section
                    class="mt-8 grid gap-y-5 border-t border-line pt-8 lg:grid-cols-[minmax(0,15rem)_minmax(0,1fr)] lg:gap-x-12"
                >
                    <div>
                        <h3 class="display text-2xl text-ink">
                            What counts as equal
                        </h3>
                        <p class="mt-2 text-xs text-muted">
                            These decide when two cells are treated as the same
                            value.
                        </p>
                    </div>

                    <div>
                        <label
                            class="flex cursor-pointer items-start gap-3 border-b border-line py-3.5"
                        >
                            <input
                                v-model="form.options.trim_whitespace"
                                type="checkbox"
                                class="mt-0.5 size-4 shrink-0 cursor-pointer accent-primary"
                            />
                            <span class="text-sm text-ink-soft">
                                Ignore surrounding whitespace
                                <span
                                    class="mt-0.5 block font-mono text-xs text-muted"
                                >
                                    “ Alice ” equals “Alice”.
                                </span>
                            </span>
                        </label>

                        <label
                            class="flex cursor-pointer items-start gap-3 border-b border-line py-3.5"
                        >
                            <input
                                v-model="form.options.empty_as_null"
                                type="checkbox"
                                class="mt-0.5 size-4 shrink-0 cursor-pointer accent-primary"
                            />
                            <span class="text-sm text-ink-soft">
                                Treat an empty cell as missing
                                <span
                                    class="mt-0.5 block font-mono text-xs text-muted"
                                >
                                    A blank cell equals an absent value.
                                </span>
                            </span>
                        </label>

                        <label
                            class="flex cursor-pointer items-start gap-3 border-b border-line py-3.5"
                        >
                            <input
                                v-model="form.options.normalize_numbers"
                                type="checkbox"
                                class="mt-0.5 size-4 shrink-0 cursor-pointer accent-primary"
                            />
                            <span class="text-sm text-ink-soft">
                                Compare numbers by value
                                <span
                                    class="mt-0.5 block font-mono text-xs text-muted"
                                >
                                    “1,000” equals “1000”.
                                </span>
                            </span>
                        </label>

                        <label
                            class="flex cursor-pointer items-start gap-3 py-3.5"
                        >
                            <input
                                v-model="form.options.normalize_dates"
                                type="checkbox"
                                class="mt-0.5 size-4 shrink-0 cursor-pointer accent-primary"
                            />
                            <span class="text-sm text-ink-soft">
                                Compare dates by day
                                <span
                                    class="mt-0.5 block font-mono text-xs text-muted"
                                >
                                    “02/01/2024” equals “2024-01-02”.
                                </span>
                            </span>
                        </label>
                    </div>
                </section>

                <div
                    class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-line-strong pt-6"
                >
                    <a
                        href="/comparisons/create"
                        class="text-sm text-muted underline decoration-line-strong underline-offset-4 transition-colors hover:text-ink hover:decoration-ink"
                    >
                        Use different files
                    </a>

                    <BaseButton
                        type="submit"
                        :loading="form.processing"
                        :disabled="
                            identifierOptions.length === 0 ||
                            form.identifier_column === ''
                        "
                    >
                        Compare files
                    </BaseButton>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
