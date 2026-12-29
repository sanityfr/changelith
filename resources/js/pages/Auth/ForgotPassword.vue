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
            class="mb-5 rounded-lg border border-added/30 bg-added/10 px-3 py-2 text-sm text-added"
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

        <p class="mt-6 text-center text-sm text-muted">
            <Link
                href="/login"
                class="font-medium text-primary hover:text-primary-strong"
            >
                Back to sign in
            </Link>
        </p>
    </AuthLayout>
</template>
