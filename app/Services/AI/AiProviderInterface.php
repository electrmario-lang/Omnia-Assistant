<?php

namespace App\Services\AI;

interface AiProviderInterface
{
    public function generate(array $messages, array $context = []): array;
}