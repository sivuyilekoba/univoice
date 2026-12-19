<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Inbox as InboxIcon,
    LayoutGrid,
    MessageSquareText,
    Settings,
    Sparkles,
    Tag,
    Users,
    Wrench,
} from '@lucide/vue';
import { computed } from 'vue';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { index as aiIndex } from '@/routes/settings/ai';
import { index as cannedResponsesIndex } from '@/routes/settings/canned-responses';
import { index as inboxesIndex } from '@/routes/settings/inboxes';
import { index as labelsIndex } from '@/routes/settings/labels';
import { index as membersIndex } from '@/routes/settings/members';
import { index as teamsIndex } from '@/routes/settings/teams';
import type { NavItem } from '@/types';

defineProps<{
    title: string;
    description?: string;
}>();

const page = usePage();
const workspace = computed(() => page.props.workspace);
const { isCurrentOrParentUrl } = useCurrentUrl();

const navItems: NavItem[] = [
    {
        title: 'Inboxes',
        href: inboxesIndex(),
        icon: InboxIcon,
    },
    {
        title: 'Members',
        href: membersIndex(),
        icon: Users,
    },
    {
        title: 'Teams',
        href: teamsIndex(),
        icon: LayoutGrid,
    },
    {
        title: 'Labels',
        href: labelsIndex(),
        icon: Tag,
    },
    {
        title: 'Canned responses',
        href: cannedResponsesIndex(),
        icon: MessageSquareText,
    },
    {
        title: 'AI',
        href: aiIndex(),
        icon: Sparkles,
    },
];
</script>

<template>
    <div class="min-h-0 flex-1 overflow-y-auto bg-background">
        <Head :title="`${title} settings`" />

        <div class="mx-auto w-full max-w-5xl px-4 py-6 sm:px-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 space-y-0.5">
                    <p
                        class="flex items-center gap-1.5 text-[11px] font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        <Wrench class="size-3" aria-hidden="true" />
                        Workspace settings
                    </p>
                    <h1
                        class="text-xl font-semibold tracking-tight text-foreground"
                    >
                        {{ title }}
                    </h1>
                    <p
                        v-if="description"
                        class="max-w-2xl text-sm text-muted-foreground"
                    >
                        {{ description }}
                    </p>
                </div>

                <span
                    v-if="workspace"
                    class="inline-flex max-w-full items-center gap-1.5 rounded-full border border-border-weak bg-surface-1 px-2.5 py-1 text-xs text-muted-foreground"
                >
                    <Settings class="size-3.5 shrink-0" aria-hidden="true" />
                    <span class="truncate">{{ workspace.name }}</span>
                </span>
            </div>

            <nav
                class="mt-4 flex flex-wrap gap-1 rounded-xl border border-border-weak bg-surface-1 p-1"
                aria-label="Settings sections"
            >
                <Link
                    v-for="item in navItems"
                    :key="item.title"
                    :href="item.href"
                    class="flex min-w-0 items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                    :class="
                        isCurrentOrParentUrl(item.href)
                            ? 'bg-background text-foreground shadow-sm'
                            : 'text-muted-foreground hover:bg-background/60 hover:text-foreground'
                    "
                    :aria-current="
                        isCurrentOrParentUrl(item.href) ? 'page' : undefined
                    "
                >
                    <component
                        :is="item.icon"
                        class="size-3.5 shrink-0"
                        aria-hidden="true"
                    />
                    <span class="truncate">{{ item.title }}</span>
                </Link>
            </nav>

            <Separator class="my-5" />

            <div class="pb-10">
                <slot />
            </div>
        </div>
    </div>
</template>
