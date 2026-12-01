<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\ActionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Sawbonesa;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Sawbonesb;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;

class _05Sawbones extends Character implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Dmitri Morozov";
        $this->Title = "Bloodied Bonesetter";
        $this->Image = "05Sawbones.v4.1.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 23;

        $this->initializeFaction("Vodacce");

        $this->Resolve = 3;
        $this->Combat = 2;
        $this->Finesse = 2;
        $this->Influence = 2;

        $this->Traits = [
            "Academic",
            "Surgeon",
            "Ussura"
        ];

        $this->Text = "<p><b>City Action:</b> Wound your character at this location and target another character at this location • The targeted character 
heals two wounds.</p>
<p><b>Covert Action:</b> Send a character in your discard pile to <b>The Locker</b> • Draw a card.</p>";

        $this->resetCard();

        $this->Actions = [
            new Action_05Sawbonesa(),
            new Action_05Sawbonesb(),
        ];
    }
}
