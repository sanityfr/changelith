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
    <div class="rounded-xl border border-line bg-surface px-4 py-4 sm:px-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-medium text-ink">Share results</p>
                <p class="mt-0.5 text-xs text-muted">
                    {{
                        shareToken
                            ? 'Anyone with this link can view the results — no account needed.'
                            : 'Create a read-only link to hand off these results.'
                    }}
                </p>
            </div>

            <button
                v-if="!shareToken"
                type="button"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-white transition hover:bg-primary-strong disabled:opacity-50"
                :disabled="working"
                @click="create"
            >
                Create share link
            </button>
        </div>

        <div v-if="shareUrl" class="mt-3 flex flex-wrap items-center gap-2">
            <input
                :value="shareUrl"
                type="text"
                readonly
                aria-label="Share link"
                class="min-w-0 flex-1 rounded-lg border border-line bg-canvas px-3 py-2 text-sm text-ink outline-none select-all"
                @focus="($event.target as HTMLInputElement).select()"
            />

            <button
                type="button"
                class="rounded-lg border border-line bg-surface px-3 py-2 text-sm font-medium text-ink transition hover:bg-canvas"
                @click="copy"
            >
                {{ copied ? 'Copied' : 'Copy' }}
            </button>

            <button
                type="button"
                class="rounded-lg border border-line bg-surface px-3 py-2 text-sm font-medium text-removed transition hover:bg-removed/5 disabled:opacity-50"
                :disabled="working"
                @click="revoke"
            >
                Revoke
            </button>
        </div>
    </div>
</template>
