<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\ActionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Dandy43a;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Dandy43b;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Dandy43c;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Leader;

class _05Dandy43 extends Leader implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();
        $this->Name = "Claude de la Roche";
        $this->Title = "Disgraced Dandy";
        $this->Image = "05Dandy.v4.3.jpg";
        $this->InPlayXImageOffset = -15;
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 14;

        $this->initializeFaction("Montaigne");

        $this->Resolve = 7;
        $this->Combat = 2;
        $this->Finesse = 1;
        $this->Influence = 2;

        $this->CrewCap = 7;
        $this->Panache = 6;

        $this->Traits = [
            "Leader",
            "Scoundrel",
            "Diplomat",
            "Merchant",
            "Montaigne"
        ];

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Text = "<p><b>Action:</b> Engage Claude • Pressure your <b>Valet's</b> location with [Influence] . If successful, claim it. Unlimited.</p>
<p><b>City Action:</b> Draw a card for each <b>City</b> location you control.</p>
<p><b>City Action:</b> Pay [2 Wealth] • Muster a <b>Valet</b> at this location from out of play.</p>";

        $this->resetCard();

        $this->Actions = [
            new Action_05Dandy43a(),
            new Action_05Dandy43b(),
            new Action_05Dandy43c(),
        ];
    }
}
