<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Snek;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\FactionAttachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ReactionTrait;

class _05Snek extends FactionAttachment implements IHasReactions
{
    use ReactionTrait;

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Miasma";
        $this->Title = "Ssssssssssnek";
        $this->Image = "05Snek.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 11;

        $this->initializeFaction("Vodacce");

        // WHY: WealthCost / combat-card stats from art (CAD-11). Parry is printed −1.
        $this->WealthCost = 1;

        $this->ResolveModifier = 1;
        $this->CombatModifier = 0;
        $this->FinesseModifier = 0;
        $this->InfluenceModifier = 0;

        $this->Riposte = 1;
        $this->Parry = -1;
        $this->Thrust = 1;

        $this->Traits = [
            "Sorcery",
            "Animal",
            "Serpent",
            "Familiar",
            "Unique"
        ];

        $this->Text = "<p><b>Reaction:</b> When the equipped character's adversary would resolve a <b>Maneuver</b> or <b>Technique</b>, wound the equipped character • Cancel the effects.</p>";

        $this->resetCard();

        $this->Reactions = [
            new Reaction_05Snek(),
        ];
    }
}
