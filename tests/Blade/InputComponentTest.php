<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class InputComponentTest extends TestCase
{
    public function test_generated_input_keeps_models_on_the_host_and_merges_native_attributes(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::input id="contact" class="max-w-md" label="Booking email" description="Use a work address" description-end="Optional"
                type="text" name="old" value="alex@example.com" required placeholder="Email"
                native:id="booking" native:type="email" native:name="email" native:class="font-mono"
                native:aria-describedby="external shared-help" description:id="shared-help"
                x-model="address" wire:model.live="email" control:data-appearance="compact" control:x-bind:class="appearanceClass" />
            BLADE);

        $this->assertNull($page->querySelector('fieldset'));
        $host = $page->querySelector('#contact.max-w-md[x-as="input"]');
        $this->assertSame('address', $host->getAttribute('x-model'));
        $this->assertSame('email', $host->getAttribute('wire:model.live'));
        $this->assertFalse($host->hasAttribute('name'));
        $this->assertCount(1, $host->querySelectorAll('input'));
        $input = $host->querySelector('div.daisy-input[data-appearance="compact"] > input#booking.font-mono[required]');
        $this->assertSame('email', $input->getAttribute('type'));
        $this->assertSame('appearanceClass', $input->parentNode->getAttribute('x-bind:class'));
        $this->assertSame('email', $input->getAttribute('name'));
        $this->assertSame('alex@example.com', $input->getAttribute('value'));
        $this->assertSame('external shared-help contact-description-end', $input->getAttribute('aria-describedby'));
        $this->assertSame('Booking email', $host->querySelector('label[for="booking"]')->textContent);
        $this->assertSame('Use a work address', $host->querySelector('#shared-help')->textContent);
    }

    public function test_authored_input_keeps_its_own_attributes_and_accessories(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <form>
                <x-ui::input label="Workspace" label:for="workspace" icon="mail" badge-end="Old"
                    prepend:class="opacity-70" append:class="font-bold" append:data-part="fallback">
                    <input id="workspace" name="slug" value="planning" aria-describedby="hint">
                    <x-slot:prepend class="text-primary">bookings.example/</x-slot:prepend>
                    <x-slot:append data-part="action" class="text-info"><button type="button">Preview</button></x-slot:append>
                </x-ui::input>
            </form>
            BLADE);

        $this->assertCount(1, $page->querySelectorAll('input'));
        $this->assertNotNull($page->querySelector('label[for="workspace"]'));
        $this->assertNotNull($page->querySelector('.daisy-input > input#workspace[name="slug"][aria-describedby="hint"]'));
        $this->assertNotNull($page->querySelector('.daisy-input > .opacity-70.text-primary[data-input-accessory]'));
        $this->assertNotNull($page->querySelector('.daisy-input > .font-bold.text-info[data-part="action"] > button'));
        $this->assertNull($page->querySelector('label button'));
        $this->assertNull($page->querySelector('.i-tabler-mail, .daisy-badge'));
    }

    public function test_error_presentation_controls_action_and_message_slots(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::input id="below" label="Below" error="Enter a date" />
            <x-ui::input id="inline" label="Inline" error-display="inline" error="Enter a name"
                error-action:aria-label="Report the name error" error-action:class="ring-1"
                error-icon:class="text-warning" />
            <x-ui::input id="both" label="Both" error-display="both" error="Address is reserved"
                error-message:id="fallback" error-message:class="font-bold">
                <x-slot:error-icon class="size-4">!</x-slot:error-icon>
                <x-slot:error-message id="message" class="underline">Choose another address.</x-slot:error-message>
            </x-ui::input>
            BLADE);

        $this->assertSame('Enter a date', trim($page->querySelector('#below div[data-input-error-message]')->textContent));
        $this->assertNull($page->querySelector('#below button'));
        $this->assertNotNull($page->querySelector('#inline .daisy-input button[type="button"].ring-1[aria-label="Report the name error"]'));
        $this->assertNotNull($page->querySelector('#inline .daisy-input .i-tabler-alert-circle.text-warning'));
        $this->assertNotNull($page->querySelector('#inline div[data-input-error-message].sr-only'));
        $this->assertNotNull($page->querySelector('#inline input[aria-invalid="true"][aria-describedby="inline-error"]'));
        $this->assertNotNull($page->querySelector('#both .daisy-input button'));
        $this->assertNotNull($page->querySelector('#both .daisy-input span.size-4[aria-hidden="true"]'));
        $message = $page->querySelector('#both #message[data-input-error-message].font-bold.underline');
        $this->assertSame('Choose another address.', trim($message->textContent));
        $this->assertFalse($message->classList->contains('sr-only'));
    }

    private function renderComponent(string $blade): HTMLDocument
    {
        return HTMLDocument::createFromString(Blade::render($blade), LIBXML_NOERROR);
    }
}
