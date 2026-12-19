<script setup lang="ts">
import { Moon, Sun } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/composables/useAppearance';

const { resolvedAppearance, toggleAppearance } = useAppearance();
</script>

<template>
    <Button
        type="button"
        variant="ghost"
        size="icon-sm"
        class="shrink-0 text-muted-foreground hover:text-foreground"
        :title="
            resolvedAppearance === 'dark'
                ? 'Switch to light theme'
                : 'Switch to dark theme'
        "
        @click="toggleAppearance"
    >
        <Moon class="size-4 dark:hidden" aria-hidden="true" />
        <Sun class="hidden size-4 dark:block" aria-hidden="true" />
        <span class="sr-only dark:hidden">Switch to dark theme</span>
        <span class="sr-only hidden dark:inline">Switch to light theme</span>
    </Button>
</template>
