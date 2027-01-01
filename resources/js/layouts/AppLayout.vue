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
        label: 'Overview',
        href: '/dashboard',
        component: 'Dashboard',
        icon: 'M4 5h6v6H4zM14 5h6v6h-6zM4 15h6v4H4zM14 15h6v4h-6z',
    },
    {
        label: 'Comparisons',
        href: '/comparisons',
        component: 'Comparisons/Index',
        icon: 'M3.5 9h13m0 0-3-3m3 3-3 3M20.5 15h-13m0 0 3-3m-3 3 3 3',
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

/** `/dashboard` is the overview; every other comparison view lights the same item. */
function isActive(item: NavItem): boolean {
    if (item.href === '/comparisons') {
        return page.component.startsWith('Comparisons');
    }

    return page.component === item.component;
}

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

    <div
        class="min-h-screen bg-canvas lg:grid lg:h-screen lg:grid-cols-[15rem_1fr] lg:overflow-hidden"
    >
        <div
            v-if="mobileNavOpen"
            class="fixed inset-0 z-30 bg-ink/40 lg:hidden"
            @click="mobileNavOpen = false"
        />

        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col overflow-y-auto border-r border-line bg-canvas transition-transform lg:static lg:z-auto lg:h-screen lg:w-auto lg:translate-x-0"
            :class="{ 'translate-x-0': mobileNavOpen }"
        >
            <div class="flex h-16 items-center justify-between gap-2 px-4">
                <Link href="/dashboard" class="flex items-baseline gap-2">
                    <span
                        class="flex size-6 items-center justify-center rounded-sm bg-ink font-serif text-sm text-canvas"
                        aria-hidden="true"
                        >C</span
                    >
                    <span class="font-serif text-xl text-ink">Changelith</span>
                </Link>

                <button
                    type="button"
                    class="-mr-1 rounded-md p-1 text-faint transition-colors hover:text-ink lg:hidden"
                    aria-label="Close navigation"
                    @click="mobileNavOpen = false"
                >
                    <svg
                        class="size-4"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.75"
                        stroke-linecap="round"
                        aria-hidden="true"
                    >
                        <path d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </button>
            </div>

            <nav class="mt-6 flex-1 px-4" aria-label="Main">
                <p class="eyebrow mb-2">Workspace</p>

                <ul>
                    <li v-for="item in navigation" :key="item.label">
                        <Link
                            :href="item.href"
                            class="-ml-px flex items-center gap-2.5 border-l-2 py-2 pl-3 text-sm transition-colors"
                            :class="
                                isActive(item)
                                    ? 'border-ink font-medium text-ink'
                                    : 'border-transparent text-muted hover:border-line-strong hover:text-ink'
                            "
                        >
                            <svg
                                class="size-4 shrink-0"
                                :class="
                                    isActive(item) ? 'text-ink' : 'text-faint'
                                "
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path :d="item.icon" />
                            </svg>
                            {{ item.label }}
                        </Link>
                    </li>
                </ul>
            </nav>

            <p
                class="px-4 pb-5 font-mono text-[10px] tracking-wider text-faint uppercase"
            >
                CSV comparison workspace
            </p>
        </aside>

        <!--
            `scroll-region` is Inertia's hook for a scroll container that is not
            the window: it saves and restores this column's position across
            visits (`preserveScroll` on pagination) and resets it to the top on
            a normal visit. Remove it and filtered/paginated results would jump
            back to the start.
        -->
        <div
            scroll-region
            class="flex min-h-screen flex-col lg:h-screen lg:min-h-0 lg:overflow-y-auto"
        >
            <header
                class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-line bg-canvas/85 px-4 backdrop-blur-md sm:px-6"
            >
                <button
                    type="button"
                    class="-ml-1 rounded-md p-1.5 text-muted transition-colors hover:text-ink lg:hidden"
                    aria-label="Open navigation"
                    @click="mobileNavOpen = true"
                >
                    <svg
                        class="size-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.75"
                        stroke-linecap="round"
                        aria-hidden="true"
                    >
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>

                <p class="eyebrow hidden truncate lg:block">{{ title }}</p>

                <div class="flex-1" />

                <Link
                    href="/comparisons/create"
                    class="inline-flex shrink-0 items-center gap-2 rounded-md bg-ink px-3.5 py-2 text-sm font-medium tracking-tight text-canvas transition-colors hover:bg-ink-soft"
                >
                    <svg
                        class="size-4"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.75"
                        stroke-linecap="round"
                        aria-hidden="true"
                    >
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    <span class="hidden sm:inline">New comparison</span>
                    <span class="sm:hidden">New</span>
                </Link>

                <div class="h-4 w-px bg-line-strong" aria-hidden="true" />

                <div ref="userMenuRef" class="relative">
                    <div
                        v-if="userMenuOpen"
                        class="absolute top-full right-0 mt-2 w-60 overflow-hidden rounded-md border border-line-strong bg-surface py-1 shadow-md shadow-ink/5"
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
                            class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-muted transition-colors hover:bg-sheet hover:text-ink"
                            @click="logout"
                        >
                            <svg
                                class="size-4"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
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
                        class="flex items-center gap-2 rounded-md py-1.5 pr-2 pl-1.5 transition-colors hover:bg-sheet"
                        :aria-expanded="userMenuOpen"
                        @click="userMenuOpen = !userMenuOpen"
                    >
                        <span
                            class="flex size-7 shrink-0 items-center justify-center rounded-sm bg-sunken font-mono text-[11px] font-medium text-ink-soft"
                            aria-hidden="true"
                        >
                            {{ initials }}
                        </span>
                        <span
                            class="hidden max-w-[10rem] truncate text-sm text-ink-soft sm:block"
                        >
                            {{ user?.name }}
                        </span>
                        <svg
                            class="size-3.5 shrink-0 text-faint"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.75"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </button>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-10 lg:py-10">
                <div
                    v-if="flashSuccess"
                    class="mx-auto mb-8 flex max-w-3xl items-start gap-3 border-l-2 border-added bg-added-soft/70 px-3.5 py-2.5 text-sm text-added"
                    role="status"
                >
                    <span class="flex-1">{{ flashSuccess }}</span>
                    <button
                        type="button"
                        class="shrink-0 text-xs text-added/70 transition-colors hover:text-added"
                        @click="flashDismissed = true"
                    >
                        Dismiss
                    </button>
                </div>

                <div
                    v-if="flashError"
                    class="mx-auto mb-8 flex max-w-3xl items-start gap-3 border-l-2 border-removed bg-removed-soft/70 px-3.5 py-2.5 text-sm text-removed"
                    role="alert"
                >
                    <span class="flex-1">{{ flashError }}</span>
                    <button
                        type="button"
                        class="shrink-0 text-xs text-removed/70 transition-colors hover:text-removed"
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
