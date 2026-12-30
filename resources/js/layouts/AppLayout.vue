<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

defineProps<{
    title: string;
}>();

type NavItem = {
    label: string;
    href: string;
    /** Inertia component the link opens, used to mark the item active. */
    component: string;
    /** Icon path, drawn with a shared 24×24 stroke. */
    icon: string;
};

const navigation: NavItem[] = [
    {
        label: 'Dashboard',
        href: '/dashboard',
        component: 'Dashboard',
        icon: 'M4 5h6v6H4zM14 5h6v6h-6zM4 15h6v4H4zM14 15h6v4h-6z',
    },
    {
        label: 'New comparison',
        href: '/comparisons/create',
        component: 'Comparisons/Create',
        icon: 'M12 5v14M5 12h14',
    },
    {
        label: 'All comparisons',
        href: '/comparisons',
        component: 'Comparisons/Index',
        icon: 'M4 6h16M4 12h16M4 18h10',
    },
];

const page = usePage();
const mobileNavOpen = ref(false);
const userMenuOpen = ref(false);
const userMenuRef = ref<HTMLElement | null>(null);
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

function onDocumentClick(event: MouseEvent): void {
    if (
        userMenuOpen.value &&
        userMenuRef.value !== null &&
        !userMenuRef.value.contains(event.target as Node)
    ) {
        userMenuOpen.value = false;
    }
}

onMounted(() => document.addEventListener('click', onDocumentClick));
onBeforeUnmount(() => document.removeEventListener('click', onDocumentClick));
</script>

<template>
    <Head :title="title" />

    <div class="min-h-screen bg-canvas lg:grid lg:grid-cols-[17rem_1fr]">
        <div
            v-if="mobileNavOpen"
            class="fixed inset-0 z-30 bg-ink/40 backdrop-blur-sm lg:hidden"
            @click="mobileNavOpen = false"
        />

        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r border-line bg-surface transition-transform lg:static lg:z-auto lg:w-auto lg:translate-x-0"
            :class="{ 'translate-x-0': mobileNavOpen }"
        >
            <div class="flex h-16 items-center justify-between gap-2 px-5">
                <Link href="/dashboard" class="flex items-center gap-2.5">
                    <span
                        class="flex size-8 items-center justify-center rounded-lg text-sm font-semibold text-white shadow-xs"
                        style="
                            background-image: linear-gradient(
                                135deg,
                                #3b82f6,
                                #1d4ed8
                            );
                        "
                        aria-hidden="true"
                    >
                        C
                    </span>
                    <span class="text-sm font-semibold tracking-tight text-ink">
                        Changelith
                    </span>
                </Link>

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

            <nav class="flex-1 space-y-1 px-3 py-3" aria-label="Main">
                <Link
                    v-for="item in navigation"
                    :key="item.label"
                    :href="item.href"
                    class="group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition"
                    :class="
                        page.component === item.component
                            ? 'bg-primary-soft text-primary'
                            : 'text-muted hover:bg-canvas hover:text-ink'
                    "
                >
                    <svg
                        class="size-4 shrink-0"
                        :class="
                            page.component === item.component
                                ? 'text-primary'
                                : 'text-muted group-hover:text-ink'
                        "
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path :d="item.icon" />
                    </svg>
                    {{ item.label }}
                </Link>
            </nav>

            <div ref="userMenuRef" class="relative border-t border-line p-3">
                <div
                    v-if="userMenuOpen"
                    class="absolute right-3 bottom-full left-3 mb-2 overflow-hidden rounded-xl border border-line bg-surface py-1 shadow-lg shadow-ink/5"
                >
                    <div class="border-b border-line px-3 py-2.5">
                        <p class="truncate text-sm font-medium text-ink">
                            {{ user?.name }}
                        </p>
                        <p class="truncate text-xs text-muted">
                            {{ user?.email }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm font-medium text-muted transition hover:bg-canvas hover:text-ink"
                        @click="logout"
                    >
                        <svg
                            class="size-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path
                                d="M15 12H4m0 0 3.5-3.5M4 12l3.5 3.5M14 5h4a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-4"
                            />
                        </svg>
                        Log out
                    </button>
                </div>

                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-lg px-2.5 py-2 text-left transition hover:bg-canvas"
                    :aria-expanded="userMenuOpen"
                    @click="userMenuOpen = !userMenuOpen"
                >
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary-soft text-xs font-semibold text-primary"
                        aria-hidden="true"
                    >
                        {{ initials }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span
                            class="block truncate text-sm font-medium text-ink"
                        >
                            {{ user?.name }}
                        </span>
                        <span class="block truncate text-xs text-muted">
                            {{ user?.email }}
                        </span>
                    </span>
                    <svg
                        class="size-4 shrink-0 text-muted"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="m8 10 4-4 4 4M16 14l-4 4-4-4" />
                    </svg>
                </button>
            </div>
        </aside>

        <div class="flex min-h-screen flex-col">
            <header
                class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-line bg-surface/85 px-4 backdrop-blur-md sm:px-6"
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

                <Link
                    href="/comparisons/create"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-sm font-medium text-white shadow-xs transition hover:bg-primary-strong"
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
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    <span class="hidden sm:inline">New comparison</span>
                    <span class="sm:hidden">New</span>
                </Link>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div
                    v-if="flashSuccess"
                    class="mx-auto mb-6 flex max-w-6xl items-center justify-between gap-3 rounded-xl border border-added/20 bg-added/10 px-4 py-3 text-sm text-added shadow-xs"
                    role="status"
                >
                    <span class="flex items-center gap-2">
                        <svg
                            class="size-4 shrink-0"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M5 13l4 4L19 7" />
                        </svg>
                        {{ flashSuccess }}
                    </span>
                    <button
                        type="button"
                        class="shrink-0 text-xs font-medium text-added/70 transition hover:text-added"
                        @click="flashDismissed = true"
                    >
                        Dismiss
                    </button>
                </div>

                <div
                    v-if="flashError"
                    class="mx-auto mb-6 flex max-w-6xl items-center justify-between gap-3 rounded-xl border border-removed/20 bg-removed/10 px-4 py-3 text-sm text-removed shadow-xs"
                    role="alert"
                >
                    <span class="flex items-center gap-2">
                        <svg
                            class="size-4 shrink-0"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path
                                d="M12 8v5m0 3h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"
                            />
                        </svg>
                        {{ flashError }}
                    </span>
                    <button
                        type="button"
                        class="shrink-0 text-xs font-medium text-removed/70 transition hover:text-removed"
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
