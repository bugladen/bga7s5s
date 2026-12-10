<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\theah\events;

class EventTransition extends Event
{
    public string $transition;
    public int $playerId;
    public int $sourceId;
    public string $internalId;
    // WHY default on the declaration: transitions already serialized in the events table lack
    // this property; unserialize keeps the declared default (0 = no per-trigger context).
    public int $contextId = 0;

    public function __construct()
    {
        parent::__construct();

        $this->transition = '';
        $this->playerId = 0;
        $this->sourceId = 0;
        $this->internalId = '';
        $this->priority = Event::TRANSITION_PRIORITY;
    }

    public function getPlayerId(): ?int
    {
        return $this->playerId;
    }

}
