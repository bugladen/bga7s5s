<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\ActionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Cornered;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Cornered;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IRiskThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ReactionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Risk;

class _05Cornered extends Risk implements IHasActions, IHasReactions, IRiskThatTargetsCharacters
{
    use ActionTrait;
    use ReactionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Name = "Nowhere to Run";
        $this->Image = "05Cornered.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 12;

        $this->initializeFaction("Vodacce");

        $this->WealthCost = 1;

        $this->Riposte = 0;
        $this->Parry = 2;
        $this->Thrust = 3;

        $this->Traits = [
            "Villainous",
            "Relentless",
            "Hunt"
        ];

        $this->Text = "<p><b>Action:</b> Move target wounded enemy to your <b>Duelist</b> or <b>Thug's</b> <b>City</b> Location.</p>
<p><b>Reaction:</b> When the adversary would move during a duel • Cancel the movement and wound the adversary.</p>";

        $this->resetCard();

        $this->Actions = [
            new Action_05Cornered(),
        ];

        $this->Reactions = [
            new Reaction_05Cornered(),
        ];
    }
}
