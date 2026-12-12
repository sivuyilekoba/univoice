<script setup lang="ts">
import { FileText, ImageOff } from '@lucide/vue';
import { onMounted, ref } from 'vue';
import { contactInitials, formatFileSize, formatMessageTime } from '@/lib/desk';
import type { ThreadAttachment, ThreadMessage } from '@/types';

const props = defineProps<{
    message: ThreadMessage;
    contactName: string | null;
}>();

/**
 * Timestamps use the viewer's locale, so they render after hydration to keep
 * the SSR markup stable.
 */
const hydrated = ref(false);

onMounted(() => {
    hydrated.value = true;
});

function senderLabel(): string {
    if (props.message.sender.name) {
        return props.message.sender.name;
    }

    return props.message.sender.type === 'contact'
        ? (props.contactName ?? 'Visitor')
        : 'Agent';
}

function imageAttachments(): ThreadAttachment[] {
    return props.message.attachments.filter(
        (attachment) =>
            attachment.file_type === 'image' && attachment.url !== null,
    );
}

function fileAttachments(): ThreadAttachment[] {
    return props.message.attachments.filter(
        (attachment) => attachment.file_type !== 'image',
    );
}
</script>

<template>
    <div
        v-if="message.message_type === 'activity'"
        class="flex justify-center px-4 py-1"
    >
        <p class="text-[11px] text-muted-foreground">
            {{ message.content }}
        </p>
    </div>

    <div
        v-else
        class="flex w-full gap-2.5 px-4 py-1"
        :class="
            message.message_type === 'outgoing'
                ? 'flex-row-reverse'
                : 'flex-row'
        "
    >
        <span
            class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full text-[10px] font-semibold"
            :class="
                message.message_type === 'outgoing'
                    ? 'bg-primary/10 text-primary'
                    : 'bg-muted text-muted-foreground'
            "
            aria-hidden="true"
        >
            {{ contactInitials(senderLabel()) }}
        </span>

        <div
            class="flex max-w-[min(34rem,85%)] min-w-0 flex-col gap-1"
            :class="
                message.message_type === 'outgoing'
                    ? 'items-end'
                    : 'items-start'
            "
        >
            <p
                class="flex items-baseline gap-2 text-[11px] text-muted-foreground"
            >
                <span class="font-medium text-foreground/80">
                    {{ senderLabel() }}
                </span>
                <span
                    v-if="message.private"
                    class="rounded-full bg-amber-500/15 px-1.5 py-0.5 text-[10px] font-medium text-amber-700 dark:text-amber-400"
                >
                    Private note
                </span>
                <time
                    v-if="hydrated && message.created_at"
                    :datetime="message.created_at"
                    class="tabular-nums"
                >
                    {{ formatMessageTime(message.created_at) }}
                </time>
            </p>

            <div
                class="flex w-full flex-col gap-2 rounded-2xl px-3.5 py-2.5 text-sm leading-relaxed shadow-sm"
                :class="
                    message.private
                        ? 'border border-amber-500/30 bg-amber-500/10 text-foreground'
                        : message.message_type === 'outgoing'
                          ? 'bg-bubble-out text-bubble-out-foreground'
                          : 'border border-border-weak bg-bubble-in text-bubble-in-foreground'
                "
            >
                <p
                    v-if="message.content"
                    class="break-words whitespace-pre-wrap"
                >
                    {{ message.content }}
                </p>
                <p
                    v-else-if="message.attachments.length === 0"
                    class="text-xs italic opacity-70"
                >
                    Empty message
                </p>

                <div
                    v-if="imageAttachments().length > 0"
                    class="flex flex-wrap gap-2"
                >
                    <a
                        v-for="attachment in imageAttachments()"
                        :key="attachment.id"
                        :href="attachment.url ?? undefined"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="block overflow-hidden rounded-lg border border-black/5 focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                    >
                        <img
                            :src="attachment.url ?? ''"
                            :alt="attachment.name ?? 'Image attachment'"
                            class="max-h-56 w-auto max-w-full object-cover"
                            loading="lazy"
                        />
                    </a>
                </div>

                <ul v-if="fileAttachments().length > 0" class="space-y-1.5">
                    <li
                        v-for="attachment in fileAttachments()"
                        :key="attachment.id"
                    >
                        <a
                            v-if="attachment.url"
                            :href="attachment.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="flex items-center gap-2 rounded-lg border border-current/15 px-2 py-1.5 text-xs focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                        >
                            <FileText
                                class="size-4 shrink-0"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 flex-1 truncate">
                                {{ attachment.name ?? 'Attachment' }}
                            </span>
                            <span class="shrink-0 tabular-nums opacity-70">
                                {{ formatFileSize(attachment.size) }}
                            </span>
                        </a>
                        <span
                            v-else
                            class="flex items-center gap-2 text-xs opacity-70"
                        >
                            <ImageOff class="size-4" aria-hidden="true" />
                            Attachment unavailable
                        </span>
                    </li>
                </ul>
            </div>

            <p
                v-if="message.status === 'failed'"
                class="text-[11px] font-medium text-destructive"
            >
                Not delivered
            </p>
        </div>
    </div>
</template>
