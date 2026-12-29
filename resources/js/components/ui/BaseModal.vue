<script setup lang="ts">
import { onBeforeUnmount, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description?: string;
        closeable?: boolean;
    }>(),
    {
        closeable: true,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

function close(): void {
    if (props.closeable) {
        emit('update:open', false);
    }
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        close();
    }
}

watch(
    () => props.open,
    (open) => {
        if (open) {
            document.addEventListener('keydown', onKeydown);
            document.body.classList.add('overflow-hidden');

            return;
        }

        document.removeEventListener('keydown', onKeydown);
        document.body.classList.remove('overflow-hidden');
    },
);

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown);
    document.body.classList.remove('overflow-hidden');
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div class="absolute inset-0 bg-ink/40" @click="close" />

            <div
                role="dialog"
                aria-modal="true"
                :aria-label="title"
                class="relative w-full max-w-lg rounded-2xl border border-line bg-surface p-6 shadow-lg"
            >
                <button
                    v-if="closeable"
                    type="button"
                    class="absolute top-4 right-4 rounded-md p-1 text-muted transition hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    aria-label="Close"
                    @click="close"
                >
                    <svg
                        class="size-4"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        aria-hidden="true"
                    >
                        <path d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </button>

                <h2 class="pr-8 text-base font-semibold tracking-tight text-ink">
                    {{ title }}
                </h2>
                <p v-if="description" class="mt-1 text-sm text-muted">
                    {{ description }}
                </p>

                <div class="mt-4">
                    <slot />
                </div>

                <div
                    v-if="$slots.footer"
                    class="mt-6 flex justify-end gap-2"
                >
                    <slot name="footer" />
                </div>
            </div>
        </div>
    </Teleport>
</template>
