export type ConversationStatusValue =
    | 'open'
    | 'pending'
    | 'resolved'
    | 'snoozed';

export type ConversationPriorityValue = 'low' | 'medium' | 'high' | 'urgent';

export type InboxScope = 'all' | 'me' | 'unassigned';

export type InboxSort = 'latest' | 'oldest';

export type InboxFilters = {
    scope: InboxScope;
    status: ConversationStatusValue | 'all';
    sort: InboxSort;
};

export type InboxCounts = {
    all: number;
    me: number;
    unassigned: number;
    statuses: Record<ConversationStatusValue, number>;
};

export type ConversationLabel = {
    id: number;
    title: string;
    color: string;
};

export type ConversationLastMessage = {
    content: string | null;
    created_at: string | null;
    is_private: boolean;
    type: 'incoming' | 'outgoing' | 'activity' | 'template';
};

export type ConversationListItem = {
    id: number;
    uuid: string;
    display_id: number;
    status: ConversationStatusValue;
    priority: ConversationPriorityValue;
    unread_count: number;
    waiting_since: string | null;
    last_activity_at: string | null;
    contact: {
        id: number;
        name: string | null;
        email: string | null;
        blocked: boolean;
    };
    inbox: {
        id: number;
        name: string;
    };
    assignee: {
        id: number;
        name: string;
    } | null;
    labels: ConversationLabel[];
    last_message: ConversationLastMessage | null;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};

export type ThreadContact = {
    id: number;
    name: string | null;
    email: string | null;
    phone_number: string | null;
    blocked: boolean;
};

export type ThreadMessageSender = {
    id: number | null;
    name: string | null;
    type: 'user' | 'contact' | null;
};

export type ThreadAttachment = {
    id: number;
    file_type: 'image' | 'audio' | 'video' | 'file';
    url: string | null;
    name: string | null;
    size: number | null;
};

export type ThreadMessage = {
    id: number;
    message_type: 'incoming' | 'outgoing' | 'activity' | 'template';
    content_type: 'text' | 'input_csat';
    private: boolean;
    content: string | null;
    status: 'sent' | 'delivered' | 'read' | 'failed' | null;
    created_at: string | null;
    sender: ThreadMessageSender;
    attachments: ThreadAttachment[];
};

export type ConversationThreadData = {
    id: number;
    uuid: string;
    display_id: number;
    status: ConversationStatusValue;
    priority: ConversationPriorityValue;
    waiting_since: string | null;
    first_reply_created_at: string | null;
    last_activity_at: string | null;
    contact: ThreadContact;
    inbox: {
        id: number;
        name: string;
    };
    assignee: {
        id: number;
        name: string;
    } | null;
    team: {
        id: number;
        name: string;
    } | null;
    labels: ConversationLabel[];
    messages: ThreadMessage[];
};

export type MemberOption = {
    id: number;
    name: string;
    role: 'agent' | 'administrator';
    availability: string;
};

export type TeamOption = {
    id: number;
    name: string;
};

export type CannedResponseOption = {
    id: number;
    short_code: string;
    content: string;
};

export type AiTone = 'friendly' | 'professional' | 'concise';

export type AiSummaryResponse = {
    summary: string;
};

export type AiReplyResponse = {
    draft: string;
};

export type AiConnectionTestResult = {
    ok: boolean;
    message: string;
};

export type AdminAiSettings = {
    configured: boolean;
    keyHint: string | null;
    model: string;
    testResult: AiConnectionTestResult | null;
};

export type ContactSummary = {
    id: number;
    name: string | null;
    email: string | null;
    phone_number: string | null;
    identifier: string | null;
    blocked: boolean;
    last_activity_at: string | null;
    created_at: string | null;
};

export type ContactNote = {
    id: number;
    content: string;
    created_at: string | null;
    author: {
        id: number;
        name: string;
    } | null;
};

export type ContactConversation = {
    id: number;
    display_id: number;
    status: ConversationStatusValue;
    waiting_since: string | null;
    last_activity_at: string | null;
    inbox: {
        id: number;
        name: string;
    };
};

export type ContactDetail = ContactSummary & {
    notes: ContactNote[];
    conversations: ContactConversation[];
};

export type WorkspaceSummary = {
    name: string;
    is_administrator: boolean;
};

export type AdminMember = {
    id: number;
    name: string;
    email: string;
    role: 'agent' | 'administrator';
    availability: string;
};

export type AdminInbox = {
    id: number;
    name: string;
    channel_type: string;
    channel_label: string;
    is_web_widget: boolean;
    enable_auto_assignment: boolean;
    greeting_enabled: boolean;
    greeting_message: string | null;
    timezone: string;
    member_ids: number[];
    web_widget: {
        website_url: string | null;
        website_token: string;
        widget_color: string;
        welcome_title: string | null;
        welcome_tagline: string | null;
        reply_time: string;
        pre_chat_form_enabled: boolean;
        require_email: boolean;
        embed_script: string;
    } | null;
};

export type AdminTeam = {
    id: number;
    name: string;
    description: string | null;
    allow_auto_assign: boolean;
    member_ids: number[];
};

export type AdminLabel = {
    id: number;
    title: string;
    color: string;
    description: string | null;
    conversations_count: number;
};

export type ChannelTypeOption = {
    value: string;
    label: string;
};
