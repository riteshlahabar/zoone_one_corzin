<?php

declare(strict_types=1);

namespace Modules\Admin\WhatsApp\Livewire;

use App\Actions\WhatsApp\SaveWhatsAppMessageAction;
use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\WhatsApp\Messages\MessageText;
use App\WhatsApp\Messages\MessageType;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Admin\WhatsApp\Livewire\Concerns\FocusesFirstInvalidField;

/**
 * Every message the platform sends, with an on/off switch and its text.
 * One text is edited at a time. Only the placeholders that message can fill
 * are allowed, and the text is plain: WhatsApp shows it as typed.
 */
final class WhatsAppMessages extends Component
{
    use FocusesFirstInvalidField;

    #[Locked]
    public ?string $editing = null;

    public string $body = '';

    public string $saved = '';

    public function toggle(string $type, SaveWhatsAppMessageAction $save, WhatsAppMessageSettingRepositoryContract $settings): void
    {
        $message = $this->type($type);
        $current = $settings->hasCustomText($message) ? $settings->textFor($message) : null;

        $save->handle($message, ! $settings->isEnabled($message), $current, (int) auth()->id());
        $this->saved = $message->label().' switched '.($settings->isEnabled($message) ? 'on' : 'off').'.';
    }

    public function edit(string $type, WhatsAppMessageSettingRepositoryContract $settings): void
    {
        $message = $this->type($type);
        $this->editing = $message->value;
        $this->body = $settings->textFor($message);
        $this->saved = '';
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset('editing', 'body');
        $this->resetValidation();
    }

    public function useDefault(): void
    {
        $this->body = $this->type((string) $this->editing)->defaultText();
    }

    public function save(SaveWhatsAppMessageAction $save, WhatsAppMessageSettingRepositoryContract $settings): void
    {
        $message = $this->type((string) $this->editing);
        $this->body = trim($this->body);

        $this->validateAndFocus(
            ['body' => ['required', 'string', 'max:'.MessageType::MAX_LENGTH, function (string $attribute, mixed $value, \Closure $fail) use ($message): void {
                if (preg_match('/<[^>]*>/', (string) $value) === 1) {
                    $fail('Plain text only: remove the < > tags.');
                }

                $unknown = MessageText::unknownPlaceholders((string) $value, $message->placeholders());

                if ($unknown !== []) {
                    $fail('This message cannot fill {'.implode('}, {', $unknown).'}. Use only the placeholders listed.');
                }
            }]],
            [
                'body.required' => 'Enter the message text, or press "Use default text".',
                'body.max' => 'Keep the message under '.MessageType::MAX_LENGTH.' characters.',
            ],
            ['body'],
        );

        $save->handle($message, $settings->isEnabled($message), $this->body, (int) auth()->id());
        $this->saved = $message->label().' text saved.';
        $this->reset('editing', 'body');
    }

    public function render(WhatsAppMessageSettingRepositoryContract $settings): View
    {
        return view('admin::whatsapp.messages', [
            'messages' => collect(MessageType::cases())->map(fn (MessageType $type): array => [
                'type' => $type,
                'enabled' => $settings->isEnabled($type),
                'text' => $settings->textFor($type),
                'custom' => $settings->hasCustomText($type),
            ])->groupBy(fn (array $row): string => $row['type']->audience()),
        ]);
    }

    private function type(string $value): MessageType
    {
        return MessageType::tryFrom($value) ?? abort(404);
    }
}
