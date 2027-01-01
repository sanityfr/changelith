<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

import FileDropzone from '@/components/comparison/FileDropzone.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import AppLayout from '@/layouts/AppLayout.vue';

const form = useForm<{
    old_file: File | null;
    new_file: File | null;
}>({
    old_file: null,
    new_file: null,
});

const ready = computed(() => form.old_file !== null && form.new_file !== null);

function submit(): void {
    form.post('/comparisons', { forceFormData: true });
}
</script>

<template>
    <AppLayout title="New comparison">
        <div class="mx-auto max-w-4xl">
            <header class="border-b border-line-strong pb-7">
                <ol class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <li class="eyebrow text-ink">01 Upload</li>
                    <li class="eyebrow text-faint">02 Configure</li>
                    <li class="eyebrow text-faint">03 Results</li>
                </ol>

                <h1
                    class="display mt-6 text-4xl text-ink sm:text-5xl lg:text-[3.25rem]"
                >
                    Two files,
                    <em class="text-primary">one clear diff.</em>
                </h1>

                <p class="mt-5 max-w-xl text-sm text-muted">
                    Give the earlier file as the old version and the later one
                    as the new version. Next you choose which column identifies
                    a record.
                </p>
            </header>

            <form class="mt-10" @submit.prevent="submit">
                <!--
                    The pair is the point: an old file and a new one, read as a
                    single "before → after" statement rather than two stacked
                    upload boxes.
                -->
                <div
                    class="grid items-start gap-6 sm:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)]"
                >
                    <FileDropzone
                        v-model="form.old_file"
                        label="Old version"
                        :error="form.errors.old_file"
                    />

                    <div
                        class="hidden items-center justify-center pt-16 sm:flex"
                        aria-hidden="true"
                    >
                        <svg
                            class="size-5 text-faint"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M4 12h16m0 0-6-6m6 6-6 6" />
                        </svg>
                    </div>

                    <FileDropzone
                        v-model="form.new_file"
                        label="New version"
                        :error="form.errors.new_file"
                    />
                </div>

                <div
                    class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-line pt-6"
                >
                    <p class="text-xs text-muted">
                        Both files stay on your own server. Nothing is uploaded
                        anywhere else.
                    </p>

                    <BaseButton
                        type="submit"
                        :loading="form.processing"
                        :disabled="!ready"
                    >
                        Continue to configure
                    </BaseButton>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
