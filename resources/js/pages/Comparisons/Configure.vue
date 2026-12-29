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

const steps = [
    { label: 'Upload', done: true },
    { label: 'Configure', current: true },
    { label: 'Compare', done: false },
    { label: 'Results', done: false },
];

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
        <div class="mx-auto max-w-4xl space-y-6">
            <div>
                <h2 class="text-lg font-semibold tracking-tight text-ink">
                    Review and configure
                </h2>
                <p class="mt-1 text-sm text-muted">
                    Check the two files, then choose the column that identifies
                    a record and which columns to compare.
                </p>
            </div>

            <ol class="flex flex-wrap gap-2 text-xs">
                <li
                    v-for="step in steps"
                    :key="step.label"
                    class="rounded-full px-3 py-1 font-medium"
                    :class="
                        step.current
                            ? 'bg-primary-soft text-primary'
                            : 'bg-canvas text-muted'
                    "
                >
                    {{ step.label }}
                </li>
            </ol>

            <div class="grid gap-4 lg:grid-cols-2">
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
                class="rounded-xl border border-modified/40 bg-modified/5 px-4 py-3 text-sm"
            >
                <p class="font-medium text-modified">
                    The two files do not share the same columns.
                </p>
                <p
                    v-if="preview.columns_only_in_old.length > 0"
                    class="mt-1 text-muted"
                >
                    Only in the old file:
                    <span class="font-medium text-ink">
                        {{ preview.columns_only_in_old.join(', ') }}
                    </span>
                    — these will read as a change on every matching record.
                </p>
                <p
                    v-if="preview.columns_only_in_new.length > 0"
                    class="mt-1 text-muted"
                >
                    Only in the new file:
                    <span class="font-medium text-ink">
                        {{ preview.columns_only_in_new.join(', ') }}
                    </span>
                    — these will read as a change on every matching record.
                </p>
            </div>

            <form class="space-y-6" @submit.prevent="submit">
                <section
                    class="rounded-xl border border-line bg-surface p-4 sm:p-5"
                >
                    <h3 class="text-sm font-semibold text-ink">
                        Match records by
                    </h3>
                    <p class="mt-0.5 text-xs text-muted">
                        Every record needs a unique value in this column so the
                        two files can be lined up.
                    </p>

                    <div class="mt-3 max-w-md space-y-1.5">
                        <select
                            v-model="form.identifier_column"
                            class="block w-full cursor-pointer rounded-lg border border-line bg-surface px-3 py-2 text-sm text-ink outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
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
                            class="text-sm text-removed"
                        >
                            {{ form.errors.identifier_column }}
                        </p>
                        <p
                            v-else-if="identifierOptions.length === 0"
                            class="text-sm text-removed"
                        >
                            The two files share no columns, so there is nothing
                            to match records by. Check that both files have a
                            header row.
                        </p>
                    </div>
                </section>

                <section
                    class="rounded-xl border border-line bg-surface p-4 sm:p-5"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-ink">
                                Columns to compare
                            </h3>
                            <p class="mt-0.5 text-xs text-muted">
                                The identifier column is always excluded.
                            </p>
                        </div>
                        <div class="flex gap-2 text-xs">
                            <button
                                type="button"
                                class="font-medium text-primary hover:underline"
                                @click="selectAll"
                            >
                                Select all
                            </button>
                            <button
                                type="button"
                                class="font-medium text-muted hover:text-ink"
                                @click="selectNone"
                            >
                                None
                            </button>
                        </div>
                    </div>

                    <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        <label
                            v-for="column in comparedOptions"
                            :key="column"
                            class="flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-sm text-ink"
                        >
                            <input
                                v-model="form.columns"
                                type="checkbox"
                                :value="column"
                                class="size-4 cursor-pointer rounded border-line text-primary focus:ring-primary/20"
                            />
                            <span class="truncate">{{ column }}</span>
                        </label>

                        <p
                            v-if="comparedOptions.length === 0"
                            class="text-sm text-muted"
                        >
                            There are no other columns to compare.
                        </p>
                    </div>
                </section>

                <section
                    class="rounded-xl border border-line bg-surface p-4 sm:p-5"
                >
                    <h3 class="text-sm font-semibold text-ink">
                        Match values more loosely
                    </h3>
                    <p class="mt-0.5 text-xs text-muted">
                        These decide when two cells count as the same value.
                    </p>

                    <div class="mt-3 space-y-2">
                        <label class="flex items-start gap-3 text-sm">
                            <input
                                v-model="form.options.trim_whitespace"
                                type="checkbox"
                                class="mt-0.5 size-4 cursor-pointer rounded border-line text-primary focus:ring-primary/20"
                            />
                            <span>
                                <span class="font-medium text-ink">
                                    Ignore surrounding whitespace
                                </span>
                                <span class="block text-xs text-muted">
                                    “ Alice ” equals “Alice”.
                                </span>
                            </span>
                        </label>

                        <label class="flex items-start gap-3 text-sm">
                            <input
                                v-model="form.options.empty_as_null"
                                type="checkbox"
                                class="mt-0.5 size-4 cursor-pointer rounded border-line text-primary focus:ring-primary/20"
                            />
                            <span>
                                <span class="font-medium text-ink">
                                    Treat an empty cell as missing
                                </span>
                                <span class="block text-xs text-muted">
                                    A blank cell equals an absent value.
                                </span>
                            </span>
                        </label>

                        <label class="flex items-start gap-3 text-sm">
                            <input
                                v-model="form.options.normalize_numbers"
                                type="checkbox"
                                class="mt-0.5 size-4 cursor-pointer rounded border-line text-primary focus:ring-primary/20"
                            />
                            <span>
                                <span class="font-medium text-ink">
                                    Compare numbers by value
                                </span>
                                <span class="block text-xs text-muted">
                                    “1,000” equals “1000”.
                                </span>
                            </span>
                        </label>

                        <label class="flex items-start gap-3 text-sm">
                            <input
                                v-model="form.options.normalize_dates"
                                type="checkbox"
                                class="mt-0.5 size-4 cursor-pointer rounded border-line text-primary focus:ring-primary/20"
                            />
                            <span>
                                <span class="font-medium text-ink">
                                    Compare dates by day
                                </span>
                                <span class="block text-xs text-muted">
                                    “02/01/2024” equals “2024-01-02”.
                                </span>
                            </span>
                        </label>
                    </div>
                </section>

                <div class="flex items-center justify-between">
                    <a
                        href="/comparisons/create"
                        class="text-sm font-medium text-muted hover:text-ink"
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
