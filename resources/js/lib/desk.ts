import type { ConversationLastMessage, ConversationStatusValue } from '@/types';

const timeFormatter = new Intl.DateTimeFormat(undefined, {
    hour: '2-digit',
    minute: '2-digit',
});

const dayFormatter = new Intl.DateTimeFormat(undefined, {
    month: 'short',
    day: 'numeric',
});

const fullFormatter = new Intl.DateTimeFormat(undefined, {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
});

/**
 * Compact timestamp for the conversation list: time today, date before.
 */
export function formatConversationTime(value: string | null): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const now = new Date();

    if (date.toDateString() === now.toDateString()) {
        return timeFormatter.format(date);
    }

    return (
        date.getFullYear() === now.getFullYear() ? dayFormatter : fullFormatter
    ).format(date);
}

export function contactInitials(name: string | null | undefined): string {
    if (!name) {
        return '?';
    }

    const parts = name.trim().split(/\s+/).filter(Boolean);

    if (parts.length === 0) {
        return '?';
    }

    const first = parts[0]?.[0] ?? '';
    const last = parts.length > 1 ? (parts[parts.length - 1]?.[0] ?? '') : '';

    return `${first}${last}`.toUpperCase();
}

export function messagePreview(
    lastMessage: ConversationLastMessage | null,
): string {
    if (!lastMessage?.content) {
        return 'No messages yet';
    }

    if (lastMessage.is_private) {
        return `Private note: ${lastMessage.content}`;
    }

    if (lastMessage.type === 'activity') {
        return lastMessage.content;
    }

    return lastMessage.content;
}

export const conversationStatusLabels: Record<ConversationStatusValue, string> =
    {
        open: 'Open',
        pending: 'Pending',
        resolved: 'Resolved',
        snoozed: 'Snoozed',
    };

export const conversationStatusDotClass: Record<
    ConversationStatusValue,
    string
> = {
    open: 'bg-emerald-500',
    pending: 'bg-amber-500',
    resolved: 'bg-sky-500',
    snoozed: 'bg-violet-500',
};
