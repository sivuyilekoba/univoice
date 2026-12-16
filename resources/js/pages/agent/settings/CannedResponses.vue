<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { MessageSquareText, Pencil, Plus, Terminal, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import AdminSettingsShell from '@/components/settings/AdminSettingsShell.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    destroy as destroyCannedResponse,
    store as storeCannedResponse,
    update as updateCannedResponse,
} from '@/routes/settings/canned-responses';
import type { CannedResponseOption } from '@/types';

defineProps<{
    cannedResponses: CannedResponseOption[];
}>();

const createOpen = ref(false);

const createForm = useForm({
    short_code: '',
    content: '',
});

function openCreate(): void {
    createForm.clearErrors();
    createForm.short_code = '';
    createForm.content = '';
    createOpen.value = true;
}

function submitCreate(): void {
    createForm.post(storeCannedResponse.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}

const editing = ref<CannedResponseOption | null>(null);

const editOpen = computed({
    get: () => editing.value !== null,
    set: (open: boolean) => {
        if (!open) {
            editing.value = null;
        }
    },
});

const editForm = useForm({
    short_code: '',
    content: '',
});

function openEdit(response: CannedResponseOption): void {
    editForm.clearErrors();
    editForm.short_code = response.short_code;
    editForm.content = response.content;
    editing.value = response;
}

function submitEdit(): void {
    const response = editing.value;

    if (response === null) {
        return;
    }

    editForm.patch(updateCannedResponse.url(response.id), {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = null;
        },
    });
}

const deletingResponse = ref<CannedResponseOption | null>(null);

const deleteOpen = computed({
    get: () => deletingResponse.value !== null,
    set: (open: boolean) => {
        if (!open) {
            deletingResponse.value = null;
        }
    },
});

const deleting = ref(false);

function confirmDelete(): void {
    const response = deletingResponse.value;

    if (response === null) {
        return;
    }

    deleting.value = true;

    router.delete(destroyCannedResponse.url(response.id), {
        preserveScroll: true,
        onSuccess: () => {
            deletingResponse.value = null;
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}
</script>

<template>
    <AdminSettingsShell
        title="Canned responses"
        description="Save reusable replies. Agents insert them from the composer by typing / and the short code."
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-muted-foreground">
                {{ cannedResponses.length }} response{{
                    cannedResponses.length === 1 ? '' : 's'
                }}
                in this workspace.
            </p>
            <Button size="sm" @click="openCreate">
                <Plus class="size-3.5" aria-hidden="true" />
                New canned response
            </Button>
        </div>

        <div
            v-if="cannedResponses.length === 0"
            class="mt-4 rounded-xl border border-dashed border-border-weak bg-surface-1 p-8 text-center"
        >
            <div
                class="mx-auto flex size-12 items-center justify-center rounded-full bg-muted"
                aria-hidden="true"
            >
                <MessageSquareText class="size-6 text-muted-foreground" />
            </div>
            <h2 class="mt-3 text-sm font-medium text-foreground">
                No canned responses yet
            </h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Add a short code and a reply so agents can expand it inline.
            </p>
            <Button size="sm" class="mt-4" @click="openCreate">
                <Plus class="size-3.5" aria-hidden="true" />
                New canned response
            </Button>
        </div>

        <ul v-else class="mt-4 grid gap-3">
            <li
                v-for="response in cannedResponses"
                :key="response.id"
                class="rounded-xl border border-border-weak bg-surface-1 p-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-2">
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            aria-hidden="true"
                        >
                            <Terminal class="size-4" />
                        </span>
                        <code
                            class="min-w-0 truncate rounded-md bg-muted px-2 py-1 font-mono text-xs font-medium text-foreground"
                        >
                            /{{ response.short_code }}
                        </code>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="`Edit /${response.short_code}`"
                            @click="openEdit(response)"
                        >
                            <Pencil class="size-3.5" aria-hidden="true" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            class="text-destructive hover:text-destructive"
                            :aria-label="`Delete /${response.short_code}`"
                            @click="deletingResponse = response"
                        >
                            <Trash2 class="size-3.5" aria-hidden="true" />
                        </Button>
                    </div>
                </div>

                <p
                    class="mt-3 text-sm leading-relaxed whitespace-pre-wrap text-foreground"
                >
                    {{ response.content }}
                </p>
            </li>
        </ul>

        <Dialog v-model:open="createOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>New canned response</DialogTitle>
                    <DialogDescription>
                        Use lowercase letters, numbers, dashes or underscores
                        for the short code.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-3" @submit.prevent="submitCreate">
                    <div class="grid gap-1.5">
                        <Label for="create-canned-short-code">
                            Short code
                        </Label>
                        <div class="flex items-center gap-1.5">
                            <span
                                class="flex h-9 items-center rounded-md border border-input bg-muted px-2.5 font-mono text-sm text-muted-foreground"
                                aria-hidden="true"
                            >
                                /
                            </span>
                            <Input
                                id="create-canned-short-code"
                                v-model="createForm.short_code"
                                required
                                autocomplete="off"
                                autocapitalize="none"
                                spellcheck="false"
                                maxlength="50"
                                placeholder="refund"
                                class="font-mono"
                            />
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Agents type /{{
                                createForm.short_code || 'short_code'
                            }}
                            in the reply composer to look it up.
                        </p>
                        <InputError :message="createForm.errors.short_code" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="create-canned-content">Content</Label>
                        <textarea
                            id="create-canned-content"
                            v-model="createForm.content"
                            required
                            rows="5"
                            maxlength="5000"
                            placeholder="Write the reusable reply…"
                            class="w-full resize-y rounded-lg border border-border-weak bg-background px-3 py-2 text-sm leading-relaxed text-foreground placeholder:text-muted-foreground focus:border-ring focus:ring-2 focus:ring-ring/40 focus:outline-none"
                        />
                        <InputError :message="createForm.errors.content" />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="createOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="createForm.processing">
                            Create response
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="editOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Edit canned response</DialogTitle>
                    <DialogDescription>
                        Update /{{ editing?.short_code }}.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-3" @submit.prevent="submitEdit">
                    <div class="grid gap-1.5">
                        <Label for="edit-canned-short-code"> Short code </Label>
                        <div class="flex items-center gap-1.5">
                            <span
                                class="flex h-9 items-center rounded-md border border-input bg-muted px-2.5 font-mono text-sm text-muted-foreground"
                                aria-hidden="true"
                            >
                                /
                            </span>
                            <Input
                                id="edit-canned-short-code"
                                v-model="editForm.short_code"
                                required
                                autocomplete="off"
                                autocapitalize="none"
                                spellcheck="false"
                                maxlength="50"
                                class="font-mono"
                            />
                        </div>
                        <InputError :message="editForm.errors.short_code" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="edit-canned-content">Content</Label>
                        <textarea
                            id="edit-canned-content"
                            v-model="editForm.content"
                            required
                            rows="5"
                            maxlength="5000"
                            class="w-full resize-y rounded-lg border border-border-weak bg-background px-3 py-2 text-sm leading-relaxed text-foreground placeholder:text-muted-foreground focus:border-ring focus:ring-2 focus:ring-ring/40 focus:outline-none"
                        />
                        <InputError :message="editForm.errors.content" />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="editOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="editForm.processing">
                            Save response
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="deleteOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete canned response</DialogTitle>
                    <DialogDescription>
                        Delete
                        {{
                            deletingResponse?.short_code
                                ? `/${deletingResponse.short_code}`
                                : 'this response'
                        }}? It will no longer appear in the composer. This
                        cannot be undone.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="deleteOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="deleting"
                        @click="confirmDelete"
                    >
                        Delete response
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminSettingsShell>
</template>
