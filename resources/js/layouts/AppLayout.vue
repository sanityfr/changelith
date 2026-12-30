<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import BaseButton from '@/components/ui/BaseButton.vue';

defineProps<{
    title: string;
}>();

type NavItem = {
    label: string;
    href: string;
    /** Inertia component the link opens, used to mark the item active. */
    component: string;
};

const navigation: NavItem[] = [
    { label: 'Dashboard', href: '/dashboard', component: 'Dashboard' },
    {
        label: 'New comparison',
        href: '/comparisons/create',
        component: 'Comparisons/Create',
    },
    {
        label: 'All comparisons',
        href: '/comparisons',
        component: 'Comparisons/Index',
    },
];

const page = usePage();
const mobileNavOpen = ref(false);
const flashDismissed = ref(false);

const user = computed(() => page.props.auth.user);

const flashSuccess = computed(() =>
    flashDismissed.value ? null : page.props.flash.success,
);

const flashError = computed(() =>
    flashDismissed.value ? null : page.props.flash.error,
);

const initials = computed(() =>
    (user.value?.name ?? '')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join(''),
);

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <Head :title="title" />

    <div class="min-h-screen bg-canvas lg:grid lg:grid-cols-[16rem_1fr]">
        <div
            v-if="mobileNavOpen"
            class="fixed inset-0 z-30 bg-ink/40 lg:hidden"
            @click="mobileNavOpen = false"
        />

        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-line bg-surface transition-transform lg:static lg:z-auto lg:w-auto lg:translate-x-0"
            :class="{ 'translate-x-0': mobileNavOpen }"
        >
            <div class="flex h-16 items-center justify-between gap-2 px-5">
                <div class="flex items-center gap-2.5">
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-primary text-sm font-semibold text-white"
                        aria-hidden="true"
                    >
                        C
                    </span>
                    <span class="text-sm font-semibold tracking-tight text-ink">
                        Changelith
                    </span>
                </div>

                <button
                    type="button"
                    class="rounded-md p-1 text-muted transition hover:text-ink lg:hidden"
                    aria-label="Close navigation"
                    @click="mobileNavOpen = false"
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
            </div>

            <nav class="flex-1 space-y-1 px-3 py-2" aria-label="Main">
                <Link
                    v-for="item in navigation"
                    :key="item.label"
                    :href="item.href"
                    class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition"
                    :class="
                        page.component === item.component
                            ? 'bg-primary-soft text-primary'
                            : 'text-muted hover:bg-canvas hover:text-ink'
                    "
                >
                    {{ item.label }}
                </Link>
            </nav>

            <div class="border-t border-line p-3">
                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left transition hover:bg-canvas"
                    @click="logout"
                >
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary-soft text-xs font-semibold text-primary"
                        aria-hidden="true"
                    >
                        {{ initials }}
                    </span>
                    <span class="min-w-0">
                        <span
                            class="block truncate text-sm font-medium text-ink"
                        >
                            {{ user?.name }}
                        </span>
                        <span class="block truncate text-xs text-muted">
                            {{ user?.email }}
                        </span>
                    </span>
                </button>
            </div>
        </aside>

        <div class="flex min-h-screen flex-col">
            <header
                class="flex h-16 items-center gap-3 border-b border-line bg-surface px-4 sm:px-6"
            >
                <button
                    type="button"
                    class="rounded-md p-1.5 text-muted transition hover:text-ink lg:hidden"
                    aria-label="Open navigation"
                    @click="mobileNavOpen = true"
                >
                    <svg
                        class="size-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        aria-hidden="true"
                    >
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>

                <h1
                    class="min-w-0 flex-1 truncate text-sm font-semibold tracking-tight text-ink"
                >
                    {{ title }}
                </h1>

                <BaseButton
                    type="button"
                    variant="secondary"
                    class="hidden sm:inline-flex"
                    @click="logout"
                >
                    Log out
                </BaseButton>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div
                    v-if="flashSuccess"
                    class="mx-auto mb-6 flex max-w-5xl items-center justify-between gap-3 rounded-lg border border-added/20 bg-added/10 px-4 py-3 text-sm text-added"
                    role="status"
                >
                    <span>{{ flashSuccess }}</span>
                    <button
                        type="button"
                        class="text-xs font-medium text-added/70 transition hover:text-added"
                        @click="flashDismissed = true"
                    >
                        Dismiss
                    </button>
                </div>

                <div
                    v-if="flashError"
                    class="mx-auto mb-6 flex max-w-5xl items-center justify-between gap-3 rounded-lg border border-removed/20 bg-removed/10 px-4 py-3 text-sm text-removed"
                    role="alert"
                >
                    <span>{{ flashError }}</span>
                    <button
                        type="button"
                        class="text-xs font-medium text-removed/70 transition hover:text-removed"
                        @click="flashDismissed = true"
                    >
                        Dismiss
                    </button>
                </div>

                <slot />
            </main>
        </div>
    </div>
</template>
