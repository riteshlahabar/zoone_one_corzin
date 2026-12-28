<?php

declare(strict_types=1);

namespace Modules\Admin\WhatsApp\Livewire;

use App\Actions\WhatsApp\SaveWhatsAppMessageAction;
use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\WhatsApp\Messages\MessageFields;
use App\WhatsApp\Messages\MessageText;
use App\WhatsApp\Messages\MessageType;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Admin\WhatsApp\Livewire\Concerns\FocusesFirstInvalidField;

/**
 * Every message the platform sends, with an on/off switch and its text.
 * One text is edited at a time. Only the fields that message can fill are
 * allowed, and the text is plain: WhatsApp shows it as typed. A text saved
 * with an old field name is shown with the clear one it stands for.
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
        $text = $settings->textFor($message);
        $clear = MessageFields::withNewNames($message, $text);
        // The clear names are longer: a text they would push over the limit stays as it was.
        $this->body = mb_strlen($clear) <= MessageType::MAX_LENGTH ? $clear : $text;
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

                $wrong = $this->wrongFields($message, (string) $value);

                if ($wrong !== '') {
                    $fail($wrong);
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
        $editing = MessageType::tryFrom((string) $this->editing);

        return view('admin::whatsapp.messages', [
            'fields' => $editing === null ? [] : MessageFields::for($editing),
            'samples' => $editing === null ? [] : MessageFields::samples($editing),
            'messages' => collect(MessageType::cases())->map(fn (MessageType $type): array => [
                'type' => $type,
                'enabled' => $settings->isEnabled($type),
                'text' => MessageFields::withNewNames($type, $settings->textFor($type)),
                'custom' => $settings->hasCustomText($type),
            ])->groupBy(fn (array $row): string => $row['type']->audience()),
        ]);
    }

    /** Every field in the text this message does not have, with the one probably meant; '' when all are right. */
    private function wrongFields(MessageType $message, string $text): string
    {
        return implode(' ', array_map(function (string $name) use ($message): string {
            $meant = MessageFields::closest($message, $name);

            return 'This message has no field {'.Str::limit($name, 40).'}. '
                .($meant === null ? 'Use only the fields under the text box.' : "Did you mean {$meant->code()}?");
        }, MessageText::unknownPlaceholders($text, MessageFields::accepted($message))));
    }

    private function type(string $value): MessageType
    {
        return MessageType::tryFrom($value) ?? abort(404);
    }
}
