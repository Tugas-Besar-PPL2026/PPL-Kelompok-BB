<?php

namespace App\Enums\Attributes;

use Attribute;

/**
 * Label bahasa Indonesia dan kelas warna badge untuk satu case enum status.
 * Contoh: #[Tampilan('Draf', 'grey')] di atas case Draft.
 */
#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final class Tampilan
{
    public function __construct(
        public readonly string $label,
        public readonly string $badge,
    ) {
    }
}
