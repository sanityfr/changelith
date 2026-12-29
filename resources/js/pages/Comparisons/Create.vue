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
        <div class="mx-auto max-w-2xl">
            <h2 class="text-lg font-semibold tracking-tight text-ink">
                Upload two CSV files
            </h2>
            <p class="mt-1 text-sm text-muted">
                Pick the earlier file as the old version and the later file as
                the new version. In the next step you choose which column
                identifies a record.
            </p>

            <form class="mt-8 space-y-6" @submit.prevent="submit">
                <FileDropzone
                    v-model="form.old_file"
                    label="Old file"
                    :error="form.errors.old_file"
                />

                <FileDropzone
                    v-model="form.new_file"
                    label="New file"
                    :error="form.errors.new_file"
                />

                <div class="flex justify-end">
                    <BaseButton
                        type="submit"
                        :loading="form.processing"
                        :disabled="!ready"
                    >
                        Continue
                    </BaseButton>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
