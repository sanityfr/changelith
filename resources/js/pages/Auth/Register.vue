<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';

import BaseButton from '@/components/ui/BaseButton.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <AuthLayout
        title="Create your account"
        subtitle="Start comparing files in a minute."
    >
        <form class="space-y-5" @submit.prevent="submit">
            <BaseInput
                id="name"
                v-model="form.name"
                label="Full name"
                autocomplete="name"
                autofocus
                required
                :error="form.errors.name"
            />

            <BaseInput
                id="email"
                v-model="form.email"
                label="Email address"
                type="email"
                autocomplete="username"
                required
                :error="form.errors.email"
            />

            <BaseInput
                id="password"
                v-model="form.password"
                label="Password"
                type="password"
                autocomplete="new-password"
                required
                :error="form.errors.password"
            />

            <BaseInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Confirm password"
                type="password"
                autocomplete="new-password"
                required
            />

            <BaseButton :loading="form.processing" class="w-full"
                >Create account</BaseButton
            >
        </form>

        <p class="mt-6 border-t border-line pt-5 text-sm text-muted">
            Already have an account?
            <Link
                href="/login"
                class="text-ink underline decoration-line-strong underline-offset-4 transition-colors hover:decoration-ink"
            >
                Sign in
            </Link>
        </p>
    </AuthLayout>
</template>
