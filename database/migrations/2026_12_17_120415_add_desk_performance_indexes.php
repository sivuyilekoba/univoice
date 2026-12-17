<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes that back the desk's list, unread, visibility and contact queries.
     */
    public function up(): void
    {
        Schema::table('inbox_members', function (Blueprint $table) {
            $table->index(['user_id', 'inbox_id'], 'inbox_members_user_inbox_index');
        });

        Schema::table('team_members', function (Blueprint $table) {
            $table->index(['user_id', 'team_id'], 'team_members_user_team_index');
        });

        Schema::table('contact_inboxes', function (Blueprint $table) {
            $table->index(['contact_id', 'inbox_id'], 'contact_inboxes_contact_inbox_index');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->index(['account_id', 'last_activity_at'], 'contacts_account_activity_index');
            $table->index(['account_id', 'blocked'], 'contacts_account_blocked_index');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->index(['account_id', 'last_activity_at'], 'conversations_account_activity_index');
            $table->index(['account_id', 'contact_id', 'last_activity_at'], 'conversations_contact_activity_index');
            $table->index(['account_id', 'inbox_id', 'last_activity_at'], 'conversations_inbox_activity_index');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->index(
                ['conversation_id', 'message_type', 'private', 'created_at'],
                'messages_conversation_unread_index',
            );
        });

        Schema::table('attachments', function (Blueprint $table) {
            $table->index(['account_id', 'message_id'], 'attachments_account_message_index');
        });

        Schema::table('notes', function (Blueprint $table) {
            $table->index(['account_id', 'contact_id', 'id'], 'notes_contact_index');
        });

        Schema::table('conversation_labels', function (Blueprint $table) {
            $table->index(['label_id', 'conversation_id'], 'conversation_labels_label_index');
        });
    }

    public function down(): void
    {
        Schema::table('conversation_labels', function (Blueprint $table) {
            $table->dropIndex('conversation_labels_label_index');
        });

        Schema::table('notes', function (Blueprint $table) {
            $table->dropIndex('notes_contact_index');
        });

        Schema::table('attachments', function (Blueprint $table) {
            $table->dropIndex('attachments_account_message_index');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_conversation_unread_index');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex('conversations_account_activity_index');
            $table->dropIndex('conversations_contact_activity_index');
            $table->dropIndex('conversations_inbox_activity_index');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropIndex('contacts_account_activity_index');
            $table->dropIndex('contacts_account_blocked_index');
        });

        Schema::table('contact_inboxes', function (Blueprint $table) {
            $table->dropIndex('contact_inboxes_contact_inbox_index');
        });

        Schema::table('team_members', function (Blueprint $table) {
            $table->dropIndex('team_members_user_team_index');
        });

        Schema::table('inbox_members', function (Blueprint $table) {
            $table->dropIndex('inbox_members_user_inbox_index');
        });
    }
};
