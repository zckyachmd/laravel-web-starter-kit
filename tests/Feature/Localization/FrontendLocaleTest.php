<?php

namespace Tests\Feature\Localization;

use Illuminate\Support\Arr;
use Tests\TestCase;

class FrontendLocaleTest extends TestCase
{
    public function test_shared_component_labels_do_not_depend_on_preview_dictionaries(): void
    {
        foreach (['en', 'id'] as $locale) {
            app()->setLocale($locale);
            $label = __('ui.toast.dismiss');
            $this->assertNotSame('ui.toast.dismiss', $label);
            $this->blade('<x-composite.toast title="Notice" />')->assertSee($label);

            $shared = require lang_path($locale.'/ui.php');
            $productionWorkspace = require lang_path($locale.'/workspace.php');
            $this->assertArrayNotHasKey('preview_context', $shared['shell']);
            $this->assertArrayNotHasKey('listings', $productionWorkspace);
        }
    }

    public function test_english_and_indonesian_frontend_translation_ownership_matches(): void
    {
        $english = glob(lang_path('en/*.php')) ?: [];
        $indonesian = glob(lang_path('id/*.php')) ?: [];

        $this->assertSame(array_map('basename', $english), array_map('basename', $indonesian));

        foreach ($english as $source) {
            $en = Arr::dot(require $source);
            $id = Arr::dot(require lang_path('id/'.basename($source)));
            ksort($en);
            ksort($id);

            $this->assertSame(array_keys($en), array_keys($id), basename($source));
            foreach ($en as $key => $value) {
                preg_match_all('/:[a-z_][a-z_0-9]*/i', $value, $englishPlaceholders);
                preg_match_all('/:[a-z_][a-z_0-9]*/i', $id[$key], $indonesianPlaceholders);
                // Plural alternatives can repeat a placeholder in one language.
                $enKeys = array_values(array_unique($englishPlaceholders[0]));
                $idKeys = array_values(array_unique($indonesianPlaceholders[0]));
                sort($enKeys);
                sort($idKeys);
                $this->assertSame($enKeys, $idKeys, basename($source).':'.$key);
            }
        }
    }
}
