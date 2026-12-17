<script setup lang="ts">
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

type ShortcutGroup = {
    title: string;
    shortcuts: { keys: string; label: string }[];
};

const groups: ShortcutGroup[] = [
    {
        title: 'General',
        shortcuts: [
            { keys: '?', label: 'Open keyboard shortcuts' },
            {
                keys: 'Esc',
                label: 'Close dialogs, menus and suggestions',
            },
        ],
    },
    {
        title: 'Conversations',
        shortcuts: [
            { keys: 'J', label: 'Open the next conversation' },
            { keys: 'K', label: 'Open the previous conversation' },
            { keys: 'C', label: 'Focus the reply composer' },
        ],
    },
    {
        title: 'Composer',
        shortcuts: [
            { keys: 'Enter', label: 'Send the reply' },
            { keys: 'Shift + Enter', label: 'Insert a new line' },
            { keys: '/', label: 'Search canned responses' },
            { keys: '↑ or ↓', label: 'Move through canned responses' },
            { keys: 'Tab or Enter', label: 'Insert the highlighted response' },
            { keys: 'Esc', label: 'Dismiss canned responses' },
        ],
    },
];
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[85dvh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Keyboard shortcuts</DialogTitle>
                <DialogDescription>
                    Work through the inbox without leaving the keyboard.
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4 sm:grid-cols-2">
                <section
                    v-for="group in groups"
                    :key="group.title"
                    class="space-y-2"
                    :class="{ 'sm:col-span-2': group.title === 'Composer' }"
                    :aria-labelledby="`shortcuts-${group.title.toLowerCase()}`"
                >
                    <h3
                        :id="`shortcuts-${group.title.toLowerCase()}`"
                        class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                    >
                        {{ group.title }}
                    </h3>
                    <dl class="space-y-1.5">
                        <div
                            v-for="shortcut in group.shortcuts"
                            :key="`${group.title}-${shortcut.label}`"
                            class="flex items-center justify-between gap-3 text-sm"
                        >
                            <dt class="min-w-0 text-foreground">
                                {{ shortcut.label }}
                            </dt>
                            <dd class="shrink-0">
                                <kbd
                                    class="inline-flex items-center rounded-md border border-border-weak bg-surface-1 px-1.5 py-0.5 font-sans text-[11px] font-medium text-muted-foreground"
                                >
                                    {{ shortcut.keys }}
                                </kbd>
                            </dd>
                        </div>
                    </dl>
                </section>
            </div>
        </DialogContent>
    </Dialog>
</template>
