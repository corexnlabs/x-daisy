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

    public function test_textarea_select_and_file_classes_include_color_variant_and_size(): void
    {
        $this->assertSame(
            ['textarea', 'textarea-primary', 'textarea-ghost', 'textarea-sm'],
            Modifiers::textarea('primary', 'ghost', 'sm'),
        );
        $this->assertSame(
            ['select', 'select-error', 'select-ghost', 'select-lg'],
            Modifiers::select('error', 'ghost', 'lg'),
        );
        $this->assertSame(
            ['file-input', 'file-input-neutral', 'file-input-ghost', 'file-input-xs'],
            Modifiers::file('neutral', 'ghost', 'xs'),
        );
    }

    public function test_choice_controls_include_color_and_size(): void
    {
        $this->assertSame(['checkbox', 'checkbox-primary', 'checkbox-sm'], Modifiers::checkbox('primary', 'sm'));
        $this->assertSame(['radio', 'radio-accent', 'radio-lg'], Modifiers::radio('accent', 'lg'));
        $this->assertSame(['toggle', 'toggle-error', 'toggle-xs'], Modifiers::toggle('error', 'xs'));
        $this->assertSame(['checkbox'], Modifiers::checkbox(null, null));
    }

    public function test_range_adds_vertical_only_when_requested(): void
    {
        $this->assertSame(['range', 'range-primary', 'range-md'], Modifiers::range('primary', 'md', false));
        $this->assertSame(['range', 'range-primary', 'range-md', 'range-vertical'], Modifiers::range('primary', 'md', true));
    }

    public function test_progress_includes_color_only(): void
    {
        $this->assertSame(['progress', 'progress-primary'], Modifiers::progress('primary'));
        $this->assertSame(['progress'], Modifiers::progress(null));
    }

    public function test_unknown_textarea_variant_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('outline');

        Modifiers::textarea(null, 'outline', null);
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
