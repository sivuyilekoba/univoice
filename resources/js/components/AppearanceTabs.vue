<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';

const { appearance, resolvedAppearance, updateAppearance } = useAppearance();

const tabs = [
    { value: 'light', Icon: Sun, label: 'Light' },
    { value: 'dark', Icon: Moon, label: 'Dark' },
    { value: 'system', Icon: Monitor, label: 'System' },
] as const;
</script>

<template>
    <div
        class="inline-flex gap-1 rounded-lg border border-border-weak bg-muted p-1"
        role="group"
        aria-label="Theme"
    >
        <button
            v-for="{ value, Icon, label } in tabs"
            :key="value"
            type="button"
            :aria-pressed="appearance === value"
            class="flex items-center gap-1.5 rounded-md px-3.5 py-1.5 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none motion-reduce:transition-none"
            :class="
                appearance === value
                    ? 'bg-surface-2 text-foreground shadow-xs dark:bg-primary/25'
                    : 'text-muted-foreground hover:bg-surface-2/60 hover:text-foreground'
            "
            @click="updateAppearance(value)"
        >
            <component :is="Icon" class="size-4" aria-hidden="true" />
            <span>{{ label }}</span>
            <span
                v-if="value === 'system'"
                class="hidden text-[11px] font-normal text-muted-foreground sm:inline"
            >
                ({{ resolvedAppearance === 'dark' ? 'Dark' : 'Light' }})
            </span>
        </button>
    </div>
</template>
