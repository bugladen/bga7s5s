<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique_PlusOneParry;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Technique_05Serenissima extends Technique_PlusOneParry
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        // Parent wraps clienttranslate("+1 Parry"); overwrite for the prototype test class.
        $this->Name = "Discard a Card; +1 Parry; Adversary Discards at Random";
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
            return $theah->getDuelRoundOpponent();
        }

        $chosenId = (int) $theah->game->globals->get(Game::CHOSEN_TARGET, 0);
        if (! $chosenId)
        {
            return null;
        }

        return $theah->getCharacterById($chosenId);
    }

    /**
     * WHY: Parent PlusOneParry hard-gates IN_DUEL. Override completely to allow
     * challenge availability. +1 Parry is calc-only (EventDuelCalculateTechniqueValues)
     * — it has no effect on challenge threat and needs no extra wiring.
     */
    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        // WHY: Skip parent::isAvailableToPlayer (PlusOneParry hard IN_DUEL).
        // Duplicate the base Technique gate for blanked Characters.
        $ownerCard = $this->getOwningCard($theah);
        if ($ownerCard instanceof Character && $ownerCard->abilitiesAreBlanked())
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        if ($owner === null)
        {
            return false;
        }

        // WHY: Group 2 — "adversary" in effect only. Soft-gate actor==owner when
        // IN_DUEL (04017 shape); outside duel (challenge TechniqueAvailable), performer
        // is already the host via getAvailableCharacterTechniques.
        if ($theah->game->globals->get(Game::IN_DUEL, false))
        {
            $actor = $theah->getDuelRoundActor();
            if ($actor === null || $actor->Id !== $owner->Id)
            {
                return false;
            }
        }

        // WHY: "Discard a card" is left of • — cost gate. Empty hand cannot pay.
        $hand = $theah->getCardObjectsAtLocation(Game::LOCATION_HAND, $owner->ControllerId);
        return count($hand) > 0;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventTechniqueCanceled handler not needed

        if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id)
        {
            // WHY: Challenge Resolve runs before Accept/Refuse. The discard cost +
            // random adversary discard must not fire on Refuse — defer to
            // EventGenerateChallengeThreat + CHALLENGE_ACCEPTED (04017 shape).
            // In-duel Resolve is the real effect timing.
            if ($event->inDuel)
            {
                $owner = $this->getOwningCharacter($event->theah);
                // WHY createTechniqueTransitionEvent: HIGHEST_PRIORITY so the discard cost
                // picker finishes before Calculate applies +1 Parry (02006 / Dabney shape).
                $transition = EventFactory::createTechniqueTransitionEvent(
                    $owner->ControllerId,
                    $owner->Id,
                    "05Serenissima",
                    $this->Id
                );
                $event->theah->queueEvent($transition);
            }
        }

        // WHY: Challenge discard cost + adversary random discard — Accept-gated so
        // Refuse does not force any discards. Gate on CHALLENGE_ACCEPTED (Intervene
        // sets this without EventChallengeAccepted).
        if ($event instanceof EventGenerateChallengeThreat && $event->techniqueId == $this->Id)
        {
            if (! $event->preview && $event->theah->game->globals->get(Game::CHALLENGE_ACCEPTED, false))
            {
                $owner = $this->getOwningCharacter($event->theah);
                if ($owner !== null)
                {
                    $transition = EventFactory::createTechniqueTransitionEvent(
                        $owner->ControllerId,
                        $owner->Id,
                        "05Serenissima",
                        $this->Id
                    );
                    $event->theah->queueEvent($transition);
                }
            }
        }
    }

    public function actFromTechniqueWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromTechniqueWithId($game, $state, $stateName, $id);

        if ($state != States::DUEL_CHOOSE_TECHNIQUE_05SERENISSIMA
            && $state != States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_05SERENISSIMA)
        {
            return;
        }

        $owner = $this->getOwningCharacter($game->theah);
        $card = $game->getCardObjectFromDb($id);
        if ($card === null)
        {
            throw new UserException("Card not found.");
        }

        if ($card->ControllerId != $owner->ControllerId)
        {
            throw new UserException("You do not control this card.");
        }

        if ($card->Location != Game::LOCATION_HAND)
        {
            throw new UserException("Card not in your hand.");
        }

        $discardEvent = EventFactory::createCardDiscardedFromHandEvent(
            $card->OwnerId,
            $card->Id,
            $owner->Id,
            $asPayment = false,
            $asPlayed = false,
            $asEffect = true
        );
        $game->theah->queueEvent($discardEvent);

        // WHY: Effect-side random discard — no adversary picker. Empty hand → skip (01093).
        // array_rand on empty warns/fatals — guard first (_01098).
        $adversary = $this->getAdversary($game->theah);
        if ($adversary !== null)
        {
            $hand = $game->theah->getCardObjectsAtLocation(Game::LOCATION_HAND, $adversary->ControllerId);
            if (count($hand) > 0)
            {
                $picked = $hand[array_rand($hand)];
                $game->notify->all("message", '${owner_inject_code}: ${adversary_inject_code}\'s controller discards ${card_inject_code} at random.', [
                    "owner_inject_code" => $owner->getInjectCode(),
                    "adversary_inject_code" => $adversary->getInjectCode(),
                    "card_inject_code" => $picked->getInjectCode(),
                ]);

                $adversaryDiscard = EventFactory::createCardDiscardedFromHandEvent(
                    $picked->OwnerId,
                    $picked->Id,
                    $owner->Id,
                    $asPayment = false,
                    $asPlayed = false,
                    $asEffect = true
                );
                $game->theah->queueEvent($adversaryDiscard);
            }
        }

        $game->gamestate->nextState();
    }
}
