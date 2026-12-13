<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_01128 extends Technique
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate("+1 Parry and +1 Thrust");
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        // WHY: Challenge has no duel round actor — use the equipped host. Parry does
        // nothing for challenge threat, so outside a duel only offer when Combat ≥ 3
        // (the +1 Thrust half). In-duel still offers for either gate.
        if ($theah->game->globals->get(Game::IN_DUEL, false))
        {
            $actor = $theah->getDuelRoundActor();
            if ($actor === null)
            {
                return false;
            }

            return $actor->ModifiedFinesse >= 2 || $actor->ModifiedCombat >= 3;
        }

        $host = $this->getOwningCharacter($theah);
        if ($host === null)
        {
            return false;
        }

        return $host->ModifiedCombat >= 3;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventTechniqueCanceled handler not needed

        // WHY: Challenge has no EventDuelCalculateTechniqueValues — +1 Thrust becomes
        // +1 adversary threat here (Technique_PlusOneThrust / 04017). Parry is duel-only.
        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id)
        {
            // WHY: techniqueId already identifies the activated challenge technique.
            // getOwningCharacter() is null after lethal Stiletto unequips the host —
            // fall back to actorId for the Combat re-check (same ownership shape as
            // Technique_PlusOneThrust).
            $ownerChar = $this->getOwningCharacter($event->theah);
            if ($ownerChar === null || $ownerChar->Id == $event->actorId)
            {
                $combatSource = $ownerChar ?? $event->theah->getCharacterById($event->actorId);
                if ($combatSource !== null && $combatSource->ModifiedCombat >= 3)
                {
                    $owner = $this->getOwningCard($event->theah);
                    $event->adversaryThreat += 1;
                    $event->explanations[] = sprintf(
                        $event->theah->game->translate("%s: Technique [%s] adds 1 Threat."),
                        $owner->getInjectCode(),
                        $this->Name
                    );
                }
            }
        }

        if ($event instanceof EventDuelCalculateTechniqueValues && $event->techniqueId == $this->Id)
        {
            $actor = $event->theah->getDuelRoundActor();
            $owner = $this->getOwningCard($event->theah);
            if ($actor->ModifiedFinesse >= 2)
            {
                $event->parry += 1;
                $event->explanations[] = sprintf($event->theah->game->translate("%s: Technique [%s] adds +1 Parry."), $owner->getInjectCode(), $this->Name);
            }

            if ($actor->ModifiedCombat >= 3)
            {
                $event->thrust += 1;
                $event->explanations[] = sprintf($event->theah->game->translate("%s: Technique [%s] adds +1 Thrust."), $owner->getInjectCode(), $this->Name);
            }
        }
    }
}
