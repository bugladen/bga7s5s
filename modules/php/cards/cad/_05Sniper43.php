<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Sniper43a;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Sniper43b;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques\Technique_05Sniper43;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ReactionTrait;

class _05Sniper43 extends Character implements IHasReactions
{
    use ReactionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Name = "Frau Eleanor";
        $this->Title = "Hidden Huntress";
        $this->Image = "05Sniper.v4.3.jpg";
        $this->InPlayXImageOffset = -20;
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 22;

        $this->initializeFaction("Eisen");

        $this->Resolve = 4;
        $this->Combat = 2;
        $this->Finesse = 3;
        $this->Influence = 1;

        $this->Traits = [
            "Hunter",
            "Höpken",
            "Eisen"
        ];

        $this->Text = "<p><b>Reaction:</b> After Eleanor equips a Ranged Weapon • Draw a card.</p>
<p><b>Covert Reaction:</b> When a challenge is issued at this location or an adjacent one • Wound the challenger or the challenged character.</p>
<p><b>Technique:</b> Gain Lethal.</p>";

        $this->resetCard();

        $this->Reactions = [
            new Reaction_05Sniper43a(),
            new Reaction_05Sniper43b(),
        ];

        $this->Techniques = [
            new Technique_05Sniper43(),
        ];
    }
}
