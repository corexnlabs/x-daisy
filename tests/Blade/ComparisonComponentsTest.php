<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class ComparisonComponentsTest extends TestCase
{
    public function test_comparison_aligns_cells_and_keeps_semantic_headers_and_forwarded_attributes(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::comparison-table :tiers="['Starter', 'Team', 'Enterprise']" highlight="Team" size="sm" zebra
                :rows="[
                    ['feature' => 'Exports', 'values' => [true, false]],
                    ['feature' => 'Quota', 'values' => [0, 'Unlimited', '<unsafe>', 'Extra']],
                ]"
                scroll:class="daisy-rounded-box" scroll:data-scroll="comparison" cell:class="custom-cell"
                caption:id="fallback" caption:class="font-bold" row:data-part="entry">
                <x-slot:caption id="plans" class="underline">Plan comparison</x-slot:caption>
            </x-ui::comparison-table>
            BLADE);

        $region = $page->querySelector('[role="region"][data-scroll="comparison"][tabindex="0"][aria-labelledby="plans"]');
        $this->assertNotNull($region);
        $table = $region->querySelector('table.daisy-table.daisy-table-sm.daisy-table-zebra');
        $this->assertNotNull($table);
        $this->assertNotNull($table->querySelector('caption#plans.font-bold.underline'));
        $this->assertCount(4, $table->querySelectorAll('thead th[scope="col"]'));
        $this->assertCount(2, $table->querySelectorAll('tbody th[scope="row"]'));
        $this->assertCount(6, $table->querySelectorAll('tr[data-part="entry"] td.custom-cell'));
        $this->assertSame('Included', trim($table->querySelector('tbody tr:first-child td:nth-child(2)')->textContent));
        $this->assertSame('Not included', trim($table->querySelector('tbody tr:first-child td:nth-child(3)')->textContent));
        $this->assertSame('Not specified', trim($table->querySelector('tbody tr:first-child td:nth-child(4)')->textContent));
        $this->assertSame('0', trim($table->querySelector('tbody tr:last-child td:nth-child(2)')->textContent));
        $this->assertSame('<unsafe>', trim($table->querySelector('tbody tr:last-child td:nth-child(4)')->textContent));
        $this->assertStringContainsString('bg-primary/10', $table->querySelector('thead tr th:nth-child(3)')->className);
    }

    public function test_description_list_supports_semantic_rows_and_rich_slots(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::description-list layout="vertical" bordered id="details">
                <x-ui::description-list-item term="Owner" class="owner" term:class="text-primary" description:class="font-medium">
                    <x-slot:description class="underline"><a href="/members/ada">Ada</a></x-slot:description>
                </x-ui::description-list-item>
                <div><dt>Service</dt><dt>Product</dt><dd>Exports</dd><dd>Reports</dd></div>
            </x-ui::description-list>
            BLADE);

        $list = $page->querySelector('dl#details[data-layout="vertical"]');
        $this->assertTrue($list->classList->contains('border'));
        $this->assertSame('Owner', trim($list->querySelector('.owner > dt.text-primary')->textContent));
        $this->assertNotNull($list->querySelector('.owner > dd.font-medium.underline > a'));
        $this->assertCount(3, $list->querySelectorAll('div > dt'));
        $this->assertCount(3, $list->querySelectorAll('div > dd'));
    }

    private function render(string $blade): HTMLDocument
    {
        return HTMLDocument::createFromString(Blade::render($blade), LIBXML_NOERROR);
    }
}
