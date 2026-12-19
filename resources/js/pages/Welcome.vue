<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Globe,
    Inbox,
    Mail,
    MessageSquareText,
    Tags,
} from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import ChannelBrandIcon from '@/components/ChannelBrandIcon.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { home, inbox, login, register } from '@/routes';

const channels = [
    {
        name: 'Website widget',
        description:
            'Live chat on your site with a pre-chat form and session resume.',
        icon: Globe,
        brand: null,
        status: 'Live now',
        live: true,
    },
    {
        name: 'Email',
        description:
            'Threaded email replies land in the same queue as every other channel.',
        icon: Mail,
        brand: null,
        status: 'Coming soon',
        live: false,
    },
    {
        name: 'WhatsApp',
        description:
            'Cloud API conversations with the 24-hour service window handled for you.',
        icon: null,
        brand: 'whatsapp' as const,
        status: 'Coming soon',
        live: false,
    },
    {
        name: 'Facebook Messenger',
        description:
            'Page messages and Instagram DMs routed to the same agents and labels.',
        icon: null,
        brand: 'messenger' as const,
        status: 'Coming soon',
        live: false,
    },
];

const features = [
    {
        title: 'One shared inbox',
        description:
            'Every conversation lands in a single queue your team can triage, assign and resolve without forwarding anything.',
        icon: Inbox,
    },
    {
        title: 'Live website widget',
        description:
            'A lightweight chat bubble your visitors can open without leaving the page. No build step, no cookies to fight.',
        icon: MessageSquareText,
    },
    {
        title: 'Notes and labels',
        description:
            'Private notes stay internal, labels group related requests, and canned responses keep replies consistent.',
        icon: Tags,
    },
];
</script>

<template>
    <div class="min-h-svh overflow-x-clip bg-background text-foreground">
        <Head title="Welcome" />

        <header
            class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-6 py-6"
        >
            <Link :href="home()" class="flex items-center gap-2.5">
                <span
                    class="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground"
                >
                    <AppLogoIcon class="size-5" />
                </span>
                <span class="flex flex-col leading-tight">
                    <span class="text-sm font-semibold">
                        {{ $page.props.name }}
                    </span>
                    <span
                        class="text-[11px] font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Support desk
                    </span>
                </span>
            </Link>

            <nav class="flex items-center gap-2 text-sm">
                <ThemeToggle />
                <template v-if="$page.props.auth.user">
                    <Link
                        :href="inbox()"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-4 py-2 font-medium text-primary-foreground hover:bg-primary/90"
                    >
                        Open inbox
                        <ArrowRight class="size-4" aria-hidden="true" />
                    </Link>
                </template>
                <template v-else>
                    <Link
                        :href="login()"
                        class="rounded-lg px-3 py-2 font-medium text-muted-foreground hover:bg-accent hover:text-accent-foreground"
                    >
                        Log in
                    </Link>
                    <Link
                        :href="register()"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-4 py-2 font-medium text-primary-foreground hover:bg-primary/90"
                    >
                        Get started
                        <ArrowRight class="size-4" aria-hidden="true" />
                    </Link>
                </template>
            </nav>
        </header>

        <main class="mx-auto w-full max-w-6xl px-6 pb-20">
            <section
                class="grid items-center gap-12 py-12 lg:grid-cols-2 lg:py-20"
            >
                <div class="space-y-6">
                    <p
                        class="text-[11px] font-semibold tracking-[0.18em] text-primary uppercase"
                    >
                        Conversations, minus the chaos
                    </p>
                    <h1
                        class="text-4xl leading-[1.05] font-semibold text-balance sm:text-5xl"
                    >
                        Support that feels human.
                    </h1>
                    <p
                        class="max-w-md text-base leading-relaxed text-muted-foreground"
                    >
                        {{ $page.props.name }} keeps every customer message,
                        reply and internal note in one calm workspace — so your
                        team can answer faster and nobody drops a thread.
                        Website chat today, with email, WhatsApp and Facebook
                        Messenger on the way.
                    </p>
                    <div class="flex flex-wrap items-center gap-3">
                        <Link
                            :href="$page.props.auth.user ? inbox() : login()"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                        >
                            {{
                                $page.props.auth.user ? 'Open inbox' : 'Sign in'
                            }}
                            <ArrowRight class="size-4" aria-hidden="true" />
                        </Link>
                        <a
                            href="#features"
                            class="rounded-lg border border-border px-5 py-2.5 text-sm font-medium hover:bg-accent hover:text-accent-foreground"
                        >
                            See what's inside
                        </a>
                    </div>
                </div>

                <!-- Static preview of the desk, styled with the same tokens. -->
                <div class="relative">
                    <div
                        class="pointer-events-none absolute -inset-6 -z-10 rounded-[2rem] opacity-40 blur-3xl"
                        style="
                            background: radial-gradient(
                                circle,
                                var(--accent),
                                transparent 70%
                            );
                        "
                        aria-hidden="true"
                    ></div>
                    <div
                        class="overflow-hidden rounded-2xl border border-border bg-surface-1 shadow-sm"
                        role="img"
                        aria-label="Preview of a shared support inbox"
                    >
                        <div
                            class="flex items-center justify-between border-b border-border-weak bg-surface-2 px-4 py-3"
                        >
                            <div class="flex items-center gap-2">
                                <span class="size-2 rounded-full bg-primary" />
                                <span class="text-sm font-semibold">Inbox</span>
                            </div>
                            <span
                                class="rounded-full bg-primary/10 px-2 py-0.5 text-[11px] font-medium text-primary"
                            >
                                3 open
                            </span>
                        </div>
                        <ul class="divide-y divide-border-weak">
                            <li
                                v-for="row in [
                                    {
                                        name: 'Grace W.',
                                        text: 'I was charged twice this month.',
                                        unread: 2,
                                        label: 'billing',
                                    },
                                    {
                                        name: 'Brian O.',
                                        text: 'Do you support annual billing?',
                                        unread: 1,
                                        label: 'sales',
                                    },
                                    {
                                        name: 'Aisha K.',
                                        text: 'The widget works, thank you!',
                                        unread: 0,
                                        label: 'bug',
                                    },
                                ]"
                                :key="row.name"
                                class="flex items-start gap-3 px-4 py-3"
                            >
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-[11px] font-semibold text-primary"
                                >
                                    {{ row.name.slice(0, 2) }}
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="flex items-baseline justify-between gap-2"
                                    >
                                        <span
                                            class="truncate text-sm font-medium"
                                        >
                                            {{ row.name }}
                                        </span>
                                        <span
                                            v-if="row.unread"
                                            class="rounded-full bg-primary px-1.5 text-[11px] font-semibold text-primary-foreground tabular-nums"
                                        >
                                            {{ row.unread }}
                                        </span>
                                    </span>
                                    <span
                                        class="mt-0.5 flex items-center gap-2"
                                    >
                                        <span
                                            class="truncate text-xs text-muted-foreground"
                                        >
                                            {{ row.text }}
                                        </span>
                                    </span>
                                </span>
                                <span
                                    class="shrink-0 rounded-full border border-border px-1.5 text-[10px] text-muted-foreground"
                                >
                                    {{ row.label }}
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            <section class="border-y border-border-weak py-10">
                <div
                    class="grid gap-8 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)] lg:items-start"
                >
                    <div class="space-y-3">
                        <p
                            class="text-[11px] font-semibold tracking-[0.18em] text-primary uppercase"
                        >
                            Channels
                        </p>
                        <h2
                            class="text-2xl font-semibold text-balance sm:text-3xl"
                        >
                            Meet customers where they already are.
                        </h2>
                        <p
                            class="text-sm leading-relaxed text-muted-foreground"
                        >
                            Start with the website widget today. Email, WhatsApp
                            and Facebook Messenger plug into the same inbox,
                            assignment rules and reply flow as they ship.
                        </p>
                    </div>

                    <ul class="grid gap-3 sm:grid-cols-2">
                        <li
                            v-for="channel in channels"
                            :key="channel.name"
                            class="flex items-start gap-3 rounded-xl border border-border-weak bg-surface-2 p-4"
                        >
                            <span
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg border border-border-weak bg-background text-primary"
                                aria-hidden="true"
                            >
                                <component
                                    :is="channel.icon"
                                    v-if="channel.icon"
                                    class="size-4.5"
                                />
                                <ChannelBrandIcon
                                    v-else-if="channel.brand"
                                    :name="channel.brand"
                                    class="size-4.5"
                                />
                            </span>
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-semibold">
                                        {{ channel.name }}
                                    </h3>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-semibold tracking-wide uppercase"
                                        :class="
                                            channel.live
                                                ? 'bg-primary/10 text-primary'
                                                : 'bg-muted text-muted-foreground'
                                        "
                                    >
                                        {{ channel.status }}
                                    </span>
                                </div>
                                <p
                                    class="text-xs leading-relaxed text-muted-foreground"
                                >
                                    {{ channel.description }}
                                </p>
                            </div>
                        </li>
                    </ul>
                </div>
            </section>

            <section id="features" class="scroll-mt-8 py-8">
                <div class="grid gap-4 sm:grid-cols-3">
                    <article
                        v-for="feature in features"
                        :key="feature.title"
                        class="rounded-xl border border-border-weak bg-surface-2 p-5"
                    >
                        <span
                            class="flex size-9 items-center justify-center rounded-lg bg-accent text-accent-foreground"
                        >
                            <component :is="feature.icon" class="size-4.5" />
                        </span>
                        <h2 class="mt-4 text-sm font-semibold">
                            {{ feature.title }}
                        </h2>
                        <p
                            class="mt-1.5 text-sm leading-relaxed text-muted-foreground"
                        >
                            {{ feature.description }}
                        </p>
                    </article>
                </div>
            </section>
        </main>

        <footer class="border-t border-border-weak">
            <div
                class="mx-auto flex w-full max-w-6xl flex-col gap-2 px-6 py-6 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between"
            >
                <p>{{ $page.props.name }} · Support desk</p>
                <Link :href="login()" class="hover:text-foreground">
                    Agent sign in
                </Link>
            </div>
        </footer>
    </div>
</template>
