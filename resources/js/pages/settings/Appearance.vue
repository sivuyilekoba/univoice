<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { MonitorSmartphone } from '@lucide/vue';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Appearance settings',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Appearance settings" />

    <h1 class="sr-only">Appearance settings</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Appearance settings"
            description="Choose how Univoice looks on this device."
        />

        <section
            class="rounded-xl border border-border-weak bg-surface-2 p-5 shadow-xs"
            aria-labelledby="theme-setting-label"
        >
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0 flex-1 space-y-1">
                    <h2
                        id="theme-setting-label"
                        class="text-sm font-medium text-foreground"
                    >
                        Theme
                    </h2>
                    <p class="text-xs leading-relaxed text-muted-foreground">
                        System follows your device setting. Pick Light or Dark
                        to keep this browser on a theme.
                    </p>
                </div>

                <AppearanceTabs />
            </div>

            <p
                class="mt-4 flex items-center gap-1.5 text-[11px] text-muted-foreground"
            >
                <MonitorSmartphone
                    class="size-3.5 shrink-0"
                    aria-hidden="true"
                />
                Your choice is saved in this browser and applies to every tab.
            </p>
        </section>
    </div>
</template>
