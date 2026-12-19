<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Check,
    ChevronDown,
    Info,
    ShieldCheck,
    Sparkles,
    Tag,
    UserRound,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ConversationAiSummaryDialog from '@/components/desk/ConversationAiSummaryDialog.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    contactInitials,
    conversationStatusDotClass,
    conversationStatusLabels,
} from '@/lib/desk';
import {
    assignee as assigneeRoute,
    labels as labelsRoute,
    status as statusRoute,
} from '@/routes/conversations';
import type {
    ConversationLabel,
    ConversationStatusValue,
    ConversationThreadData,
    MemberOption,
    TeamOption,
} from '@/types';

const props = defineProps<{
    thread: ConversationThreadData;
    members: MemberOption[];
    teams: TeamOption[];
    labels: ConversationLabel[];
    currentUserId: number | null;
    showContactButton?: boolean;
    aiConfigured?: boolean;
}>();

const summaryOpen = ref(false);

const emit = defineEmits<{
    back: [];
    toggleContact: [];
}>();

const statuses: ConversationStatusValue[] = [
    'open',
    'pending',
    'resolved',
    'snoozed',
];

const contactName = computed(() => props.thread.contact.name ?? 'Visitor');

const contactMeta = computed(
    () => props.thread.contact.email ?? props.thread.contact.phone_number,
);

const selectedLabelIds = computed(
    () => new Set(props.thread.labels.map((label) => label.id)),
);

const assigneeLabel = computed(
    () => props.thread.assignee?.name ?? 'Unassigned',
);

type PatchPayload = Record<
    string,
    string | number | boolean | null | undefined | number[]
>;

function patch(url: string, payload: PatchPayload): void {
    router.patch(url, payload, {
        preserveScroll: true,
        preserveState: true,
    });
}

function updateStatus(value: ConversationStatusValue): void {
    if (value === props.thread.status) {
        return;
    }

    patch(statusRoute.url(props.thread.id), { status: value });
}

function updateAssignee(userId: number | null): void {
    if (userId === (props.thread.assignee?.id ?? null)) {
        return;
    }

    patch(assigneeRoute.url(props.thread.id), { assignee_id: userId });
}

function updateTeam(teamId: number | null): void {
    if (teamId === (props.thread.team?.id ?? null)) {
        return;
    }

    patch(assigneeRoute.url(props.thread.id), { team_id: teamId });
}

function toggleLabel(labelId: number): void {
    const next = new Set(selectedLabelIds.value);

    if (next.has(labelId)) {
        next.delete(labelId);
    } else {
        next.add(labelId);
    }

    patch(labelsRoute.url(props.thread.id), { labels: [...next] });
}
</script>

<template>
    <header
        class="flex shrink-0 flex-col gap-2 border-b border-border-weak bg-surface-2 px-3 py-2.5"
    >
        <div class="flex items-center gap-2.5">
            <Button
                variant="ghost"
                size="icon-sm"
                class="md:hidden"
                aria-label="Back to conversations"
                @click="emit('back')"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
            </Button>

            <span
                class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                aria-hidden="true"
            >
                {{ contactInitials(contactName) }}
            </span>

            <div class="min-w-0 flex-1">
                <div class="flex items-baseline gap-2">
                    <h2
                        class="min-w-0 truncate text-sm font-semibold text-foreground"
                        :title="contactName"
                    >
                        {{ contactName }}
                    </h2>
                    <span
                        class="shrink-0 text-[11px] text-muted-foreground tabular-nums"
                    >
                        #{{ thread.display_id }}
                    </span>
                </div>
                <p
                    class="truncate text-[11px] text-muted-foreground"
                    :title="contactMeta ?? undefined"
                >
                    {{ thread.inbox.name }}
                    <template v-if="contactMeta"> · {{ contactMeta }}</template>
                </p>
            </div>

            <span
                v-if="thread.waiting_since"
                class="shrink-0 rounded-full bg-warning/10 px-2 py-0.5 text-[10px] font-medium text-warning"
            >
                Awaiting reply
            </span>

            <Button
                v-if="showContactButton"
                variant="ghost"
                size="icon-sm"
                class="shrink-0 text-muted-foreground xl:hidden"
                aria-label="Open contact details"
                @click="emit('toggleContact')"
            >
                <Info class="size-4" aria-hidden="true" />
            </Button>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="outline"
                        size="sm"
                        class="gap-1.5"
                        aria-label="Change conversation status"
                    >
                        <span
                            class="size-1.5 rounded-full"
                            :class="conversationStatusDotClass[thread.status]"
                            aria-hidden="true"
                        />
                        {{ conversationStatusLabels[thread.status] }}
                        <ChevronDown class="size-3" aria-hidden="true" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-44">
                    <DropdownMenuLabel>Status</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        v-for="value in statuses"
                        :key="value"
                        class="cursor-pointer"
                        @select="updateStatus(value)"
                    >
                        <span
                            class="size-1.5 rounded-full"
                            :class="conversationStatusDotClass[value]"
                            aria-hidden="true"
                        />
                        {{ conversationStatusLabels[value] }}
                        <Check
                            v-if="value === thread.status"
                            class="ml-auto size-3.5"
                            aria-hidden="true"
                        />
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>

            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="outline"
                        size="sm"
                        class="gap-1.5"
                        aria-label="Change assignee"
                    >
                        <UserRound class="size-3.5" aria-hidden="true" />
                        <span class="max-w-32 truncate">
                            {{ assigneeLabel }}
                        </span>
                        <ChevronDown class="size-3" aria-hidden="true" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-52">
                    <DropdownMenuLabel>Assignee</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        class="cursor-pointer"
                        @select="updateAssignee(null)"
                    >
                        Unassigned
                        <Check
                            v-if="!thread.assignee"
                            class="ml-auto size-3.5"
                            aria-hidden="true"
                        />
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        v-if="
                            currentUserId !== null &&
                            currentUserId !== thread.assignee?.id
                        "
                        class="cursor-pointer"
                        @select="updateAssignee(currentUserId)"
                    >
                        Assign to me
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        v-for="member in members"
                        :key="member.id"
                        class="cursor-pointer"
                        @select="updateAssignee(member.id)"
                    >
                        <span class="min-w-0 flex-1 truncate">
                            {{ member.name }}
                        </span>
                        <span
                            v-if="member.role === 'administrator'"
                            class="text-[10px] text-muted-foreground"
                        >
                            Admin
                        </span>
                        <Check
                            v-if="member.id === thread.assignee?.id"
                            class="size-3.5"
                            aria-hidden="true"
                        />
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>

            <DropdownMenu v-if="teams.length > 0">
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="outline"
                        size="sm"
                        class="gap-1.5"
                        aria-label="Change team"
                    >
                        <Users class="size-3.5" aria-hidden="true" />
                        <span class="max-w-32 truncate">
                            {{ thread.team?.name ?? 'No team' }}
                        </span>
                        <ChevronDown class="size-3" aria-hidden="true" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-52">
                    <DropdownMenuLabel>Team</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        class="cursor-pointer"
                        @select="updateTeam(null)"
                    >
                        No team
                        <Check
                            v-if="!thread.team"
                            class="ml-auto size-3.5"
                            aria-hidden="true"
                        />
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        v-for="team in teams"
                        :key="team.id"
                        class="cursor-pointer"
                        @select="updateTeam(team.id)"
                    >
                        <span class="min-w-0 flex-1 truncate">
                            {{ team.name }}
                        </span>
                        <Check
                            v-if="team.id === thread.team?.id"
                            class="size-3.5"
                            aria-hidden="true"
                        />
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>

            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="outline"
                        size="sm"
                        class="gap-1.5"
                        aria-label="Change labels"
                    >
                        <Tag class="size-3.5" aria-hidden="true" />
                        Labels
                        <span
                            v-if="thread.labels.length > 0"
                            class="rounded-full bg-primary/10 px-1.5 text-[10px] text-primary tabular-nums"
                        >
                            {{ thread.labels.length }}
                        </span>
                        <ChevronDown class="size-3" aria-hidden="true" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-56">
                    <DropdownMenuLabel>Labels</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <p
                        v-if="labels.length === 0"
                        class="px-2 py-1.5 text-xs text-muted-foreground"
                    >
                        No labels yet.
                    </p>
                    <DropdownMenuItem
                        v-for="label in labels"
                        :key="label.id"
                        class="cursor-pointer"
                        @select="toggleLabel(label.id)"
                    >
                        <span
                            class="size-2 shrink-0 rounded-full"
                            :style="{ backgroundColor: label.color }"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 flex-1 truncate">
                            {{ label.title }}
                        </span>
                        <Check
                            v-if="selectedLabelIds.has(label.id)"
                            class="size-3.5"
                            aria-hidden="true"
                        />
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>

            <Button
                v-if="aiConfigured"
                variant="outline"
                size="sm"
                class="gap-1.5"
                @click="summaryOpen = true"
            >
                <Sparkles class="size-3.5" aria-hidden="true" />
                Summarize
            </Button>

            <span
                v-if="thread.first_reply_created_at === null"
                class="hidden items-center gap-1 text-[11px] text-muted-foreground sm:flex"
            >
                <ShieldCheck class="size-3.5" aria-hidden="true" />
                No reply sent yet
            </span>
        </div>

        <ul
            v-if="thread.labels.length > 0"
            class="flex flex-wrap gap-1.5"
            aria-label="Conversation labels"
        >
            <li
                v-for="label in thread.labels"
                :key="label.id"
                class="inline-flex items-center gap-1 rounded-full border border-border-weak px-2 py-0.5 text-[11px] text-muted-foreground"
            >
                <span
                    class="size-1.5 rounded-full"
                    :style="{ backgroundColor: label.color }"
                    aria-hidden="true"
                />
                {{ label.title }}
            </li>
        </ul>

        <ConversationAiSummaryDialog
            v-model:open="summaryOpen"
            :conversation-id="thread.id"
        />
    </header>
</template>
