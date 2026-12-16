<script setup lang="ts">
import ConversationHeader from '@/components/desk/ConversationHeader.vue';
import MessageComposer from '@/components/desk/MessageComposer.vue';
import MessageList from '@/components/desk/MessageList.vue';
import type {
    CannedResponseOption,
    ConversationLabel,
    ConversationThreadData,
    MemberOption,
    TeamOption,
} from '@/types';

defineProps<{
    thread: ConversationThreadData;
    members: MemberOption[];
    teams: TeamOption[];
    labels: ConversationLabel[];
    cannedResponses: CannedResponseOption[];
    currentUserId: number | null;
    showContactButton?: boolean;
}>();

const emit = defineEmits<{
    back: [];
    toggleContact: [];
}>();
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col bg-background">
        <ConversationHeader
            :thread="thread"
            :members="members"
            :teams="teams"
            :labels="labels"
            :current-user-id="currentUserId"
            :show-contact-button="showContactButton"
            @back="emit('back')"
            @toggle-contact="emit('toggleContact')"
        />

        <MessageList
            :messages="thread.messages"
            :contact-name="thread.contact.name"
        />

        <MessageComposer
            :conversation-id="thread.id"
            :canned-responses="cannedResponses"
        />
    </div>
</template>
