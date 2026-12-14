<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\bas;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\techniques\Technique_04033;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengerSwapped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDefenderSwapped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelStarted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class _04033 extends Character
{
    // WHY: Track apply so we only removeTrait what we granted (and once).
    public bool $DuelTraitsApplied = false;

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Iago Carlos de Soldano");
        $this->Title = clienttranslate("La Navaja");
        $this->Image = "04033.jpg";
        $this->ExpansionName = "bas";
        $this->ExpansionNumber = 4;
        $this->CardNumber = 33;

        $this->initializeFaction("Castille");

        $this->InPlayXImageOffset = 10;

        $this->Resolve = 4;
        $this->Combat = 2;
        $this->Finesse = 3;
        $this->Influence = 2;

        $this->Traits = [
            clienttranslate("Duelist"),
            clienttranslate("Academic"),
            clienttranslate("Razor"),
            clienttranslate("Castille")
        ];

        $this->Text = clienttranslate("<p>While Iago is participating in a duel, he gains <b>Pirate</b> and <b>Scoundrel</b>.</p>
<p><b>Technique:</b> +1[Thrust] or +1[Parry]. At the start of the adversary's next round, you may add a threat to Iago.</p>");

        $this->resetCard();

        $this->Techniques = [
            new Technique_04033(),
        ];
    }

    // WHY: Fate's Silence skips handleEvent — duel traits would stay stamped if silenced mid-duel.
    public function onAbilitiesBlanked(Theah $theah): void
    {
        $this->clearDuelTraitsFromTheah($theah);
    }

    public function onAbilitiesUnblanked(Theah $theah): void
    {
        if ($this->IsDying || $this->ControllerId == 0 || $theah->game->characterIsInDiscardOrLocker($this))
        {
            return;
        }

        if ($theah->game->globals->get(Game::IN_DUEL, false)
            && ($this->hasCondition(Game::DUEL_CHALLENGER) || $this->hasCondition(Game::DUEL_DEFENDER)))
        {
            $this->applyDuelTraitsFromTheah($theah);
        }
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($this->abilitiesAreBlanked())
        {
            return;
        }

        if ($event instanceof EventDuelStarted)
        {
            if ($event->challengerId == $this->Id || $event->defenderId == $this->Id)
            {
                $this->applyDuelTraits($event);
            }
        }

        if ($event instanceof EventDuelEnd)
        {
            $this->clearDuelTraits($event);
        }

        if ($event instanceof EventDefenderSwapped)
        {
            if ($event->newDefenderId == $this->Id)
            {
                $this->applyDuelTraits($event);
            }
            else if ($event->oldDefenderId == $this->Id)
            {
                $this->clearDuelTraits($event);
            }
        }

        if ($event instanceof EventChallengerSwapped)
        {
            if ($event->newChallengerId == $this->Id)
            {
                $this->applyDuelTraits($event);
            }
            else if ($event->oldChallengerId == $this->Id)
            {
                $this->clearDuelTraits($event);
            }
        }
    }

    private function applyDuelTraits(Event $event): void
    {
        $this->applyDuelTraitsFromTheah($event->theah);
    }

    private function applyDuelTraitsFromTheah(Theah $theah): void
    {
        if ($this->DuelTraitsApplied)
        {
            return;
        }

        if ($this->ControllerId == 0 || $theah->game->characterIsInDiscardOrLocker($this))
        {
            return;
        }

        $this->addTrait($theah->game, "Pirate");
        $this->addTrait($theah->game, "Scoundrel");
        $this->DuelTraitsApplied = true;
        $this->IsUpdated = true;
    }

    private function clearDuelTraits(Event $event): void
    {
        $this->clearDuelTraitsFromTheah($event->theah);
    }

    private function clearDuelTraitsFromTheah(Theah $theah): void
    {
        if (! $this->DuelTraitsApplied)
        {
            return;
        }

        $this->removeTrait($theah->game, "Pirate");
        $this->removeTrait($theah->game, "Scoundrel");
        $this->DuelTraitsApplied = false;
        $this->IsUpdated = true;
    }
}
