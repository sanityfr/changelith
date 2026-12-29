<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

import BaseButton from '@/components/ui/BaseButton.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';

const props = defineProps<{
    email: string;
    token: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <AuthLayout
        title="Choose a new password"
        subtitle="Pick something you haven't used before."
    >
        <form class="space-y-5" @submit.prevent="submit">
            <BaseInput
                id="email"
                v-model="form.email"
                label="Email address"
                type="email"
                autocomplete="username"
                readonly
                required
                :error="form.errors.email"
            />

            <BaseInput
                id="password"
                v-model="form.password"
                label="New password"
                type="password"
                autocomplete="new-password"
                autofocus
                required
                :error="form.errors.password"
            />

            <BaseInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Confirm new password"
                type="password"
                autocomplete="new-password"
                required
            />

            <BaseButton :loading="form.processing" class="w-full"
                >Reset password</BaseButton
            >
        </form>
    </AuthLayout>
</template>
