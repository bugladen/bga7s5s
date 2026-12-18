<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueCanceled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_05Bogeyman extends Technique
{
    // WHY: Choice happens in Resolve before Calculate (createTechniqueTransitionEvent is HIGHEST_PRIORITY).
    // false = Riposte (zombie default); true = Thrust.
    public bool $UseThrust = false;

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "If the adversary is wounded: +1 Thrust or +1 Riposte";
        $this->UseThrust = false;
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        // WHY: "If the adversary is wounded" is a cost before the • — needs duel
        // opponent state (Technique_03002 Aja). Outside a duel there is no adversary.
        if (! $theah->game->globals->get(Game::IN_DUEL, false))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        if ($owner === null)
        {
            return false;
        }

        $actor = $theah->getDuelRoundActor();
        if ($actor === null || $actor->Id !== $owner->Id)
        {
            return false;
        }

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

        // WHY: Duel-only transition — Dame of Swords copies on Challenge run with inDuel=false at 4580.
        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id && $event->inDuel)
        {
            $owner = $this->getOwningCharacter($event->theah);
            if ($owner === null)
            {
                return;
            }

            $this->UseThrust = false;
            $owner->IsUpdated = true;

            // WHY createTechniqueTransitionEvent: HIGHEST_PRIORITY so Thrust/Riposte choice
            // completes before EventDuelCalculateTechniqueValues (queued after Resolve).
            $transition = EventFactory::createTechniqueTransitionEvent(
                $owner->ControllerId,
                $owner->Id,
                "05Bogeyman",
                $this->Id
            );
            $event->theah->queueEvent($transition);

            $this->setUsed($event->theah, true);
        }

        // WHY: Dame of Swords copy on a Challenge. The Thrust/Riposte picker is duel-only and Riposte
        // does nothing on a Challenge, so the copy takes +1 Thrust (as threat). Its "wounded" clause
        // is before the colon (a cost), and copies do not take costs.
        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id
            && $this->IsTemporaryCopy && ! $event->theah->game->globals->get(Game::IN_DUEL, false))
        {
            $owner = $this->getOwningCharacter($event->theah);
            $event->adversaryThreat += 1;
            $event->explanations[] = sprintf(
                "%s: Technique [%s] adds +1 Threat.",
                $owner !== null ? $owner->getInjectCode() : $this->Name,
                $this->Name
            );
        }

        if ($event instanceof EventDuelCalculateTechniqueValues && $event->techniqueId == $this->Id)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $inject = $owner !== null ? $owner->getInjectCode() : $this->Name;

            if ($this->UseThrust)
            {
                $event->thrust += 1;
                $event->explanations[] = sprintf(
                    "%s: Technique [%s] adds +1 Thrust.",
                    $inject,
                    $this->Name
                );
            }
            else
            {
                $event->riposte += 1;
                $event->explanations[] = sprintf(
                    "%s: Technique [%s] adds +1 Riposte.",
                    $inject,
                    $this->Name
                );
            }
        }

        if ($event instanceof EventTechniqueCanceled && $event->techniqueId == $this->Id)
        {
            $this->clearChoice($event->theah);
        }

        if ($event instanceof EventDuelEnd)
        {
            $this->clearChoice($event->theah);
        }
    }

    private function clearChoice(Theah $theah): void
    {
        $this->UseThrust = false;
        $owner = $this->getOwningCard($theah);
        if ($owner !== null)
        {
            $owner->IsUpdated = true;
        }
    }

    public function actFromTechniqueWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromTechniqueWithId($game, $state, $stateName, $id);

        if ($state == States::DUEL_CHOOSE_TECHNIQUE_05BOGEYMAN)
        {
            $owner = $this->getOwningCharacter($game->theah);

            // WHY: EventHub zeroes Technique Riposte when every combat card this round
            // is DashedRiposte — do not accept the choice.
            if ($id == 0 && $game->theah->currentRoundCombatCardsHaveDashedRiposte())
            {
                throw new \Bga\GameFramework\UserException("Riposte is not available — the combat card has dashed Riposte.");
            }

            if ($id != 0 && $id != 1)
            {
                throw new \Bga\GameFramework\UserException("Invalid Technique choice.");
            }

            $this->UseThrust = $id == 1;
            if ($owner !== null)
            {
                $owner->IsUpdated = true;
            }

            if ($this->UseThrust)
            {
                $game->notify->all("message", '${player_name} chooses +1 Thrust for ${owner_inject_code}\'s Technique.', [
                    "player_name" => $game->getActivePlayerName(),
                    "owner_inject_code" => $owner !== null ? $owner->getInjectCode() : $this->Name,
                ]);
            }
            else
            {
                $game->notify->all("message", '${player_name} chooses +1 Riposte for ${owner_inject_code}\'s Technique.', [
                    "player_name" => $game->getActivePlayerName(),
                    "owner_inject_code" => $owner !== null ? $owner->getInjectCode() : $this->Name,
                ]);
            }

            $game->gamestate->nextState();
        }
    }
}
