<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Tag, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import AdminSettingsShell from '@/components/settings/AdminSettingsShell.vue';
import InputError from '@/components/InputError.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    destroy as destroyLabel,
    store as storeLabel,
    update as updateLabel,
} from '@/routes/settings/labels';
import type { AdminLabel } from '@/types';

defineProps<{
    labels: AdminLabel[];
}>();

const createOpen = ref(false);

const createForm = useForm({
    title: '',
    color: '#2867E4',
    description: '',
});

function openCreate(): void {
    createForm.clearErrors();
    createForm.title = '';
    createForm.color = '#2867E4';
    createForm.description = '';
    createOpen.value = true;
}

function submitCreate(): void {
    createForm.post(storeLabel.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}

const editing = ref<AdminLabel | null>(null);

const editOpen = computed({
    get: () => editing.value !== null,
    set: (open: boolean) => {
        if (!open) {
            editing.value = null;
        }
    },
});

const editForm = useForm({
    title: '',
    color: '#2867E4',
    description: '',
});

function setCreateColor(event: Event): void {
    createForm.color = (event.target as HTMLInputElement).value;
}

function setEditColor(event: Event): void {
    editForm.color = (event.target as HTMLInputElement).value;
}

function openEdit(label: AdminLabel): void {
    editForm.clearErrors();
    editForm.title = label.title;
    editForm.color = label.color;
    editForm.description = label.description ?? '';
    editing.value = label;
}

function submitEdit(): void {
    const label = editing.value;

    if (label === null) {
        return;
    }

    editForm.patch(updateLabel.url(label.id), {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = null;
        },
    });
}

const deletingLabel = ref<AdminLabel | null>(null);

const deleteOpen = computed({
    get: () => deletingLabel.value !== null,
    set: (open: boolean) => {
        if (!open) {
            deletingLabel.value = null;
        }
    },
});

const deleting = ref(false);

function confirmDelete(): void {
    const label = deletingLabel.value;

    if (label === null) {
        return;
    }

    deleting.value = true;

    router.delete(destroyLabel.url(label.id), {
        preserveScroll: true,
        onSuccess: () => {
            deletingLabel.value = null;
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}
</script>

<template>
    <AdminSettingsShell
        title="Labels"
        description="Organize conversations with labels your team can apply from the inbox."
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-muted-foreground">
                {{ labels.length }} label{{ labels.length === 1 ? '' : 's' }}
                in this workspace.
            </p>
            <Button size="sm" @click="openCreate">
                <Plus class="size-3.5" aria-hidden="true" />
                New label
            </Button>
        </div>

        <div
            v-if="labels.length === 0"
            class="mt-4 rounded-xl border border-dashed border-border-weak bg-surface-1 p-8 text-center"
        >
            <div
                class="mx-auto flex size-12 items-center justify-center rounded-full bg-muted"
                aria-hidden="true"
            >
                <Tag class="size-6 text-muted-foreground" />
            </div>
            <h2 class="mt-3 text-sm font-medium text-foreground">
                No labels yet
            </h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Create labels like “billing” or “VIP” to categorize
                conversations.
            </p>
            <Button size="sm" class="mt-4" @click="openCreate">
                <Plus class="size-3.5" aria-hidden="true" />
                New label
            </Button>
        </div>

        <div
            v-else
            class="mt-4 overflow-x-auto rounded-xl border border-border-weak bg-surface-1"
        >
            <table class="w-full min-w-[34rem] text-left text-sm">
                <caption class="sr-only">
                    Conversation labels
                </caption>
                <thead
                    class="border-b border-border-weak text-xs text-muted-foreground"
                >
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-medium">
                            Label
                        </th>
                        <th scope="col" class="px-4 py-2.5 font-medium">
                            Conversations
                        </th>
                        <th
                            scope="col"
                            class="px-4 py-2.5 text-right font-medium"
                        >
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="label in labels"
                        :key="label.id"
                        class="border-b border-border-weak/70 last:border-b-0"
                    >
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="size-3 shrink-0 rounded-full border border-border"
                                    :style="{ backgroundColor: label.color }"
                                    aria-hidden="true"
                                />
                                <span class="min-w-0">
                                    <span
                                        class="block truncate font-medium text-foreground"
                                    >
                                        {{ label.title }}
                                    </span>
                                    <span
                                        class="block truncate text-xs text-muted-foreground"
                                    >
                                        {{
                                            label.description ||
                                            'No description'
                                        }}
                                    </span>
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <Badge variant="outline" class="tabular-nums">
                                {{ label.conversations_count }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    :aria-label="`Edit ${label.title}`"
                                    @click="openEdit(label)"
                                >
                                    <Pencil
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    class="text-destructive hover:text-destructive"
                                    :aria-label="`Delete ${label.title}`"
                                    @click="deletingLabel = label"
                                >
                                    <Trash2
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Dialog v-model:open="createOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>New label</DialogTitle>
                    <DialogDescription>
                        Pick a short title and a color for the label chip.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-3" @submit.prevent="submitCreate">
                    <div class="grid gap-1.5">
                        <Label for="create-label-title">Title</Label>
                        <Input
                            id="create-label-title"
                            v-model="createForm.title"
                            required
                            autocomplete="off"
                            placeholder="billing"
                        />
                        <InputError :message="createForm.errors.title" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="create-label-color">Color</Label>
                        <div class="flex items-center gap-2">
                            <input
                                type="color"
                                :value="createForm.color"
                                aria-label="Pick label color"
                                class="h-9 w-12 shrink-0 cursor-pointer rounded-md border border-input bg-transparent p-1"
                                @input="setCreateColor"
                            />
                            <Input
                                id="create-label-color"
                                v-model="createForm.color"
                                required
                                autocomplete="off"
                                placeholder="#2867E4"
                                class="font-mono"
                            />
                        </div>
                        <InputError :message="createForm.errors.color" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="create-label-description">
                            Description
                        </Label>
                        <Input
                            id="create-label-description"
                            v-model="createForm.description"
                            autocomplete="off"
                            placeholder="What this label means"
                        />
                        <InputError :message="createForm.errors.description" />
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
                            Create label
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="editOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Edit label</DialogTitle>
                    <DialogDescription>
                        Update {{ editing?.title }}.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-3" @submit.prevent="submitEdit">
                    <div class="grid gap-1.5">
                        <Label for="edit-label-title">Title</Label>
                        <Input
                            id="edit-label-title"
                            v-model="editForm.title"
                            required
                            autocomplete="off"
                        />
                        <InputError :message="editForm.errors.title" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="edit-label-color">Color</Label>
                        <div class="flex items-center gap-2">
                            <input
                                type="color"
                                :value="editForm.color"
                                aria-label="Pick label color"
                                class="h-9 w-12 shrink-0 cursor-pointer rounded-md border border-input bg-transparent p-1"
                                @input="setEditColor"
                            />
                            <Input
                                id="edit-label-color"
                                v-model="editForm.color"
                                required
                                autocomplete="off"
                                placeholder="#2867E4"
                                class="font-mono"
                            />
                        </div>
                        <InputError :message="editForm.errors.color" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="edit-label-description">
                            Description
                        </Label>
                        <Input
                            id="edit-label-description"
                            v-model="editForm.description"
                            autocomplete="off"
                        />
                        <InputError :message="editForm.errors.description" />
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
                            Save label
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="deleteOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete label</DialogTitle>
                    <DialogDescription>
                        Deleting {{ deletingLabel?.title }} removes it from
                        {{ deletingLabel?.conversations_count ?? 0 }}
                        conversation{{
                            deletingLabel?.conversations_count === 1 ? '' : 's'
                        }}. This cannot be undone.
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
                        Delete label
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminSettingsShell>
</template>
