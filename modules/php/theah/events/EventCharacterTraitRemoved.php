<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\theah\events;

class EventCharacterTraitRemoved extends Event
{
    public int $playerId;
    public int $characterId;
    public string $trait;

    public function __construct()
    {
        parent::__construct();

        $this->playerId = 0;
        $this->characterId = 0;
        $this->trait = '';
    }
}
