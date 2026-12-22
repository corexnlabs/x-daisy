<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class DisplayComponentsTest extends TestCase
{
    public function test_card_routes_attributes_to_the_body_and_named_slots(): void
    {
        $card = $this->renderComponent(<<<'BLADE'
            <x-ui::card size="xl" variant="dash" side id="settings" class="bg-base-100"
                body:class="gap-3" body:aria-labelledby="settings-title">
                <x-slot:figure class="p-4"><img src="/workspace.png" alt="Workspace"></x-slot:figure>
                <x-slot:title id="settings-title">Settings</x-slot:title>
                <p>Manage your workspace.</p>
                <x-slot:actions class="justify-end"><button type="button">Save</button></x-slot:actions>
            </x-ui::card>
            BLADE)->querySelector('#settings.daisy-card.daisy-card-xl.daisy-card-dash.daisy-card-side.bg-base-100');

        $this->assertSame('Workspace', $card->querySelector('figure.p-4 > img')->getAttribute('alt'));
        $body = $card->querySelector('.daisy-card-body.gap-3');
        $this->assertSame('settings-title', $body->getAttribute('aria-labelledby'));
        $this->assertFalse($card->hasAttribute('body:class'));
        $this->assertFalse($card->hasAttribute('body:aria-labelledby'));
        $this->assertSame('Settings', $body->querySelector('h2#settings-title.daisy-card-title')->textContent);
        $this->assertSame('Manage your workspace.', $card->querySelector('.daisy-card-body > p')->textContent);
        $this->assertSame('Save', $card->querySelector('.daisy-card-body > .daisy-card-actions.justify-end > button')->textContent);
    }

    public function test_alert_routes_message_attributes_and_preserves_role_and_accessory_slots(): void
    {
        $alert = $this->renderComponent(<<<'BLADE'
            <x-ui::alert color="warning" variant="soft" role="status" id="attachment-limit" class="my-4"
                message:class="grid" message:data-message="limit">
                <x-slot:prepend aria-hidden="true">!</x-slot:prepend>
                <x-slot:title id="attachment-title">Attachment limit</x-slot:title>
                <p>Upload up to five files.</p>
                <x-slot:append><button type="button">View limits</button></x-slot:append>
            </x-ui::alert>
            BLADE)->querySelector('#attachment-limit.daisy-alert.daisy-alert-warning.daisy-alert-soft.my-4');

        $this->assertSame('status', $alert->getAttribute('role'));
        $this->assertSame('!', $alert->querySelector('[aria-hidden="true"]')->textContent);
        $message = $alert->querySelector('.grid[data-message="limit"]');
        $this->assertSame('Attachment limit', $message->querySelector('#attachment-title.font-bold')->textContent);
        $this->assertSame('Upload up to five files.', $message->querySelector('p')->textContent);
        $this->assertFalse($alert->hasAttribute('message:class'));
        $this->assertFalse($alert->hasAttribute('message:data-message'));
        $this->assertSame('View limits', $alert->querySelector('button')->textContent);
    }

    public function test_alert_leaves_announcement_behavior_to_the_caller(): void
    {
        $alerts = $this->renderComponent(<<<'BLADE'
            <x-ui::alert color="success" variant="outline">Saved.</x-ui::alert>
            <x-ui::alert color="error" variant="dash" role="alert">Upload failed.</x-ui::alert>
            BLADE);

        $this->assertFalse($alerts->querySelector('.daisy-alert-success.daisy-alert-outline')->hasAttribute('role'));
        $this->assertSame('alert', $alerts->querySelector('.daisy-alert-error.daisy-alert-dash')->getAttribute('role'));
    }

    public function test_avatar_routes_attributes_to_the_frame_and_image_and_preserves_image_props(): void
    {
        $avatar = $this->renderComponent(<<<'BLADE'
            <x-ui::avatar src="/portrait.png" alt="Ada Lovelace" initials="AL" status="online" id="ada" class="me-2"
                content:class="ring-2" content:data-frame="portrait" image:loading="lazy" image:decoding="async"
                image:srcset="/portrait-large.png 2x" image:src="/other.png" image:alt="Other portrait" />
            BLADE)->querySelector('#ada.daisy-avatar.daisy-avatar-online.me-2');

        $frame = $avatar->querySelector('.size-10.rounded-full.ring-2[data-frame="portrait"]');
        $image = $frame->querySelector('img');
        $this->assertSame('lazy', $image->getAttribute('loading'));
        $this->assertSame('async', $image->getAttribute('decoding'));
        $this->assertSame('/portrait-large.png 2x', $image->getAttribute('srcset'));
        $this->assertFalse($avatar->hasAttribute('content:class'));
        $this->assertFalse($avatar->hasAttribute('image:loading'));
        $this->assertSame('/portrait.png', $image->getAttribute('src'));
        $this->assertSame('Ada Lovelace', $image->getAttribute('alt'));
        $this->assertSame('Online', $avatar->querySelector('.sr-only')->textContent);
        $this->assertFalse($avatar->classList->contains('daisy-avatar-placeholder'));
        $this->assertStringNotContainsString('AL', $avatar->textContent);
    }

    public function test_avatar_exposes_a_supplied_name_for_an_initials_placeholder(): void
    {
        $avatars = $this->renderComponent(<<<'BLADE'
            <x-ui::avatar initials="GH" alt="Grace Hopper" size="xs" status="offline"
                content:class="ring-2" image:id="unused-picture" image:loading="lazy" />
            <x-ui::avatar initials="AL" size="xl" />
            BLADE);

        $offline = $avatars->querySelector('.daisy-avatar-placeholder.daisy-avatar-offline');
        $this->assertSame('GH', $offline->querySelector('.size-6.ring-2 > [aria-hidden="true"]')->textContent);
        $this->assertNull($offline->querySelector('img'));
        $this->assertNull($avatars->getElementById('unused-picture'));
        $this->assertStringNotContainsString('image:', $avatars->saveHtml());
        $this->assertSame('Grace Hopper', $offline->querySelector('.sr-only')->textContent);
        $this->assertSame('Offline', $offline->querySelector('.sr-only:last-child')->textContent);
        $this->assertSame('AL', $avatars->querySelector('.daisy-avatar-placeholder .size-14 > span')->textContent);
    }

    private function renderComponent(string $blade): HTMLDocument
    {
        return HTMLDocument::createFromString('<!doctype html>'.Blade::render($blade));
    }
}
