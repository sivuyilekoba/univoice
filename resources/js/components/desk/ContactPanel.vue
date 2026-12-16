<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    Ban,
    ChevronRight,
    MessageSquareText,
    Send,
    ShieldOff,
} from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import {
    contactInitials,
    conversationStatusDotClass,
    conversationStatusLabels,
    formatConversationTime,
    formatDayLabel,
} from '@/lib/desk';
import { inbox } from '@/routes';
import { block, show as contactShow } from '@/routes/contacts';
import { store as storeNote } from '@/routes/contacts/notes';
import type { ContactDetail } from '@/types';

const props = defineProps<{
    contact: ContactDetail;
}>();

const note = ref('');
const noteError = ref<string | null>(null);
const savingNote = ref(false);
const togglingBlock = ref(false);

const displayName = computed(() => props.contact.name ?? 'Visitor');

const contactMeta = computed(
    () => props.contact.email ?? props.contact.phone_number,
);

/**
 * Formatting timestamps with the viewer's locale differs from SSR, so they
 * only render after hydration.
 */
const hydrated = ref(false);

onMounted(() => {
    hydrated.value = true;
});

function submitNote(): void {
    const content = note.value.trim();

    if (content === '' || savingNote.value) {
        return;
    }

    savingNote.value = true;
    noteError.value = null;

    router.post(
        storeNote.url(props.contact.id),
        { content },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                note.value = '';
            },
            onError: (errors) => {
                noteError.value = errors.content ?? 'Unable to save note.';
            },
            onFinish: () => {
                savingNote.value = false;
            },
        },
    );
}

function toggleBlocked(): void {
    if (togglingBlock.value) {
        return;
    }

    togglingBlock.value = true;

    router.patch(
        block.url(props.contact.id),
        { blocked: !props.contact.blocked },
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                togglingBlock.value = false;
            },
        },
    );
}
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col bg-surface-2">
        <div class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto p-4">
            <section class="space-y-3" aria-labelledby="contact-panel-heading">
                <div class="flex items-start gap-3">
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                        aria-hidden="true"
                    >
                        {{ contactInitials(contact.name) }}
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h2
                                id="contact-panel-heading"
                                class="min-w-0 truncate text-sm font-semibold text-foreground"
                                :title="displayName"
                            >
                                {{ displayName }}
                            </h2>
                            <Badge
                                v-if="contact.blocked"
                                variant="destructive"
                                class="shrink-0"
                            >
                                Blocked
                            </Badge>
                        </div>
                        <p
                            v-if="contactMeta"
                            class="truncate text-xs text-muted-foreground"
                            :title="contactMeta"
                        >
                            {{ contactMeta }}
                        </p>
                    </div>
                </div>

                <dl class="grid gap-1.5 text-xs">
                    <div
                        v-if="contact.email"
                        class="flex items-baseline justify-between gap-3"
                    >
                        <dt class="shrink-0 text-muted-foreground">Email</dt>
                        <dd class="min-w-0 truncate text-right text-foreground">
                            {{ contact.email }}
                        </dd>
                    </div>
                    <div
                        v-if="contact.phone_number"
                        class="flex items-baseline justify-between gap-3"
                    >
                        <dt class="shrink-0 text-muted-foreground">Phone</dt>
                        <dd class="min-w-0 truncate text-right text-foreground">
                            {{ contact.phone_number }}
                        </dd>
                    </div>
                    <div
                        v-if="contact.identifier"
                        class="flex items-baseline justify-between gap-3"
                    >
                        <dt class="shrink-0 text-muted-foreground">
                            Identifier
                        </dt>
                        <dd class="min-w-0 truncate text-right text-foreground">
                            {{ contact.identifier }}
                        </dd>
                    </div>
                    <div
                        v-if="contact.last_activity_at"
                        class="flex items-baseline justify-between gap-3"
                    >
                        <dt class="shrink-0 text-muted-foreground">
                            Last activity
                        </dt>
                        <dd class="text-right text-foreground">
                            {{
                                hydrated
                                    ? formatConversationTime(
                                          contact.last_activity_at,
                                      )
                                    : ''
                            }}
                        </dd>
                    </div>
                </dl>

                <div class="flex flex-wrap items-center gap-2">
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="contactShow(contact.id)">
                            View profile
                            <ChevronRight class="size-3.5" aria-hidden="true" />
                        </Link>
                    </Button>

                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="togglingBlock"
                        @click="toggleBlocked"
                    >
                        <Ban
                            v-if="!contact.blocked"
                            class="size-3.5"
                            aria-hidden="true"
                        />
                        <ShieldOff v-else class="size-3.5" aria-hidden="true" />
                        {{ contact.blocked ? 'Unblock' : 'Block' }}
                    </Button>
                </div>
            </section>

            <Separator />

            <section
                class="space-y-2"
                aria-labelledby="contact-conversations-heading"
            >
                <h3
                    id="contact-conversations-heading"
                    class="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                >
                    <MessageSquareText class="size-3.5" aria-hidden="true" />
                    Previous conversations
                </h3>

                <ul v-if="contact.conversations.length > 0" class="space-y-1.5">
                    <li
                        v-for="conversation in contact.conversations"
                        :key="conversation.id"
                    >
                        <Link
                            :href="inbox({ conversation: conversation.id })"
                            class="group flex items-start gap-2 rounded-lg border border-border-weak bg-surface-1 p-2 transition-colors hover:border-primary/40 focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                        >
                            <span
                                class="mt-1.5 size-1.5 shrink-0 rounded-full"
                                :class="
                                    conversationStatusDotClass[
                                        conversation.status
                                    ]
                                "
                                aria-hidden="true"
                            />
                            <span class="min-w-0 flex-1">
                                <span
                                    class="flex items-baseline justify-between gap-2"
                                >
                                    <span
                                        class="truncate text-xs font-medium text-foreground"
                                    >
                                        #{{ conversation.display_id }} ·
                                        {{ conversation.inbox.name }}
                                    </span>
                                    <span
                                        v-if="hydrated"
                                        class="shrink-0 text-[10px] text-muted-foreground tabular-nums"
                                    >
                                        {{
                                            formatConversationTime(
                                                conversation.last_activity_at,
                                            )
                                        }}
                                    </span>
                                </span>
                                <span
                                    class="block text-[11px] text-muted-foreground"
                                >
                                    {{
                                        conversationStatusLabels[
                                            conversation.status
                                        ]
                                    }}
                                </span>
                            </span>
                        </Link>
                    </li>
                </ul>

                <p v-else class="text-xs text-muted-foreground">
                    No previous conversations with this contact.
                </p>
            </section>

            <Separator />

            <section class="space-y-2" aria-labelledby="contact-notes-heading">
                <h3
                    id="contact-notes-heading"
                    class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                >
                    Notes
                </h3>

                <ul v-if="contact.notes.length > 0" class="space-y-2">
                    <li
                        v-for="entry in contact.notes"
                        :key="entry.id"
                        class="rounded-lg border border-border-weak bg-surface-1 p-2.5"
                    >
                        <p
                            class="text-xs leading-relaxed whitespace-pre-wrap text-foreground"
                        >
                            {{ entry.content }}
                        </p>
                        <p class="mt-1.5 text-[10px] text-muted-foreground">
                            <span v-if="entry.author">
                                {{ entry.author.name }} ·
                            </span>
                            <template v-if="hydrated">
                                {{
                                    formatDayLabel(entry.created_at) ||
                                    formatConversationTime(entry.created_at)
                                }}
                            </template>
                        </p>
                    </li>
                </ul>

                <p v-else class="text-xs text-muted-foreground">
                    No notes yet. Keep context for your teammates here.
                </p>

                <form class="space-y-1.5" @submit.prevent="submitNote">
                    <label for="contact-note-input" class="sr-only">
                        Add a note
                    </label>
                    <textarea
                        id="contact-note-input"
                        v-model="note"
                        rows="2"
                        maxlength="5000"
                        placeholder="Add an internal note…"
                        class="min-h-16 w-full resize-y rounded-lg border border-border-weak bg-background px-2.5 py-2 text-xs leading-relaxed text-foreground placeholder:text-muted-foreground focus:border-ring focus:ring-2 focus:ring-ring/40 focus:outline-none"
                    />
                    <div class="flex items-center justify-between gap-2">
                        <InputError :message="noteError ?? undefined" />
                        <Button
                            type="submit"
                            size="sm"
                            class="ml-auto shrink-0"
                            :disabled="savingNote || note.trim() === ''"
                        >
                            <Send class="size-3.5" aria-hidden="true" />
                            Save note
                        </Button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</template>
