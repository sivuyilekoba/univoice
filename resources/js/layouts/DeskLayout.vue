<script setup lang="ts">
import { Toaster } from '@/components/ui/sonner';
</script>

<template>
    <div class="flex h-dvh w-full flex-col overflow-hidden bg-background">
        <a
            href="#desk-list"
            class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-primary focus:px-3 focus:py-2 focus:text-primary-foreground"
        >
            Skip to conversations
        </a>
        <slot />
        <Toaster />
    </div>
</template>
