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
}>();

const emit = defineEmits<{
    back: [];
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
            @back="emit('back')"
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
