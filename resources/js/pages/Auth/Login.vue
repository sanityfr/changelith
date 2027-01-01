<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';

import BaseButton from '@/components/ui/BaseButton.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit(): void {
    form.post('/login', {
        // Never keep the password in the browser after a failed attempt.
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <AuthLayout
        title="Welcome back"
        subtitle="Sign in to continue to Changelith."
    >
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

            <BaseInput
                id="password"
                v-model="form.password"
                label="Password"
                type="password"
                autocomplete="current-password"
                required
                :error="form.errors.password"
            />

            <div class="flex items-center justify-between gap-4">
                <label
                    class="inline-flex items-center gap-2 text-sm text-muted"
                >
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="size-4 rounded border-line accent-primary"
                    />
                    Remember me
                </label>

                <Link
                    href="/forgot-password"
                    class="text-sm text-ink underline decoration-line-strong underline-offset-4 transition-colors hover:decoration-ink"
                >
                    Forgot password?
                </Link>
            </div>

            <BaseButton :loading="form.processing" class="w-full"
                >Sign in</BaseButton
            >
        </form>

        <p class="mt-6 border-t border-line pt-5 text-sm text-muted">
            Don't have an account?
            <Link
                href="/register"
                class="text-ink underline decoration-line-strong underline-offset-4 transition-colors hover:decoration-ink"
            >
                Create one
            </Link>
        </p>
    </AuthLayout>
</template>
