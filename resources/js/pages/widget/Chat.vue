<script setup lang="ts">
import { Head, useForm, useHttp } from '@inertiajs/vue3';
import { FileText, MessageCircle, Send } from '@lucide/vue';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { updateTheme } from '@/composables/useAppearance';
import { formatFileSize, formatMessageTime } from '@/lib/desk';
import widget from '@/routes/widget';
import type {
    WidgetChannel,
    WidgetMessage,
    WidgetMessagesResponse,
    WidgetVisitor,
} from '@/types';

const props = defineProps<{
    token: string;
    embedded: boolean;
    channel: WidgetChannel;
    visitor: WidgetVisitor | null;
    messages: WidgetMessage[];
}>();

const replyTimeLabels: Record<string, string> = {
    in_a_few_minutes: 'Usually replies in a few minutes',
    in_a_few_hours: 'Usually replies in a few hours',
    in_a_day: 'Usually replies within a day',
};

const replyTime = computed(
    () =>
        replyTimeLabels[props.channel.reply_time] ??
        'We reply as soon as we can',
);

const hydrated = ref(false);

const thread = ref<HTMLElement | null>(null);

const chatMessages = ref<WidgetMessage[]>([...props.messages]);

const messageForm = useHttp<{ content: string }, WidgetMessagesResponse>({
    content: '',
});

const poller = useHttp<Record<string, never>, WidgetMessagesResponse>({});

const startForm = useForm({
    name: '',
    email: '',
    message: '',
});

const firstMessageForm = useForm({ message: '' });

let pollTimer: number | undefined;

function mergeMessages(incoming: WidgetMessage[]): void {
    const known = new Set(chatMessages.value.map((message) => message.id));

    for (const message of incoming) {
        if (!known.has(message.id)) {
            chatMessages.value.push(message);
        }
    }

    chatMessages.value.sort((a, b) => a.id - b.id);
}

function scrollToBottom(): void {
    void nextTick(() => {
        const element = thread.value;

        if (element) {
            element.scrollTop = element.scrollHeight;
        }
    });
}

function pollMessages(): void {
    poller.get(widget.messages.index.url(props.token), {
        onSuccess: (response) => {
            if (response?.messages) {
                mergeMessages(response.messages);
            }
        },
    });
}

function sendMessage(): void {
    const content = messageForm.content.trim();

    if (content === '' || messageForm.processing) {
        return;
    }

    messageForm.post(widget.messages.store.url(props.token), {
        onSuccess: (response) => {
            messageForm.content = '';

            if (response?.message) {
                mergeMessages([response.message]);
            }
        },
    });
}

function startSession(): void {
    if (startForm.processing) {
        return;
    }

    startForm.post(widget.session.url(props.token), { preserveScroll: true });
}

function sendFirstMessage(): void {
    if (firstMessageForm.processing || firstMessageForm.message.trim() === '') {
        return;
    }

    firstMessageForm.post(widget.session.url(props.token), {
        preserveScroll: true,
    });
}

function onWidgetThemeMessage(event: MessageEvent): void {
    const data = event.data as { type?: unknown; theme?: unknown } | null;

    if (data?.type !== 'univoice:theme') {
        return;
    }

    if (data.theme === 'light' || data.theme === 'dark') {
        updateTheme(data.theme);
    }
}

onMounted(() => {
    hydrated.value = true;
    scrollToBottom();
    window.addEventListener('message', onWidgetThemeMessage);

    if (props.visitor !== null) {
        startPolling();
    }
});

onUnmounted(() => {
    window.removeEventListener('message', onWidgetThemeMessage);

    if (pollTimer !== undefined) {
        window.clearInterval(pollTimer);
    }
});

function startPolling(): void {
    if (pollTimer !== undefined) {
        return;
    }

    pollMessages();
    pollTimer = window.setInterval(pollMessages, 4000);
}

/**
 * Inertia reuses this component when the session redirect lands on the same
 * page, so props changes must be folded into the local message list.
 */
watch(
    () => props.messages,
    (next) => {
        chatMessages.value = [...next];
        scrollToBottom();
    },
);

watch(
    () => props.visitor,
    (visitor) => {
        if (visitor !== null) {
            startPolling();
        }
    },
);

watch(
    () => chatMessages.value.length,
    () => scrollToBottom(),
);
</script>

<template>
    <div
        class="flex min-h-0 flex-1 flex-col bg-surface-2"
        :style="{ '--widget-color': channel.color }"
    >
        <Head :title="`${channel.name} chat`" />

        <header
            class="widget-accent shrink-0 px-4 py-4"
            :class="{ 'rounded-t-2xl': !embedded }"
        >
            <p class="flex items-center gap-1.5 text-[11px] opacity-90">
                <span
                    class="size-1.5 rounded-full bg-current opacity-80"
                    aria-hidden="true"
                />
                {{ channel.name }}
            </p>
            <h1 class="mt-1 text-base font-semibold text-balance">
                {{ channel.title }}
            </h1>
            <p v-if="channel.tagline" class="mt-0.5 text-xs opacity-90">
                {{ channel.tagline }}
            </p>
            <p class="mt-1.5 text-[11px] opacity-90">
                {{ replyTime }}
            </p>
        </header>

        <template v-if="visitor === null">
            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-4">
                <div
                    class="mb-4 flex items-center gap-2 text-xs text-muted-foreground"
                >
                    <MessageCircle class="size-4" aria-hidden="true" />
                    Start a conversation with our team.
                </div>

                <form
                    v-if="channel.pre_chat_form_enabled"
                    class="space-y-3"
                    @submit.prevent="startSession"
                >
                    <div class="space-y-1">
                        <label
                            for="widget-name"
                            class="text-xs font-medium text-foreground"
                        >
                            Your name
                        </label>
                        <input
                            id="widget-name"
                            v-model="startForm.name"
                            type="text"
                            autocomplete="name"
                            placeholder="Jane Doe"
                            class="h-9 w-full rounded-lg border border-border-weak bg-background px-3 text-sm focus:border-[var(--widget-color)] focus:ring-2 focus:ring-[color-mix(in_oklab,var(--widget-color)_30%,transparent)] focus:outline-none aria-[invalid=true]:border-destructive"
                            :aria-invalid="Boolean(startForm.errors.name)"
                        />
                        <p
                            v-if="startForm.errors.name"
                            class="text-[11px] text-destructive"
                        >
                            {{ startForm.errors.name }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <label
                            for="widget-email"
                            class="text-xs font-medium text-foreground"
                        >
                            Email<span v-if="channel.require_email"> *</span>
                        </label>
                        <input
                            id="widget-email"
                            v-model="startForm.email"
                            type="email"
                            autocomplete="email"
                            placeholder="jane@example.com"
                            :required="channel.require_email"
                            class="h-9 w-full rounded-lg border border-border-weak bg-background px-3 text-sm focus:border-[var(--widget-color)] focus:ring-2 focus:ring-[color-mix(in_oklab,var(--widget-color)_30%,transparent)] focus:outline-none aria-[invalid=true]:border-destructive"
                            :aria-invalid="Boolean(startForm.errors.email)"
                        />
                        <p
                            v-if="startForm.errors.email"
                            class="text-[11px] text-destructive"
                        >
                            {{ startForm.errors.email }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <label
                            for="widget-message"
                            class="text-xs font-medium text-foreground"
                        >
                            How can we help?
                        </label>
                        <textarea
                            id="widget-message"
                            v-model="startForm.message"
                            rows="3"
                            placeholder="Type your message…"
                            class="w-full resize-none rounded-lg border border-border-weak bg-background px-3 py-2 text-sm focus:border-[var(--widget-color)] focus:ring-2 focus:ring-[color-mix(in_oklab,var(--widget-color)_30%,transparent)] focus:outline-none"
                        />
                        <p
                            v-if="startForm.errors.message"
                            class="text-[11px] text-destructive"
                        >
                            {{ startForm.errors.message }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        class="widget-accent flex h-9 w-full items-center justify-center gap-2 rounded-lg text-sm font-medium transition-opacity hover:opacity-90 disabled:opacity-60 motion-reduce:transition-none"
                        :disabled="startForm.processing"
                    >
                        Start chat
                    </button>
                </form>

                <form
                    v-else
                    class="space-y-2"
                    @submit.prevent="sendFirstMessage"
                >
                    <label
                        for="widget-first-message"
                        class="text-xs font-medium text-foreground"
                    >
                        Send us a message
                    </label>
                    <textarea
                        id="widget-first-message"
                        v-model="firstMessageForm.message"
                        rows="3"
                        placeholder="Type your message…"
                        class="w-full resize-none rounded-lg border border-border-weak bg-background px-3 py-2 text-sm focus:border-[var(--widget-color)] focus:ring-2 focus:ring-[color-mix(in_oklab,var(--widget-color)_30%,transparent)] focus:outline-none"
                    />
                    <button
                        type="submit"
                        class="widget-accent flex h-9 w-full items-center justify-center gap-2 rounded-lg text-sm font-medium transition-opacity hover:opacity-90 disabled:opacity-60 motion-reduce:transition-none"
                        :disabled="
                            firstMessageForm.processing ||
                            firstMessageForm.message.trim() === ''
                        "
                    >
                        Start chat
                    </button>
                </form>
            </div>
        </template>

        <template v-else>
            <div
                ref="thread"
                class="min-h-0 flex-1 space-y-2 overflow-y-auto overscroll-contain px-3 py-3"
                role="log"
                aria-label="Chat messages"
                aria-live="polite"
            >
                <p
                    v-if="chatMessages.length === 0"
                    class="py-6 text-center text-xs text-muted-foreground"
                >
                    Say hello — we will pick it up from here.
                </p>

                <div
                    v-for="message in chatMessages"
                    :key="message.id"
                    class="flex"
                    :class="
                        message.type === 'outgoing'
                            ? 'justify-end'
                            : 'justify-start'
                    "
                >
                    <div
                        class="max-w-[85%] rounded-2xl px-3 py-2 text-sm leading-relaxed shadow-sm"
                        :class="
                            message.type === 'outgoing'
                                ? 'widget-accent'
                                : 'border border-border-weak bg-background text-foreground'
                        "
                    >
                        <p
                            v-if="message.content"
                            class="break-words whitespace-pre-wrap"
                        >
                            {{ message.content }}
                        </p>

                        <div
                            v-if="
                                message.attachments.some(
                                    (a) => a.file_type === 'image' && a.url,
                                )
                            "
                            class="mt-1.5 flex flex-wrap gap-1.5"
                        >
                            <a
                                v-for="attachment in message.attachments.filter(
                                    (a) => a.file_type === 'image' && a.url,
                                )"
                                :key="attachment.id"
                                :href="attachment.url ?? undefined"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="overflow-hidden rounded-lg"
                            >
                                <img
                                    :src="attachment.url ?? ''"
                                    :alt="attachment.name ?? 'Image'"
                                    class="max-h-40 w-auto object-cover"
                                    loading="lazy"
                                />
                            </a>
                        </div>

                        <ul
                            v-if="
                                message.attachments.some(
                                    (a) => a.file_type !== 'image',
                                )
                            "
                            class="mt-1.5 space-y-1"
                        >
                            <li
                                v-for="attachment in message.attachments.filter(
                                    (a) => a.file_type !== 'image',
                                )"
                                :key="attachment.id"
                            >
                                <a
                                    :href="attachment.url ?? undefined"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="flex items-center gap-1.5 text-xs underline-offset-2 hover:underline"
                                >
                                    <FileText
                                        class="size-3.5 shrink-0"
                                        aria-hidden="true"
                                    />
                                    <span class="min-w-0 truncate">
                                        {{ attachment.name ?? 'Attachment' }}
                                    </span>
                                    <span
                                        class="shrink-0 tabular-nums opacity-70"
                                    >
                                        {{ formatFileSize(attachment.size) }}
                                    </span>
                                </a>
                            </li>
                        </ul>

                        <time
                            v-if="hydrated && message.created_at"
                            :datetime="message.created_at"
                            class="mt-1 block text-[10px] tabular-nums opacity-70"
                        >
                            {{ formatMessageTime(message.created_at) }}
                        </time>
                    </div>
                </div>
            </div>

            <form
                class="shrink-0 border-t border-border-weak bg-background p-2.5"
                @submit.prevent="sendMessage"
            >
                <div
                    class="flex items-end gap-2 rounded-xl border border-border-weak bg-surface-2 p-1.5 focus-within:ring-2 focus-within:ring-[color-mix(in_oklab,var(--widget-color)_25%,transparent)]"
                >
                    <textarea
                        v-model="messageForm.content"
                        rows="1"
                        aria-label="Write a message"
                        placeholder="Write a message…"
                        class="max-h-28 min-h-8 flex-1 resize-none bg-transparent px-1 py-1.5 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none"
                        @keydown.enter.exact.prevent="sendMessage"
                    />
                    <button
                        type="submit"
                        class="widget-accent flex size-8 shrink-0 items-center justify-center rounded-lg transition-opacity hover:opacity-90 disabled:opacity-50 motion-reduce:transition-none"
                        aria-label="Send message"
                        :disabled="
                            messageForm.processing ||
                            messageForm.content.trim() === ''
                        "
                    >
                        <Send class="size-4" aria-hidden="true" />
                    </button>
                </div>
                <p
                    v-if="messageForm.errors.content"
                    class="mt-1 text-[11px] text-destructive"
                >
                    {{ messageForm.errors.content }}
                </p>
            </form>
        </template>

        <footer class="shrink-0 py-1.5 text-center">
            <p class="text-[10px] text-muted-foreground">
                Powered by {{ $page.props.name }}
            </p>
        </footer>
    </div>
</template>
