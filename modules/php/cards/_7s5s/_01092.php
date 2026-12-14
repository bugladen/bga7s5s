<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01092;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Attachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ActionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class _01092 extends Character implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Makepeace Botwighte");
        $this->Image = "01092.jpg";
        $this->ExpansionName = "_7s5s";
        $this->ExpansionNumber = 1;
        $this->CardNumber = 92;

        $this->initializeFaction("Castille");
        $this->Title = clienttranslate("Gracious Cheat");
        $this->Resolve = 4;
        $this->Combat = 2;
        $this->Finesse = 2;
        $this->Influence = 2;

        $this->Traits = [
            clienttranslate("Diplomat"),
            clienttranslate("Scoundrel"),
            clienttranslate("Avalon"),
        ];

        $this->Text = clienttranslate("<p>When a character opposing Makepeace equips a card, it gains +1 cost.</p><p><b>City Action:</b> Target an opposing engaged character with equal or less [Influence] • Move them Home.</p>");

        $this->Actions = [
            new Action_01092(),
        ];

        $this->resetCard();
    }

    public function getEquipDiscount(Theah $theah, Character $performer, Attachment $attachment, array &$explanations): int
    {
        $discount = parent::getEquipDiscount($theah, $performer, $attachment, $explanations);

        // WHY: Fate's Silence blanks the text box — direct getter overrides bypass Theah's
        // event-dispatch skip, so guard the printed equip penalty explicitly.
        if ($this->abilitiesAreBlanked())
        {
            return $discount;
        }

        if ($performer->isNotControlledByPlayer($this->ControllerId) && $performer->Location == $this->Location && $theah->cardInCity($performer))
        {
            $discount -= 1;
            $explanations[] = sprintf($theah->game->translate("%s: +1 because performer is opposing Makepeace Botwighte."), $this->getInjectCode());
        }

        return $discount;
    }
}