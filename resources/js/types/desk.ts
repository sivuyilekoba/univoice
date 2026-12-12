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
