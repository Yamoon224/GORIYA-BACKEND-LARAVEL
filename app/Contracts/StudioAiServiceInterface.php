<?php

namespace App\Contracts;

interface StudioAiServiceInterface
{
    /**
     * Propose un brouillon pour un format du studio.
     *
     * @param  array<string, mixed>  $facts  ce que l'on sait du candidat
     * @param  array{headline: string, story: string, items: list<array<string, string>>}  $draft
     * @return ?array{headline: string, story: string, items: list<array<string, string>>}
     *                                                                                     null si l'IA n'a pas répondu
     */
    public function suggest(string $format, array $facts, array $draft): ?array;
}
