<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Inbox as InboxIcon, Settings, Users } from '@lucide/vue';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Toaster } from '@/components/ui/sonner';
import { inbox } from '@/routes';
import { index as contactsIndex } from '@/routes/contacts';
import { index as inboxesSettings } from '@/routes/settings/inboxes';

const page = usePage();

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

function navClass(active: boolean): string {
    return active
        ? 'bg-background text-foreground shadow-sm'
        : 'text-muted-foreground hover:bg-background/60 hover:text-foreground';
}
</script>

<template>
    <div class="flex h-dvh w-full flex-col overflow-hidden bg-background">
        <a
            href="#desk-list"
            class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-primary focus:px-3 focus:py-2 focus:text-primary-foreground"
        >
            Skip to conversations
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
                class="ml-1 flex min-w-0 items-center gap-0.5 rounded-lg bg-surface-2/70 p-0.5"
                aria-label="Workspace"
            >
                <Link
                    :href="inbox()"
                    class="flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                    :class="navClass(isInbox)"
                    :aria-current="isInbox ? 'page' : undefined"
                >
                    <InboxIcon class="size-3.5" aria-hidden="true" />
                    Inbox
                </Link>

                <Link
                    :href="contactsIndex()"
                    class="flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                    :class="navClass(isContacts)"
                    :aria-current="isContacts ? 'page' : undefined"
                >
                    <Users class="size-3.5" aria-hidden="true" />
                    Contacts
                </Link>

                <Link
                    v-if="workspace?.is_administrator"
                    :href="inboxesSettings()"
                    class="flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                    :class="navClass(isSettings)"
                    :aria-current="isSettings ? 'page' : undefined"
                >
                    <Settings class="size-3.5" aria-hidden="true" />
                    Settings
                </Link>
            </nav>
        </header>

        <div class="flex min-h-0 flex-1 flex-col">
            <slot />
        </div>

        <Toaster />
    </div>
</template>
