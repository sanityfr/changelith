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

const describedBy = computed(() => (props.error ? `${props.id}-error` : undefined));

function onInput(event: Event): void {
    emit('update:modelValue', (event.target as HTMLInputElement).value);
}
</script>

<template>
    <div class="space-y-1.5">
        <label :for="id" class="block text-sm font-medium text-ink">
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
            class="block w-full rounded-lg border bg-surface px-3 py-2 text-sm text-ink shadow-xs transition outline-none placeholder:text-muted/60 focus:ring-2 focus:ring-primary/20 disabled:opacity-60 cursor-pointer"
            :class="error ? 'border-removed focus:border-removed' : 'border-line focus:border-primary'"
            @input="onInput"
        />

        <p v-if="error" :id="`${id}-error`" class="text-sm text-removed">
            {{ error }}
        </p>
    </div>
</template>
