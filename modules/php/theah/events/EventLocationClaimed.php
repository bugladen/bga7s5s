<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\theah\events;

class EventLocationClaimed extends Event
{
    public int $playerId;
    public ?int $performerId;
    public string $location;
    // WHY: Hub overwrites Controller before card handleEvent (runEventHubAfterCards=false).
    // EventHub stamps the prior controller here so "lose control" Reactions can gate on it.
    public int $previousControllerId;

    public function __construct()
    {
        parent::__construct();

        $this->previousControllerId = 0;
    }
 
}