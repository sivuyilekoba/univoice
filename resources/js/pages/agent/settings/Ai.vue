<script setup lang="ts">
import { router, useForm, useHttp } from '@inertiajs/vue3';
import {
    CheckCircle2,
    KeyRound,
    RefreshCw,
    ShieldCheck,
    Sparkles,
    Trash2,
    TriangleAlert,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import AdminSettingsShell from '@/components/settings/AdminSettingsShell.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { httpErrorMessage, maskApiKeyHint } from '@/lib/ai';
import {
    destroy as destroyAiSettings,
    test as testAiSettings,
    update as updateAiSettings,
} from '@/routes/settings/ai';
import type { AiConnectionTestResult } from '@/types';

const props = defineProps<{
    configured: boolean;
    keyHint: string | null;
    model: string;
    testResult: AiConnectionTestResult | null;
}>();

const maskedHint = computed(() => maskApiKeyHint(props.keyHint));

const form = useForm({
    api_key: '',
});

const testHttp = useHttp<Record<string, never>, AiConnectionTestResult>({});

const manualTestResult = ref<AiConnectionTestResult | null>(null);

const manualTestError = ref<string | null>(null);

const connectionResult = computed<AiConnectionTestResult | null>(() => {
    if (manualTestError.value !== null) {
        return { ok: false, message: manualTestError.value };
    }

    return manualTestResult.value ?? props.testResult;
});

function clearManualTest(): void {
    manualTestResult.value = null;
    manualTestError.value = null;
    testHttp.clearErrors();
}

function submit(): void {
    clearManualTest();

    form.patch(updateAiSettings.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            form.clearErrors();
        },
    });
}

async function testConnection(): Promise<void> {
    if (testHttp.processing) {
        return;
    }

    clearManualTest();

    try {
        await testHttp.post(testAiSettings.url(), {
            onSuccess: (result) => {
                manualTestResult.value = result;
            },
            onError: (errors) => {
                const fieldErrors = errors as Record<
                    string,
                    string | undefined
                >;

                manualTestError.value =
                    fieldErrors.ai ??
                    'Connection test failed. Check the key and try again.';
            },
            onHttpException: (response) => {
                manualTestError.value = httpErrorMessage(
                    response,
                    'Connection test failed. Check the key and try again.',
                );
            },
            onNetworkError: () => {
                manualTestError.value =
                    'Could not reach the server. Check your connection and try again.';
            },
        });
    } catch {
        if (manualTestError.value === null) {
            const fieldErrors = testHttp.errors as Record<
                string,
                string | undefined
            >;

            manualTestError.value =
                fieldErrors.ai ??
                'Connection test failed. Check the key and try again.';
        }
    }
}

const removeOpen = ref(false);

const removing = ref(false);

function confirmRemove(): void {
    removing.value = true;

    router.delete(destroyAiSettings.url(), {
        preserveScroll: true,
        onSuccess: () => {
            removeOpen.value = false;
            clearManualTest();
        },
        onFinish: () => {
            removing.value = false;
        },
    });
}
</script>

<template>
    <AdminSettingsShell
        title="AI"
        description="Connect an AI provider so agents can summarize conversations and draft replies."
    >
        <div
            class="rounded-xl border border-border-weak bg-surface-1 p-4 sm:p-5"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex min-w-0 items-start gap-3">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                        aria-hidden="true"
                    >
                        <Sparkles class="size-4" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-foreground">
                            Connection status
                        </h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            <template v-if="configured">
                                Agents can summarize threads and draft replies
                                using the workspace key.
                            </template>
                            <template v-else>
                                Add an API key to turn on AI summaries and reply
                                drafts for agents in this workspace.
                            </template>
                        </p>
                    </div>
                </div>

                <Badge :variant="configured ? 'default' : 'outline'">
                    {{ configured ? 'Configured' : 'Not configured' }}
                </Badge>
            </div>

            <dl class="mt-4 grid gap-3 text-xs sm:grid-cols-2">
                <div
                    class="rounded-lg border border-border-weak bg-background p-3"
                >
                    <dt class="text-muted-foreground">API key</dt>
                    <dd class="mt-1 font-mono font-medium text-foreground">
                        {{ maskedHint ?? 'No key saved' }}
                    </dd>
                </div>
                <div
                    class="rounded-lg border border-border-weak bg-background p-3"
                >
                    <dt class="text-muted-foreground">Model</dt>
                    <dd
                        class="mt-1 font-mono font-medium break-all text-foreground"
                    >
                        {{ model }}
                    </dd>
                </div>
            </dl>

            <div
                v-if="configured"
                class="mt-4 flex flex-wrap items-center gap-2"
            >
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="testHttp.processing"
                    @click="testConnection"
                >
                    <RefreshCw
                        class="size-3.5"
                        :class="{
                            'motion-safe:animate-spin': testHttp.processing,
                        }"
                        aria-hidden="true"
                    />
                    {{ testHttp.processing ? 'Testing…' : 'Test connection' }}
                </Button>
                <span class="text-xs text-muted-foreground">
                    Sends a one-word check to the provider.
                </span>
            </div>

            <p
                class="mt-3 flex items-start gap-1.5 text-xs text-muted-foreground"
            >
                <ShieldCheck
                    class="mt-0.5 size-3.5 shrink-0"
                    aria-hidden="true"
                />
                Keys are encrypted at rest and never shown again after saving.
                Private notes are excluded from AI requests.
            </p>
        </div>

        <div
            v-if="connectionResult"
            class="mt-4 flex items-start gap-3 rounded-xl border p-4"
            :class="
                connectionResult.ok
                    ? 'border-success/30 bg-success/5'
                    : 'border-destructive/30 bg-destructive/5'
            "
            role="status"
            aria-live="polite"
        >
            <component
                :is="connectionResult.ok ? CheckCircle2 : TriangleAlert"
                class="mt-0.5 size-4 shrink-0"
                :class="
                    connectionResult.ok ? 'text-success' : 'text-destructive'
                "
                aria-hidden="true"
            />
            <div class="min-w-0">
                <p class="text-sm font-medium text-foreground">
                    {{
                        connectionResult.ok
                            ? 'Connection test passed'
                            : 'Connection test failed'
                    }}
                </p>
                <p class="mt-0.5 text-xs break-words text-muted-foreground">
                    {{ connectionResult.message }}
                </p>
            </div>
        </div>

        <form
            class="mt-4 rounded-xl border border-border-weak bg-surface-1 p-4 sm:p-5"
            @submit.prevent="submit"
        >
            <h2
                class="flex items-center gap-1.5 text-sm font-semibold text-foreground"
            >
                <KeyRound class="size-4 text-primary" aria-hidden="true" />
                {{ configured ? 'Replace API key' : 'Add API key' }}
            </h2>
            <p class="mt-0.5 text-xs text-muted-foreground">
                Paste an OpenRouter API key. Free-tier keys work with the
                configured free model. Saving runs a connection test and shows
                the result here.
            </p>

            <div class="mt-3 grid gap-1.5">
                <Label for="ai-api-key">API key</Label>
                <PasswordInput
                    id="ai-api-key"
                    v-model="form.api_key"
                    required
                    autocomplete="off"
                    spellcheck="false"
                    placeholder="sk-or-v1-…"
                    class="font-mono"
                />
                <InputError :message="form.errors.api_key" />
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-end gap-2">
                <Button type="submit" :disabled="form.processing">
                    <RefreshCw
                        v-if="form.processing"
                        class="size-3.5 motion-safe:animate-spin"
                        aria-hidden="true"
                    />
                    {{
                        form.processing
                            ? 'Testing connection…'
                            : configured
                              ? 'Save and test new key'
                              : 'Save and test key'
                    }}
                </Button>
            </div>
        </form>

        <div
            v-if="configured"
            class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-destructive/30 bg-surface-1 p-4"
        >
            <p class="text-xs text-muted-foreground">
                Removing the key turns off AI summaries and drafts for all
                agents.
            </p>
            <Button
                type="button"
                variant="outline"
                class="text-destructive hover:text-destructive"
                @click="removeOpen = true"
            >
                <Trash2 class="size-3.5" aria-hidden="true" />
                Remove key
            </Button>
        </div>

        <Dialog v-model:open="removeOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Remove AI API key</DialogTitle>
                    <DialogDescription>
                        AI summaries and draft replies will stop working for
                        everyone in this workspace until a new key is saved.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="removeOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="removing"
                        @click="confirmRemove"
                    >
                        Remove key
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminSettingsShell>
</template>
