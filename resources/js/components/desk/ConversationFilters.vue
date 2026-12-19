<script setup lang="ts">
import { ArrowUpDown } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type {
    ConversationStatusValue,
    InboxCounts,
    InboxFilters,
    InboxScope,
} from '@/types';

const props = defineProps<{
    filters: InboxFilters;
    counts: InboxCounts;
}>();

const emit = defineEmits<{
    update: [filters: Partial<InboxFilters>];
}>();

const scopes = computed<{ value: InboxScope; label: string; count: number }[]>(
    () => [
        { value: 'all', label: 'All', count: props.counts.all },
        { value: 'me', label: 'Mine', count: props.counts.me },
        {
            value: 'unassigned',
            label: 'Unassigned',
            count: props.counts.unassigned,
        },
    ],
);

const statusOptions = computed<
    { value: ConversationStatusValue | 'all'; label: string; count: number }[]
>(() => [
    { value: 'open', label: 'Open', count: props.counts.statuses.open },
    {
        value: 'pending',
        label: 'Pending',
        count: props.counts.statuses.pending,
    },
    {
        value: 'resolved',
        label: 'Resolved',
        count: props.counts.statuses.resolved,
    },
    {
        value: 'snoozed',
        label: 'Snoozed',
        count: props.counts.statuses.snoozed,
    },
    { value: 'all', label: 'All statuses', count: props.counts.all },
]);

function updateStatus(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    emit('update', { status: value as ConversationStatusValue | 'all' });
}

function toggleSort(): void {
    emit('update', {
        sort: props.filters.sort === 'latest' ? 'oldest' : 'latest',
    });
}
</script>

<template>
    <div class="flex flex-col gap-2 px-3 pb-3">
        <div
            class="flex items-center gap-1 rounded-lg bg-muted p-1"
            role="group"
            aria-label="Filter conversations by assignment"
        >
            <button
                v-for="scope in scopes"
                :key="scope.value"
                type="button"
                class="flex min-w-0 flex-1 items-center justify-center gap-1.5 rounded-md px-2 py-1.5 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                :class="
                    filters.scope === scope.value
                        ? 'bg-surface-2 text-foreground shadow-xs dark:bg-primary/25'
                        : 'text-muted-foreground hover:text-foreground'
                "
                :aria-pressed="filters.scope === scope.value"
                @click="emit('update', { scope: scope.value })"
            >
                <span class="truncate">{{ scope.label }}</span>
                <span
                    class="hidden rounded-full bg-foreground/10 px-1.5 text-[11px] tabular-nums sm:inline"
                    aria-hidden="true"
                >
                    {{ scope.count }}
                </span>
            </button>
        </div>

        <div class="flex items-center justify-between gap-2">
            <Select
                :model-value="filters.status"
                @update:model-value="updateStatus"
            >
                <SelectTrigger
                    size="sm"
                    class="w-[9.5rem]"
                    aria-label="Filter conversations by status"
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="option in statusOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                        <span class="text-muted-foreground tabular-nums">
                            ({{ option.count }})
                        </span>
                    </SelectItem>
                </SelectContent>
            </Select>

            <Button
                variant="ghost"
                size="sm"
                class="text-muted-foreground"
                :aria-pressed="filters.sort === 'oldest'"
                @click="toggleSort"
            >
                <ArrowUpDown class="size-3.5" aria-hidden="true" />
                {{ filters.sort === 'latest' ? 'Newest' : 'Oldest' }}
            </Button>
        </div>
    </div>
</template>
