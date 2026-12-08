<?php

namespace Tests\Feature\Storefront;

use App\Models\Page;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_shows_default_blocks_until_the_page_is_edited(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertSee('<title>About Us — Our Sundarbans Story | Mangrove Collection</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('/about').'">', false)
            ->assertSee('heart of the Sundarbans')
            ->assertSee('<strong class="font-semibold text-foreground">mouwals</strong>', false)
            ->assertSee('Our promise in every order')
            ->assertSee('Milestones along the way')
            ->assertDontSee('Meet our team');
    }

    public function test_about_page_uses_saved_blocks_and_page_meta(): void
    {
        Page::query()->create([
            'slug' => 'about',
            'title' => 'Who we are',
            'meta_title' => 'Our story',
            'is_published' => true,
            'sections' => [
                ['type' => 'hero', 'title' => 'Fresh from Khulna', 'highlight' => 'since 2021', 'primary_label' => 'Visit the blog', 'primary_url' => '/blog'],
                ['type' => 'stats', 'enabled' => false],
                ['type' => 'team', 'enabled' => true, 'members' => [['name' => 'Karim Uddin', 'role' => 'Founder']]],
                ['type' => 'story', 'title' => 42],
            ],
        ]);

        $this->get('/about')
            ->assertOk()
            ->assertSee('<title>Our story | Mangrove Collection</title>', false)
            ->assertSee('Fresh from Khulna')
            ->assertSee('since 2021')
            ->assertSee('href="'.url('/blog').'"', false)
            ->assertDontSee('Natural products')
            ->assertSee('Meet our team')
            ->assertSee('Karim Uddin')
            ->assertSee('KU')
            ->assertSee('Born on the edge of the mangrove forest');
    }

    public function test_contact_page_lists_channels_from_settings_and_the_message_form(): void
    {
        $this->saveSettings([
            'contact_phone' => '+880 1711-000000',
            'contact_email' => 'hello@mangrove.test',
            'whatsapp_number' => '+880 1711-000000',
            'contact_address' => 'Khulna, Bangladesh',
        ]);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('<title>Contact Us | Mangrove Collection</title>', false)
            ->assertSee('+880 1711-000000')
            ->assertSee('Copy number')
            ->assertSee('href="https://wa.me/8801711000000', false)
            ->assertSee('hello@mangrove.test')
            ->assertSee('Open email')
            ->assertSee('Copy email')
            ->assertSee('href="mailto:hello@mangrove.test"', false)
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=Khulna%2C%20Bangladesh', false)
            ->assertSee('x-data="contactForm(', false)
            ->assertSee('Bulk or corporate order')
            ->assertSee('Frequently asked questions')
            ->assertSee('href="'.url('/track-order').'"', false);
    }

    public function test_contact_form_is_hidden_without_whatsapp_or_email(): void
    {
        $this->saveSettings(['contact_email' => null, 'whatsapp_number' => null]);

        $this->get('/contact')
            ->assertOk()
            ->assertDontSee('x-data="contactForm(', false)
            ->assertSee('Opening hours');
    }

    public function test_policy_pages_show_published_content_or_a_coming_soon_notice(): void
    {
        $this->get('/terms')
            ->assertOk()
            ->assertSee('Terms &amp; conditions', false)
            ->assertSee('Content coming soon');

        Page::query()->create([
            'slug' => 'privacy-policy',
            'title' => 'Privacy',
            'content' => '<p>We never sell your data.</p>',
            'meta_description' => 'How we handle your data.',
            'sections' => [['title' => 'Cookies', 'description' => "Session only.\nNo trackers."]],
            'is_published' => true,
        ]);
        Page::query()->create(['slug' => 'terms', 'title' => 'Hidden terms', 'content' => '<p>Draft terms.</p>', 'is_published' => false]);

        $this->get('/privacy-policy')
            ->assertOk()
            ->assertSee('<meta name="description" content="How we handle your data.">', false)
            ->assertSee('<div class="prose-content"><p>We never sell your data.</p></div>', false)
            ->assertSeeInOrder(['Cookies', 'Session only.', 'No trackers.'])
            ->assertDontSee('Content coming soon');

        $this->get('/terms')->assertOk()->assertDontSee('Draft terms.');
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function saveSettings(array $values): void
    {
        app(SettingsService::class)->update($values);
    }
}
