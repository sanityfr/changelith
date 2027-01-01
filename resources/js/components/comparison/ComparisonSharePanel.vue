<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    comparisonId: number;
    shareToken: string | null;
}>();

const working = ref(false);
const copied = ref(false);

/** The absolute URL a visitor would open; only exists once a token is minted. */
const shareUrl = computed(() =>
    props.shareToken
        ? `${window.location.origin}/share/${props.shareToken}`
        : null,
);

function create(): void {
    router.post(
        `/comparisons/${props.comparisonId}/share`,
        {},
        {
            preserveScroll: true,
            onStart: () => (working.value = true),
            onFinish: () => (working.value = false),
        },
    );
}

function revoke(): void {
    if (
        !window.confirm(
            'Revoke this share link? The URL will stop working immediately.',
        )
    ) {
        return;
    }

    router.delete(`/comparisons/${props.comparisonId}/share`, {
        preserveScroll: true,
        onStart: () => (working.value = true),
        onFinish: () => (working.value = false),
    });
}

function copy(): void {
    if (!shareUrl.value) {
        return;
    }

    navigator.clipboard
        .writeText(shareUrl.value)
        .then(() => {
            copied.value = true;
            window.setTimeout(() => (copied.value = false), 2000);
        })
        .catch(() => {
            // Clipboard access can be blocked (insecure origin, permissions);
            // the field below stays selectable so the link is still copyable.
        });
}
</script>

<template>
    <div class="border-t border-line-strong pt-6">
        <div
            class="flex flex-wrap items-start justify-between gap-x-12 gap-y-5"
        >
            <div class="max-w-md">
                <p class="eyebrow">Share</p>
                <p class="mt-3 text-sm text-muted">
                    {{
                        shareToken
                            ? 'Read-only link active. Anyone who has it can read these results — no account needed.'
                            : 'Mint a read-only link when you want to hand these results to someone else.'
                    }}
                </p>
            </div>

            <div class="min-w-0 flex-1 sm:max-w-lg">
                <button
                    v-if="!shareToken"
                    type="button"
                    class="inline-flex items-center justify-center gap-2 rounded-md border border-line-strong bg-surface px-3.5 py-2 text-sm font-medium tracking-tight text-ink transition-colors hover:bg-sheet disabled:opacity-50"
                    :disabled="working"
                    @click="create"
                >
                    Create read-only link
                </button>

                <div v-else class="flex items-center gap-2">
                    <input
                        :value="shareUrl"
                        type="text"
                        readonly
                        aria-label="Share link"
                        class="min-w-0 flex-1 rounded-md border border-line-strong bg-surface px-2.5 py-1.5 font-mono text-xs text-ink outline-none select-all placeholder:text-faint"
                        @focus="($event.target as HTMLInputElement).select()"
                    />

                    <button
                        type="button"
                        class="shrink-0 rounded-md border border-line-strong bg-surface px-3 py-1.5 text-xs font-medium text-ink transition-colors hover:bg-sheet"
                        @click="copy"
                    >
                        {{ copied ? 'Copied' : 'Copy' }}
                    </button>

                    <button
                        type="button"
                        class="shrink-0 text-xs text-muted underline decoration-line-strong underline-offset-4 transition-colors hover:text-removed hover:decoration-removed disabled:opacity-50"
                        :disabled="working"
                        @click="revoke"
                    >
                        Revoke
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
