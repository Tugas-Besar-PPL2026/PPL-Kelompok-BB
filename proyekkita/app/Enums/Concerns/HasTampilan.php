<?php

namespace App\Enums\Concerns;

use App\Enums\Attributes\Tampilan;
use ReflectionEnumBackedCase;

/**
 * Label bahasa Indonesia, warna badge, dan daftar pilihan untuk enum status.
 * Setiap case diberi attribute #[Tampilan(label, badge)], jadi label() dan badge() tidak perlu ditulis ulang di setiap enum.
 */
trait HasTampilan
{
    /** Label bahasa Indonesia yang tampil di antarmuka. */
    public function label(): string
    {
        return $this->tampilan()->label;
    }

    /** Kelas warna badge di CSS (ok, warn, bad, info, grey, pur). */
    public function badge(): string
    {
        return $this->tampilan()->badge;
    }

    /** @return array<string, string> nilai => label, untuk select/filter */
    public static function options(): array
    {
        return array_column(array_map(fn (self $s) => ['v' => $s->value, 'l' => $s->label()], self::cases()), 'l', 'v');
    }

    /** Attribute #[Tampilan] milik case ini, dibaca sekali lalu disimpan. */
    private function tampilan(): Tampilan
    {
        static $cache = [];

        return $cache[$this->name] ??= (new ReflectionEnumBackedCase(self::class, $this->name))
            ->getAttributes(Tampilan::class)[0]
            ->newInstance();
    }
}
