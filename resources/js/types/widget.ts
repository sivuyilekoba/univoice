export type WidgetChannel = {
    name: string;
    title: string;
    tagline: string | null;
    color: string;
    reply_time: string;
    pre_chat_form_enabled: boolean;
    require_email: boolean;
};

export type WidgetVisitor = {
    name: string | null;
    email: string | null;
};

export type WidgetAttachment = {
    id: number;
    file_type: 'image' | 'audio' | 'video' | 'file';
    url: string | null;
    name: string | null;
    size: number | null;
};

export type WidgetMessage = {
    id: number;
    content: string | null;
    type: 'incoming' | 'outgoing' | 'activity' | 'template';
    created_at: string | null;
    attachments: WidgetAttachment[];
};

export type WidgetMessagesResponse = {
    conversation_id?: number;
    messages: WidgetMessage[];
    message?: WidgetMessage;
};
