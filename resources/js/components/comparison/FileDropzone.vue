<script setup lang="ts">
import { computed, ref, useId } from 'vue';

import { formatFileSize } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        label: string;
        modelValue: File | null;
        hint?: string;
        error?: string;
        accept?: string;
    }>(),
    {
        hint: 'CSV file, up to 10 MB',
        error: undefined,
        accept: '.csv,text/csv',
    },
);

const emit = defineEmits<{
    'update:modelValue': [file: File | null];
}>();

const inputId = useId();
const input = ref<HTMLInputElement | null>(null);
const dragging = ref(false);

const size = computed(() =>
    props.modelValue ? formatFileSize(props.modelValue.size) : '',
);

function openPicker(): void {
    input.value?.click();
}

function onSelect(event: Event): void {
    const target = event.target as HTMLInputElement;
    emit('update:modelValue', target.files?.[0] ?? null);
}

function onDrop(event: DragEvent): void {
    dragging.value = false;
    emit('update:modelValue', event.dataTransfer?.files?.[0] ?? null);
}

function clear(event: Event): void {
    event.stopPropagation();
    emit('update:modelValue', null);

    if (input.value) {
        input.value.value = '';
    }
}
</script>

<template>
    <div>
        <div class="flex items-baseline justify-between gap-3">
            <span class="eyebrow">{{ label }}</span>
            <span v-if="modelValue" class="font-mono text-[11px] text-faint">
                {{ size }}
            </span>
        </div>

        <!-- A chosen file is stated as data; the box stays a drop target. -->
        <div
            v-if="modelValue"
            class="mt-2 flex cursor-pointer items-start justify-between gap-3 rounded-md border bg-surface px-4 py-3.5 transition-colors outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            :class="
                dragging
                    ? 'border-ink bg-sheet'
                    : 'border-line-strong hover:bg-sheet'
            "
            role="button"
            tabindex="0"
            @click="openPicker"
            @keydown.enter.prevent="openPicker"
            @keydown.space.prevent="openPicker"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <div class="min-w-0">
                <p class="font-mono text-xs break-all text-ink">
                    {{ modelValue.name }}
                </p>
                <p class="mt-1 text-[11px] text-muted">
                    Selected, ready to upload
                </p>
            </div>

            <button
                type="button"
                class="shrink-0 text-xs text-muted underline decoration-line-strong underline-offset-4 transition-colors hover:text-removed hover:decoration-removed"
                @click="clear"
            >
                Remove
            </button>
        </div>

        <div
            v-else
            class="mt-2 flex cursor-pointer flex-col items-center justify-center rounded-md border border-dashed px-6 py-10 text-center transition-colors outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            :class="
                error
                    ? 'border-removed bg-removed-soft/40'
                    : dragging
                      ? 'border-ink bg-sheet'
                      : 'border-line-strong hover:border-ink/30 hover:bg-sheet'
            "
            role="button"
            tabindex="0"
            :aria-describedby="hint ? `${inputId}-hint` : undefined"
            @click="openPicker"
            @keydown.enter.prevent="openPicker"
            @keydown.space.prevent="openPicker"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <svg
                class="size-5 text-faint"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.5"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M12 16V4m0 0L8 8m4-4 4 4" />
                <path d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
            </svg>

            <p class="mt-3 text-sm text-ink-soft">
                <span class="font-medium text-ink">Choose a file</span>
                <span class="text-muted"> or drop it here</span>
            </p>
            <p
                v-if="hint"
                :id="`${inputId}-hint`"
                class="mt-1 text-xs text-muted"
            >
                {{ hint }}
            </p>
        </div>

        <input
            :id="inputId"
            ref="input"
            type="file"
            class="sr-only"
            :accept="accept"
            @change="onSelect"
        />

        <p v-if="error" class="mt-2 text-sm text-removed">{{ error }}</p>
    </div>
</template>
