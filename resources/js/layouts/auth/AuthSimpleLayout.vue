<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const name = usePage().props.name;
</script>

<template>
    <div
        class="grid min-h-svh bg-background lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]"
    >
        <!-- Brand panel: decorative glows only, no motion. -->
        <aside
            class="relative isolate hidden flex-col justify-between overflow-hidden bg-sidebar p-10 text-sidebar-foreground lg:flex"
        >
            <div
                class="pointer-events-none absolute -top-32 -right-24 size-[30rem] rounded-full opacity-35 blur-3xl"
                style="
                    background: radial-gradient(
                        circle,
                        var(--sidebar-primary),
                        transparent 68%
                    );
                "
                aria-hidden="true"
            ></div>
            <div
                class="pointer-events-none absolute -bottom-40 -left-24 size-[26rem] rounded-full opacity-25 blur-3xl"
                style="
                    background: radial-gradient(
                        circle,
                        var(--widget-color),
                        transparent 70%
                    );
                "
                aria-hidden="true"
            ></div>

            <Link
                :href="home()"
                class="relative flex items-center gap-3 font-semibold"
            >
                <span
                    class="flex size-9 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground"
                >
                    <AppLogoIcon class="size-5" />
                </span>
                <span class="flex flex-col leading-tight">
                    <span class="text-sm">{{ name }}</span>
                    <span
                        class="text-[11px] font-medium tracking-wide text-sidebar-foreground/70 uppercase"
                    >
                        Support desk
                    </span>
                </span>
            </Link>

            <div class="relative max-w-md space-y-5">
                <p
                    class="text-[11px] font-semibold tracking-[0.18em] text-sidebar-primary uppercase"
                >
                    Omnichannel inbox
                </p>
                <h2 class="text-3xl leading-tight font-semibold text-balance">
                    Every customer conversation, in one calm place.
                </h2>
                <p class="text-sm leading-relaxed text-sidebar-foreground/75">
                    One shared inbox for the website widget and everything that
                    comes next. Assign, label and resolve without losing the
                    thread.
                </p>
            </div>

            <ul class="relative flex flex-wrap gap-2 text-xs">
                <li
                    v-for="item in [
                        'Live chat widget',
                        'Shared inbox',
                        'Private notes',
                    ]"
                    :key="item"
                    class="rounded-full border border-sidebar-border/70 bg-sidebar-accent/40 px-3 py-1 font-medium text-sidebar-foreground/85"
                >
                    {{ item }}
                </li>
            </ul>
        </aside>

        <main
            class="flex min-h-svh flex-col bg-background px-6 py-8 sm:px-10 lg:py-10"
        >
            <div class="flex items-center justify-between gap-3">
                <Link
                    :href="home()"
                    class="flex items-center gap-2.5 font-semibold lg:hidden"
                >
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-primary text-primary-foreground"
                    >
                        <AppLogoIcon class="size-4.5" />
                    </span>
                    <span class="text-sm">{{ name }}</span>
                </Link>
                <ThemeToggle class="ml-auto" />
            </div>

            <div
                class="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center gap-8 py-10"
            >
                <header class="space-y-2">
                    <h1 class="text-2xl font-semibold text-balance sm:text-3xl">
                        {{ title }}
                    </h1>
                    <p class="text-sm leading-relaxed text-muted-foreground">
                        {{ description }}
                    </p>
                </header>

                <slot />
            </div>

            <p class="text-xs text-muted-foreground">
                {{ name }} · Built for support teams
            </p>
        </main>
    </div>
</template>
