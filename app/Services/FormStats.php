<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Στατιστικά απάντησης μιας φόρμας όπως εμφανίζονται στη λίστα του admin.
 *
 * @param  int  $answered  πόσοι απάντησαν
 * @param  int|string  $shouldHave  πόσοι θα έπρεπε να απαντήσουν ('∞' για φόρμες για όλους τους εκπαιδευτικούς)
 * @param  float  $percent  ποσοστό ολοκλήρωσης
 * @param  bool  $missingFields  αν κάποιος δεν συμπλήρωσε όλα τα πεδία
 */
final readonly class FormStats
{
    public function __construct(
        public int $answered,
        public int|string $shouldHave,
        public float $percent,
        public bool $missingFields,
    ) {}
}
