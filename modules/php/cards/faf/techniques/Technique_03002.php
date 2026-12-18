<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_03002 extends Technique
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate("If the adversary is wounded, Gain Lethal");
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

        // Gambling Technique: actor must have gambled for their combat card this round.
        if (! $theah->game->globals->get(Game::DUEL_GAMBLED, false))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        $actor = $theah->getDuelRoundActor();
        if ($actor === null || $actor->Id !== $owner->Id)
        {
            return false;
        }

        // Condition: "If the adversary is wounded".
        $adversary = $theah->getDuelRoundOpponent();
        if ($adversary === null || $adversary->Wounds <= 0)
        {
            return false;
        }

        return true;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventTechniqueCanceled handler not needed

        // WHY: Dame of Swords copy on a Challenge. Lethal only matters once the Challenge is accepted,
        // and only when the adversary is wounded (an effect condition, so checked here).
        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id
            && ! $event->preview && ! $event->theah->game->globals->get(Game::IN_DUEL, false)
            && $event->theah->game->globals->get(Game::CHALLENGE_ACCEPTED, false))
        {
            $owner = $this->getOwningCharacter($event->theah);
            $adversary = $event->adversaryId ? $event->theah->getCharacterById($event->adversaryId) : null;
            if ($owner !== null && $owner->Id == $event->actorId && $adversary !== null && $adversary->Wounds > 0)
            {
                $event->theah->queueEvent(EventFactory::createGainLethalEvent($event->actorId, $event->theah));
            }
        }

        if ($event instanceof EventDuelCalculateTechniqueValues && $event->techniqueId == $this->Id
            && ($event->theah->getDuelRoundOpponent()?->Wounds ?? 0) > 0)
        {
            $lethalEvent = EventFactory::createGainLethalEvent($event->actorId, $event->theah);
            $event->theah->queueEvent($lethalEvent);
        }
    }
}
