<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    id: string;
    label: string;
    modelValue: string;
    type?: string;
    error?: string;
    autocomplete?: string;
    placeholder?: string;
    required?: boolean;
    autofocus?: boolean;
    readonly?: boolean;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const describedBy = computed(() =>
    props.error ? `${props.id}-error` : undefined,
);

function onInput(event: Event): void {
    emit('update:modelValue', (event.target as HTMLInputElement).value);
}
</script>

<template>
    <div class="space-y-1.5">
        <label :for="id" class="eyebrow block">
            {{ label }}
        </label>

        <input
            :id="id"
            :type="type ?? 'text'"
            :value="modelValue"
            :placeholder="placeholder"
            :autocomplete="autocomplete"
            :required="required"
            :readonly="readonly"
            v-focus="autofocus ?? false"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="describedBy"
            class="block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink transition-colors outline-none placeholder:text-faint disabled:opacity-60"
            :class="
                error
                    ? 'border-removed focus:border-removed focus:ring-2 focus:ring-removed/15'
                    : 'border-line-strong focus:border-primary focus:ring-2 focus:ring-primary/15'
            "
            @input="onInput"
        />

        <p v-if="error" :id="`${id}-error`" class="text-xs text-removed">
            {{ error }}
        </p>
    </div>
</template>
