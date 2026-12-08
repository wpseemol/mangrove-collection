<?php

namespace App\Http\Requests\Admin;

use App\Services\SettingsService;
use App\Settings\SettingRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Body: { "settings": { "site_name": "...", "mail_port": 587, ... } }
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = ['settings' => ['required', 'array', 'min:1']];

        foreach (array_keys((array) $this->input('settings')) as $key) {
            if (is_string($key) && SettingRegistry::has($key)) {
                $rules["settings.{$key}"] = SettingRegistry::rulesFor($key);

                if ($itemRules = SettingRegistry::itemRulesFor($key)) {
                    $rules["settings.{$key}.*"] = $itemRules;
                }
            }
        }

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach (array_keys((array) $this->input('settings')) as $key) {
                    if (! is_string($key) || ! SettingRegistry::has($key)) {
                        $validator->errors()->add("settings.{$key}", "Unknown setting [{$key}].");
                    }
                }

                $this->validateSmtpRequirements($validator);
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return (array) $this->validated('settings');
    }

    protected function validateSmtpRequirements(Validator $validator): void
    {
        $incoming = (array) $this->input('settings', []);
        $touchesMail = collect(array_keys($incoming))->contains(fn ($key) => is_string($key) && str_starts_with($key, 'mail_'));

        if (! $touchesMail) {
            return;
        }

        $settings = app(SettingsService::class);
        $mailer = array_key_exists('mail_mailer', $incoming)
            ? $incoming['mail_mailer']
            : $settings->get('mail_mailer');

        if ($mailer !== 'smtp') {
            return;
        }

        $host = array_key_exists('mail_host', $incoming) ? $incoming['mail_host'] : $settings->get('mail_host');
        $from = array_key_exists('mail_from_address', $incoming) ? $incoming['mail_from_address'] : $settings->get('mail_from_address');

        if (! filled($host)) {
            $validator->errors()->add('settings.mail_host', 'Enter the SMTP host when Delivery is set to SMTP server.');
        }

        if (! filled($from)) {
            $validator->errors()->add('settings.mail_from_address', 'Enter the from address when Delivery is set to SMTP server.');
        }
    }
}
