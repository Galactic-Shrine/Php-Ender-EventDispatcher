<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\EventDispatcher;

use GalacticShrine\Translation\Contracts\ExceptionMessages;

/** Dispatches object events to listeners registered for their class, parents or interfaces. */
final class EventDispatcher
{
    /** @var array<string, array<string, array{Callback: \Closure, Priority: int, Sequence: int}>> */
    private array $Listeners = [];
    private int $Sequence = 0;

    /** Returns an opaque listener ID for explicit removal. */
    public function AddListener(string $EventType, callable $Listener, int $Priority = 0): string
    {
        if ($EventType === '') {
            $Exception = new \InvalidArgumentException('Event type cannot be empty.');
            if (class_exists(ExceptionMessages::class)) {
                ExceptionMessages::Attach(
                    $Exception,
                    'ender.event.type_required',
                );
            }
            throw $Exception;
        }
        $Id = 'listener-' . ++$this->Sequence;
        $this->Listeners[$EventType][$Id] = [
            'Callback' => \Closure::fromCallable($Listener),
            'Priority' => $Priority,
            'Sequence' => $this->Sequence,
        ];
        return $Id;
    }

    public function RemoveListener(string $ListenerId): bool
    {
        foreach ($this->Listeners as $Type => $Listeners) {
            if (!isset($Listeners[$ListenerId])) { continue; }
            unset($this->Listeners[$Type][$ListenerId]);
            if ($this->Listeners[$Type] === []) { unset($this->Listeners[$Type]); }
            return true;
        }
        return false;
    }

    public function Dispatch(object $Event): object
    {
        $Calls = [];
        foreach ($this->Listeners as $Type => $Listeners) {
            if (!is_a($Event, $Type)) { continue; }
            foreach ($Listeners as $Id => $Listener) {
                $Calls[] = ['Id' => $Id, 'Type' => $Type, ...$Listener];
            }
        }
        usort($Calls, static fn (array $A, array $B): int =>
            ($B['Priority'] <=> $A['Priority']) ?: ($A['Sequence'] <=> $B['Sequence']));
        foreach ($Calls as $Call) {
            if ($Event instanceof StoppableEventInterface && $Event->IsPropagationStopped()) { break; }
            // A listener removed mid-dispatch is not invoked from a stale snapshot.
            if (!isset($this->Listeners[$Call['Type']][$Call['Id']])) { continue; }
            ($Call['Callback'])($Event);
        }
        return $Event;
    }
}
