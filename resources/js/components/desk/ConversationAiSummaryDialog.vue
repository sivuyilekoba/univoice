<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { RefreshCw } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AlertError from '@/components/AlertError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Skeleton } from '@/components/ui/skeleton';
import { httpErrorMessage } from '@/lib/ai';
import { summary as summaryRoute } from '@/routes/conversations/ai';
import type { AiSummaryResponse } from '@/types';

const props = defineProps<{
    open: boolean;
    conversationId: number;
}>();

const emit = defineEmits<{
    'update:open': [open: boolean];
}>();

const http = useHttp<Record<string, never>, AiSummaryResponse>({});

const summary = ref<string | null>(null);

const requestError = ref<string | null>(null);

let requestId = 0;

const open = computed({
    get: () => props.open,
    set: (value: boolean) => emit('update:open', value),
});

const errors = computed<string[]>(() => {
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

async function loadSummary(): Promise<void> {
    if (http.processing) {
        return;
    }

    const current = ++requestId;

    summary.value = null;
    requestError.value = null;
    http.clearErrors();

    try {
        await http.post(summaryRoute.url(props.conversationId), {
            onSuccess: (response) => {
                if (current !== requestId) {
                    return;
                }

                summary.value = response.summary;
            },
            onHttpException: (response) => {
                if (current !== requestId) {
                    return;
                }

                requestError.value = httpErrorMessage(
                    response,
                    'Could not generate a summary. Please try again.',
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

        if (requestError.value === null && errors.value.length === 0) {
            requestError.value =
                'Could not generate a summary. Please try again.';
        }
    }
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            void loadSummary();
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
                <DialogTitle>Conversation summary</DialogTitle>
                <DialogDescription>
                    A quick summary of this conversation. Private notes are
                    never included.
                </DialogDescription>
            </DialogHeader>

            <div class="min-h-24" aria-live="polite">
                <div
                    v-if="http.processing"
                    class="space-y-2"
                    role="status"
                    aria-label="Generating summary"
                >
                    <Skeleton class="h-4 w-full" />
                    <Skeleton class="h-4 w-11/12" />
                    <Skeleton class="h-4 w-2/3" />
                </div>

                <p
                    v-else-if="summary !== null"
                    class="text-sm leading-relaxed whitespace-pre-wrap text-foreground"
                >
                    {{ summary }}
                </p>

                <AlertError
                    v-else-if="errors.length > 0"
                    :errors="errors"
                    title="Could not generate a summary."
                />

                <p v-else class="text-sm text-muted-foreground">
                    No summary yet.
                </p>
            </div>

            <DialogFooter>
                <Button type="button" variant="outline" @click="open = false">
                    Close
                </Button>
                <Button
                    type="button"
                    :disabled="http.processing"
                    @click="loadSummary"
                >
                    <RefreshCw
                        class="size-3.5"
                        :class="{
                            'motion-safe:animate-spin': http.processing,
                        }"
                        aria-hidden="true"
                    />
                    {{ summary === null ? 'Try again' : 'Regenerate' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
