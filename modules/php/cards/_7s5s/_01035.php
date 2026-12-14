<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01035;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ActionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Leader;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class _01035 extends Leader implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Kaspar Dietrich");
        $this->Image = "01035.jpg";
        $this->ExpansionName = "_7s5s";
        $this->ExpansionNumber = 1;
        $this->CardNumber = 35;

        $this->initializeFaction("Eisen");
        $this->Title = clienttranslate("Old Iron");
        $this->Resolve = 9;
        $this->Combat = 3;
        $this->Finesse = 2;
        $this->Influence = 2;
        $this->CrewCap = 6;
        $this->Panache = 6;

        $this->Traits = [
            clienttranslate("Leader"),
            clienttranslate("Hero"),
            clienttranslate("General"),
            clienttranslate("Eisen"),
        ];

        $this->Text = clienttranslate("<p>When Kaspar parleys, he gains +2 [Influence].</p><p><b>City Action:</b> Engage Kaspar • Reveal cards from the City Deck until you find a Mercenary. Kaspar may recruit it and can parley even while engaged. Sink the rest.</p>");

        $this->resetCard();

        $this->Actions = [
            new Action_01035(),
        ];
    }

    public function getParleyDiscount(Theah $theah, Character $performer, bool $parleying, Array &$explanations) : int
    {
        $discount = parent::getParleyDiscount($theah, $performer, $parleying, $explanations);

        if ($this->abilitiesAreBlanked())
        {
            return $discount;
        }

        if ($performer->Id == $this->Id && $parleying)
        {
            $discount += 2;
            $explanations[] = sprintf($theah->game->translate("%s: -2 because performer is Kaspar Dietrich."), $this->getInjectCode());
        }

        return $discount;
    }

}