<?php

namespace App\Message;

final readonly class DocumentsMedecinDeposes
{
    /** @param list<int> $fichierIds */
    public function __construct(
        public array $fichierIds,
        public ?int $avisId = null,
        public ?int $reponseId = null,
        public bool $confirmationReception = false,
    ) {
    }
}
