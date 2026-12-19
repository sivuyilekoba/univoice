<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { ShieldCheck, UserPlus, UserRound } from '@lucide/vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { contactInitials } from '@/lib/desk';
import {
    store as storeMember,
    update as updateMember,
} from '@/routes/settings/members';
import type { AdminMember } from '@/types';

defineProps<{
    members: AdminMember[];
    passwordRules: string;
}>();

const page = usePage();

const roleError = computed(
    () => (page.props.errors as Record<string, string | undefined>)?.role,
);

const updatingId = ref<number | null>(null);

const roles = [
    {
        value: 'administrator',
        label: 'Administrator',
        hint: 'Full access, including workspace settings.',
    },
    {
        value: 'agent',
        label: 'Agent',
        hint: 'Works assigned inbox conversations.',
    },
] as const;

function updateRole(member: AdminMember, nextRole: string): void {
    if (nextRole === member.role || updatingId.value !== null) {
        return;
    }

    updatingId.value = member.id;

    router.patch(
        updateMember.url(member.id),
        { role: nextRole },
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                updatingId.value = null;
            },
        },
    );
}

const createOpen = ref(false);

const createForm = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'agent',
});

function openCreate(): void {
    createForm.clearErrors();
    createForm.reset();
    createForm.role = 'agent';
    createOpen.value = true;
}

function submitCreate(): void {
    createForm.post(storeMember.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}
</script>

<template>
    <AdminSettingsShell
        title="Members"
        description="Manage who can access this workspace and what they can do."
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-muted-foreground">
                {{ members.length }} member{{ members.length === 1 ? '' : 's' }}
                · at least one administrator is required.
            </p>
            <Button size="sm" @click="openCreate">
                <UserPlus class="size-3.5" aria-hidden="true" />
                Add agent
            </Button>
        </div>

        <InputError :message="roleError" class="mt-2" />

        <div class="mt-4 grid gap-2 sm:grid-cols-2">
            <div
                v-for="role in roles"
                :key="role.value"
                class="rounded-lg border border-border-weak bg-surface-1 p-3"
            >
                <p
                    class="flex items-center gap-1.5 text-xs font-semibold text-foreground"
                >
                    <ShieldCheck
                        v-if="role.value === 'administrator'"
                        class="size-3.5 text-primary"
                        aria-hidden="true"
                    />
                    <UserRound
                        v-else
                        class="size-3.5 text-muted-foreground"
                        aria-hidden="true"
                    />
                    {{ role.label }}
                </p>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    {{ role.hint }}
                </p>
            </div>
        </div>

        <div
            class="mt-4 overflow-x-auto rounded-xl border border-border-weak bg-surface-1"
        >
            <table class="w-full min-w-[34rem] text-left text-sm">
                <caption class="sr-only">
                    Workspace members and their roles
                </caption>
                <thead
                    class="border-b border-border-weak text-xs text-muted-foreground"
                >
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-medium">
                            Member
                        </th>
                        <th scope="col" class="px-4 py-2.5 font-medium">
                            Availability
                        </th>
                        <th scope="col" class="px-4 py-2.5 font-medium">
                            Role
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="member in members"
                        :key="member.id"
                        class="border-b border-border-weak/70 last:border-b-0"
                    >
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-[11px] font-semibold text-primary"
                                    aria-hidden="true"
                                >
                                    {{ contactInitials(member.name) }}
                                </span>
                                <span class="min-w-0">
                                    <span
                                        class="block truncate font-medium text-foreground"
                                    >
                                        {{ member.name }}
                                    </span>
                                    <span
                                        class="block truncate text-xs text-muted-foreground"
                                    >
                                        {{ member.email }}
                                    </span>
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <Badge variant="outline" class="capitalize">
                                {{ member.availability }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            <Select
                                :model-value="member.role"
                                :disabled="updatingId === member.id"
                                @update:model-value="
                                    updateRole(member, String($event))
                                "
                            >
                                <SelectTrigger
                                    class="w-40"
                                    :aria-label="`Role for ${member.name}`"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="role in roles"
                                        :key="role.value"
                                        :value="role.value"
                                    >
                                        {{ role.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Dialog v-model:open="createOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Add agent</DialogTitle>
                    <DialogDescription>
                        Create an account for a teammate to work conversations
                        in this workspace.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-3" @submit.prevent="submitCreate">
                    <div class="grid gap-1.5">
                        <Label for="create-member-name">Name</Label>
                        <Input
                            id="create-member-name"
                            v-model="createForm.name"
                            required
                            autocomplete="off"
                            placeholder="Full name"
                        />
                        <InputError :message="createForm.errors.name" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="create-member-email">Email</Label>
                        <Input
                            id="create-member-email"
                            v-model="createForm.email"
                            type="email"
                            required
                            autocomplete="off"
                            placeholder="agent@example.com"
                        />
                        <InputError :message="createForm.errors.email" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="create-member-password">Password</Label>
                        <PasswordInput
                            id="create-member-password"
                            v-model="createForm.password"
                            required
                            autocomplete="new-password"
                            placeholder="Password"
                            :passwordrules="passwordRules"
                        />
                        <InputError :message="createForm.errors.password" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="create-member-password-confirmation">
                            Confirm password
                        </Label>
                        <PasswordInput
                            id="create-member-password-confirmation"
                            v-model="createForm.password_confirmation"
                            required
                            autocomplete="new-password"
                            placeholder="Confirm password"
                            :passwordrules="passwordRules"
                        />
                    </div>

                    <div class="grid gap-1.5">
                        <Label id="create-member-role-label">Role</Label>
                        <Select
                            :model-value="createForm.role"
                            @update:model-value="
                                createForm.role = String($event)
                            "
                        >
                            <SelectTrigger
                                class="w-full"
                                aria-labelledby="create-member-role-label"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="role in roles"
                                    :key="role.value"
                                    :value="role.value"
                                >
                                    {{ role.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="createForm.errors.role" />
                    </div>

                    <p class="text-xs leading-relaxed text-muted-foreground">
                        The agent can sign in immediately with this email and
                        password.
                    </p>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="createOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="createForm.processing">
                            Add agent
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AdminSettingsShell>
</template>
