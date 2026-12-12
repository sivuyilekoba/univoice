<script setup lang="ts">
import { ArrowDown, MessagesSquare } from '@lucide/vue';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import MessageBubble from '@/components/desk/MessageBubble.vue';
import { formatDayLabel, messageDayKey } from '@/lib/desk';
import type { ThreadMessage } from '@/types';

const props = defineProps<{
    messages: ThreadMessage[];
    contactName: string | null;
}>();

/**
 * Date separators rely on the viewer's locale and clock, so they only render
 * after hydration.
 */
const hydrated = ref(false);

const container = ref<HTMLElement | null>(null);

const atBottom = ref(true);

const days = computed(() => {
    const groups: {
        key: string;
        label: string;
        messages: ThreadMessage[];
    }[] = [];

    for (const message of props.messages) {
        const key = messageDayKey(message.created_at);
        const last = groups.at(-1);

        if (last?.key === key) {
            last.messages.push(message);

            continue;
        }

        groups.push({
            key,
            label: formatDayLabel(message.created_at),
            messages: [message],
        });
    }

    return groups;
});

function isNearBottom(element: HTMLElement): boolean {
    return element.scrollHeight - element.scrollTop - element.clientHeight < 80;
}

function handleScroll(): void {
    const element = container.value;

    if (element) {
        atBottom.value = isNearBottom(element);
    }
}

async function scrollToBottom(smooth = false): Promise<void> {
    await nextTick();

    const element = container.value;

    if (!element) {
        return;
    }

    element.scrollTo({
        top: element.scrollHeight,
        behavior: smooth ? 'smooth' : 'auto',
    });

    atBottom.value = true;
}

onMounted(() => {
    hydrated.value = true;
    void scrollToBottom();
});

watch(
    () => props.messages.length,
    async (length, previous) => {
        if (length <= previous) {
            return;
        }

        if (atBottom.value) {
            await scrollToBottom();
        }
    },
);
</script>

<template>
    <div class="relative flex min-h-0 flex-1 flex-col">
        <div
            ref="container"
            class="min-h-0 flex-1 overflow-y-auto overscroll-contain py-3"
            role="log"
            aria-label="Conversation messages"
            aria-live="polite"
            @scroll.passive="handleScroll"
        >
            <div
                v-if="messages.length === 0"
                class="flex h-full flex-col items-center justify-center gap-3 p-8 text-center"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-full bg-muted"
                    aria-hidden="true"
                >
                    <MessagesSquare class="size-6 text-muted-foreground" />
                </div>
                <p class="text-sm text-muted-foreground">
                    No messages yet. Send the first reply below.
                </p>
            </div>

            <template v-for="day in days" :key="day.key">
                <div
                    v-if="hydrated && day.label"
                    class="flex items-center gap-3 px-4 py-2"
                >
                    <span class="h-px flex-1 bg-border-weak" />
                    <span
                        class="shrink-0 rounded-full bg-surface-1 px-2.5 py-0.5 text-[11px] font-medium text-muted-foreground"
                    >
                        {{ day.label }}
                    </span>
                    <span class="h-px flex-1 bg-border-weak" />
                </div>

                <MessageBubble
                    v-for="message in day.messages"
                    :key="message.id"
                    :message="message"
                    :contact-name="contactName"
                />
            </template>
        </div>

        <button
            v-if="!atBottom && messages.length > 0"
            type="button"
            class="absolute right-4 bottom-4 flex items-center gap-1.5 rounded-full border border-border-weak bg-background px-3 py-1.5 text-xs font-medium shadow-md transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none motion-reduce:transition-none"
            @click="scrollToBottom(true)"
        >
            <ArrowDown class="size-3.5" aria-hidden="true" />
            Latest
        </button>
    </div>
</template>
