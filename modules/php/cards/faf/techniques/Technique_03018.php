<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_03018 extends Technique
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate("+1 Thrust if the adversary is a Sorcerer");
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        if (! $theah->game->globals->get(Game::IN_DUEL, false))
        {
            return false;
        }

        $adversary = $theah->getDuelRoundOpponent();
        if ($adversary === null)
        {
            return false;
        }

        return $adversary->hasTrait("Sorcerer");
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventTechniqueCanceled handler not needed

        // WHY: Dame of Swords copy on a Challenge. "If the adversary is a Sorcerer" is an effect
        // condition, so it is checked here (copies skip isAvailableToPlayer).
        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id
            && ! $event->theah->game->globals->get(Game::IN_DUEL, false))
        {
            $owner = $this->getOwningCard($event->theah);
            $adversary = $event->adversaryId ? $event->theah->getCharacterById($event->adversaryId) : null;
            if ($adversary !== null && $adversary->hasTrait("Sorcerer"))
            {
                $event->adversaryThreat += 1;
                $event->explanations[] = sprintf($event->theah->game->translate("%s: Technique [%s] adds 1 Threat."), $owner->getInjectCode(), $this->Name);
            }
        }

        if ($event instanceof EventDuelCalculateTechniqueValues && $event->techniqueId == $this->Id
            && ($event->theah->getDuelRoundOpponent()?->hasTrait("Sorcerer") ?? false))
        {
            $owner = $this->getOwningCard($event->theah);
            $event->thrust += 1;
            $event->explanations[] = sprintf($event->theah->game->translate("%s: Technique [%s] adds 1 Thrust."), $owner->getInjectCode(), $this->Name);
        }
    }
}
