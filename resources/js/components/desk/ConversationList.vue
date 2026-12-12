<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Inbox as InboxIcon } from '@lucide/vue';
import { computed } from 'vue';
import ConversationListItem from '@/components/desk/ConversationListItem.vue';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import type {
    ConversationListItem as ConversationListItemType,
    Paginated,
} from '@/types';

const props = defineProps<{
    conversations: Paginated<ConversationListItemType>;
    loading: boolean;
    activeId: number | null;
}>();

const emit = defineEmits<{
    select: [id: number];
}>();

const previousUrl = computed(() => props.conversations.links[0]?.url ?? null);

const nextUrl = computed(
    () =>
        props.conversations.links[props.conversations.links.length - 1]?.url ??
        null,
);

const isEmpty = computed(() => props.conversations.data.length === 0);
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col" id="desk-list">
        <ul
            v-if="!isEmpty"
            class="min-h-0 flex-1 overflow-y-auto overscroll-contain"
            :aria-busy="loading"
            :class="{ 'opacity-60': loading }"
            aria-label="Conversations"
        >
            <li
                v-for="conversation in conversations.data"
                :key="conversation.id"
            >
                <ConversationListItem
                    :conversation="conversation"
                    :active="conversation.id === activeId"
                    @select="emit('select', $event)"
                />
            </li>
        </ul>

        <div
            v-else-if="loading"
            class="flex min-h-0 flex-1 flex-col gap-2 overflow-hidden p-3"
            aria-hidden="true"
        >
            <Skeleton v-for="index in 6" :key="index" class="h-16 w-full" />
        </div>

        <div
            v-else
            class="flex min-h-0 flex-1 flex-col items-center justify-center gap-3 p-8 text-center"
        >
            <div
                class="flex size-12 items-center justify-center rounded-full bg-muted"
                aria-hidden="true"
            >
                <InboxIcon class="size-6 text-muted-foreground" />
            </div>
            <div class="space-y-1">
                <h2 class="text-sm font-medium text-foreground">
                    No conversations
                </h2>
                <p class="text-sm text-muted-foreground">
                    Nothing matches these filters yet. Try another status or
                    scope.
                </p>
            </div>
        </div>

        <div
            v-if="!isEmpty"
            class="flex shrink-0 items-center justify-between gap-2 border-t border-sidebar-border/60 px-3 py-2"
        >
            <p class="text-[11px] text-muted-foreground tabular-nums">
                <template v-if="conversations.total > 0">
                    {{ conversations.from }}–{{ conversations.to }} of
                    {{ conversations.total }}
                </template>
            </p>

            <div class="flex items-center gap-1.5">
                <Button v-if="previousUrl" variant="outline" size="sm" as-child>
                    <Link
                        :href="previousUrl"
                        preserve-scroll
                        preserve-state
                        :only="['conversations', 'counts']"
                    >
                        Previous
                    </Link>
                </Button>
                <Button v-else variant="outline" size="sm" disabled>
                    Previous
                </Button>

                <Button v-if="nextUrl" variant="outline" size="sm" as-child>
                    <Link
                        :href="nextUrl"
                        preserve-scroll
                        preserve-state
                        :only="['conversations', 'counts']"
                    >
                        Next
                    </Link>
                </Button>
                <Button v-else variant="outline" size="sm" disabled>
                    Next
                </Button>
            </div>
        </div>
    </div>
</template>
