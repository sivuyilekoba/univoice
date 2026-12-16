<script setup lang="ts">
import { Head, router, usePage, usePoll } from '@inertiajs/vue3';
import { Inbox as InboxIcon, MousePointerClick } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ContactPanel from '@/components/desk/ContactPanel.vue';
import ConversationFilters from '@/components/desk/ConversationFilters.vue';
import ConversationList from '@/components/desk/ConversationList.vue';
import ConversationThread from '@/components/desk/ConversationThread.vue';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { inbox } from '@/routes';
import { seen } from '@/routes/conversations';
import type {
    CannedResponseOption,
    ContactDetail,
    ConversationLabel,
    ConversationListItem,
    ConversationThreadData,
    InboxCounts,
    InboxFilters,
    MemberOption,
    Paginated,
    TeamOption,
} from '@/types';

const props = defineProps<{
    workspace: {
        name: string;
        is_administrator?: boolean;
    };
    filters: InboxFilters;
    counts: InboxCounts;
    conversations: Paginated<ConversationListItem>;
    activeId: number | null;
    thread: ConversationThreadData | null;
    activeContact: ContactDetail | null;
    members: MemberOption[];
    teams: TeamOption[];
    labels: ConversationLabel[];
    cannedResponses: CannedResponseOption[];
}>();

const page = usePage();

const currentUserId = computed(() => page.props.auth.user?.id ?? null);

const loading = ref(false);

const contactSheetOpen = ref(false);

const PARTIAL_PROPS = [
    'conversations',
    'counts',
    'thread',
    'activeContact',
    'members',
    'teams',
    'labels',
    'cannedResponses',
];

usePoll(4000, {
    only: PARTIAL_PROPS,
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
            only: [...PARTIAL_PROPS, 'filters', 'activeId'],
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

function closeConversation(): void {
    visit(props.filters, null);
}

/**
 * Record a read receipt whenever the open thread changes or a new customer
 * message arrives while it is on screen.
 */
const lastSeenSignature = ref<string | null>(null);

watch(
    () => props.activeId,
    () => {
        contactSheetOpen.value = false;
    },
);

watch(
    () => props.thread,
    (thread) => {
        if (thread === null) {
            lastSeenSignature.value = null;

            return;
        }

        const lastIncoming = thread.messages
            .filter((message) => message.message_type === 'incoming')
            .at(-1);

        const signature = `${thread.id}:${lastIncoming?.id ?? 0}`;

        if (signature === lastSeenSignature.value) {
            return;
        }

        lastSeenSignature.value = signature;

        router.post(
            seen.url(thread.id),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                only: ['conversations', 'counts'],
            },
        );
    },
    { immediate: true },
);
</script>

<template>
    <div class="flex min-h-0 flex-1">
        <Head title="Inbox" />

        <aside
            class="w-full min-w-0 flex-col border-r border-border-weak bg-surface-1 md:flex md:w-80 lg:w-96"
            :class="thread === null ? 'flex' : 'hidden'"
            aria-label="Conversation list"
        >
            <header
                class="flex shrink-0 items-center gap-2.5 border-b border-border-weak px-4 py-3"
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
            class="min-w-0 flex-1"
            :class="
                thread === null ? 'hidden flex-col md:flex' : 'flex flex-row'
            "
            aria-label="Conversation"
        >
            <template v-if="thread !== null">
                <div class="flex min-h-0 min-w-0 flex-1 flex-col">
                    <ConversationThread
                        :thread="thread"
                        :members="members"
                        :teams="teams"
                        :labels="labels"
                        :canned-responses="cannedResponses"
                        :current-user-id="currentUserId"
                        :show-contact-button="activeContact !== null"
                        @back="closeConversation"
                        @toggle-contact="contactSheetOpen = true"
                    />
                </div>

                <aside
                    v-if="activeContact !== null"
                    class="hidden w-80 shrink-0 border-l border-border-weak xl:flex"
                    aria-label="Contact details"
                >
                    <ContactPanel :contact="activeContact" />
                </aside>
            </template>

            <div
                v-else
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

        <Sheet v-model:open="contactSheetOpen">
            <SheetContent side="right" class="w-full gap-0 p-0 sm:max-w-sm">
                <SheetHeader class="sr-only">
                    <SheetTitle>Contact details</SheetTitle>
                    <SheetDescription>
                        Contact information, previous conversations, and notes.
                    </SheetDescription>
                </SheetHeader>
                <div
                    v-if="activeContact !== null"
                    class="flex min-h-0 flex-1 flex-col overflow-hidden"
                >
                    <ContactPanel :contact="activeContact" />
                </div>
            </SheetContent>
        </Sheet>
    </div>
</template>
