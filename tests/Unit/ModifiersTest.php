<?php

declare(strict_types=1);

namespace XDaisy\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use XDaisy\Support\Icon;
use XDaisy\Support\Modifiers;

class ModifiersTest extends TestCase
{
    public function test_badge_classes_include_one_modifier_from_each_category(): void
    {
        $this->assertSame(
            ['badge', 'badge-primary', 'badge-soft', 'badge-sm'],
            Modifiers::badge('primary', 'soft', 'sm'),
        );
    }

    public function test_badge_omits_the_default_size_when_size_is_empty(): void
    {
        $this->assertSame(['badge'], Modifiers::badge(null, null, null));
        $this->assertSame(['badge'], Modifiers::badge('', '', ''));
    }

    public function test_button_classes_include_color_style_size_and_extras(): void
    {
        $this->assertSame(
            ['btn', 'btn-primary', 'btn-outline', 'btn-sm', 'btn-square', 'btn-wide', 'btn-block', 'btn-active', 'btn-disabled'],
            Modifiers::button('primary', 'outline', 'sm', 'square', true, true, true, true),
        );
    }

    public function test_button_omits_optional_modifiers(): void
    {
        $this->assertSame(
            ['btn'],
            Modifiers::button(null, null, null, null, false, false, false, false),
        );
    }

    public function test_unknown_color_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('primry');

        Modifiers::badge('primry', null, null);
    }

    public function test_input_classes_include_color_variant_and_size(): void
    {
        $this->assertSame(
            ['input', 'input-primary', 'input-ghost', 'input-sm'],
            Modifiers::input('primary', 'ghost', 'sm'),
        );
    }

    public function test_input_omits_optional_modifiers(): void
    {
        $this->assertSame(['input'], Modifiers::input(null, null, null));
        $this->assertSame(['input'], Modifiers::input('', '', ''));
    }

    public function test_unknown_input_variant_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('outline');

        Modifiers::input(null, 'outline', null);
    }

    public function test_unknown_button_variant_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('solid');

        Modifiers::button(null, 'solid', null, null, false, false, false, false);
    }

    public function test_icon_defaults_to_tabler(): void
    {
        $this->assertSame('i-tabler-plus', Icon::className('plus'));
        $this->assertSame('i-tabler-arrow-right', Icon::className(' arrow-right '));
    }

    public function test_icon_accepts_a_collection_prefix(): void
    {
        $this->assertSame('i-lucide-check', Icon::className('lucide:check'));
    }

    public function test_icon_rejects_an_empty_or_unsafe_name(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Icon::className('plus home');
    }
}
