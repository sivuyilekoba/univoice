<script setup lang="ts">
import { Head, router, usePoll } from '@inertiajs/vue3';
import { Inbox as InboxIcon, MousePointerClick } from '@lucide/vue';
import { ref } from 'vue';
import ConversationFilters from '@/components/desk/ConversationFilters.vue';
import ConversationList from '@/components/desk/ConversationList.vue';
import { inbox } from '@/routes';
import type {
    ConversationListItem,
    InboxCounts,
    InboxFilters,
    Paginated,
} from '@/types';

const props = defineProps<{
    workspace: {
        name: string;
    };
    filters: InboxFilters;
    counts: InboxCounts;
    conversations: Paginated<ConversationListItem>;
    activeId: number | null;
}>();

const loading = ref(false);

usePoll(4000, {
    only: ['conversations', 'counts'],
});

/**
 * Reload the desk with the given filters and selection, keeping the list
 * mounted so scroll position and focus survive.
 */
function visit(nextFilters: InboxFilters, conversationId: number | null): void {
    router.get(
        inbox.url(
            conversationId === null
                ? undefined
                : { conversation: conversationId },
            { query: nextFilters },
        ),
        {},
        {
            only: ['conversations', 'counts', 'filters', 'activeId'],
            preserveState: true,
            preserveScroll: true,
            onStart: () => {
                loading.value = true;
            },
            onFinish: () => {
                loading.value = false;
            },
        },
    );
}

function updateFilters(patch: Partial<InboxFilters>): void {
    visit({ ...props.filters, ...patch }, props.activeId);
}

function selectConversation(id: number): void {
    if (id === props.activeId) {
        return;
    }

    visit(props.filters, id);
}
</script>

<template>
    <Head title="Inbox" />

    <div class="flex min-h-0 flex-1">
        <aside
            class="flex w-full min-w-0 flex-col border-r border-sidebar-border/60 bg-background md:w-80 lg:w-96"
            aria-label="Conversation list"
        >
            <header
                class="flex shrink-0 items-center gap-2.5 border-b border-sidebar-border/60 px-4 py-3"
            >
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    aria-hidden="true"
                >
                    <InboxIcon class="size-4" />
                </span>

                <div class="min-w-0 flex-1">
                    <p
                        class="truncate text-[11px] font-medium tracking-wide text-muted-foreground uppercase"
                        :title="workspace.name"
                    >
                        {{ workspace.name }}
                    </p>
                    <h1 class="truncate text-sm font-semibold text-foreground">
                        Inbox
                    </h1>
                </div>

                <span
                    class="shrink-0 rounded-full bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground tabular-nums"
                >
                    {{ counts.all }}
                    <span class="sr-only">conversations in view</span>
                </span>
            </header>

            <ConversationFilters
                :filters="filters"
                :counts="counts"
                @update="updateFilters"
            />

            <ConversationList
                :conversations="conversations"
                :loading="loading"
                :active-id="activeId"
                @select="selectConversation"
            />
        </aside>

        <section
            class="hidden min-w-0 flex-1 flex-col md:flex"
            aria-label="Conversation"
        >
            <div
                class="flex flex-1 flex-col items-center justify-center gap-3 p-8 text-center"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-full bg-muted"
                    aria-hidden="true"
                >
                    <MousePointerClick class="size-6 text-muted-foreground" />
                </div>
                <div class="space-y-1">
                    <h2 class="text-sm font-medium text-foreground">
                        Select a conversation
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        Pick a conversation from the list to open the thread.
                    </p>
                </div>
            </div>
        </section>
    </div>
</template>
