<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\ActionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Bogeyman;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques\Technique_05Bogeyman;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;

class _05Bogeyman extends Character implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Il Ragno";
        $this->Title = "Masked Monster";
        $this->Image = "05Bogeyman.jpg";
        $this->ExpansionName = "cad";
        $this->ExpansionNumber = 5;
        $this->CardNumber = 4;

        $this->initializeFaction("Vodacce");

        $this->Resolve = 4;
        $this->Combat = 2;
        $this->Finesse = 3;
        $this->Influence = 0;

        $this->Traits = [
            "Duelist",
            "Monster",
            "Red Hand",
            "Assassin"
        ];

        $this->Text = "<p><b>City Action:</b> Il Ragno issues a [Combat] challenge to target opposing wounded character.</p>
<p>Technique: If the adversary is wounded • +1 [Thrust] or +1 [Riposte].</p>";

        $this->resetCard();

        $this->Actions = [
            new Action_05Bogeyman(),
        ];

        // Character already implements IHasTechniques / TechniqueTrait
        $this->Techniques = [
            new Technique_05Bogeyman(),
        ];
    }
}
