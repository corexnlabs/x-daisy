<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Support\LineDiff;
use XDaisy\Tests\TestCase;

class InspectorComponentsTest extends TestCase
{
    public function test_scroll_area_forwards_viewport_attributes_and_keeps_native_scrolling(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::scroll-area id="area" class="h-40" axis="vertical" scrollbar="hover-focus" label="Fallback label"
                viewport:id="viewport" viewport:aria-labelledby="panel-title" viewport:tabindex="-1" viewport:class="p-3">
                <h2 id="panel-title">Documents</h2><button type="button">Open document</button>
            </x-ui::scroll-area>
            <x-ui::scroll-area id="default">Content</x-ui::scroll-area>
            <x-ui::scroll-area id="no-indicator" scrollbar="hover" indicator="none">Content</x-ui::scroll-area>
            <x-ui::scroll-area id="no-shadows" scrollbar="focus" :shadows="false">Content</x-ui::scroll-area>
            <x-ui::scroll-area id="legacy-shadow" :shadows="true">Content</x-ui::scroll-area>
            <x-ui::scroll-area id="explicit-shadow" scrollbar="hover" indicator="shadow">Content</x-ui::scroll-area>
            BLADE);

        $area = $page->querySelector('#area.h-40');
        $viewport = $area->querySelector('#viewport.p-3.overflow-y-auto.overflow-x-hidden');
        $this->assertSame('panel-title', $viewport->getAttribute('aria-labelledby'));
        $this->assertSame('region', $viewport->getAttribute('role'));
        $this->assertSame('-1', $viewport->getAttribute('tabindex'));
        $this->assertFalse($viewport->hasAttribute('aria-label'));
        $this->assertTrue($viewport->classList->contains('[scrollbar-gutter:stable]'));
        $this->assertStringContainsString('scrollbar-color:transparent_transparent', $viewport->className);
        $this->assertStringContainsString(':hover:[scrollbar-color:', $viewport->className);
        $this->assertStringContainsString(':focus-within:[scrollbar-color:', $viewport->className);
        $this->assertNotNull($viewport->querySelector('button'));
        $this->assertFalse($area->hasAttribute('viewport:id'));
        $indicator = $page->querySelector('#area > [data-scroll-area-indicator="chevron"][x-as="scroll-area"].pointer-events-none');
        $this->assertNotNull($indicator);
        $this->assertFalse($indicator->hasAttribute('aria-hidden'));
        $this->assertCount(4, $indicator->querySelectorAll('button[type="button"][data-scroll-edge][hidden].pointer-events-auto'));
        $this->assertNotNull($indicator->querySelector('button[aria-label="Scroll down"] .i-tabler-chevron-down'));
        $this->assertNull($page->querySelector('#default [data-scroll-area-indicator]'));
        $this->assertNull($page->querySelector('#no-indicator [data-scroll-area-indicator]'));
        $this->assertNull($page->querySelector('#no-shadows [data-scroll-area-indicator]'));
        $this->assertNotNull($page->querySelector('#legacy-shadow [data-scroll-area-indicator="shadow"][aria-hidden="true"]'));
        $this->assertNotNull($page->querySelector('#explicit-shadow [data-scroll-area-indicator="shadow"]'));

        $default = $page->querySelector('#default > .overflow-auto[tabindex="0"]');
        $this->assertFalse($default->hasAttribute('role'));
        $this->assertStringNotContainsString('scrollbar-color:transparent_transparent', $default->className);
    }

    public function test_json_viewer_preserves_json_shape_and_source_and_forwards_parts(): void
    {
        $json = "{\r\n  \"danger\": \"<img src=x>\", \"items\": [[], {}, {\"big\": 123456789012345678901234567890}]\r\n}";
        $page = $this->render(<<<'BLADE'
            <x-ui::json-viewer :data="$json" label="Response" id="viewer" expand-depth="1"
                header:id="header" viewport:id="json-scroller" tree:class="custom-tree"
                copy:id="copy-attribute" copy:class="custom-copy" copy:size="xs" />
            BLADE, ['json' => $json]);

        $root = $page->querySelector('#viewer[x-as="clipboard"]');
        $this->assertNotNull($root->querySelector('#header'));
        $this->assertNotNull($root->querySelector('button#copy-attribute.custom-copy.daisy-btn-xs[data-clipboard-trigger]'));
        $this->assertSame($json, $root->querySelector('[data-clipboard-source]')->textContent);
        $this->assertNotNull($root->querySelector('[aria-live="polite"]'));

        $tree = $root->querySelector('#json-scroller[aria-label="Response"] > .custom-tree');
        $this->assertCount(3, $tree->querySelectorAll('details'));
        $this->assertCount(1, $tree->querySelectorAll('details[open]'));
        $this->assertStringContainsString('[]', $tree->textContent);
        $this->assertStringContainsString('{}', $tree->textContent);
        $this->assertSame('123456789012345678901234567890', $tree->querySelector('[data-json-type="number"]')->textContent);
        $this->assertStringContainsString('"<img src=x>"', $tree->textContent);
        $this->assertNull($tree->querySelector('img'));
    }

    public function test_json_viewer_handles_scalars_copy_opt_out_and_encoding_errors(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::json-viewer id="scalar" data="not JSON" :copyable="false" />
            <x-ui::json-viewer id="null-value" :data="null" />
            <x-ui::json-viewer id="unencodable" :data="['unavailable' => INF]" />
            BLADE);

        $scalar = $page->querySelector('#scalar');
        $this->assertFalse($scalar->hasAttribute('x-as'));
        $this->assertStringContainsString('"not JSON"', $scalar->textContent);
        $this->assertNull($scalar->querySelector('[data-clipboard-source]'));
        $this->assertSame('null', $page->querySelector('#null-value [data-clipboard-source]')->textContent);
        $error = $page->querySelector('#unencodable');
        $this->assertStringContainsString('Unable to display this value as JSON.', $error->textContent);
        $this->assertNull($error->querySelector('button'));
    }

    public function test_inline_diff_labels_edits_and_preserves_blank_lines_and_final_newline_changes(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::diff-viewer id="viewer" filename="notes.txt" :old="$before" :new="$after"
                header:id="heading" viewport:tabindex="-1" table:class="custom-table" />
            BLADE, ['before' => "start\r\n  <img>\r\ndone", 'after' => "start\n  <img>\n\ndone\n"]);

        $root = $page->querySelector('#viewer');
        $this->assertStringContainsString('notes.txt', $root->querySelector('#heading')->textContent);
        $table = $root->querySelector('[aria-label="Diff for notes.txt"][tabindex="-1"] table.custom-table');
        $rows = $table->querySelectorAll('tbody tr');
        $this->assertCount(5, $rows);
        $this->assertSame('  <img>', $rows[1]->querySelector('code')->textContent);
        $this->assertNull($table->querySelector('img'));
        $this->assertSame('Removed:', trim($rows[2]->querySelector('td .sr-only')->textContent));
        $this->assertStringContainsString('No newline at end of file', $rows[2]->textContent);
        $this->assertSame('', $rows[3]->querySelector('code')->textContent);
        $this->assertSame('4', trim($rows[4]->querySelector('td:nth-child(2)')->textContent));
        $this->assertSame('Added:', trim($rows[4]->querySelector('td .sr-only')->textContent));
        $this->assertNull($root->querySelector('[x-as="scroll-area"]'));
    }

    public function test_split_diff_aligns_changes_and_uses_one_viewport(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::diff-viewer mode="split" wrap :old="$before" :new="$after" />
            BLADE, ['before' => "header\nold\nfooter\n", 'after' => "header\nnew\nextra\nfooter\n"]);

        $this->assertCount(1, $page->querySelectorAll('[data-scroll-area-viewport]'));
        $rows = $page->querySelectorAll('tbody tr');
        $this->assertCount(4, $rows);
        $this->assertSame('old', $rows[1]->querySelector('td:nth-child(2) code.whitespace-pre-wrap')->textContent);
        $this->assertSame('new', $rows[1]->querySelector('td:nth-child(4) code')->textContent);
        $this->assertNull($rows[2]->querySelector('td:nth-child(2) code'));
        $this->assertSame('extra', $rows[2]->querySelector('td:nth-child(4) code')->textContent);
        $this->assertSame('3', trim($rows[3]->querySelector('td:first-child')->textContent));
        $this->assertSame('4', trim($rows[3]->querySelector('td:nth-child(3)')->textContent));
    }

    public function test_diff_preserves_common_context_before_limiting_the_changed_block(): void
    {
        $context = str_repeat("same\n", 605);
        $smallEdit = LineDiff::compare($context."from\n".$context, $context."to\n".$context);
        $largeEdit = LineDiff::compare(
            $context.str_repeat("old\n", 310)."internal match\n".str_repeat("old\n", 300).$context,
            $context.str_repeat("new\n", 310)."internal match\n".str_repeat("new\n", 300).$context,
        );

        $this->assertSame(['same', 'remove', 'add', 'same'], array_column(array_slice($smallEdit, 604, 4), 'type'));
        $this->assertSame(['remove', 'add'], array_column(array_values(array_filter($largeEdit, fn (array $row) => $row['text'] === 'internal match')), 'type'));
        $this->assertSame('same', $largeEdit[array_key_last($largeEdit)]['type']);
    }

    private function render(string $blade, array $data = []): HTMLDocument
    {
        return HTMLDocument::createFromString(Blade::render($blade, $data), LIBXML_NOERROR);
    }
}
