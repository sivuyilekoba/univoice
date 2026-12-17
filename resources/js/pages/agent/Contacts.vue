<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Ban,
    ChevronRight,
    MessageSquareText,
    Pencil,
    Plus,
    Search,
    ShieldOff,
    Trash2,
    Users,
    X,
} from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import {
    contactInitials,
    conversationStatusDotClass,
    conversationStatusLabels,
    formatConversationTime,
    formatDayLabel,
} from '@/lib/desk';
import { inbox } from '@/routes';
import {
    block as contactBlock,
    destroy as contactDestroy,
    index as contactsIndex,
    show as contactShow,
    store as contactStore,
    update as contactUpdate,
} from '@/routes/contacts';
import { store as storeNote } from '@/routes/contacts/notes';
import type { ContactDetail, ContactSummary, Paginated } from '@/types';

const props = defineProps<{
    filters: {
        q: string;
    };
    contacts: Paginated<ContactSummary>;
    counts: {
        total: number;
        blocked: number;
    };
    selectedContact: ContactDetail | null;
}>();

const page = usePage();

const workspaceName = computed(() => page.props.workspace?.name ?? 'Workspace');

const hydrated = ref(false);

onMounted(() => {
    hydrated.value = true;
});

const search = ref(props.filters.q);
let searchTimer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => props.filters.q,
    (value) => {
        if (value !== search.value) {
            search.value = value;
        }
    },
);

function visitContacts(query: string, pageNumber = 1): void {
    const parameters: Record<string, string> = {};

    if (query.trim() !== '') {
        parameters.q = query.trim();
    }

    if (pageNumber > 1) {
        parameters.page = String(pageNumber);
    }

    router.get(
        contactsIndex.url({ query: parameters }),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        },
    );
}

function onSearchInput(): void {
    if (searchTimer !== null) {
        clearTimeout(searchTimer);
    }

    searchTimer = setTimeout(() => {
        visitContacts(search.value);
    }, 300);
}

function submitSearch(): void {
    if (searchTimer !== null) {
        clearTimeout(searchTimer);
    }

    visitContacts(search.value);
}

function clearSearch(): void {
    if (searchTimer !== null) {
        clearTimeout(searchTimer);
    }

    search.value = '';
    visitContacts('');
}

const previousPageUrl = computed(() => props.contacts.links[0]?.url ?? null);

const nextPageUrl = computed(
    () => props.contacts.links[props.contacts.links.length - 1]?.url ?? null,
);

const selected = computed(() => props.selectedContact);

const contactMeta = (contact: ContactSummary): string =>
    contact.email ?? contact.phone_number ?? contact.identifier ?? '';

const createOpen = ref(false);

const createForm = useForm({
    name: '',
    email: '',
    phone_number: '',
    identifier: '',
});

function openCreate(): void {
    createForm.clearErrors();
    createForm.reset();
    createOpen.value = true;
}

function submitCreate(): void {
    createForm.post(contactStore.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}

const editOpen = ref(false);

const editForm = useForm({
    name: '',
    email: '',
    phone_number: '',
    identifier: '',
});

function openEdit(): void {
    const contact = selected.value;

    if (contact === null) {
        return;
    }

    editForm.clearErrors();
    editForm.name = contact.name ?? '';
    editForm.email = contact.email ?? '';
    editForm.phone_number = contact.phone_number ?? '';
    editForm.identifier = contact.identifier ?? '';
    editOpen.value = true;
}

function submitEdit(): void {
    const contact = selected.value;

    if (contact === null) {
        return;
    }

    editForm.patch(contactUpdate.url(contact.id), {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

const deleteOpen = ref(false);
const deleting = ref(false);

function confirmDelete(): void {
    const contact = selected.value;

    if (contact === null) {
        return;
    }

    deleting.value = true;

    router.delete(contactDestroy.url(contact.id), {
        onSuccess: () => {
            deleteOpen.value = false;
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}

const blocking = ref(false);

function toggleBlocked(): void {
    const contact = selected.value;

    if (contact === null || blocking.value) {
        return;
    }

    blocking.value = true;

    router.patch(
        contactBlock.url(contact.id),
        { blocked: !contact.blocked },
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                blocking.value = false;
            },
        },
    );
}

const noteForm = useForm({
    content: '',
});

watch(
    () => selected.value?.id,
    () => {
        noteForm.reset();
        noteForm.clearErrors();
    },
);

function submitNote(): void {
    const contact = selected.value;

    if (contact === null || noteForm.content.trim() === '') {
        return;
    }

    noteForm.post(storeNote.url(contact.id), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            noteForm.reset();
        },
    });
}
</script>

<template>
    <div class="flex min-h-0 flex-1">
        <Head title="Contacts" />

        <aside
            class="w-full min-w-0 flex-col border-r border-border-weak bg-surface-1 md:flex md:w-80 lg:w-96"
            :class="selected === null ? 'flex' : 'hidden md:flex'"
            aria-label="Contacts list"
        >
            <header
                class="flex shrink-0 items-center gap-2.5 border-b border-border-weak px-4 py-3"
            >
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    aria-hidden="true"
                >
                    <Users class="size-4" />
                </span>

                <div class="min-w-0 flex-1">
                    <p
                        class="truncate text-[11px] font-medium tracking-wide text-muted-foreground uppercase"
                        :title="workspaceName"
                    >
                        {{ workspaceName }}
                    </p>
                    <h1 class="truncate text-sm font-semibold text-foreground">
                        Contacts
                    </h1>
                </div>

                <Button
                    size="sm"
                    class="shrink-0"
                    aria-label="Create contact"
                    @click="openCreate"
                >
                    <Plus class="size-3.5" aria-hidden="true" />
                    <span class="hidden sm:inline">New</span>
                </Button>
            </header>

            <div
                class="shrink-0 space-y-2 border-b border-border-weak px-3 py-2.5"
            >
                <form
                    class="relative"
                    role="search"
                    @submit.prevent="submitSearch"
                >
                    <label for="contacts-search" class="sr-only">
                        Search contacts
                    </label>
                    <Search
                        class="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        id="contacts-search"
                        v-model="search"
                        type="search"
                        placeholder="Search name, email, phone…"
                        class="h-8 pr-8 pl-8 text-sm"
                        autocomplete="off"
                        @input="onSearchInput"
                    />
                    <button
                        v-if="search !== ''"
                        type="button"
                        class="absolute top-1/2 right-2 -translate-y-1/2 rounded p-0.5 text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                        aria-label="Clear search"
                        @click="clearSearch"
                    >
                        <X class="size-3.5" aria-hidden="true" />
                    </button>
                </form>

                <p
                    role="status"
                    aria-live="polite"
                    class="text-[11px] text-muted-foreground tabular-nums"
                >
                    {{ contacts.total }} matching · {{ counts.total }} total ·
                    {{ counts.blocked }} blocked
                </p>
            </div>

            <ul
                v-if="contacts.data.length > 0"
                class="min-h-0 flex-1 overflow-y-auto overscroll-contain"
                aria-label="Contacts"
            >
                <li v-for="contact in contacts.data" :key="contact.id">
                    <Link
                        :href="contactShow(contact.id)"
                        class="flex items-center gap-2.5 border-b border-border-weak/70 px-3 py-2.5 transition-colors hover:bg-surface-2 focus-visible:bg-surface-2 focus-visible:outline-none"
                        :class="{
                            'bg-surface-2 shadow-[inset_3px_0_0_0_var(--primary)]':
                                selected?.id === contact.id,
                        }"
                        :aria-current="
                            selected?.id === contact.id ? 'true' : undefined
                        "
                    >
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                            aria-hidden="true"
                        >
                            {{ contactInitials(contact.name) }}
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-1.5">
                                <span
                                    class="min-w-0 flex-1 truncate text-sm font-medium text-foreground"
                                >
                                    {{ contact.name ?? 'Visitor' }}
                                </span>
                                <Badge
                                    v-if="contact.blocked"
                                    variant="destructive"
                                    class="shrink-0"
                                >
                                    Blocked
                                </Badge>
                            </span>
                            <span
                                class="block truncate text-xs text-muted-foreground"
                            >
                                {{
                                    contactMeta(contact) || 'No contact details'
                                }}
                            </span>
                        </span>
                    </Link>
                </li>
            </ul>

            <div
                v-else
                class="flex min-h-0 flex-1 flex-col items-center justify-center gap-2 p-8 text-center"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-full bg-muted"
                    aria-hidden="true"
                >
                    <Users class="size-6 text-muted-foreground" />
                </div>
                <h2 class="text-sm font-medium text-foreground">
                    No contacts found
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{
                        filters.q !== ''
                            ? 'Try a different search term.'
                            : 'Contacts appear here once visitors start a conversation.'
                    }}
                </p>
            </div>

            <div
                v-if="contacts.total > 0"
                class="flex shrink-0 items-center justify-between gap-2 border-t border-border-weak px-3 py-2"
            >
                <p class="text-[11px] text-muted-foreground tabular-nums">
                    <template v-if="contacts.total > 0">
                        {{ contacts.from }}-{{ contacts.to }} of
                        {{ contacts.total }}
                    </template>
                </p>
                <div class="flex items-center gap-1.5">
                    <Button
                        v-if="previousPageUrl"
                        variant="outline"
                        size="sm"
                        as-child
                    >
                        <Link
                            :href="previousPageUrl"
                            preserve-scroll
                            preserve-state
                        >
                            Previous
                        </Link>
                    </Button>
                    <Button v-else variant="outline" size="sm" disabled>
                        Previous
                    </Button>
                    <Button
                        v-if="nextPageUrl"
                        variant="outline"
                        size="sm"
                        as-child
                    >
                        <Link
                            :href="nextPageUrl"
                            preserve-scroll
                            preserve-state
                        >
                            Next
                        </Link>
                    </Button>
                    <Button v-else variant="outline" size="sm" disabled>
                        Next
                    </Button>
                </div>
            </div>
        </aside>

        <section
            class="min-w-0 flex-1 flex-col overflow-y-auto bg-background"
            :class="selected === null ? 'hidden md:flex' : 'flex'"
            aria-label="Contact details"
        >
            <template v-if="selected !== null">
                <header
                    class="flex shrink-0 flex-wrap items-start gap-3 border-b border-border-weak bg-surface-2 px-4 py-3"
                >
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        class="md:hidden"
                        aria-label="Back to contacts"
                        as-child
                    >
                        <Link :href="contactsIndex()">
                            <ArrowLeft class="size-4" aria-hidden="true" />
                        </Link>
                    </Button>

                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-full bg-primary/10 text-sm font-semibold text-primary"
                        aria-hidden="true"
                    >
                        {{ contactInitials(selected.name) }}
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2
                                class="min-w-0 truncate text-base font-semibold text-foreground"
                            >
                                {{ selected.name ?? 'Visitor' }}
                            </h2>
                            <Badge
                                v-if="selected.blocked"
                                variant="destructive"
                            >
                                Blocked
                            </Badge>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Contact #{{ selected.id }}
                            <template v-if="selected.last_activity_at">
                                ·
                                {{
                                    hydrated
                                        ? formatConversationTime(
                                              selected.last_activity_at,
                                          )
                                        : ''
                                }}
                            </template>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <Button variant="outline" size="sm" @click="openEdit">
                            <Pencil class="size-3.5" aria-hidden="true" />
                            Edit
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="blocking"
                            @click="toggleBlocked"
                        >
                            <Ban
                                v-if="!selected.blocked"
                                class="size-3.5"
                                aria-hidden="true"
                            />
                            <ShieldOff
                                v-else
                                class="size-3.5"
                                aria-hidden="true"
                            />
                            {{ selected.blocked ? 'Unblock' : 'Block' }}
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            class="text-destructive hover:text-destructive"
                            @click="deleteOpen = true"
                        >
                            <Trash2 class="size-3.5" aria-hidden="true" />
                            Delete
                        </Button>
                    </div>
                </header>

                <div
                    class="grid gap-5 p-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]"
                >
                    <div class="space-y-5">
                        <section
                            class="rounded-xl border border-border-weak bg-surface-1 p-4"
                            aria-labelledby="contact-info-heading"
                        >
                            <h3
                                id="contact-info-heading"
                                class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                Contact information
                            </h3>
                            <dl class="mt-3 grid gap-2 text-sm">
                                <div
                                    class="flex items-baseline justify-between gap-4"
                                >
                                    <dt
                                        class="shrink-0 text-xs text-muted-foreground"
                                    >
                                        Email
                                    </dt>
                                    <dd class="min-w-0 truncate text-right">
                                        {{ selected.email ?? '—' }}
                                    </dd>
                                </div>
                                <Separator />
                                <div
                                    class="flex items-baseline justify-between gap-4"
                                >
                                    <dt
                                        class="shrink-0 text-xs text-muted-foreground"
                                    >
                                        Phone
                                    </dt>
                                    <dd class="min-w-0 truncate text-right">
                                        {{ selected.phone_number ?? '—' }}
                                    </dd>
                                </div>
                                <Separator />
                                <div
                                    class="flex items-baseline justify-between gap-4"
                                >
                                    <dt
                                        class="shrink-0 text-xs text-muted-foreground"
                                    >
                                        Identifier
                                    </dt>
                                    <dd class="min-w-0 truncate text-right">
                                        {{ selected.identifier ?? '—' }}
                                    </dd>
                                </div>
                                <Separator />
                                <div
                                    class="flex items-baseline justify-between gap-4"
                                >
                                    <dt
                                        class="shrink-0 text-xs text-muted-foreground"
                                    >
                                        Created
                                    </dt>
                                    <dd class="text-right text-xs">
                                        {{
                                            hydrated
                                                ? formatDayLabel(
                                                      selected.created_at,
                                                  )
                                                : ''
                                        }}
                                    </dd>
                                </div>
                            </dl>
                        </section>

                        <section
                            class="rounded-xl border border-border-weak bg-surface-1 p-4"
                            aria-labelledby="contact-conversations-heading"
                        >
                            <h3
                                id="contact-conversations-heading"
                                class="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                <MessageSquareText
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                                Previous conversations
                            </h3>

                            <ul
                                v-if="selected.conversations.length > 0"
                                class="mt-3 space-y-1.5"
                            >
                                <li
                                    v-for="conversation in selected.conversations"
                                    :key="conversation.id"
                                >
                                    <Link
                                        :href="
                                            inbox({
                                                conversation: conversation.id,
                                            })
                                        "
                                        class="flex items-center gap-2 rounded-lg border border-border-weak bg-background p-2.5 transition-colors hover:border-primary/40 focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                                    >
                                        <span
                                            class="size-1.5 shrink-0 rounded-full"
                                            :class="
                                                conversationStatusDotClass[
                                                    conversation.status
                                                ]
                                            "
                                            aria-hidden="true"
                                        />
                                        <span class="min-w-0 flex-1">
                                            <span
                                                class="block truncate text-sm font-medium"
                                            >
                                                #{{ conversation.display_id }} ·
                                                {{ conversation.inbox.name }}
                                            </span>
                                            <span
                                                class="block text-xs text-muted-foreground"
                                            >
                                                {{
                                                    conversationStatusLabels[
                                                        conversation.status
                                                    ]
                                                }}
                                                <template
                                                    v-if="
                                                        conversation.last_activity_at
                                                    "
                                                >
                                                    ·
                                                    {{
                                                        hydrated
                                                            ? formatConversationTime(
                                                                  conversation.last_activity_at,
                                                              )
                                                            : ''
                                                    }}
                                                </template>
                                            </span>
                                        </span>
                                        <ChevronRight
                                            class="size-4 shrink-0 text-muted-foreground"
                                            aria-hidden="true"
                                        />
                                    </Link>
                                </li>
                            </ul>
                            <p
                                v-else
                                class="mt-3 text-sm text-muted-foreground"
                            >
                                No previous conversations.
                            </p>
                        </section>
                    </div>

                    <section
                        class="rounded-xl border border-border-weak bg-surface-1 p-4"
                        aria-labelledby="contact-notes-heading"
                    >
                        <h3
                            id="contact-notes-heading"
                            class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                        >
                            Notes
                        </h3>

                        <ul
                            v-if="selected.notes.length > 0"
                            class="mt-3 space-y-2"
                        >
                            <li
                                v-for="entry in selected.notes"
                                :key="entry.id"
                                class="rounded-lg border border-border-weak bg-background p-3"
                            >
                                <p
                                    class="text-sm leading-relaxed whitespace-pre-wrap"
                                >
                                    {{ entry.content }}
                                </p>
                                <p
                                    class="mt-1.5 text-[11px] text-muted-foreground"
                                >
                                    <span v-if="entry.author">
                                        {{ entry.author.name }} ·
                                    </span>
                                    <template v-if="hydrated">
                                        {{
                                            formatDayLabel(entry.created_at) ||
                                            formatConversationTime(
                                                entry.created_at,
                                            )
                                        }}
                                    </template>
                                </p>
                            </li>
                        </ul>
                        <p v-else class="mt-3 text-sm text-muted-foreground">
                            No notes yet.
                        </p>

                        <form
                            class="mt-4 space-y-1.5"
                            @submit.prevent="submitNote"
                        >
                            <Label for="contact-note" class="text-xs">
                                Add a note
                            </Label>
                            <textarea
                                id="contact-note"
                                v-model="noteForm.content"
                                rows="3"
                                maxlength="5000"
                                placeholder="Share internal context with your team…"
                                class="w-full resize-y rounded-lg border border-border-weak bg-background px-3 py-2 text-sm leading-relaxed text-foreground placeholder:text-muted-foreground focus:border-ring focus:ring-2 focus:ring-ring/40 focus:outline-none"
                            />
                            <InputError :message="noteForm.errors.content" />
                            <div class="flex justify-end">
                                <Button
                                    type="submit"
                                    size="sm"
                                    :disabled="
                                        noteForm.processing ||
                                        noteForm.content.trim() === ''
                                    "
                                >
                                    Save note
                                </Button>
                            </div>
                        </form>
                    </section>
                </div>
            </template>

            <div
                v-else
                class="flex flex-1 flex-col items-center justify-center gap-3 p-8 text-center"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-full bg-muted"
                    aria-hidden="true"
                >
                    <Users class="size-6 text-muted-foreground" />
                </div>
                <div class="space-y-1">
                    <h2 class="text-sm font-medium text-foreground">
                        Select a contact
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        Pick a contact from the list to see their profile,
                        history, and notes.
                    </p>
                </div>
            </div>
        </section>

        <Dialog v-model:open="createOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>New contact</DialogTitle>
                    <DialogDescription>
                        Create a contact in {{ workspaceName }}.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-3" @submit.prevent="submitCreate">
                    <div class="grid gap-1.5">
                        <Label for="create-contact-name">Name</Label>
                        <Input
                            id="create-contact-name"
                            v-model="createForm.name"
                            required
                            autocomplete="off"
                            placeholder="Full name"
                        />
                        <InputError :message="createForm.errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="create-contact-email">Email</Label>
                        <Input
                            id="create-contact-email"
                            v-model="createForm.email"
                            type="email"
                            autocomplete="off"
                            placeholder="name@example.com"
                        />
                        <InputError :message="createForm.errors.email" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="create-contact-phone">Phone</Label>
                        <Input
                            id="create-contact-phone"
                            v-model="createForm.phone_number"
                            type="tel"
                            autocomplete="off"
                            placeholder="+14155550123"
                        />
                        <InputError :message="createForm.errors.phone_number" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="create-contact-identifier">
                            Identifier
                        </Label>
                        <Input
                            id="create-contact-identifier"
                            v-model="createForm.identifier"
                            autocomplete="off"
                            placeholder="External ID"
                        />
                        <InputError :message="createForm.errors.identifier" />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="createOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="createForm.processing">
                            Create contact
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="editOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Edit contact</DialogTitle>
                    <DialogDescription>
                        Update {{ selected?.name ?? 'this contact' }}'s profile
                        details.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-3" @submit.prevent="submitEdit">
                    <div class="grid gap-1.5">
                        <Label for="edit-contact-name">Name</Label>
                        <Input
                            id="edit-contact-name"
                            v-model="editForm.name"
                            required
                            autocomplete="off"
                        />
                        <InputError :message="editForm.errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="edit-contact-email">Email</Label>
                        <Input
                            id="edit-contact-email"
                            v-model="editForm.email"
                            type="email"
                            autocomplete="off"
                        />
                        <InputError :message="editForm.errors.email" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="edit-contact-phone">Phone</Label>
                        <Input
                            id="edit-contact-phone"
                            v-model="editForm.phone_number"
                            type="tel"
                            autocomplete="off"
                        />
                        <InputError :message="editForm.errors.phone_number" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="edit-contact-identifier">
                            Identifier
                        </Label>
                        <Input
                            id="edit-contact-identifier"
                            v-model="editForm.identifier"
                            autocomplete="off"
                        />
                        <InputError :message="editForm.errors.identifier" />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="editOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="editForm.processing">
                            Save changes
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="deleteOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete contact</DialogTitle>
                    <DialogDescription>
                        Deleting {{ selected?.name ?? 'this contact' }} removes
                        their conversations and notes. This cannot be undone.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="deleteOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="deleting"
                        @click="confirmDelete"
                    >
                        Delete contact
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
