<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CharacterAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

// City Action: Wound your character at this location and target another character at this
// location • The targeted character heals two wounds.
class Action_05Sawbonesa extends CharacterAction implements IAbilityThatTargetsCharacters
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Wound your character; target heals two wounds";
    }

    /**
     * Controlled characters at Dmitri's location (wound cost sources).
     *
     * @return list<Character>
     */
    private function getWoundSources(Theah $theah, Character $owner): array
    {
        return array_values(array_filter(
            $theah->getCharactersAtLocationByPlayerId($owner->Location, $owner->ControllerId),
            fn(Character $character) => ! $theah->game->characterIsInDiscardOrLocker($character)
        ));
    }

    /**
     * Any other character at Dmitri's location (heal target). Printed "another" excludes
     * the wound source; no opposing gate.
     *
     * @return list<Character>
     */
    private function getHealTargets(Theah $theah, Character $owner, ?int $excludeId = null): array
    {
        return array_values(array_filter(
            $theah->getCharactersAtLocation($owner->Location),
            fn(Character $character) =>
                ($excludeId === null || $character->Id != $excludeId)
                && ! $theah->game->characterIsInDiscardOrLocker($character)
        ));
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        if (! $theah->cardInCity($owner))
        {
            return false;
        }

        $sources = $this->getWoundSources($theah, $owner);
        if (count($sources) === 0)
        {
            return false;
        }

        // WHY: Need a wound source and a different character for the printed "another".
        // Do not gate on the heal being useful (effects L→R if possible).
        foreach ($sources as $source)
        {
            if (count($this->getHealTargets($theah, $owner, $source->Id)) > 0)
            {
                return true;
            }
        }

        return false;
    }

    public function isValidTargetForAbility(Game $game, Character $character): array
    {
        $owner = $this->getOwningCharacter($game->theah);
        if ($owner === null)
        {
            return [false, "Invalid action owner."];
        }

        if ($character->Location != $owner->Location)
        {
            return [false, "Target must be at Dmitri's location."];
        }

        $sourceId = (int)$game->globals->get(Game::CHOSEN_CARD);
        if ($sourceId > 0 && $character->Id == $sourceId)
        {
            return [false, "Target must be a different character from the one being wounded."];
        }

        if ($game->characterIsInDiscardOrLocker($character))
        {
            return [false, "Character is not in play."];
        }

        return [true, ""];
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $transition = EventFactory::createTransitionEvent($owner->ControllerId, $owner->Id, "05Sawbonesa", $this->Id);
            $event->theah->queueEvent($transition);
        }

        // WHY: Heal + ActionResolved only when EventCharacterTargeted survives. Cloud Bottle /
        // UL cancel that hook. Wounding your character is the COST (before •) and stays in
        // actFromActionWithId — it always happens even if the targeting is canceled (01026 /
        // Dante seat).
        if ($event instanceof EventCharacterTargeted && $event->abilityId == $this->Id && ! $event->canceled)
        {
            $theah = $event->theah;
            $owner = $this->getOwningCharacter($theah);
            $target = $theah->getCharacterById($event->targetId);
            if ($owner === null || $target === null)
            {
                return;
            }

            $batchId = $event->batchId ?? $theah->game->getNextEventBatchId();

            // WHY: Heal is the effect — skip silently if the target can no longer be healed
            // (effects L→R if possible). Wound cost already paid in act.
            if (! $theah->game->characterIsInDiscardOrLocker($target))
            {
                $healEvent = EventFactory::createCharacterBeingHealedEvent(
                    $target->Id,
                    $owner->Id,
                    2,
                    $owner->getInjectCode(),
                    $this->Id
                );
                $healEvent->batchId = $batchId;
                $theah->queueEvent($healEvent);
            }

            // ActionResolved stays unbatched (01160 convention).
            $theah->queueEvent(EventFactory::createActionResolvedEvent($owner->ControllerId));
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        $owner = $this->getOwningCharacter($game->theah);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESA)
        {
            $args['performerId'] = $owner->Id;
            // WHY array_values: non-sequential keys JSON-encode as objects; ids.forEach breaks.
            $args['ids'] = array_values(array_map(
                fn(Character $character) => $character->Id,
                $this->getWoundSources($game->theah, $owner)
            ));
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESA_2)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $sourceId = (int)$game->globals->get(Game::CHOSEN_CARD);
            $args['performerId'] = $owner->Id;
            $args['sourceId'] = $sourceId;
            $args['ids'] = array_values(array_map(
                fn(Character $character) => $character->Id,
                $this->getHealTargets($game->theah, $owner, $sourceId)
            ));
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESA)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $source = $game->theah->getCharacterById($id);
            if ($source === null)
            {
                throw new UserException("Character not found.");
            }

            if ($source->ControllerId != $owner->ControllerId)
            {
                throw new UserException("You must wound one of your characters.");
            }

            if ($source->Location != $owner->Location)
            {
                throw new UserException("Character must be at Dmitri's location.");
            }

            if (count($this->getHealTargets($game->theah, $owner, $source->Id)) === 0)
            {
                throw new UserException("No other character at this location to target.");
            }

            $game->globals->set(Game::CHOSEN_CARD, $source->Id);
            $game->gamestate->nextState("characterChosen");
            return;
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESA_2)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $target = $game->theah->getCharacterById($id);
            if ($target === null)
            {
                throw new UserException("Character not found.");
            }

            [$isValid, $errorMessage] = $this->isValidTargetForAbility($game, $target);
            if (! $isValid)
            {
                throw new UserException($errorMessage);
            }

            $sourceId = (int)$game->globals->get(Game::CHOSEN_CARD);
            $source = $game->theah->getCharacterById($sourceId);
            if ($source === null
                || $source->ControllerId != $owner->ControllerId
                || $source->Location != $owner->Location)
            {
                throw new UserException("Wound source is no longer valid.");
            }

            $game->notify->all("message", '${owner_inject_code}: ${player_name} wounds ${source_inject_code} and targets ${target_inject_code} to heal two wounds.', [
                "owner_inject_code" => $owner->getInjectCode(),
                "player_name" => $game->getPlayerNameById($owner->ControllerId),
                "source_inject_code" => $source->getInjectCode(),
                "target_inject_code" => $target->getInjectCode(),
            ]);

            // WHY unbatched: Cloud Bottle deleteEventBatch would strip a batched wound cost if
            // a cancel Reaction ran in the same dispatch (Dante / Action_01026 seat).
            $woundEvent = EventFactory::createCharacterBeingWoundedEvent(
                $source->Id,
                $owner->Id,
                1,
                $owner->getInjectCode(),
                $this->Id
            );
            $game->theah->queueEvent($woundEvent);

            // WHY: Fire targeting alone here. Heal + ActionResolved emit from handleEvent only
            // when EventCharacterTargeted survives (Cloud Bottle / UL cancel it).
            $targetedEvent = EventFactory::createCharacterTargetedEvent(
                $owner->ControllerId,
                $target->Id,
                $owner->Id,
                $this->Id
            );
            $targetedEvent->batchId = $game->getNextEventBatchId();
            $game->theah->eventCheck($targetedEvent);
            $game->theah->queueEvent($targetedEvent);

            $game->gamestate->nextState("targetChosen");
        }
    }
}
