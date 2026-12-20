<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    FileText,
    Globe,
    Inbox,
    KeyRound,
    Mail,
    ShieldCheck,
    Sparkles,
    Tag,
    UserRound,
    Users,
} from '@lucide/vue';
import type { ComponentPublicInstance } from 'vue';
import { computed, ref } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import ChannelBrandIcon from '@/components/ChannelBrandIcon.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { home, inbox, login, register } from '@/routes';

type ShowcaseShot = {
    id: string;
    label: string;
    src: string;
    alt: string;
    width: number;
    height: number;
    caption: string;
};

const shots: ShowcaseShot[] = [
    {
        id: 'conversations',
        label: 'Conversations',
        src: '/univoice-display/inbox.png',
        alt: 'Univoice inbox with an open conversation and the Draft with AI dialog over it',
        width: 1911,
        height: 911,
        caption: 'Shared inbox with AI reply drafts',
    },
    {
        id: 'contacts',
        label: 'Contacts',
        src: '/univoice-display/contact-list.png',
        alt: 'Univoice contact profile showing email, phone, previous conversations and internal notes',
        width: 1914,
        height: 579,
        caption: 'Contact profiles with history and internal notes',
    },
    {
        id: 'ai',
        label: 'AI',
        src: '/univoice-display/AI-config.png',
        alt: 'Univoice AI settings showing a tested OpenRouter connection',
        width: 1915,
        height: 866,
        caption: 'AI settings on your own OpenRouter key',
    },
    {
        id: 'inboxes',
        label: 'Inboxes',
        src: '/univoice-display/widget-setup.png',
        alt: 'Univoice inbox settings showing website widget options and the embed script',
        width: 1906,
        height: 885,
        caption: 'Inbox and website widget settings',
    },
];

const activeShotIndex = ref(0);
const activeShot = computed(() => shots[activeShotIndex.value]);
const tabButtons = ref<HTMLButtonElement[]>([]);

const selectShot = (index: number): void => {
    activeShotIndex.value = index;
};

const setTabButton = (
    element: Element | ComponentPublicInstance | null,
    index: number,
): void => {
    if (element instanceof HTMLButtonElement) {
        tabButtons.value[index] = element;
    }
};

const onShotKeydown = (event: KeyboardEvent): void => {
    const lastIndex = shots.length - 1;
    let nextIndex = activeShotIndex.value;

    if (event.key === 'ArrowRight') {
        nextIndex =
            activeShotIndex.value === lastIndex ? 0 : activeShotIndex.value + 1;
    } else if (event.key === 'ArrowLeft') {
        nextIndex =
            activeShotIndex.value === 0 ? lastIndex : activeShotIndex.value - 1;
    } else if (event.key === 'Home') {
        nextIndex = 0;
    } else if (event.key === 'End') {
        nextIndex = lastIndex;
    } else {
        return;
    }

    event.preventDefault();
    selectShot(nextIndex);
    tabButtons.value[nextIndex]?.focus();
};

const stats = [
    { value: '1', label: 'shared inbox for every channel' },
    {
        value: '4',
        label: 'channels on the roadmap, starting with website chat',
    },
    { value: '2', label: 'AI shortcuts: thread summaries and reply drafts' },
    { value: '1', label: 'script tag to embed the live website widget' },
];

const aiFeatures = [
    {
        title: 'Summarize the thread',
        description:
            'Turn a long conversation into a short summary so any agent can catch up before replying.',
    },
    {
        title: 'Draft the next reply',
        description:
            'Generate a draft from the conversation, then review, edit and send it in your own voice.',
    },
    {
        title: 'Bring your own key',
        description:
            'Connect an encrypted OpenRouter key, test the connection and switch models whenever you like.',
    },
    {
        title: 'Private notes stay private',
        description:
            'Only the public thread is sent for AI requests; internal notes never leave the desk.',
    },
];

const channels = [
    {
        name: 'Website widget',
        description:
            'A chat widget that matches your brand, with a pre-chat form, session resume and one script tag to install.',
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
        title: 'Shared inbox',
        description:
            'Triage, assign and resolve conversations from one queue with open, pending and resolved states.',
        icon: Inbox,
    },
    {
        title: 'Contacts',
        description:
            'Emails, phone numbers, conversation history and internal notes in one profile card.',
        icon: UserRound,
    },
    {
        title: 'Teams and members',
        description:
            'Group agents into teams, route conversations and manage roles from one settings area.',
        icon: Users,
    },
    {
        title: 'Labels and canned responses',
        description:
            'Group related requests with labels and answer common questions with saved responses.',
        icon: Tag,
    },
    {
        title: 'Private notes',
        description:
            'Keep internal context next to the thread. Notes are never shown to customers.',
        icon: FileText,
    },
    {
        title: 'AI summaries and drafts',
        description:
            'Summarize a thread or draft a reply in one click, powered by your own OpenRouter key.',
        icon: Sparkles,
    },
];
</script>

<template>
    <div class="min-h-svh overflow-x-clip bg-background text-foreground">
        <Head title="Welcome" />

        <header
            class="sticky top-0 z-40 border-b border-border-weak bg-background/85 backdrop-blur-md"
        >
            <div
                class="mx-auto flex w-full max-w-6xl items-center justify-between gap-3 px-6 py-3.5"
            >
                <Link :href="home()" class="flex shrink-0 items-center gap-2.5">
                    <span
                        class="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground"
                    >
                        <AppLogoIcon class="size-5" />
                    </span>
                    <span class="hidden flex-col leading-tight sm:flex">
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

                <nav
                    aria-label="Primary"
                    class="hidden items-center gap-1 text-sm md:flex"
                >
                    <a
                        href="#ai"
                        class="rounded-lg px-3 py-2 font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                    >
                        AI
                    </a>
                    <a
                        href="#channels"
                        class="rounded-lg px-3 py-2 font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                    >
                        Channels
                    </a>
                    <a
                        href="#features"
                        class="rounded-lg px-3 py-2 font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                    >
                        Features
                    </a>
                </nav>

                <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                    <ThemeToggle />
                    <template v-if="$page.props.auth.user">
                        <Button as-child size="sm">
                            <Link :href="inbox()">
                                Open inbox
                                <ArrowRight aria-hidden="true" />
                            </Link>
                        </Button>
                    </template>
                    <template v-else>
                        <Button variant="ghost" size="sm" as-child>
                            <Link :href="login()">Log in</Link>
                        </Button>
                        <Button size="sm" as-child>
                            <Link :href="register()">
                                Get started
                                <ArrowRight aria-hidden="true" />
                            </Link>
                        </Button>
                    </template>
                </div>
            </div>
        </header>

        <main>
            <section class="relative isolate overflow-hidden">
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute inset-0 -z-10"
                >
                    <div
                        class="absolute inset-x-0 top-0 h-[36rem] opacity-70"
                        style="
                            background-image: radial-gradient(
                                60% 55% at 50% 0%,
                                var(--accent),
                                transparent 70%
                            );
                        "
                    ></div>
                    <div
                        class="absolute inset-x-0 top-0 h-[32rem] opacity-60"
                        style="
                            background-image:
                                linear-gradient(
                                    to right,
                                    var(--border-weak) 1px,
                                    transparent 1px
                                ),
                                linear-gradient(
                                    to bottom,
                                    var(--border-weak) 1px,
                                    transparent 1px
                                );
                            background-size: 56px 56px;
                            mask-image: radial-gradient(
                                60% 60% at 50% 0%,
                                black,
                                transparent 75%
                            );
                        "
                    ></div>
                </div>

                <div
                    class="mx-auto w-full max-w-6xl px-6 pt-16 pb-12 sm:pt-24 sm:pb-16"
                >
                    <div class="mx-auto max-w-3xl text-center">
                        <Badge
                            variant="outline"
                            class="gap-1.5 border-border-weak bg-card/70 px-3 py-1 text-xs text-muted-foreground backdrop-blur-sm"
                        >
                            <Sparkles class="text-primary" aria-hidden="true" />
                            AI summaries and reply drafts built in
                        </Badge>

                        <h1
                            class="mt-6 text-4xl leading-[1.05] font-semibold tracking-tight text-balance sm:text-6xl lg:text-7xl"
                        >
                            The modern customer support tool for your business
                        </h1>
                        <p
                            class="mx-auto mt-6 max-w-2xl text-base leading-relaxed text-pretty text-muted-foreground sm:text-lg"
                        >
                            Your shared inbox, live website widget and AI
                            copilot in one place. Easy to set up, and shaped
                            around how your team works.
                        </p>

                        <div
                            class="mt-8 flex flex-wrap items-center justify-center gap-3"
                        >
                            <Button as-child size="lg" class="h-11 px-6">
                                <Link
                                    :href="
                                        $page.props.auth.user
                                            ? inbox()
                                            : register()
                                    "
                                >
                                    {{
                                        $page.props.auth.user
                                            ? 'Open inbox'
                                            : 'Get started free'
                                    }}
                                    <ArrowRight aria-hidden="true" />
                                </Link>
                            </Button>
                            <Button
                                variant="outline"
                                size="lg"
                                as-child
                                class="h-11 bg-card/70 px-6 backdrop-blur-sm"
                            >
                                <a href="#features">See what's inside</a>
                            </Button>
                        </div>

                        <ul
                            class="mt-10 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm text-muted-foreground"
                        >
                            <li class="inline-flex items-center gap-1.5">
                                <Globe
                                    class="size-4 text-primary"
                                    aria-hidden="true"
                                />
                                Website widget live today
                            </li>
                            <li class="inline-flex items-center gap-1.5">
                                <KeyRound
                                    class="size-4 text-primary"
                                    aria-hidden="true"
                                />
                                AI on your own OpenRouter key
                            </li>
                            <li class="inline-flex items-center gap-1.5">
                                <ShieldCheck
                                    class="size-4 text-primary"
                                    aria-hidden="true"
                                />
                                Private notes stay private
                            </li>
                        </ul>
                    </div>

                    <div class="relative mx-auto mt-14 max-w-5xl sm:mt-20">
                        <div
                            aria-hidden="true"
                            class="pointer-events-none absolute -inset-x-8 -top-8 -bottom-10 -z-10 hidden rounded-[2.5rem] opacity-50 blur-3xl sm:block"
                            style="
                                background: radial-gradient(
                                    circle at center,
                                    var(--accent),
                                    transparent 70%
                                );
                            "
                        ></div>

                        <div
                            class="overflow-hidden rounded-2xl border border-border bg-card shadow-2xl shadow-primary/10"
                        >
                            <div
                                class="flex items-center gap-2 border-b border-border-weak bg-surface-1 px-4 py-3"
                            >
                                <span class="flex gap-1.5" aria-hidden="true">
                                    <span
                                        class="size-2.5 rounded-full bg-destructive/60"
                                    ></span>
                                    <span
                                        class="size-2.5 rounded-full bg-warning/70"
                                    ></span>
                                    <span
                                        class="size-2.5 rounded-full bg-success/70"
                                    ></span>
                                </span>
                                <span
                                    class="mx-auto hidden max-w-64 flex-1 truncate rounded-md bg-background/80 px-3 py-1 text-center text-[11px] font-medium text-muted-foreground sm:block"
                                >
                                    {{ $page.props.name }} · Support desk
                                </span>
                                <span
                                    class="ml-auto text-[11px] text-muted-foreground sm:hidden"
                                >
                                    {{ activeShot.caption }}
                                </span>
                            </div>

                            <div
                                v-for="(shot, index) in shots"
                                v-show="activeShotIndex === index"
                                :id="`shot-panel-${shot.id}`"
                                :key="shot.id"
                                :data-active="
                                    activeShotIndex === index ? 'true' : 'false'
                                "
                                role="tabpanel"
                                :aria-labelledby="`shot-tab-${shot.id}`"
                                tabindex="0"
                                class="shot-panel relative aspect-[1911/911] w-full bg-surface-1"
                            >
                                <img
                                    :src="shot.src"
                                    :alt="shot.alt"
                                    :width="shot.width"
                                    :height="shot.height"
                                    :loading="index === 0 ? 'eager' : 'lazy'"
                                    decoding="async"
                                    class="absolute inset-0 size-full object-contain object-top"
                                />
                            </div>
                        </div>

                        <div class="mt-5 flex justify-center">
                            <div
                                role="tablist"
                                aria-label="Product screenshots"
                                class="flex max-w-full [scrollbar-width:none] gap-1 overflow-x-auto rounded-xl border border-border-weak bg-surface-1 p-1 [&::-webkit-scrollbar]:hidden"
                            >
                                <button
                                    v-for="(shot, index) in shots"
                                    :id="`shot-tab-${shot.id}`"
                                    :key="shot.id"
                                    :ref="
                                        (element) =>
                                            setTabButton(element, index)
                                    "
                                    type="button"
                                    role="tab"
                                    :aria-selected="activeShotIndex === index"
                                    :aria-controls="`shot-panel-${shot.id}`"
                                    :tabindex="
                                        activeShotIndex === index ? 0 : -1
                                    "
                                    class="shrink-0 rounded-lg px-3.5 py-1.5 text-sm font-medium whitespace-nowrap transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    :class="
                                        activeShotIndex === index
                                            ? 'bg-card text-foreground shadow-sm'
                                            : 'text-muted-foreground hover:text-foreground'
                                    "
                                    @click="selectShot(index)"
                                    @keydown="onShotKeydown"
                                >
                                    {{ shot.label }}
                                </button>
                            </div>
                        </div>
                        <p
                            class="mt-3 text-center text-xs text-muted-foreground"
                        >
                            {{ activeShot.caption }}
                        </p>
                    </div>
                </div>
            </section>

            <section
                aria-labelledby="stats-heading"
                class="border-y border-border-weak bg-surface-1/60"
            >
                <div class="mx-auto w-full max-w-6xl px-6 py-12">
                    <h2
                        id="stats-heading"
                        class="text-center text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase"
                    >
                        Built for teams that live in their inbox
                    </h2>
                    <dl
                        class="mt-8 grid grid-cols-2 gap-x-6 gap-y-8 text-center sm:grid-cols-4"
                    >
                        <div
                            v-for="stat in stats"
                            :key="stat.label"
                            class="flex flex-col-reverse gap-1"
                        >
                            <dt
                                class="text-sm leading-snug text-pretty text-muted-foreground"
                            >
                                {{ stat.label }}
                            </dt>
                            <dd
                                class="text-3xl font-semibold tracking-tight tabular-nums sm:text-4xl"
                            >
                                {{ stat.value }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section id="ai" class="scroll-mt-20 py-20 sm:py-24">
                <div class="mx-auto w-full max-w-6xl px-6">
                    <div class="grid items-center gap-12 lg:grid-cols-2">
                        <div class="space-y-6">
                            <p
                                class="text-xs font-semibold tracking-[0.18em] text-primary uppercase"
                            >
                                AI powered
                            </p>
                            <h2
                                class="text-3xl font-semibold tracking-tight text-balance sm:text-4xl"
                            >
                                Your AI copilot for customer support
                            </h2>
                            <p
                                class="text-base leading-relaxed text-pretty text-muted-foreground"
                            >
                                Summarize long threads and draft the next reply
                                without leaving the inbox. Connect your own
                                OpenRouter key once and
                                {{ $page.props.name }} handles the rest — with
                                private notes kept out of every AI request.
                            </p>
                            <ol class="space-y-5">
                                <li
                                    v-for="(item, index) in aiFeatures"
                                    :key="item.title"
                                    class="flex gap-4"
                                >
                                    <span
                                        class="mt-0.5 text-xs font-semibold text-primary tabular-nums"
                                    >
                                        {{ String(index + 1).padStart(2, '0') }}
                                    </span>
                                    <div class="space-y-1">
                                        <h3
                                            class="text-sm font-semibold sm:text-base"
                                        >
                                            {{ item.title }}
                                        </h3>
                                        <p
                                            class="text-sm leading-relaxed text-pretty text-muted-foreground"
                                        >
                                            {{ item.description }}
                                        </p>
                                    </div>
                                </li>
                            </ol>
                        </div>

                        <figure
                            class="reveal overflow-hidden rounded-2xl border border-border-weak bg-card shadow-lg shadow-primary/5"
                        >
                            <img
                                src="/univoice-display/AI-support-setup.png"
                                alt="Univoice AI settings screen with connection status and the OpenRouter API key field"
                                width="1907"
                                height="592"
                                loading="lazy"
                                decoding="async"
                                class="h-auto w-full"
                            />
                            <figcaption
                                class="border-t border-border-weak px-4 py-3 text-xs leading-relaxed text-muted-foreground"
                            >
                                Connect an AI provider once. Summaries and reply
                                drafts are available to every agent in the
                                workspace.
                            </figcaption>
                        </figure>
                    </div>
                </div>
            </section>

            <section
                id="channels"
                class="scroll-mt-20 border-t border-border-weak bg-surface-1/60 py-20 sm:py-24"
            >
                <div class="mx-auto w-full max-w-6xl px-6">
                    <div class="max-w-2xl space-y-4">
                        <p
                            class="text-xs font-semibold tracking-[0.18em] text-primary uppercase"
                        >
                            Omnichannel
                        </p>
                        <h2
                            class="text-3xl font-semibold tracking-tight text-balance sm:text-4xl"
                        >
                            Keep every conversation in one place
                        </h2>
                        <p
                            class="text-base leading-relaxed text-pretty text-muted-foreground"
                        >
                            Website, email, social and messaging, all threaded
                            into one shared inbox — the same queue, assignment
                            and reply flow for every channel.
                        </p>
                    </div>

                    <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <li
                            v-for="(channel, index) in channels"
                            :key="channel.name"
                            class="reveal flex flex-col gap-4 rounded-xl border border-border-weak bg-card p-5 transition-colors hover:border-border"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <span
                                    class="flex size-10 shrink-0 items-center justify-center rounded-lg border border-border-weak bg-surface-1 text-primary"
                                    aria-hidden="true"
                                >
                                    <component
                                        :is="channel.icon"
                                        v-if="channel.icon"
                                        class="size-5"
                                    />
                                    <ChannelBrandIcon
                                        v-else-if="channel.brand"
                                        :name="channel.brand"
                                        class="size-5"
                                    />
                                </span>
                                <Badge
                                    :variant="
                                        channel.live ? 'default' : 'secondary'
                                    "
                                >
                                    {{ channel.status }}
                                </Badge>
                            </div>
                            <div class="space-y-1.5">
                                <p
                                    class="text-[11px] font-semibold tracking-wide text-muted-foreground tabular-nums"
                                >
                                    {{ String(index + 1).padStart(2, '0') }}
                                </p>
                                <h3 class="text-base font-semibold">
                                    {{ channel.name }}
                                </h3>
                                <p
                                    class="text-sm leading-relaxed text-pretty text-muted-foreground"
                                >
                                    {{ channel.description }}
                                </p>
                            </div>
                        </li>
                    </ul>
                </div>
            </section>

            <section id="features" class="scroll-mt-20 py-20 sm:py-24">
                <div class="mx-auto w-full max-w-6xl px-6">
                    <div class="max-w-2xl space-y-4">
                        <p
                            class="text-xs font-semibold tracking-[0.18em] text-primary uppercase"
                        >
                            Everything in one place
                        </p>
                        <h2
                            class="text-3xl font-semibold tracking-tight text-balance sm:text-4xl"
                        >
                            Everything your support desk needs
                        </h2>
                        <p
                            class="text-base leading-relaxed text-pretty text-muted-foreground"
                        >
                            Built in from day one — no plugins to wire up or
                            per-feature add-ons.
                        </p>
                    </div>

                    <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <li
                            v-for="feature in features"
                            :key="feature.title"
                            class="reveal rounded-xl border border-border-weak bg-surface-2 p-5"
                        >
                            <span
                                class="flex size-10 items-center justify-center rounded-lg bg-accent text-accent-foreground"
                                aria-hidden="true"
                            >
                                <component :is="feature.icon" class="size-5" />
                            </span>
                            <h3 class="mt-4 text-base font-semibold">
                                {{ feature.title }}
                            </h3>
                            <p
                                class="mt-1.5 text-sm leading-relaxed text-pretty text-muted-foreground"
                            >
                                {{ feature.description }}
                            </p>
                        </li>
                    </ul>
                </div>
            </section>
        </main>

        <footer class="border-t border-border-weak">
            <div
                class="mx-auto flex w-full max-w-6xl flex-col gap-4 px-6 py-8 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-center gap-2.5">
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-primary text-primary-foreground"
                    >
                        <AppLogoIcon class="size-4" />
                    </span>
                    <p>{{ $page.props.name }} · Support desk</p>
                </div>
                <nav
                    aria-label="Footer"
                    class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs"
                >
                    <a href="#ai" class="hover:text-foreground">AI</a>
                    <a href="#channels" class="hover:text-foreground">
                        Channels
                    </a>
                    <a href="#features" class="hover:text-foreground">
                        Features
                    </a>
                    <Link
                        v-if="!$page.props.auth.user"
                        :href="login()"
                        class="hover:text-foreground"
                    >
                        Agent sign in
                    </Link>
                </nav>
            </div>
        </footer>
    </div>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .shot-panel[data-active='true'] {
        animation: shot-in 280ms ease-out both;
    }

    @keyframes shot-in {
        from {
            opacity: 0;
            transform: translateY(0.375rem);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
}

/*
 * Scroll-driven reveals are a progressive enhancement: browsers without
 * animation-timeline support simply render the content in place.
 */
@supports (animation-timeline: view()) {
    @media (prefers-reduced-motion: no-preference) and (min-width: 768px) {
        .reveal {
            animation: reveal-up linear both;
            animation-timeline: view();
            animation-range: entry 0% entry 30%;
        }

        @keyframes reveal-up {
            from {
                opacity: 0;
                transform: translateY(1rem);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    }
}
</style>
