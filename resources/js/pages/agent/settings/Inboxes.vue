<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
    Check,
    Code2,
    Copy,
    Mail,
    MessageSquareText,
    Pencil,
    Plus,
    RefreshCw,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import AdminSettingsShell from '@/components/settings/AdminSettingsShell.vue';
import MemberPicker from '@/components/settings/MemberPicker.vue';
import ToggleCheckbox from '@/components/settings/ToggleCheckbox.vue';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    store as storeInbox,
    update as updateInbox,
} from '@/routes/settings/inboxes';
import type { AdminInbox, AdminMember, ChannelTypeOption } from '@/types';

const props = defineProps<{
    inboxes: AdminInbox[];
    members: AdminMember[];
    channelTypes: ChannelTypeOption[];
}>();

const replyTimes = [
    { value: 'in_a_few_minutes', label: 'In a few minutes' },
    { value: 'in_an_hour', label: 'In an hour' },
    { value: 'in_a_day', label: 'In a day' },
] as const;

function memberName(memberId: number): string {
    return (
        props.members.find((member) => member.id === memberId)?.name ??
        `Member #${memberId}`
    );
}

function replyTimeLabel(value: string | undefined): string {
    return (
        replyTimes.find((option) => option.value === value)?.label ??
        value ??
        ''
    );
}

function setWidgetColor(event: Event): void {
    editForm.widget_color = (event.target as HTMLInputElement).value;
}

const copiedInboxId = ref<number | null>(null);

async function copyEmbedScript(inbox: AdminInbox): Promise<void> {
    if (inbox.web_widget === null) {
        return;
    }

    try {
        await navigator.clipboard.writeText(inbox.web_widget.embed_script);
        copiedInboxId.value = inbox.id;
        setTimeout(() => {
            if (copiedInboxId.value === inbox.id) {
                copiedInboxId.value = null;
            }
        }, 2000);
    } catch {
        copiedInboxId.value = null;
    }
}

const createOpen = ref(false);

const createForm = useForm({
    name: '',
    channel_type: props.channelTypes[0]?.value ?? 'web_widget',
    enable_auto_assignment: true,
});

function openCreate(): void {
    createForm.clearErrors();
    createForm.name = '';
    createForm.channel_type = props.channelTypes[0]?.value ?? 'web_widget';
    createForm.enable_auto_assignment = true;
    createOpen.value = true;
}

function submitCreate(): void {
    createForm.post(storeInbox.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}

const editing = ref<AdminInbox | null>(null);

const editOpen = computed({
    get: () => editing.value !== null,
    set: (open: boolean) => {
        if (!open) {
            editing.value = null;
        }
    },
});

const editForm = useForm({
    name: '',
    enable_auto_assignment: true,
    greeting_enabled: false,
    greeting_message: '',
    timezone: 'UTC',
    member_ids: [] as number[],
    website_url: '',
    widget_color: '#2867E4',
    welcome_title: '',
    welcome_tagline: '',
    reply_time: 'in_a_few_minutes',
    pre_chat_form_enabled: false,
    require_email: false,
});

const editProcessing = computed(() => editForm.processing);

function openEdit(inbox: AdminInbox): void {
    editForm.clearErrors();
    editForm.name = inbox.name;
    editForm.enable_auto_assignment = inbox.enable_auto_assignment;
    editForm.greeting_enabled = inbox.greeting_enabled;
    editForm.greeting_message = inbox.greeting_message ?? '';
    editForm.timezone = inbox.timezone;
    editForm.member_ids = [...inbox.member_ids];
    editForm.website_url = inbox.web_widget?.website_url ?? '';
    editForm.widget_color = inbox.web_widget?.widget_color ?? '#2867E4';
    editForm.welcome_title = inbox.web_widget?.welcome_title ?? '';
    editForm.welcome_tagline = inbox.web_widget?.welcome_tagline ?? '';
    editForm.reply_time = inbox.web_widget?.reply_time ?? 'in_a_few_minutes';
    editForm.pre_chat_form_enabled =
        inbox.web_widget?.pre_chat_form_enabled ?? false;
    editForm.require_email = inbox.web_widget?.require_email ?? false;
    editing.value = inbox;
}

function submitEdit(): void {
    const inbox = editing.value;

    if (inbox === null) {
        return;
    }

    editForm
        .transform((data) =>
            inbox.is_web_widget
                ? data
                : {
                      name: data.name,
                      enable_auto_assignment: data.enable_auto_assignment,
                      greeting_enabled: data.greeting_enabled,
                      greeting_message: data.greeting_message,
                      timezone: data.timezone,
                      member_ids: data.member_ids,
                  },
        )
        .patch(updateInbox.url(inbox.id), {
            preserveScroll: true,
            onSuccess: () => {
                editing.value = null;
            },
        });
}
</script>

<template>
    <AdminSettingsShell
        title="Inboxes"
        description="Configure the channels that bring conversations into your workspace."
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div
                class="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground"
            >
                <span
                    class="inline-flex items-center gap-1 rounded-full bg-muted px-2 py-0.5 tabular-nums"
                >
                    <MessageSquareText class="size-3" aria-hidden="true" />
                    {{ inboxes.length }} inbox{{
                        inboxes.length === 1 ? '' : 'es'
                    }}
                </span>
                <span>
                    Channel-specific settings adapt to each inbox's channel
                    type.
                </span>
            </div>

            <Button size="sm" @click="openCreate">
                <Plus class="size-3.5" aria-hidden="true" />
                New inbox
            </Button>
        </div>

        <div
            v-if="inboxes.length === 0"
            class="mt-6 rounded-xl border border-dashed border-border-weak bg-surface-1 p-8 text-center"
        >
            <div
                class="mx-auto flex size-12 items-center justify-center rounded-full bg-muted"
                aria-hidden="true"
            >
                <MessageSquareText class="size-6 text-muted-foreground" />
            </div>
            <h2 class="mt-3 text-sm font-medium text-foreground">
                No inboxes yet
            </h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Create a website widget inbox to start receiving conversations.
            </p>
            <Button size="sm" class="mt-4" @click="openCreate">
                <Plus class="size-3.5" aria-hidden="true" />
                New inbox
            </Button>
        </div>

        <ul v-else class="mt-4 grid gap-4">
            <li v-for="inbox in inboxes" :key="inbox.id">
                <article
                    class="rounded-xl border border-border-weak bg-surface-1 p-4"
                >
                    <header
                        class="flex flex-wrap items-start justify-between gap-3"
                    >
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2
                                    class="min-w-0 truncate text-base font-semibold text-foreground"
                                >
                                    {{ inbox.name }}
                                </h2>
                                <Badge variant="secondary">
                                    {{ inbox.channel_label }}
                                </Badge>
                                <Badge
                                    v-if="inbox.enable_auto_assignment"
                                    variant="outline"
                                >
                                    Auto-assign on
                                </Badge>
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ inbox.member_ids.length }}
                                member{{
                                    inbox.member_ids.length === 1 ? '' : 's'
                                }}
                                · {{ inbox.timezone }}
                            </p>
                        </div>

                        <Button
                            variant="outline"
                            size="sm"
                            @click="openEdit(inbox)"
                        >
                            <Pencil class="size-3.5" aria-hidden="true" />
                            Edit
                        </Button>
                    </header>

                    <div class="mt-4 grid gap-4 lg:grid-cols-2">
                        <section
                            class="space-y-2.5 rounded-lg border border-border-weak bg-background p-3"
                        >
                            <h3
                                class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                Shared settings
                            </h3>
                            <dl class="grid gap-1.5 text-xs">
                                <div
                                    class="flex items-baseline justify-between gap-3"
                                >
                                    <dt class="text-muted-foreground">
                                        Assignment
                                    </dt>
                                    <dd>
                                        {{
                                            inbox.enable_auto_assignment
                                                ? 'Automatic'
                                                : 'Manual'
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-baseline justify-between gap-3"
                                >
                                    <dt class="text-muted-foreground">
                                        Greeting
                                    </dt>
                                    <dd class="min-w-0 truncate text-right">
                                        {{
                                            inbox.greeting_enabled
                                                ? (inbox.greeting_message ??
                                                  'Enabled')
                                                : 'Off'
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-baseline justify-between gap-3"
                                >
                                    <dt class="shrink-0 text-muted-foreground">
                                        Members
                                    </dt>
                                    <dd class="min-w-0 text-right">
                                        <span
                                            v-if="inbox.member_ids.length === 0"
                                            class="text-muted-foreground"
                                        >
                                            None
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex flex-wrap justify-end gap-1"
                                        >
                                            <span
                                                v-for="memberId in inbox.member_ids"
                                                :key="memberId"
                                                class="inline-flex max-w-36 truncate rounded-full bg-muted px-2 py-0.5 text-[11px]"
                                            >
                                                {{ memberName(memberId) }}
                                            </span>
                                        </span>
                                    </dd>
                                </div>
                            </dl>
                        </section>

                        <section
                            v-if="inbox.is_web_widget && inbox.web_widget"
                            class="space-y-2.5 rounded-lg border border-border-weak bg-background p-3"
                            aria-label="Website widget settings"
                        >
                            <h3
                                class="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                <Mail class="size-3.5" aria-hidden="true" />
                                Website widget
                            </h3>
                            <dl class="grid gap-1.5 text-xs">
                                <div
                                    class="flex items-baseline justify-between gap-3"
                                >
                                    <dt class="text-muted-foreground">
                                        Welcome title
                                    </dt>
                                    <dd class="min-w-0 truncate text-right">
                                        {{
                                            inbox.web_widget.welcome_title ??
                                            '—'
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-baseline justify-between gap-3"
                                >
                                    <dt class="text-muted-foreground">
                                        Welcome tagline
                                    </dt>
                                    <dd class="min-w-0 truncate text-right">
                                        {{
                                            inbox.web_widget.welcome_tagline ??
                                            '—'
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-baseline justify-between gap-3"
                                >
                                    <dt class="text-muted-foreground">
                                        Reply time
                                    </dt>
                                    <dd>
                                        {{
                                            replyTimeLabel(
                                                inbox.web_widget.reply_time,
                                            )
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-baseline justify-between gap-3"
                                >
                                    <dt class="text-muted-foreground">
                                        Pre-chat form
                                    </dt>
                                    <dd>
                                        {{
                                            inbox.web_widget
                                                .pre_chat_form_enabled
                                                ? inbox.web_widget.require_email
                                                    ? 'On · email required'
                                                    : 'On'
                                                : 'Off'
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-3"
                                >
                                    <dt class="text-muted-foreground">
                                        Widget color
                                    </dt>
                                    <dd class="flex items-center gap-1.5">
                                        <span
                                            class="size-3.5 rounded-full border border-border"
                                            :style="{
                                                backgroundColor:
                                                    inbox.web_widget
                                                        .widget_color,
                                            }"
                                            aria-hidden="true"
                                        />
                                        <code class="text-[11px]">
                                            {{ inbox.web_widget.widget_color }}
                                        </code>
                                    </dd>
                                </div>
                            </dl>

                            <div class="space-y-1">
                                <p
                                    class="flex items-center gap-1.5 text-[11px] font-medium text-muted-foreground"
                                >
                                    <Code2 class="size-3" aria-hidden="true" />
                                    Embed script
                                </p>
                                <pre
                                    class="overflow-x-auto rounded-md border border-border-weak bg-surface-1 p-2 text-[11px] leading-relaxed break-all whitespace-pre-wrap text-foreground"
                                ><code>{{ inbox.web_widget.embed_script }}</code></pre>
                                <div
                                    class="flex flex-wrap items-center gap-2 pt-0.5"
                                >
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        @click="copyEmbedScript(inbox)"
                                    >
                                        <Check
                                            v-if="copiedInboxId === inbox.id"
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        <Copy
                                            v-else
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        {{
                                            copiedInboxId === inbox.id
                                                ? 'Copied'
                                                : 'Copy script'
                                        }}
                                    </Button>
                                </div>
                            </div>
                        </section>

                        <section
                            v-else
                            class="rounded-lg border border-dashed border-border-weak bg-background p-3 text-xs text-muted-foreground"
                        >
                            No additional settings for
                            {{ inbox.channel_label }} yet. Shared inbox settings
                            still apply.
                        </section>
                    </div>
                </article>
            </li>
        </ul>

        <Dialog v-model:open="createOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>New inbox</DialogTitle>
                    <DialogDescription>
                        Choose a channel type and name the inbox.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-3" @submit.prevent="submitCreate">
                    <div class="grid gap-1.5">
                        <Label for="create-inbox-name">Name</Label>
                        <Input
                            id="create-inbox-name"
                            v-model="createForm.name"
                            required
                            autocomplete="off"
                            placeholder="Support chat"
                        />
                        <InputError :message="createForm.errors.name" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="create-inbox-channel"> Channel type </Label>
                        <Select v-model="createForm.channel_type">
                            <SelectTrigger
                                id="create-inbox-channel"
                                class="w-full"
                            >
                                <SelectValue placeholder="Select a channel" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="type in channelTypes"
                                    :key="type.value"
                                    :value="type.value"
                                >
                                    {{ type.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="createForm.errors.channel_type" />
                    </div>

                    <ToggleCheckbox
                        id="create-inbox-auto-assign"
                        v-model="createForm.enable_auto_assignment"
                        label="Auto-assign new conversations"
                        description="Distribute incoming conversations across inbox members automatically."
                    />

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="createOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="createForm.processing">
                            Create inbox
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="editOpen">
            <DialogContent class="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Edit inbox</DialogTitle>
                    <DialogDescription>
                        Update shared inbox settings and channel-specific
                        options for {{ editing?.name }}.
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="grid max-h-[70dvh] gap-4 overflow-y-auto pr-1"
                    @submit.prevent="submitEdit"
                >
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="edit-inbox-name">Name</Label>
                            <Input
                                id="edit-inbox-name"
                                v-model="editForm.name"
                                required
                                autocomplete="off"
                            />
                            <InputError :message="editForm.errors.name" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="edit-inbox-timezone">Timezone</Label>
                            <Input
                                id="edit-inbox-timezone"
                                v-model="editForm.timezone"
                                required
                                autocomplete="off"
                                placeholder="UTC"
                            />
                            <InputError :message="editForm.errors.timezone" />
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <ToggleCheckbox
                            id="edit-inbox-auto-assign"
                            v-model="editForm.enable_auto_assignment"
                            label="Auto-assign new conversations"
                        />
                        <ToggleCheckbox
                            id="edit-inbox-greeting-enabled"
                            v-model="editForm.greeting_enabled"
                            label="Send greeting message"
                        />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="edit-inbox-greeting">
                            Greeting message
                        </Label>
                        <textarea
                            id="edit-inbox-greeting"
                            v-model="editForm.greeting_message"
                            rows="2"
                            maxlength="2000"
                            class="w-full resize-y rounded-lg border border-border-weak bg-background px-3 py-2 text-sm leading-relaxed text-foreground placeholder:text-muted-foreground focus:border-ring focus:ring-2 focus:ring-ring/40 focus:outline-none"
                            placeholder="Thanks for reaching out — we'll be right with you."
                        />
                        <InputError
                            :message="editForm.errors.greeting_message"
                        />
                    </div>

                    <MemberPicker
                        v-model="editForm.member_ids"
                        :members="members"
                        label="Inbox members"
                        name="edit-inbox-member"
                    />
                    <InputError :message="editForm.errors.member_ids" />

                    <template
                        v-if="editing?.is_web_widget && editing.web_widget"
                    >
                        <div
                            class="space-y-3 rounded-xl border border-border-weak bg-surface-1 p-3.5"
                        >
                            <h3
                                class="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                <RefreshCw
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                                Website widget settings
                            </h3>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="grid gap-1.5">
                                    <Label for="edit-widget-url">
                                        Website URL
                                    </Label>
                                    <Input
                                        id="edit-widget-url"
                                        v-model="editForm.website_url"
                                        type="url"
                                        autocomplete="off"
                                        placeholder="https://example.com"
                                    />
                                    <InputError
                                        :message="editForm.errors.website_url"
                                    />
                                </div>

                                <div class="grid gap-1.5">
                                    <Label for="edit-widget-color">
                                        Widget color
                                    </Label>
                                    <div class="flex items-center gap-2">
                                        <input
                                            type="color"
                                            :value="editForm.widget_color"
                                            aria-label="Pick widget color"
                                            class="h-9 w-12 shrink-0 cursor-pointer rounded-md border border-input bg-transparent p-1"
                                            @input="setWidgetColor"
                                        />
                                        <Input
                                            id="edit-widget-color"
                                            v-model="editForm.widget_color"
                                            autocomplete="off"
                                            placeholder="#2867E4"
                                            class="font-mono"
                                        />
                                    </div>
                                    <InputError
                                        :message="editForm.errors.widget_color"
                                    />
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="grid gap-1.5">
                                    <Label for="edit-widget-title">
                                        Welcome title
                                    </Label>
                                    <Input
                                        id="edit-widget-title"
                                        v-model="editForm.welcome_title"
                                        autocomplete="off"
                                    />
                                    <InputError
                                        :message="editForm.errors.welcome_title"
                                    />
                                </div>
                                <div class="grid gap-1.5">
                                    <Label for="edit-widget-tagline">
                                        Welcome tagline
                                    </Label>
                                    <Input
                                        id="edit-widget-tagline"
                                        v-model="editForm.welcome_tagline"
                                        autocomplete="off"
                                    />
                                    <InputError
                                        :message="
                                            editForm.errors.welcome_tagline
                                        "
                                    />
                                </div>
                            </div>

                            <div class="grid gap-1.5 sm:max-w-xs">
                                <Label for="edit-widget-reply-time">
                                    Reply time
                                </Label>
                                <Select v-model="editForm.reply_time">
                                    <SelectTrigger
                                        id="edit-widget-reply-time"
                                        class="w-full"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="option in replyTimes"
                                            :key="option.value"
                                            :value="option.value"
                                        >
                                            {{ option.label }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError
                                    :message="editForm.errors.reply_time"
                                />
                            </div>

                            <div class="grid gap-2.5 sm:grid-cols-2">
                                <ToggleCheckbox
                                    id="edit-widget-pre-chat"
                                    v-model="editForm.pre_chat_form_enabled"
                                    label="Pre-chat form"
                                    description="Ask visitors for their name and email before chatting."
                                />
                                <ToggleCheckbox
                                    id="edit-widget-require-email"
                                    v-model="editForm.require_email"
                                    label="Require email"
                                    description="Email must be filled in on the pre-chat form."
                                />
                            </div>
                        </div>
                    </template>

                    <DialogFooter
                        class="sticky bottom-0 border-t border-border-weak bg-background pt-3"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            @click="editOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="editProcessing">
                            Save inbox
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AdminSettingsShell>
</template>
