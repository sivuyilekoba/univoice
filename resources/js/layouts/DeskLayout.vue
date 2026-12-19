<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Inbox as InboxIcon,
    Keyboard,
    LogOut,
    Menu,
    Settings,
    UserRound,
    Users,
} from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import type { Component } from 'vue';
import ShortcutsDialog from '@/components/desk/ShortcutsDialog.vue';
import DeskUserMenu from '@/components/desk/DeskUserMenu.vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import UserInfo from '@/components/UserInfo.vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Toaster } from '@/components/ui/sonner';
import { useDeskShortcuts } from '@/composables/useDeskShortcuts';
import { inbox, logout } from '@/routes';
import { index as contactsIndex } from '@/routes/contacts';
import { edit as editProfile } from '@/routes/profile';
import { index as inboxesSettings } from '@/routes/settings/inboxes';

const page = usePage();

const auth = computed(() => page.props.auth);
const workspace = computed(() => page.props.workspace);

const path = computed(() => page.url.split('?')[0] ?? '');

const isInbox = computed(
    () => path.value === '/app/inbox' || path.value.startsWith('/app/inbox/'),
);

const isContacts = computed(
    () =>
        path.value === '/app/contacts' ||
        path.value.startsWith('/app/contacts/'),
);

const isSettings = computed(() => path.value.startsWith('/app/settings'));

const navOpen = ref(false);

const { open: shortcutsOpen, show: showShortcuts } = useDeskShortcuts();

type NavItem = {
    label: string;
    href: string;
    icon: Component;
    active: boolean;
};

const navItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            label: 'Inbox',
            href: inbox.url(),
            icon: InboxIcon,
            active: isInbox.value,
        },
        {
            label: 'Contacts',
            href: contactsIndex.url(),
            icon: Users,
            active: isContacts.value,
        },
    ];

    if (workspace.value?.is_administrator) {
        items.push({
            label: 'Settings',
            href: inboxesSettings.url(),
            icon: Settings,
            active: isSettings.value,
        });
    }

    return items;
});

function navClass(active: boolean): string {
    return active
        ? 'bg-surface-2 text-foreground shadow-xs dark:bg-primary/25'
        : 'text-muted-foreground hover:bg-surface-2/60 hover:text-foreground';
}

function isEditableTarget(target: EventTarget | null): boolean {
    if (!(target instanceof HTMLElement)) {
        return false;
    }

    return (
        target.isContentEditable ||
        ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)
    );
}

/**
 * `?` opens the shortcut reference from anywhere on the desk, unless the
 * user is typing or another overlay already owns the keyboard.
 */
function onKeydown(event: KeyboardEvent): void {
    if (
        event.key !== '?' ||
        event.defaultPrevented ||
        event.isComposing ||
        event.metaKey ||
        event.ctrlKey ||
        event.altKey ||
        isEditableTarget(event.target)
    ) {
        return;
    }

    if (document.querySelector('[role="dialog"], [role="menu"]') !== null) {
        return;
    }

    event.preventDefault();
    showShortcuts();
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div class="flex h-dvh w-full flex-col overflow-hidden bg-background">
        <a
            href="#desk-main"
            class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-primary focus:px-3 focus:py-2 focus:text-primary-foreground"
        >
            Skip to main content
        </a>

        <header
            class="flex h-11 shrink-0 items-center gap-2 border-b border-border-weak bg-surface-1 px-2 sm:px-3"
        >
            <Link
                :href="inbox()"
                class="flex min-w-0 shrink-0 items-center gap-2 rounded-md px-1 text-foreground focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                aria-label="Univoice inbox"
            >
                <AppLogoIcon className="size-5 shrink-0 text-primary" />
                <span
                    class="hidden max-w-40 truncate text-sm font-semibold sm:inline"
                >
                    {{ workspace?.name ?? 'Univoice' }}
                </span>
            </Link>

            <nav
                class="ml-1 hidden min-w-0 items-center gap-0.5 rounded-lg bg-surface-2/70 p-0.5 md:flex"
                aria-label="Workspace"
            >
                <Link
                    v-for="item in navItems"
                    :key="item.label"
                    :href="item.href"
                    class="flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                    :class="navClass(item.active)"
                    :aria-current="item.active ? 'page' : undefined"
                >
                    <component
                        :is="item.icon"
                        class="size-3.5"
                        aria-hidden="true"
                    />
                    {{ item.label }}
                </Link>
            </nav>

            <div class="ml-auto flex items-center gap-0.5">
                <Button
                    variant="ghost"
                    size="icon-sm"
                    class="shrink-0 text-muted-foreground"
                    aria-label="Keyboard shortcuts"
                    title="Keyboard shortcuts (?)"
                    @click="showShortcuts()"
                >
                    <Keyboard class="size-4" aria-hidden="true" />
                </Button>

                <ThemeToggle />

                <DeskUserMenu />

                <Button
                    variant="ghost"
                    size="icon-sm"
                    class="shrink-0 text-muted-foreground md:hidden"
                    aria-label="Open navigation"
                    aria-haspopup="dialog"
                    :aria-expanded="navOpen"
                    @click="navOpen = true"
                >
                    <Menu class="size-4" aria-hidden="true" />
                </Button>
            </div>
        </header>

        <div
            id="desk-main"
            tabindex="-1"
            class="flex min-h-0 flex-1 flex-col outline-none"
        >
            <slot />
        </div>

        <Sheet v-model:open="navOpen">
            <SheetContent
                side="left"
                class="w-72 max-w-[85vw] gap-0 p-0"
                aria-label="Workspace navigation"
            >
                <SheetHeader
                    class="border-b border-border-weak px-4 py-3 pr-10 text-left"
                >
                    <SheetTitle class="truncate text-sm font-semibold">
                        {{ workspace?.name ?? 'Workspace' }}
                    </SheetTitle>
                    <SheetDescription class="text-xs">
                        Workspace navigation
                    </SheetDescription>
                </SheetHeader>

                <nav class="flex flex-col gap-1 p-2" aria-label="Workspace">
                    <Link
                        v-for="item in navItems"
                        :key="item.label"
                        :href="item.href"
                        class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                        :class="navClass(item.active)"
                        :aria-current="item.active ? 'page' : undefined"
                        @click="navOpen = false"
                    >
                        <component
                            :is="item.icon"
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="mt-auto space-y-1 border-t border-border-weak p-2">
                    <div class="flex items-center gap-2.5 px-2 py-2">
                        <UserInfo :user="auth.user" :show-email="true" />
                    </div>

                    <Link
                        :href="editProfile()"
                        class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium text-muted-foreground transition-colors hover:bg-surface-2 hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                        @click="navOpen = false"
                    >
                        <UserRound class="size-4 shrink-0" aria-hidden="true" />
                        Account settings
                    </Link>

                    <Link
                        :href="logout()"
                        as="button"
                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-left text-sm font-medium text-muted-foreground transition-colors hover:bg-surface-2 hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                        data-test="desk-mobile-logout"
                        @click="navOpen = false"
                    >
                        <LogOut class="size-4 shrink-0" aria-hidden="true" />
                        Log out
                    </Link>

                    <button
                        type="button"
                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-left text-sm font-medium text-muted-foreground transition-colors hover:bg-surface-2 hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                        @click="
                            navOpen = false;
                            showShortcuts();
                        "
                    >
                        <Keyboard class="size-4 shrink-0" aria-hidden="true" />
                        Keyboard shortcuts
                        <kbd
                            class="ml-auto rounded-md border border-border-weak bg-surface-1 px-1.5 py-0.5 text-[11px] font-medium text-muted-foreground"
                        >
                            ?
                        </kbd>
                    </button>
                </div>
            </SheetContent>
        </Sheet>

        <ShortcutsDialog v-model:open="shortcutsOpen" />

        <Toaster />
    </div>
</template>
