<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { LayoutGrid, Pencil, Plus, Trash2, Users } from '@lucide/vue';
import { computed, ref } from 'vue';
import AdminSettingsShell from '@/components/settings/AdminSettingsShell.vue';
import MemberPicker from '@/components/settings/MemberPicker.vue';
import ToggleCheckbox from '@/components/settings/ToggleCheckbox.vue';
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
    destroy as destroyTeam,
    store as storeTeam,
    update as updateTeam,
} from '@/routes/settings/teams';
import type { AdminMember, AdminTeam } from '@/types';

const props = defineProps<{
    teams: AdminTeam[];
    members: AdminMember[];
}>();

function memberName(memberId: number): string {
    return (
        props.members.find((member) => member.id === memberId)?.name ??
        `Member #${memberId}`
    );
}

const createOpen = ref(false);

const createForm = useForm({
    name: '',
    description: '',
    allow_auto_assign: true,
    member_ids: [] as number[],
});

function openCreate(): void {
    createForm.clearErrors();
    createForm.name = '';
    createForm.description = '';
    createForm.allow_auto_assign = true;
    createForm.member_ids = [];
    createOpen.value = true;
}

function submitCreate(): void {
    createForm.post(storeTeam.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}

const editing = ref<AdminTeam | null>(null);

const editOpen = computed({
    get: () => editing.value !== null,
    set: (open: boolean) => {
        if (!open) {
            editing.value = null;
        }
    },
});

const editForm = useForm({
    name: '',
    description: '',
    allow_auto_assign: true,
    member_ids: [] as number[],
});

function openEdit(team: AdminTeam): void {
    editForm.clearErrors();
    editForm.name = team.name;
    editForm.description = team.description ?? '';
    editForm.allow_auto_assign = team.allow_auto_assign;
    editForm.member_ids = [...team.member_ids];
    editing.value = team;
}

function submitEdit(): void {
    const team = editing.value;

    if (team === null) {
        return;
    }

    editForm.patch(updateTeam.url(team.id), {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = null;
        },
    });
}

const deletingTeam = ref<AdminTeam | null>(null);

const deleteOpen = computed({
    get: () => deletingTeam.value !== null,
    set: (open: boolean) => {
        if (!open) {
            deletingTeam.value = null;
        }
    },
});

const deleting = ref(false);

function confirmDelete(): void {
    const team = deletingTeam.value;

    if (team === null) {
        return;
    }

    deleting.value = true;

    router.delete(destroyTeam.url(team.id), {
        preserveScroll: true,
        onSuccess: () => {
            deletingTeam.value = null;
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}
</script>

<template>
    <AdminSettingsShell
        title="Teams"
        description="Group agents into teams to route and assign conversations together."
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-muted-foreground">
                {{ teams.length }} team{{ teams.length === 1 ? '' : 's' }}
                in this workspace.
            </p>
            <Button size="sm" @click="openCreate">
                <Plus class="size-3.5" aria-hidden="true" />
                New team
            </Button>
        </div>

        <div
            v-if="teams.length === 0"
            class="mt-4 rounded-xl border border-dashed border-border-weak bg-surface-1 p-8 text-center"
        >
            <div
                class="mx-auto flex size-12 items-center justify-center rounded-full bg-muted"
                aria-hidden="true"
            >
                <LayoutGrid class="size-6 text-muted-foreground" />
            </div>
            <h2 class="mt-3 text-sm font-medium text-foreground">
                No teams yet
            </h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Create a team to group agents for assignment.
            </p>
            <Button size="sm" class="mt-4" @click="openCreate">
                <Plus class="size-3.5" aria-hidden="true" />
                New team
            </Button>
        </div>

        <ul v-else class="mt-4 grid gap-3 sm:grid-cols-2">
            <li
                v-for="team in teams"
                :key="team.id"
                class="flex flex-col rounded-xl border border-border-weak bg-surface-1 p-4"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h2
                            class="truncate text-base font-semibold text-foreground"
                        >
                            {{ team.name }}
                        </h2>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            {{ team.description || 'No description' }}
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="`Edit ${team.name}`"
                            @click="openEdit(team)"
                        >
                            <Pencil class="size-3.5" aria-hidden="true" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            class="text-destructive hover:text-destructive"
                            :aria-label="`Delete ${team.name}`"
                            @click="deletingTeam = team"
                        >
                            <Trash2 class="size-3.5" aria-hidden="true" />
                        </Button>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-1.5">
                    <Badge
                        :variant="
                            team.allow_auto_assign ? 'secondary' : 'outline'
                        "
                    >
                        {{
                            team.allow_auto_assign
                                ? 'Auto-assign on'
                                : 'Auto-assign off'
                        }}
                    </Badge>
                    <Badge variant="outline">
                        <Users class="size-3" aria-hidden="true" />
                        {{ team.member_ids.length }}
                    </Badge>
                </div>

                <ul
                    v-if="team.member_ids.length > 0"
                    class="mt-3 flex flex-wrap gap-1.5"
                    :aria-label="`Members of ${team.name}`"
                >
                    <li
                        v-for="memberId in team.member_ids"
                        :key="memberId"
                        class="inline-flex max-w-full items-center gap-1 rounded-full border border-border-weak bg-background px-2 py-0.5 text-[11px] text-foreground"
                    >
                        <span class="truncate">
                            {{ memberName(memberId) }}
                        </span>
                    </li>
                </ul>
                <p v-else class="mt-3 text-xs text-muted-foreground">
                    No members assigned to this team.
                </p>
            </li>
        </ul>

        <Dialog v-model:open="createOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>New team</DialogTitle>
                    <DialogDescription>
                        Name the team and choose the agents who belong to it.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-3" @submit.prevent="submitCreate">
                    <div class="grid gap-1.5">
                        <Label for="create-team-name">Name</Label>
                        <Input
                            id="create-team-name"
                            v-model="createForm.name"
                            required
                            autocomplete="off"
                            placeholder="Support"
                        />
                        <InputError :message="createForm.errors.name" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="create-team-description">
                            Description
                        </Label>
                        <Input
                            id="create-team-description"
                            v-model="createForm.description"
                            autocomplete="off"
                            placeholder="What this team handles"
                        />
                        <InputError :message="createForm.errors.description" />
                    </div>

                    <ToggleCheckbox
                        id="create-team-auto-assign"
                        v-model="createForm.allow_auto_assign"
                        label="Allow auto-assignment"
                        description="New conversations can be assigned to this team automatically."
                    />

                    <MemberPicker
                        v-model="createForm.member_ids"
                        :members="members"
                        label="Team members"
                        name="create-team-member"
                    />
                    <InputError :message="createForm.errors.member_ids" />

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="createOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="createForm.processing">
                            Create team
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="editOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Edit team</DialogTitle>
                    <DialogDescription>
                        Update {{ editing?.name }}'s details and members.
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="grid max-h-[70dvh] gap-3 overflow-y-auto pr-1"
                    @submit.prevent="submitEdit"
                >
                    <div class="grid gap-1.5">
                        <Label for="edit-team-name">Name</Label>
                        <Input
                            id="edit-team-name"
                            v-model="editForm.name"
                            required
                            autocomplete="off"
                        />
                        <InputError :message="editForm.errors.name" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="edit-team-description"> Description </Label>
                        <Input
                            id="edit-team-description"
                            v-model="editForm.description"
                            autocomplete="off"
                        />
                        <InputError :message="editForm.errors.description" />
                    </div>

                    <ToggleCheckbox
                        id="edit-team-auto-assign"
                        v-model="editForm.allow_auto_assign"
                        label="Allow auto-assignment"
                        description="New conversations can be assigned to this team automatically."
                    />

                    <MemberPicker
                        v-model="editForm.member_ids"
                        :members="members"
                        label="Team members"
                        name="edit-team-member"
                    />
                    <InputError :message="editForm.errors.member_ids" />

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="editOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="editForm.processing">
                            Save team
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="deleteOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete team</DialogTitle>
                    <DialogDescription>
                        Deleting {{ deletingTeam?.name }} unassigns its
                        conversations and removes its membership. This cannot be
                        undone.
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
                        Delete team
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminSettingsShell>
</template>
