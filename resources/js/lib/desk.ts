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
    if (!lastMessage) {
        return 'No messages yet';
    }

    if (!lastMessage.content) {
        return 'Attachment';
    }

    if (lastMessage.is_private) {
        return `Private note: ${lastMessage.content}`;
    }

    if (lastMessage.type === 'activity') {
        return lastMessage.content;
    }

    return lastMessage.content;
}

const messageTimeFormatter = new Intl.DateTimeFormat(undefined, {
    hour: '2-digit',
    minute: '2-digit',
});

const dayHeadingFormatter = new Intl.DateTimeFormat(undefined, {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
});

const dayHeadingWithYearFormatter = new Intl.DateTimeFormat(undefined, {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
    year: 'numeric',
});

/**
 * Time of day for a message bubble.
 */
export function formatMessageTime(value: string | null): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? ''
        : messageTimeFormatter.format(date);
}

/**
 * Local calendar day key used to split the thread into date separators.
 */
export function messageDayKey(value: string | null): string {
    if (!value) {
        return 'unknown';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return 'unknown';
    }

    return `${date.getFullYear()}-${date.getMonth() + 1}-${date.getDate()}`;
}

/**
 * Heading for a day separator: Today, Yesterday, or a short date.
 */
export function formatDayLabel(value: string | null): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const today = new Date();
    const yesterday = new Date(today);
    yesterday.setDate(today.getDate() - 1);

    if (date.toDateString() === today.toDateString()) {
        return 'Today';
    }

    if (date.toDateString() === yesterday.toDateString()) {
        return 'Yesterday';
    }

    return (
        date.getFullYear() === today.getFullYear()
            ? dayHeadingFormatter
            : dayHeadingWithYearFormatter
    ).format(date);
}

export function formatFileSize(bytes: number | null): string {
    if (!bytes || bytes <= 0) {
        return '';
    }

    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(0)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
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
    open: 'bg-status-open',
    pending: 'bg-status-pending',
    resolved: 'bg-status-resolved',
    snoozed: 'bg-status-snoozed',
};

export type ShortCodeToken = {
    start: number;
    end: number;
    query: string;
};

/**
 * The `/short_code` token immediately before the caret, if any. Used by the
 * composer to open canned-response suggestions while typing.
 */
export function matchShortCodeToken(
    value: string,
    caret: number,
): ShortCodeToken | null {
    if (caret < 1 || caret > value.length) {
        return null;
    }

    const before = value.slice(0, caret);
    const match = /(^|\s)\/([a-zA-Z0-9_-]*)$/.exec(before);

    if (!match) {
        return null;
    }

    const query = match[2] ?? '';

    return {
        start: before.length - query.length - 1,
        end: caret,
        query,
    };
}
