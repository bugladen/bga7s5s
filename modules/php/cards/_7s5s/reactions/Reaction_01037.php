<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\reactions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\CardReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelStarted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Reaction_01037 extends CardReaction implements IAbilityThatTargetsCharacters
{
    private int $ChallengerId;
    private int $DefenderId;

    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Move Engaged Participant to Location After Duel");
        $this->ChallengerId = 0;
        $this->DefenderId = 0;
    }

    public function isValidTargetForAbility(Game $game, Character $character): array
    {
        if ($character->Id != $this->ChallengerId && $character->Id != $this->DefenderId)
        {
            return [false, $game->translate("Character is not a participant in the duel.")];
        }

        $owner = $this->getOwningCharacter($game->theah);
        // WHY: getAdjacentCityLocations(PLAYER_HOME) returns city sites (movement graph).
        // Printed reaction is city-board adjacency — Home must not offer / resolve a pull.
        if (!$game->theah->cardInCity($owner))
        {
            return [false, $game->translate("Edeline is not at a City location.")];
        }

        $adjacentLocations = $game->theah->getAdjacentCityLocations($owner->Location, false);

        if (!in_array($character->Location, $adjacentLocations))
        {
            return [false, $game->translate("Character is not at an adjacent location to Edeline.")];
        }

        if (!$character->Engaged)
        {
            return [false, $game->translate("Character is not engaged.")];
        }

        if ($character->cannotMove())
        {
            return [false, sprintf($game->translate("%s cannot move."), $character->Name)];
        }

        return [true, ""];
    }

    public function getReactionDescription(Theah $theah): string
    {
        return parent::getReactionDescription($theah) . $theah->game->translate('${you} may move Engaged Participant to her location: ');
    }

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);

        $challenger = $theah->getCharacterById($this->ChallengerId);
        $defender = $theah->getCharacterById($this->DefenderId);

        $owner = $this->getOwningCharacter($theah);
        $locations = $theah->getAdjacentCityLocations($owner->Location, false);

        if ($challenger->Engaged && ! $challenger->cannotMove() && in_array($challenger->Location, $locations))
        {
            $array[] = $this->createButtonProperty($theah->game, sprintf($theah->game->translate('Move %s to %s'), $theah->game->translate($challenger->Name), $theah->game->translate($owner->Location)), "move-{$challenger->Id}");
        }
        if ($defender->Engaged && ! $defender->cannotMove() && in_array($defender->Location, $locations))
        {
            $array[] = $this->createButtonProperty($theah->game, sprintf($theah->game->translate('Move %s to %s'), $theah->game->translate($defender->Name), $theah->game->translate($owner->Location)), "move-{$defender->Id}");
        }

        $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Pass'), 'pass');

        return $array;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // WHY: Survive branch is BEFORE (and independent of) the isAvailable() gates below —
        // setUsed happens at pick, so isAvailable() is already false when the hook is delivered
        // (Reaction_05Quack seat). Matched on abilityId so another card's targeting is ignored.
        if ($event instanceof EventCharacterTargeted && $event->abilityId == $this->Id && ! $event->canceled)
        {
            $theah = $event->theah;
            $owner = $this->getOwningCharacter($theah);
            $character = $theah->getCharacterById($event->targetId);
            if ($owner === null || $character === null)
            {
                return;
            }

            if ($character->cannotMove())
            {
                return;
            }

            $moveEvent = EventFactory::createCardMovingEvent($owner->ControllerId, $character->Id, $character->Location, $owner->Location, $engage = false, $owner->Id, $this->Id);
            $moveEvent->batchId = $event->batchId ?? $theah->game->getNextEventBatchId();
            $theah->queueEvent($moveEvent);

            $theah->game->notify->all("message", clienttranslate('${reaction_inject_code}: ${player_name} moved ${character_inject_code} to ${location_name}.'), [
                "i18n" => ["location_name"],
                "reaction_inject_code" => $owner->getInjectCode(),
                "player_name" => $theah->game->getPlayerNameById($owner->ControllerId),
                "character_inject_code" => $character->getInjectCode(),
                "location_name" => $theah->game->translate($owner->Location),
            ]);
        }

        if ($event instanceof EventDuelStarted && $this->isAvailable())
        {
            $owner = $this->getOwningCharacter($event->theah);
            $this->ChallengerId = $event->challengerId;
            $this->DefenderId = $event->defenderId;
            $owner->IsUpdated = true;
        }

        if ($event instanceof EventDuelEnd && $this->isAvailable())
        {
            $owner = $this->getOwningCharacter($event->theah);
            // WHY: Hexenjagd (and similar) can send Edeline Home before EventDuelEnd.
            // From Home the adjacency helper lists city sites, which would wrongly offer
            // pulling the remaining participant onto PLAYER_HOME.
            if (!$event->theah->cardInCity($owner))
            {
                return;
            }

            $locations = $event->theah->getAdjacentCityLocations($owner->Location, false);

            $challenger = $event->theah->getCharacterById($this->ChallengerId);
            $defender = $event->theah->getCharacterById($this->DefenderId);
            if (($challenger->Engaged && ! $challenger->cannotMove() && in_array($challenger->Location, $locations)) || ($defender->Engaged && ! $defender->cannotMove() && in_array($defender->Location, $locations)))
            {
                $transitionEvent = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
                $event->theah->queueEvent($transitionEvent);
            }
        }
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);

        if ($reactionId != 'pass')
        {
            $characterId = str_replace("move-", "", $reactionId);
            $character = $game->theah->getCharacterById($characterId);

            [$isValid, $errorMessage] = $this->isValidTargetForAbility($game, $character);
            if (!$isValid)
            {
                throw new UserException($errorMessage);
            }

            $owner = $this->getOwningCharacter($game->theah);

            // WHY: Fire targeting alone here. The move emits from handleEvent only when
            // EventCharacterTargeted survives (Cloud Bottle / UL cancel it). setUsed below still
            // happens at pick — choosing the target is what pays the Reaction — so the survive
            // branch in handleEvent must NOT sit behind isAvailable() (Reaction_05Quack seat).
            $targetedEvent = EventFactory::createCharacterTargetedEvent($owner->ControllerId, $character->Id, $owner->Id, $this->Id);
            $targetedEvent->batchId = $game->getNextEventBatchId();
            $game->theah->eventCheck($targetedEvent);
            $game->theah->queueEvent($targetedEvent);

            $game->notify->all("message", clienttranslate('${reaction_inject_code}: ${player_name} uses Reaction targeting ${character_inject_code}.'), [
                "reaction_inject_code" => $owner->getInjectCode(),
                "player_name" => $game->getPlayerNameById($owner->ControllerId),
                "character_inject_code" => $character->getInjectCode(),
            ]);

            $this->setUsed($game->theah, true);
        }

        $game->gamestate->nextState("done");
    }
}