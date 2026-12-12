<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
    FileText,
    MessageSquareText,
    Paperclip,
    Send,
    SquarePen,
    X,
} from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatFileSize } from '@/lib/desk';
import { messages } from '@/routes/conversations';
import type { CannedResponseOption } from '@/types';

const props = defineProps<{
    conversationId: number;
    cannedResponses: CannedResponseOption[];
}>();

const emit = defineEmits<{
    sent: [];
}>();

const MAX_FILES = 5;
const MAX_FILE_SIZE = 10 * 1024 * 1024;

const form = useForm<{
    content: string;
    private: boolean;
    attachments: File[];
}>({
    content: '',
    private: false,
    attachments: [],
});

const mode = ref<'reply' | 'note'>('reply');

const textarea = ref<HTMLTextAreaElement | null>(null);

const fileInput = ref<HTMLInputElement | null>(null);

const files = ref<File[]>([]);

const attachmentError = ref<string | null>(null);

/**
 * IME composition: Enter confirms the candidate on some keyboards, so the
 * keydown handler must ignore those events.
 */
const composing = ref(false);

const isEmpty = computed(
    () => form.content.trim().length === 0 && files.value.length === 0,
);

function resize(): void {
    const element = textarea.value;

    if (!element) {
        return;
    }

    element.style.height = 'auto';
    element.style.height = `${Math.min(element.scrollHeight, 200)}px`;
}

watch(
    () => form.content,
    () => {
        void nextTick(resize);
    },
);

function setMode(next: 'reply' | 'note'): void {
    mode.value = next;
    form.private = next === 'note';
    void nextTick(() => textarea.value?.focus());
}

function openFilePicker(): void {
    fileInput.value?.click();
}

function onFilesSelected(event: Event): void {
    const input = event.target as HTMLInputElement;

    attachmentError.value = null;

    if (input.files) {
        for (const file of Array.from(input.files)) {
            if (files.value.length >= MAX_FILES) {
                attachmentError.value = `You can attach up to ${MAX_FILES} files.`;

                break;
            }

            if (file.size > MAX_FILE_SIZE) {
                attachmentError.value = `${file.name} is larger than 10 MB.`;

                continue;
            }

            files.value.push(file);
        }
    }

    input.value = '';
}

function removeFile(index: number): void {
    files.value.splice(index, 1);
    attachmentError.value = null;
}

function applyCannedResponse(response: CannedResponseOption): void {
    const current = form.content.trim();

    form.content =
        current.length === 0
            ? response.content
            : `${form.content}\n${response.content}`;

    void nextTick(() => {
        const element = textarea.value;

        if (!element) {
            return;
        }

        element.focus();
        element.setSelectionRange(element.value.length, element.value.length);
    });
}

function handleKeydown(event: KeyboardEvent): void {
    if (event.key !== 'Enter' || event.shiftKey) {
        return;
    }

    if (event.isComposing || composing.value) {
        return;
    }

    event.preventDefault();

    send();
}

function send(): void {
    if (form.processing || isEmpty.value) {
        return;
    }

    form.private = mode.value === 'note';
    form.attachments = [...files.value];

    form.post(messages.url(props.conversationId), {
        preserveScroll: true,
        preserveState: true,
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            files.value = [];
            attachmentError.value = null;

            void nextTick(() => {
                resize();
                textarea.value?.focus();
            });

            emit('sent');
        },
        onFinish: () => {
            form.attachments = [];
        },
    });
}
</script>

<template>
    <div class="shrink-0 border-t border-border-weak bg-background px-3 py-3">
        <div class="mb-2 flex items-center gap-2">
            <div
                class="flex items-center gap-1 rounded-lg bg-muted p-0.5"
                role="group"
                aria-label="Message type"
            >
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                    :class="
                        mode === 'reply'
                            ? 'bg-background text-foreground shadow-sm'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    :aria-pressed="mode === 'reply'"
                    @click="setMode('reply')"
                >
                    <MessageSquareText class="size-3.5" aria-hidden="true" />
                    Reply
                </button>
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                    :class="
                        mode === 'note'
                            ? 'bg-background text-foreground shadow-sm'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    :aria-pressed="mode === 'note'"
                    @click="setMode('note')"
                >
                    <SquarePen class="size-3.5" aria-hidden="true" />
                    Note
                </button>
            </div>

            <DropdownMenu v-if="cannedResponses.length > 0">
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="text-muted-foreground"
                    >
                        Canned responses
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-72">
                    <DropdownMenuLabel>Canned responses</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        v-for="response in cannedResponses"
                        :key="response.id"
                        class="flex cursor-pointer flex-col items-start gap-0.5"
                        @select="applyCannedResponse(response)"
                    >
                        <span class="font-mono text-[11px] text-primary">
                            /{{ response.short_code }}
                        </span>
                        <span
                            class="line-clamp-2 text-xs text-muted-foreground"
                        >
                            {{ response.content }}
                        </span>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>

        <div
            v-if="files.length > 0"
            class="mb-2 flex flex-wrap gap-1.5"
            aria-label="Attachments to send"
        >
            <span
                v-for="(file, index) in files"
                :key="`${file.name}-${index}`"
                class="flex max-w-56 items-center gap-1.5 rounded-md border border-border-weak bg-surface-1 px-2 py-1 text-[11px]"
            >
                <FileText class="size-3.5 shrink-0" aria-hidden="true" />
                <span class="min-w-0 truncate">{{ file.name }}</span>
                <span class="shrink-0 text-muted-foreground tabular-nums">
                    {{ formatFileSize(file.size) }}
                </span>
                <button
                    type="button"
                    class="shrink-0 rounded-full p-0.5 text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                    :aria-label="`Remove ${file.name}`"
                    @click="removeFile(index)"
                >
                    <X class="size-3" aria-hidden="true" />
                </button>
            </span>
        </div>

        <div
            class="flex items-end gap-2 rounded-xl border border-border-weak bg-surface-2 p-1.5 focus-within:ring-2 focus-within:ring-ring/40"
            :class="{ 'border-amber-500/40 bg-amber-500/5': mode === 'note' }"
        >
            <input
                ref="fileInput"
                type="file"
                class="hidden"
                multiple
                accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.txt,.csv,.zip"
                @change="onFilesSelected"
            />

            <Button
                variant="ghost"
                size="icon-sm"
                class="shrink-0 text-muted-foreground"
                aria-label="Attach files"
                :disabled="form.processing || files.length >= 5"
                @click="openFilePicker"
            >
                <Paperclip class="size-4" aria-hidden="true" />
            </Button>

            <textarea
                ref="textarea"
                v-model="form.content"
                rows="1"
                :aria-label="
                    mode === 'note' ? 'Write a private note' : 'Write a reply'
                "
                :placeholder="
                    mode === 'note'
                        ? 'Write a private note — only your team sees this'
                        : 'Write a reply…'
                "
                class="max-h-50 min-h-8 flex-1 resize-none bg-transparent py-1.5 text-sm leading-relaxed text-foreground placeholder:text-muted-foreground focus:outline-none"
                @keydown="handleKeydown"
                @compositionstart="composing = true"
                @compositionend="composing = false"
                @input="resize"
            />

            <Button
                size="sm"
                class="shrink-0"
                :disabled="form.processing || isEmpty"
                @click="send"
            >
                <Send class="size-4" aria-hidden="true" />
                <span class="hidden sm:inline">Send</span>
            </Button>
        </div>

        <p
            class="mt-1.5 hidden text-[11px] text-muted-foreground sm:block"
            aria-hidden="true"
        >
            Enter to send · Shift + Enter for a new line
        </p>

        <InputError :message="form.errors.content" class="mt-1.5" />
        <InputError :message="attachmentError ?? undefined" class="mt-1.5" />
        <InputError
            v-if="!attachmentError"
            :message="form.errors.attachments"
            class="mt-1.5"
        />
    </div>
</template>
