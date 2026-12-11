<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class DesignSystemComponentsTest extends TestCase
{
    public function test_button_supports_size_ghost_variant_and_primary_tokens_without_leaking_size_attr(): void
    {
        $sm = Blade::render('<x-button size="sm">Save</x-button>');
        $this->assertStringContainsString('px-3 py-1.5 text-xs', $sm);
        $this->assertStringContainsString('bg-primary-600', $sm);
        $this->assertStringNotContainsString('size="sm"', $sm);

        $lg = Blade::render('<x-button size="lg" variant="ghost">Cancel</x-button>');
        $this->assertStringContainsString('px-5 py-2.5 text-base', $lg);
        $this->assertStringContainsString('bg-transparent', $lg);
    }

    public function test_badge_neutral_and_card_compact_variants(): void
    {
        $badge = Blade::render('<x-badge type="neutral">Retain</x-badge>');
        $this->assertStringContainsString('text-slate-600', $badge);

        $compactCard = Blade::render('<x-card :compact="true" header="Dense">Body</x-card>');
        $this->assertStringContainsString('p-4', $compactCard);

        $defaultCard = Blade::render('<x-card header="Default">Body</x-card>');
        $this->assertStringContainsString('p-6', $defaultCard);
    }

    public function test_form_controls_auto_display_validation_errors_aria_attributes_required_marker_and_size(): void
    {
        $errorBag = new ViewErrorBag;
        $errorBag->put('default', new MessageBag(['part_number' => 'Part number is required.']));
        view()->share('errors', $errorBag);

        $input = Blade::render('<x-input id="part_number" name="part_number" label="Part Number" size="sm" required />');
        $this->assertStringContainsString('px-2.5 py-1.5 text-xs', $input);
        $this->assertStringContainsString('aria-invalid="true"', $input);
        $this->assertStringContainsString('aria-describedby="part_number-error"', $input);
        $this->assertStringContainsString('id="part_number-error"', $input);
        $this->assertStringContainsString('Part number is required.', $input);
        $this->assertStringContainsString('text-rose-500', $input);

        $select = Blade::render('<x-select id="level" name="level" label="Level" size="sm"><option value="1">1</option></x-select>');
        $this->assertStringContainsString('px-2.5 py-1.5 text-xs', $select);
        $this->assertStringContainsString('focus:border-primary-500', $select);

        $textarea = Blade::render('<x-textarea id="notes" name="notes" label="Notes" size="lg">Hello</x-textarea>');
        $this->assertStringContainsString('px-4 py-2.5 text-base', $textarea);
        $this->assertStringContainsString('Hello', $textarea);
    }

    public function test_app_css_has_no_external_google_fonts_import_and_defines_primary_css_vars(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringNotContainsString('fonts.googleapis.com', $css);
        $this->assertStringContainsString('--color-primary-500:', $css);
        $this->assertStringContainsString('--color-primary-600:', $css);
    }
}
