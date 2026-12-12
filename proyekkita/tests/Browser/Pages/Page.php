<?php

namespace Tests\Browser\Pages;

use Laravel\Dusk\Browser;
use Laravel\Dusk\Page as BasePage;

abstract class Page extends BasePage
{
    /**
     * Get the global element shortcuts for the site.
     *
     * @return array<string, string>
     */
    public static function siteElements(): array
    {
        return [
            '@element' => '#selector',
        ];
    }

    /**
     * Memberi jeda tambahan agar alur pengujian browser mudah diikuti.
     */
    public function slowPause(Browser $browser, int $seconds = 2): void
    {
        $browser->pause($seconds * 1000);
    }
}