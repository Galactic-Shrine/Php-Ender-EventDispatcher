<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\EventDispatcher;

interface StoppableEventInterface
{
    public function IsPropagationStopped(): bool;
}
