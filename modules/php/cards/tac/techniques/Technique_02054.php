<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\techniques;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IRangedAbility;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelNewRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueCanceled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_02054 extends Technique implements IRangedAbility
{
    public bool $AdversarySufferedWound = false;

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Adversary may suffer a wound. If not, +1 Parry");
    }

    /**
     * WHY: Challenge has no duel round — getDuelRoundOpponent() fatals on a null actor.
     * Adversary is CHOSEN_TARGET via GenerateThreat (Intervene can retarget).
     */
    private function getAdversary(Theah $theah, int $adversaryId = 0): ?Character
    {
        if ($adversaryId)
        {
            return $theah->getCharacterById($adversaryId);
        }

        if ($theah->game->globals->get(Game::IN_DUEL, false))
        {
            $actor = $theah->getDuelRoundActor();
            $adversaryCharId = $theah->getDuelOpponentId($actor->Id);
            return $theah->getCharacterById($adversaryCharId);
        }

        $chosenId = (int) $theah->game->globals->get(Game::CHOSEN_TARGET, 0);
        if (! $chosenId)
        {
            return null;
        }

        return $theah->getCharacterById($chosenId);
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        if ($owner === null)
        {
            return false;
        }

        $inDuel = $theah->game->globals->get(Game::IN_DUEL, false);

        if ($inDuel)
        {
            // WHY: Card targets "your adversary" for the wound choice. Absent-Adversary
            // (rulebook) — participants must share a location to affect each other; hide
            // the technique when the adversary has fled rather than offer a no-op wound.
            $adversary = $theah->getDuelRoundOpponent();
            if ($adversary === null)
            {
                return false;
            }

            return $owner->Location === $adversary->Location;
        }

        // WHY: Group 2 — "adversary" in effect only. Outside duel (challenge
        // TechniqueAvailable), performer is already the host via
        // getAvailableCharacterTechniques. Check CHOSEN_TARGET colocation.
        $chosenId = (int) $theah->game->globals->get(Game::CHOSEN_TARGET, 0);
        if ($chosenId)
        {
            $target = $theah->getCharacterById($chosenId);
            if ($target !== null && $owner->Location !== $target->Location)
            {
                return false;
            }
        }

        return true;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id)
        {
            $this->AdversarySufferedWound = false;
            $owner = $this->getOwningCard($event->theah);
            $owner->IsUpdated = true;

            // WHY: Challenge Resolve runs before Accept/Refuse. The interactive wound
            // choice must not fire on Refuse — defer to EventGenerateChallengeThreat +
            // CHALLENGE_ACCEPTED (04017 shape). In-duel Resolve is the real effect timing.
            if ($event->inDuel)
            {
                $adversary = $event->theah->getCharacterById($event->adversaryId);
                $transition = EventFactory::createTechniqueTransitionEvent($adversary->ControllerId, $owner->Id, "02054", $this->Id);
                $event->theah->queueEvent($transition);
            }
        }

        // WHY: Challenge wound choice — Accept-gated so Refuse does not prompt.
        // Gate on CHALLENGE_ACCEPTED (Intervene sets this without EventChallengeAccepted).
        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id)
        {
            if (! $event->preview && $event->theah->game->globals->get(Game::CHALLENGE_ACCEPTED, false))
            {
                $owner = $this->getOwningCard($event->theah);
                if ($owner !== null)
                {
                    $adversaryId = $event->adversaryId;
                    if (! $adversaryId)
                    {
                        $adversaryId = (int) $event->theah->game->globals->get(Game::CHOSEN_TARGET, 0);
                    }

                    $adversary = $event->theah->getCharacterById($adversaryId);
                    if ($adversary !== null)
                    {
                        $transition = EventFactory::createTechniqueTransitionEvent(
                            $adversary->ControllerId,
                            $owner->Id,
                            "02054",
                            $this->Id
                        );
                        $event->theah->queueEvent($transition);
                    }
                }
            }
        }

        if ($event instanceof EventDuelCalculateTechniqueValues && $event->techniqueId == $this->Id)
        {
            if (! $this->AdversarySufferedWound)
            {
                $owner = $this->getOwningCard($event->theah);
                $event->parry += 1;
                $event->explanations[] = sprintf($event->theah->game->translate("%s: Technique [%s] adds +1 Parry because the adversary did not suffer a wound."), $owner->getInjectCode(), $this->Name);
            }
        }

        if ($event instanceof EventTechniqueCanceled && $event->techniqueId == $this->Id)
        {
            $this->AdversarySufferedWound = false;
            $owner = $this->getOwningCard($event->theah);
            $owner->IsUpdated = true;
        }

        if ($event instanceof EventDuelNewRound || $event instanceof EventDuelEnd)
        {
            $this->AdversarySufferedWound = false;
            $owner = $this->getOwningCard($event->theah);
            if ($owner)
            {
                $owner->IsUpdated = true;
            }
        }
    }

    public function actFromTechniqueWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromTechniqueWithId($game, $state, $stateName, $id);

        if ($state == States::DUEL_CHOOSE_TECHNIQUE_02054
            || $state == States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_02054)
        {
            $owner = $this->getOwningCard($game->theah);
            $adversary = $this->getAdversary($game->theah);
            $adversaryId = $adversary !== null ? $adversary->Id : 0;

            if ($id == 1)
            {
                $this->AdversarySufferedWound = true;
                $owner->IsUpdated = true;
                // WHY: nextState → stRunEvents rebuilds the city from DB before
                // runEvents. IsUpdated is only flushed at the end of each event,
                // so without an immediate write AdversarySufferedWound is lost
                // and +1 Parry still applies after they chose the wound.
                $game->updateCardObjectInDb($owner);

                $woundEvent = EventFactory::createCharacterBeingWoundedEvent($adversaryId, $owner->Id, 1, $owner->getInjectCode(), $this->Id);
                $game->theah->queueEvent($woundEvent);

                $game->notify->all("message", clienttranslate('${player_name} has chosen to suffer a wound.'), [
                    "player_name" => $game->getPlayerNameById($adversary->ControllerId),
                ]);
            }

            if ($id == 2)
            {
                $game->notify->all("message", clienttranslate('${player_name} has declined to suffer a wound. +1 Parry.'), [
                    "player_name" => $game->getPlayerNameById($adversary->ControllerId),
                ]);
            }

            $performer = $this->getOwningCharacter($game->theah);
            $rangedAbilityPlayedEvent = EventFactory::createRangedAbilityPlayedEvent($owner->ControllerId, $owner->Id, $this->Id, $performer->Id, $adversaryId, $adversary->Location);
            $game->theah->queueEvent($rangedAbilityPlayedEvent);
        }

        $game->gamestate->nextState();
    }
}
