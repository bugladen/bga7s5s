<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\theah\events;

class EventLocationBecomesUncontrolled extends Event
{
    public int $playerId;
    public string $location;
    // WHY: Hub clears Controller before card handleEvent (runEventHubAfterCards=false).
    // EventHub stamps the prior controller here so "lose control" Reactions can gate on it.
    // playerId is the acting/causing player and is NOT always the previous controller (Glass).
    public int $previousControllerId;

    public function __construct()
    {
        parent::__construct();

        $this->playerId = 0;
        $this->location = '';
        $this->previousControllerId = 0;
    }
}