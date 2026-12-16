<script setup lang="ts">
import { Checkbox } from '@/components/ui/checkbox';
import type { AdminMember } from '@/types';

withDefaults(
    defineProps<{
        members: AdminMember[];
        label?: string;
        name?: string;
    }>(),
    {
        label: 'Members',
        name: 'members',
    },
);

const selected = defineModel<number[]>({ required: true });

function toggle(memberId: number, checked: boolean): void {
    selected.value = checked
        ? [...selected.value, memberId]
        : selected.value.filter((id) => id !== memberId);
}
</script>

<template>
    <fieldset class="space-y-1.5">
        <legend class="text-sm leading-none font-medium">{{ label }}</legend>

        <div
            v-if="members.length > 0"
            class="grid gap-1.5 sm:grid-cols-2"
            :aria-label="label"
        >
            <label
                v-for="member in members"
                :key="member.id"
                :for="`${name}-${member.id}`"
                class="flex cursor-pointer items-center gap-2 rounded-lg border border-border-weak bg-surface-1 px-2.5 py-2 text-sm transition-colors hover:border-primary/30"
            >
                <Checkbox
                    :id="`${name}-${member.id}`"
                    :model-value="selected.includes(member.id)"
                    @update:model-value="toggle(member.id, $event === true)"
                />
                <span class="min-w-0 flex-1 truncate">
                    {{ member.name }}
                </span>
                <span class="shrink-0 text-[10px] text-muted-foreground">
                    {{ member.role === 'administrator' ? 'Admin' : 'Agent' }}
                </span>
            </label>
        </div>

        <p v-else class="text-xs text-muted-foreground">
            No members in this workspace yet.
        </p>
    </fieldset>
</template>
