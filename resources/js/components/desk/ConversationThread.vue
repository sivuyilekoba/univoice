<script setup lang="ts">
import { ref } from 'vue';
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
    aiConfigured?: boolean;
}>();

const emit = defineEmits<{
    back: [];
    toggleContact: [];
}>();

const composer = ref<InstanceType<typeof MessageComposer> | null>(null);

function focusComposer(): void {
    composer.value?.focus();
}

defineExpose({ focusComposer });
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
            :ai-configured="aiConfigured"
            @back="emit('back')"
            @toggle-contact="emit('toggleContact')"
        />

        <MessageList
            :messages="thread.messages"
            :contact-name="thread.contact.name"
        />

        <MessageComposer
            ref="composer"
            :conversation-id="thread.id"
            :canned-responses="cannedResponses"
            :ai-configured="aiConfigured"
        />
    </div>
</template>
