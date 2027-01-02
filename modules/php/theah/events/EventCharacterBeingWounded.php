<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\theah\events;

class EventCharacterBeingWounded extends Event
{
    public int $characterId;
    public int $sourceId;
    public string $abilityId;
    public int $wounds;
    public string $reason;
    // WHY default on the declaration: wounds already serialized in the events table lack it.
    /** @var int[] Reaction cards whose controller already declined to replace this wound. */
    public array $cancelDeclinedByCardIds = [];

    public function __construct()
    {
        parent::__construct();

        $this->characterId = 0;
        $this->sourceId = 0;
        $this->abilityId = '';
        $this->wounds = 0;
        $this->reason = '';

        $this->runEventHubAfterCards = true;
    }
}