<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';

import BaseButton from '@/components/ui/BaseButton.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';

defineProps<{
    status?: string;
}>();

const form = useForm({
    email: '',
});

function submit(): void {
    form.post('/forgot-password');
}
</script>

<template>
    <AuthLayout
        title="Reset your password"
        subtitle="We'll email you a link to choose a new one."
    >
        <p
            v-if="status"
            class="mb-6 border-l-2 border-added bg-added-soft/70 px-3.5 py-2.5 text-sm text-added"
            role="status"
        >
            {{ status }}
        </p>

        <form class="space-y-5" @submit.prevent="submit">
            <BaseInput
                id="email"
                v-model="form.email"
                label="Email address"
                type="email"
                autocomplete="username"
                autofocus
                required
                :error="form.errors.email"
            />

            <BaseButton :loading="form.processing" class="w-full"
                >Email reset link</BaseButton
            >
        </form>

        <p class="mt-6 border-t border-line pt-5 text-sm text-muted">
            <Link
                href="/login"
                class="text-ink underline decoration-line-strong underline-offset-4 transition-colors hover:decoration-ink"
            >
                Back to sign in
            </Link>
        </p>
    </AuthLayout>
</template>
