<?php

namespace App\Services\Ai;

use App\Enums\MessageType;
use App\Models\Account;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Support\Facades\Log;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Exceptions\RateLimitException;
use OpenAI\Exceptions\TransporterException;
use Throwable;

class AiAssistant
{
    /**
     * Maximum number of customer-visible messages included in a transcript.
     */
    protected const MAX_MESSAGES = 50;

    /**
     * Maximum characters taken from a single message.
     */
    protected const MAX_MESSAGE_CHARS = 2000;

    /**
     * Maximum characters sent for the whole transcript. Newest messages win.
     */
    protected const MAX_TRANSCRIPT_CHARS = 12000;

    public function __construct(
        private readonly AiSettings $settings,
        private readonly OpenAiClientFactory $clients,
    ) {}

    public function isConfigured(Account $account): bool
    {
        return $this->settings->isConfigured($account);
    }

    /**
     * Perform a minimal provider round-trip to verify the key, network and
     * configured model are usable. Throws a sanitized AiException on failure.
     */
    public function testConnection(Account $account, ?string $apiKey = null): void
    {
        $key = $apiKey ?? $this->settings->apiKey($account);

        if ($key === null) {
            throw new AiException('Add an API key before testing the connection.');
        }

        $this->complete(
            $account,
            null,
            'You are a connection test. Reply with the single word: OK',
            'Reply with the single word: OK',
            $key,
            64,
        );
    }

    public function summarize(Account $account, Conversation $conversation): string
    {
        $transcript = $this->transcript($conversation);

        if ($transcript === '') {
            throw new AiException('There are no customer-visible messages to summarize yet.');
        }

        $system = 'You summarize customer support conversations for a support agent. '
            .'Cover the customer\'s issue, key details they shared, what has been tried or promised, '
            .'and the current status. Use concise bullet points. Only use facts from the conversation '
            .'and do not invent information.';

        return $this->complete(
            $account,
            $conversation,
            $system,
            $this->conversationPrompt($conversation, $transcript)."\n\nSummarize this conversation.",
        );
    }

    public function draftReply(
        Account $account,
        Conversation $conversation,
        ?string $instruction,
        string $tone,
        ?string $draft,
    ): string {
        $transcript = $this->transcript($conversation);

        if ($transcript === '') {
            throw new AiException('There are no customer-visible messages to reply to yet.');
        }

        $system = "You draft replies for a customer support agent. Write in a {$tone} tone. "
            .'Reply with only the message body: no subject line, no markdown headers, and no commentary. '
            .'Do not invent policies, prices, order details, or promises. If key information is missing, '
            .'ask a clear clarifying question instead.';

        $prompt = $this->conversationPrompt($conversation, $transcript);

        if ($instruction !== null && trim($instruction) !== '') {
            $prompt .= "\n\nAgent instruction:\n".trim($instruction);
        }

        if ($draft !== null && trim($draft) !== '') {
            $prompt .= "\n\nExisting draft to improve:\n".trim($draft);
        }

        $prompt .= "\n\nWrite the next reply to the customer.";

        return $this->complete($account, $conversation, $system, $prompt);
    }

    /**
     * Build a transcript from public messages only; private notes are
     * never sent to the provider.
     */
    protected function transcript(Conversation $conversation): string
    {
        $messages = $conversation->messages()
            ->where('private', false)
            ->whereIn('message_type', [MessageType::Incoming, MessageType::Outgoing])
            ->whereNotNull('content')
            ->where('content', '!=', '')
            ->orderByDesc('id')
            ->limit(self::MAX_MESSAGES)
            ->get();

        $lines = [];
        $total = 0;

        foreach ($messages as $message) {
            $content = trim((string) $message->content);

            if ($content === '') {
                continue;
            }

            if (mb_strlen($content) > self::MAX_MESSAGE_CHARS) {
                $content = mb_substr($content, 0, self::MAX_MESSAGE_CHARS).'…';
            }

            $label = $message->message_type === MessageType::Incoming ? 'Customer' : 'Agent';
            $line = "{$label}: {$content}";

            // Keep the most recent context when the transcript is too long.
            if ($total + mb_strlen($line) + 1 > self::MAX_TRANSCRIPT_CHARS) {
                break;
            }

            $lines[] = $line;
            $total += mb_strlen($line) + 1;
        }

        return implode("\n", array_reverse($lines));
    }

    protected function conversationPrompt(Conversation $conversation, string $transcript): string
    {
        $contactName = $conversation->contact->name ?: 'the customer';

        return "Conversation with {$contactName}:\n\n{$transcript}";
    }

    protected function complete(
        Account $account,
        ?Conversation $conversation,
        string $system,
        string $prompt,
        ?string $apiKey = null,
        int $maxTokens = 600,
    ): string {
        $apiKey ??= $this->settings->apiKey($account);

        if ($apiKey === null) {
            throw new AiException('AI is not configured for this workspace. Ask an administrator to add an API key in Settings → AI.');
        }

        $client = $this->clients->make($apiKey);

        try {
            $response = $client->chat()->create([
                'model' => (string) config('services.openai.model'),
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'max_tokens' => $maxTokens,
            ]);
        } catch (RateLimitException) {
            $this->logFailure($account, $conversation, RateLimitException::class);

            throw new AiException('The AI provider is rate limiting requests. Wait a moment and try again.');
        } catch (ErrorException $exception) {
            $this->logFailure($account, $conversation, $exception::class);

            throw match ($exception->getStatusCode()) {
                401, 403 => new AiException('The AI provider rejected the workspace API key. Check the key in Settings → AI.'),
                402 => new AiException('The AI provider has no available quota for this workspace API key.'),
                default => new AiException('The AI provider returned an error. Try again in a moment.', 502),
            };
        } catch (TransporterException $exception) {
            $this->logFailure($account, $conversation, $exception::class);

            throw new AiException('The AI provider could not be reached. Try again in a moment.', 502);
        } catch (Throwable $exception) {
            $this->logFailure($account, $conversation, $exception::class);

            throw new AiException('The AI provider returned an unexpected response. Try again in a moment.', 502);
        }

        $content = trim((string) ($response->choices[0]->message->content ?? ''));

        if ($content === '') {
            throw new AiException('The AI provider returned an empty response. Try again in a moment.', 502);
        }

        return $content;
    }

    /**
     * Log only identifiers and the exception class so keys and conversation
     * contents never reach the logs.
     */
    protected function logFailure(Account $account, ?Conversation $conversation, string $exception): void
    {
        Log::warning('AI request failed.', [
            'account_id' => $account->getKey(),
            'conversation_id' => $conversation?->getKey(),
            'exception' => $exception,
        ]);
    }
}
