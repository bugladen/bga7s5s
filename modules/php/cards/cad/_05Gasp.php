<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\ActionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Gasp;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IRiskThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Risk;

class _05Gasp extends Risk implements IHasActions, IRiskThatTargetsCharacters
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Fear";
        $this->Image = "05Gasp.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 10;

        $this->initializeFaction("Vodacce");

        $this->WealthCost = 0;

        $this->Riposte = 0;
        $this->Parry = 3;
        $this->Thrust = 2;

        $this->Traits = [
            "Demoralize",
            "Duress"
        ];

        $this->Text = "<p><b>City Action:</b> Target an opposing wounded non-<b>Leader</b> • Move them <b>Home</b>.</p>";

        $this->resetCard();

        $this->Actions = [
            new Action_05Gasp(),
        ];
    }
}
