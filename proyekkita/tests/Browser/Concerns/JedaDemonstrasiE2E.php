<?php

namespace Tests\Browser\Concerns;

use Laravel\Dusk\Browser;

/** Jeda visual saja. Tidak menjalankan setup, migration, factory, atau autentikasi khusus. */
trait JedaDemonstrasiE2E
{
    protected function newBrowser($driver)
    {
        return new class($driver) extends Browser {
            public function visit($url) { return $this->jeda(parent::visit($url)); }
            public function type($field, $value) { return $this->jeda(parent::type($field, $value)); }
            public function select($field, $value = null) { return $this->jeda(parent::select($field, $value)); }
            public function radio($field, $value) { return $this->jeda(parent::radio($field, $value)); }
            public function check($field, $value = null) { return $this->jeda(parent::check($field, $value)); }
            public function uncheck($field, $value = null) { return $this->jeda(parent::uncheck($field, $value)); }
            public function press($button) { return $this->jeda(parent::press($button)); }
            public function click($selector = null) { return $this->jeda(parent::click($selector)); }
            public function clickAtXPath($expression) { return $this->jeda(parent::clickAtXPath($expression)); }
            public function clickLink($link, $element = 'a') { return $this->jeda(parent::clickLink($link, $element)); }
            public function attach($field, $path) { return $this->jeda(parent::attach($field, $path)); }

            private function jeda($hasil)
            {
                // DUSK_JEDA must remain 500 for the existing PBI-31–33 MySQL guard.
                // DUSK_JEDA_DEMO is optional and only read when this trait is activated.
                $ms = max(0, (int) env('DUSK_JEDA_DEMO', env('DUSK_JEDA', 500)));
                if ($ms > 0) {
                    usleep($ms * 1000);
                }

                return $hasil;
            }
        };
    }
}
