import type { AiTone } from '@/types';

export const aiTones: { value: AiTone; label: string; hint: string }[] = [
    {
        value: 'friendly',
        label: 'Friendly',
        hint: 'Warm, approachable, and clear.',
    },
    {
        value: 'professional',
        label: 'Professional',
        hint: 'Polished and businesslike.',
    },
    {
        value: 'concise',
        label: 'Concise',
        hint: 'Short and straight to the point.',
    },
];

export function maskApiKeyHint(hint: string | null): string | null {
    if (hint === null || hint === '') {
        return null;
    }

    return `••••••••${hint}`;
}

/**
 * Pull the user-facing message out of an Inertia `useHttp` HTTP exception
 * response (Laravel returns `{ message }` JSON for our AI errors).
 */
export function httpErrorMessage(
    response: { status?: number; data?: unknown },
    fallback = 'AI request failed. Please try again.',
): string {
    let payload = response.data;

    if (typeof payload === 'string') {
        try {
            payload = JSON.parse(payload);
        } catch {
            payload = null;
        }
    }

    if (
        payload !== null &&
        typeof payload === 'object' &&
        'message' in payload
    ) {
        const message = (payload as { message?: unknown }).message;

        if (typeof message === 'string' && message.trim() !== '') {
            return message;
        }
    }

    if (response.status === 429) {
        return 'Too many requests. Wait a moment and try again.';
    }

    return fallback;
}
