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
    <div class="space-y-1.5">
        <span class="block text-sm font-medium text-ink">{{ label }}</span>

        <div
            class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-6 py-8 text-center transition outline-none focus-visible:ring-2 focus-visible:ring-primary/20"
            :class="[
                error
                    ? 'border-removed bg-removed/5'
                    : 'border-line bg-surface hover:border-primary/50 hover:bg-primary-soft/40',
                dragging ? 'border-primary bg-primary-soft' : '',
            ]"
            role="button"
            tabindex="0"
            :aria-describedby="
                !modelValue && hint ? `${inputId}-hint` : undefined
            "
            @click="openPicker"
            @keydown.enter.prevent="openPicker"
            @keydown.space.prevent="openPicker"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <template v-if="modelValue">
                <p class="text-sm font-medium break-all text-ink">
                    {{ modelValue.name }}
                </p>
                <p class="mt-0.5 text-xs text-muted">{{ size }}</p>
                <button
                    type="button"
                    class="mt-3 text-xs font-medium text-removed hover:underline"
                    @click="clear"
                >
                    Remove
                </button>
            </template>

            <template v-else>
                <svg
                    class="size-6 text-muted"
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

                <p class="mt-2 text-sm">
                    <span class="font-medium text-primary">Choose a file</span>
                    <span class="text-muted"> or drag and drop</span>
                </p>
                <p
                    v-if="hint"
                    :id="`${inputId}-hint`"
                    class="mt-1 text-xs text-muted"
                >
                    {{ hint }}
                </p>
            </template>
        </div>

        <input
            :id="inputId"
            ref="input"
            type="file"
            class="sr-only"
            :accept="accept"
            @change="onSelect"
        />

        <p v-if="error" class="text-sm text-removed">{{ error }}</p>
    </div>
</template>
