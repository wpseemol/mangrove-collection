<?php

namespace App\Livewire\Pages;

use App\Support\CmsContent;
use App\Support\Seo;
use App\Support\Site;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Copy is edited on the dashboard's "Contact page" screen; contact details come from the store settings.
 */
class Contact extends Component
{
    public function render(): View
    {
        $page = CmsContent::page('contact');
        $content = CmsContent::contact($page['sections'] ?? null);
        $settings = Site::settings();

        $seo = Seo::make(
            ($page['meta_title'] ?? null) ?: 'Contact Us',
            ($page['meta_description'] ?? null) ?: "Get in touch with Mangrove Collection about orders, delivery or product advice. Call, email or message us on WhatsApp — we're happy to help.",
        )->path('/contact');

        return view('livewire.pages.contact', [
            'title' => $page['title'] ?? 'Contact us',
            'content' => $content,
            'settings' => $settings,
            'channels' => $this->channels($content['channels'], $settings),
            'hasForm' => $content['form']['enabled'] && (filled($settings['whatsapp_number'] ?? null) || filled($settings['contact_email'] ?? null)),
        ])->layout('layouts::app', ['seo' => $seo]);
    }

    /**
     * Phone, WhatsApp, email and address cards for the settings that are filled in.
     *
     * @param  array<string, mixed>  $channels
     * @param  array<string, mixed>  $settings
     * @return list<array{key: string, label: string, value: string, note: string, href: string, action: string, external: bool, accent: string}>
     */
    private function channels(array $channels, array $settings): array
    {
        if (! $channels['enabled']) {
            return [];
        }

        $phone = (string) ($settings['contact_phone'] ?? '');
        $whatsapp = (string) ($settings['whatsapp_number'] ?? '');
        $email = (string) ($settings['contact_email'] ?? '');
        $address = (string) ($settings['contact_address'] ?? '');

        return array_values(array_filter([
            $phone !== '' ? [
                'key' => 'phone', 'label' => 'Call us', 'value' => $phone, 'note' => $channels['phone_note'],
                'href' => 'tel:'.preg_replace('/\s+/', '', $phone), 'action' => 'Call now', 'external' => false,
                'accent' => 'bg-primary text-white shadow-primary/25',
            ] : null,
            $whatsapp !== '' ? [
                'key' => 'whatsapp', 'label' => 'WhatsApp', 'value' => $whatsapp, 'note' => $channels['whatsapp_note'],
                'href' => (string) Site::whatsappUrl(), 'action' => 'Start a chat', 'external' => true,
                'accent' => 'bg-[#25d366] text-white shadow-[#25d366]/25',
            ] : null,
            $email !== '' ? [
                'key' => 'email', 'label' => 'Email', 'value' => $email, 'note' => $channels['email_note'],
                'href' => 'mailto:'.$email, 'action' => 'Write to us', 'external' => false,
                'accent' => 'bg-gold text-white shadow-gold/25',
            ] : null,
            $address !== '' ? [
                'key' => 'address', 'label' => 'Visit us', 'value' => $address, 'note' => $channels['address_note'],
                'href' => self::mapsSearch($address), 'action' => 'Open in Maps', 'external' => true,
                'accent' => 'bg-forest text-white shadow-forest/25',
            ] : null,
        ]));
    }

    public static function mapsSearch(string $address): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address);
    }
}
