<script setup lang="ts">
import { onMounted, ref, computed } from 'vue';
import {
    contactInitials,
    conversationStatusDotClass,
    conversationStatusLabels,
    formatConversationTime,
    messagePreview,
} from '@/lib/desk';
import type { ConversationListItem } from '@/types';

const props = defineProps<{
    conversation: ConversationListItem;
    active: boolean;
}>();

const emit = defineEmits<{
    select: [id: number];
}>();

/**
 * Timestamps are formatted with the viewer's locale, which differs from the
 * SSR runtime. Render them after hydration to avoid a text mismatch.
 */
const hydrated = ref(false);

onMounted(() => {
    hydrated.value = true;
});

const preview = computed(() => messagePreview(props.conversation.last_message));

const timestamp = computed(() =>
    formatConversationTime(
        props.conversation.last_message?.created_at ??
            props.conversation.last_activity_at,
    ),
);

const contactName = computed(
    () => props.conversation.contact.name ?? 'Visitor',
);

const labels = computed(() => props.conversation.labels.slice(0, 2));

const statusLabel = computed(
    () => conversationStatusLabels[props.conversation.status],
);

const ariaLabel = computed(() => {
    const unread =
        props.conversation.unread_count > 0
            ? `, ${props.conversation.unread_count} unread`
            : '';

    return `${contactName.value}, ${statusLabel.value}${unread}. ${preview.value}`;
});
</script>

<template>
    <button
        type="button"
        class="flex w-full items-start gap-3 border-b border-border-weak px-4 py-3 text-left transition-colors focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
        :class="
            active
                ? 'bg-accent shadow-[inset_3px_0_0_0_var(--primary)]'
                : 'hover:bg-accent/50'
        "
        :aria-current="active ? 'true' : undefined"
        :aria-label="ariaLabel"
        @click="emit('select', conversation.id)"
    >
        <span
            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
            aria-hidden="true"
        >
            {{ contactInitials(contactName) }}
        </span>

        <span class="flex min-w-0 flex-1 flex-col gap-1">
            <span class="flex items-baseline gap-2">
                <span
                    class="min-w-0 flex-1 truncate text-sm text-foreground"
                    :class="
                        conversation.unread_count > 0
                            ? 'font-semibold'
                            : 'font-medium'
                    "
                    :title="contactName"
                >
                    {{ contactName }}
                </span>
                <time
                    v-if="timestamp && hydrated"
                    class="shrink-0 text-[11px] text-muted-foreground tabular-nums"
                    :datetime="
                        conversation.last_message?.created_at ??
                        conversation.last_activity_at ??
                        undefined
                    "
                >
                    {{ timestamp }}
                </time>
            </span>

            <span class="flex items-baseline gap-2">
                <span
                    class="min-w-0 flex-1 truncate text-xs"
                    :class="[
                        conversation.unread_count > 0
                            ? 'text-foreground'
                            : 'text-muted-foreground',
                        { italic: conversation.last_message?.is_private },
                    ]"
                    :title="preview"
                >
                    {{ preview }}
                </span>
                <span
                    v-if="conversation.unread_count > 0"
                    class="inline-flex min-w-5 shrink-0 items-center justify-center rounded-full bg-primary px-1.5 text-[11px] font-semibold text-primary-foreground tabular-nums"
                >
                    {{
                        conversation.unread_count > 99
                            ? '99+'
                            : conversation.unread_count
                    }}
                    <span class="sr-only">unread messages</span>
                </span>
            </span>

            <span class="flex min-w-0 items-center gap-2">
                <span
                    class="flex items-center gap-1.5 text-[11px] text-muted-foreground"
                >
                    <span
                        class="size-1.5 shrink-0 rounded-full"
                        :class="conversationStatusDotClass[conversation.status]"
                        aria-hidden="true"
                    />
                    {{ statusLabel }}
                </span>

                <span
                    v-if="conversation.waiting_since"
                    class="shrink-0 rounded-full bg-warning/10 px-1.5 text-[10px] font-medium text-warning"
                >
                    Waiting
                </span>

                <span
                    v-for="label in labels"
                    :key="label.id"
                    class="inline-flex min-w-0 items-center gap-1 rounded-full border px-1.5 text-[10px] text-muted-foreground"
                >
                    <span
                        class="size-1.5 shrink-0 rounded-full"
                        :style="{ backgroundColor: label.color }"
                        aria-hidden="true"
                    />
                    <span class="truncate">{{ label.title }}</span>
                </span>

                <span
                    v-if="conversation.assignee"
                    class="ml-auto shrink-0 truncate text-[11px] text-muted-foreground"
                    :title="`Assigned to ${conversation.assignee.name}`"
                >
                    {{ conversation.assignee.name }}
                </span>
            </span>
        </span>
    </button>
</template>
