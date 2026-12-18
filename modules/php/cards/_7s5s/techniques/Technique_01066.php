<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_01066 extends Technique
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate("+2 Thrust if Adversary is only Enemy at Location");
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
            return false;

        $inDuel = $theah->game->globals->get(Game::IN_DUEL, false);
        if (! $inDuel)
            return false;

        $owner = $this->getOwningCharacter($theah);
        $adversary = $theah->getDuelRoundOpponent();
        if ($adversary === null)
            return false;

        // Location can still have a different single enemy. Require that sole
        // enemy to be the adversary.
        $allCharacters = $theah->getCharactersAtLocation($adversary->Location);
        $enemyCharacters = array_filter($allCharacters, fn($c) => $c->ControllerId != $owner->ControllerId);
        if (count($enemyCharacters) != 1)
            return false;

        $onlyEnemy = reset($enemyCharacters);
        return $onlyEnemy->Id == $adversary->Id;
    }

    /**
     * WHY: "if Adversary is only Enemy at Location" is an effect condition, not just an
     * availability check. A Dame of Swords copy skips isAvailableToPlayer, so the condition
     * must be checked here for the duel Calculate and the Challenge threat alike.
     */
    private function isAdversaryOnlyEnemy(Theah $theah, $adversary, $owner): bool
    {
        if ($adversary === null || $owner === null)
        {
            return false;
        }

        $allCharacters = $theah->getCharactersAtLocation($adversary->Location);
        $enemies = array_values(array_filter($allCharacters, fn($c) => $c->ControllerId != $owner->ControllerId));

        return count($enemies) == 1 && $enemies[0]->Id == $adversary->Id;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventTechniqueCanceled handler not needed

        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id
            && ! $event->theah->game->globals->get(Game::IN_DUEL, false))
        {
            $owner = $this->getOwningCharacter($event->theah);
            $adversary = $event->adversaryId ? $event->theah->getCharacterById($event->adversaryId) : null;
            if ($this->isAdversaryOnlyEnemy($event->theah, $adversary, $owner))
            {
                $event->adversaryThreat += 2;
                $event->explanations[] = sprintf($event->theah->game->translate("%s: Technique [%s] adds 2 Threat if Adversary is only Enemy at Location."), $owner->getInjectCode(), $this->Name);
            }
        }

        if ($event instanceof EventDuelCalculateTechniqueValues && $event->techniqueId == $this->Id
            && $this->isAdversaryOnlyEnemy($event->theah, $event->theah->getDuelRoundOpponent(), $this->getOwningCharacter($event->theah)))
        {
            $owner = $this->getOwningCharacter($event->theah);
            $event->thrust += 2;
            $event->explanations[] = sprintf($event->theah->game->translate("%s: Technique [%s] adds 2 Thrust if Adversary is only Enemy at Location."), $owner->getInjectCode(), $this->Name);
        }
    }
}