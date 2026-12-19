<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { RefreshCw, Sparkles } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AlertError from '@/components/AlertError.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { aiTones, httpErrorMessage } from '@/lib/ai';
import { reply as replyRoute } from '@/routes/conversations/ai';
import type { AiReplyResponse, AiTone } from '@/types';

const props = defineProps<{
    open: boolean;
    conversationId: number;
    currentDraft: string;
}>();

const emit = defineEmits<{
    'update:open': [open: boolean];
    apply: [draft: string];
}>();

const http = useHttp<
    { instruction: string; tone: AiTone; draft: string },
    AiReplyResponse
>({
    instruction: '',
    tone: 'friendly',
    draft: '',
});

const reply = ref<string | null>(null);

const requestError = ref<string | null>(null);

let requestId = 0;

const open = computed({
    get: () => props.open,
    set: (value: boolean) => emit('update:open', value),
});

const requestErrors = computed<string[]>(() => {
    const fieldErrors = http.errors as Record<string, string | undefined>;
    const list: string[] = [];

    if (fieldErrors.ai) {
        list.push(fieldErrors.ai);
    }

    if (requestError.value) {
        list.push(requestError.value);
    }

    return list;
});

const hasCurrentDraft = computed(() => props.currentDraft.trim() !== '');

async function generate(): Promise<void> {
    if (http.processing) {
        return;
    }

    const current = ++requestId;

    reply.value = null;
    requestError.value = null;
    http.clearErrors();
    http.draft = props.currentDraft.trim();

    try {
        await http.post(replyRoute.url(props.conversationId), {
            onSuccess: (response) => {
                if (current !== requestId) {
                    return;
                }

                reply.value = response.draft;
            },
            onHttpException: (response) => {
                if (current !== requestId) {
                    return;
                }

                requestError.value = httpErrorMessage(
                    response,
                    'Could not draft a reply. Please try again.',
                );
            },
            onNetworkError: () => {
                if (current !== requestId) {
                    return;
                }

                requestError.value =
                    'Could not reach the server. Check your connection and try again.';
            },
        });
    } catch {
        if (current !== requestId) {
            return;
        }

        if (requestError.value === null && requestErrors.value.length === 0) {
            requestError.value = 'Could not draft a reply. Please try again.';
        }
    }
}

function useDraft(): void {
    if (reply.value === null) {
        return;
    }

    emit('apply', reply.value);
    open.value = false;
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            http.instruction = '';
            http.tone = 'friendly';
            http.draft = '';
            reply.value = null;
            requestError.value = null;
            http.clearErrors();
        } else {
            requestId++;
            http.cancel();
        }
    },
);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-lg"
        >
            <DialogHeader>
                <DialogTitle>Draft with AI</DialogTitle>
                <DialogDescription>
                    Generate a reply from the conversation. Only the public
                    thread is sent, never private notes. Inserting a draft never
                    sends it.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-3" @submit.prevent="generate">
                <div class="grid gap-1.5">
                    <Label for="ai-draft-instruction">
                        Instruction (optional)
                    </Label>
                    <textarea
                        id="ai-draft-instruction"
                        v-model="http.instruction"
                        rows="3"
                        maxlength="500"
                        placeholder="e.g. Apologize for the delay and confirm the order ships Friday"
                        class="w-full resize-y rounded-lg border border-border-weak bg-background px-3 py-2 text-sm leading-relaxed text-foreground placeholder:text-muted-foreground focus:border-ring focus:ring-2 focus:ring-ring/40 focus:outline-none"
                    />
                    <InputError :message="http.errors.instruction" />
                </div>

                <div class="grid gap-1.5">
                    <Label id="ai-draft-tone-label">Tone</Label>
                    <Select
                        :model-value="http.tone"
                        @update:model-value="
                            http.tone = String($event) as AiTone
                        "
                    >
                        <SelectTrigger
                            class="w-full"
                            aria-labelledby="ai-draft-tone-label"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="tone in aiTones"
                                :key="tone.value"
                                :value="tone.value"
                            >
                                {{ tone.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="http.errors.tone" />
                </div>

                <p v-if="hasCurrentDraft" class="text-xs text-muted-foreground">
                    Your current composer text will be used as a starting point.
                </p>

                <div
                    v-if="http.processing"
                    class="flex items-center gap-2 rounded-lg border border-border-weak bg-surface-1 p-3 text-xs text-muted-foreground"
                    role="status"
                >
                    <Spinner class="size-3.5 motion-reduce:animate-none" />
                    Drafting a reply…
                </div>

                <div
                    v-else-if="reply !== null"
                    class="rounded-lg border border-border-weak bg-surface-1 p-3"
                    aria-live="polite"
                >
                    <p
                        class="flex items-center gap-1.5 text-[11px] font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        <Sparkles class="size-3" aria-hidden="true" />
                        Draft preview
                    </p>
                    <p
                        class="mt-1.5 max-h-56 overflow-y-auto text-sm leading-relaxed whitespace-pre-wrap text-foreground"
                    >
                        {{ reply }}
                    </p>
                </div>

                <AlertError
                    v-if="requestErrors.length > 0"
                    :errors="requestErrors"
                    title="Could not draft a reply."
                />

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="submit"
                        :variant="reply === null ? 'default' : 'outline'"
                        :disabled="http.processing"
                    >
                        <RefreshCw
                            v-if="reply !== null"
                            class="size-3.5"
                            aria-hidden="true"
                        />
                        {{ reply === null ? 'Generate draft' : 'Regenerate' }}
                    </Button>
                    <Button
                        v-if="reply !== null"
                        type="button"
                        :disabled="http.processing"
                        @click="useDraft"
                    >
                        Use draft
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
