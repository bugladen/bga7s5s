<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Molotova;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Molotovb;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ReactionTrait;

class _05Molotov extends Character implements IHasReactions
{
    use ReactionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Name = "Volya Morozov";
        $this->Title = "Sorcerer Duelist";
        $this->Image = "05Molotov.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 14;

        $this->initializeFaction("Ussura");

        $this->Resolve = 5;
        $this->Combat = 2;
        $this->Finesse = 2;
        $this->Influence = 1;

        $this->Traits = [
            "Duelist",
            "Sorcerer",
            "Ussura"
        ];

        $this->Text = "<p><b>City Reaction:</b> After you lose control of a location • En garde Volya.</p>
<p><b>Covert Reaction:</b> When you initiate a pressure at this location • You succeed even if tied.</p>";

        $this->resetCard();

        $this->Reactions = [
            new Reaction_05Molotova(),
            new Reaction_05Molotovb(),
        ];
    }
}
