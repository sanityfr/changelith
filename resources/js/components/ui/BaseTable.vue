<script lang="ts">
export type TableColumn = {
    /** Stable identifier for the column, used as the `v-for` key. */
    key: string;
    /** Text shown in the header cell. */
    label: string;
    align?: 'left' | 'center' | 'right';
    /** Optional CSS width, e.g. `12rem` or `20%`. */
    width?: string;
};
</script>

<script setup lang="ts">
defineProps<{
    columns: TableColumn[];
}>();

const alignClasses: Record<'left' | 'center' | 'right', string> = {
    left: 'text-left',
    center: 'text-center',
    right: 'text-right',
};

function alignClass(align: TableColumn['align']): string {
    return alignClasses[align ?? 'left'];
}
</script>

<template>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-sm">
            <thead>
                <tr class="border-b border-line-strong">
                    <th
                        v-for="column in columns"
                        :key="column.key"
                        scope="col"
                        class="eyebrow px-4 py-3 whitespace-nowrap"
                        :class="alignClass(column.align)"
                        :style="
                            column.width ? { width: column.width } : undefined
                        "
                    >
                        {{ column.label }}
                    </th>
                </tr>
            </thead>

            <tbody>
                <slot />
            </tbody>
        </table>

        <slot name="empty" />
    </div>
</template>
