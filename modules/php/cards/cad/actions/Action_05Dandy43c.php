<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CharacterAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Retainer;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Steward;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

// City Action: Pay [2 Wealth] • Muster a Valet at this location from out of play.
class Action_05Dandy43c extends CharacterAction
{
    use DandyWealthPayment;

    /** @var list<string> */
    private const VALET_CLASSES = ['05Steward', '05Retainer'];

    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Pay 2 Wealth; Muster a Valet from out of play";
    }

    /**
     * Valet class names not already in play for this player (create or remuster).
     *
     * @return list<string>
     */
    private function getMusterableValetClasses(Theah $theah, int $playerId): array
    {
        $musterable = [];
        foreach (self::VALET_CLASSES as $className)
        {
            if ($this->findInPlayValet($theah, $playerId, $className) === null)
            {
                $musterable[] = $className;
            }
        }

        return $musterable;
    }

    private function findInPlayValet(Theah $theah, int $playerId, string $className): ?Character
    {
        foreach ($theah->getCharactersInPlayByPlayerId($playerId) as $character)
        {
            if ($this->characterMatchesClass($character, $className))
            {
                return $character;
            }
        }

        return null;
    }

    /**
     * Owned instance not currently in play (Purgatory / locker / discard), or null to create.
     */
    private function findOutOfPlayValet(Theah $theah, int $playerId, string $className): ?Character
    {
        $lockerName = $theah->game->getPlayerLockerName($playerId);
        foreach ($theah->getCardObjectsAtLocation($lockerName) as $card)
        {
            if ($card instanceof Character
                && $card->OwnerId == $playerId
                && $this->characterMatchesClass($card, $className))
            {
                return $card;
            }
        }

        $discardName = $theah->game->getPlayerDiscardDeckName($playerId);
        foreach ($theah->getCardObjectsAtLocation($discardName) as $card)
        {
            if ($card instanceof Character
                && $card->OwnerId == $playerId
                && $this->characterMatchesClass($card, $className))
            {
                return $card;
            }
        }

        // WHY: $theah->cards is private — getAllCards() covers Purgatory (Snow White).
        foreach ($theah->getAllCards() as $card)
        {
            if (! ($card instanceof Character)
                || $card->OwnerId != $playerId
                || ! $this->characterMatchesClass($card, $className))
            {
                continue;
            }

            if (! $theah->cardInPlay($card))
            {
                return $card;
            }
        }

        return null;
    }

    private function characterMatchesClass(Character $character, string $className): bool
    {
        return ($className === '05Steward' && $character instanceof _05Steward)
            || ($className === '05Retainer' && $character instanceof _05Retainer);
    }

    private function classLabel(string $className): string
    {
        return match ($className) {
            '05Steward' => 'Steward',
            '05Retainer' => 'Retainer',
            default => $className,
        };
    }

    /** Encode class → int id for actFromCardWithId buttons. */
    private function classToId(string $className): int
    {
        return match ($className) {
            '05Steward' => 1,
            '05Retainer' => 2,
            default => 0,
        };
    }

    private function idToClass(int $id): ?string
    {
        return match ($id) {
            1 => '05Steward',
            2 => '05Retainer',
            default => null,
        };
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

        if (! $this->playerCanPayWealth($playerId, $theah, 2))
        {
            return false;
        }

        return count($this->getMusterableValetClasses($theah, $playerId)) > 0;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $transition = EventFactory::createTransitionEvent(
                $owner->ControllerId,
                $owner->Id,
                "05Dandy43c",
                $this->Id
            );
            $event->theah->queueEvent($transition);
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        $owner = $this->getOwningCharacter($game->theah);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05DANDY43B
            || $state == States::HIGH_DRAMA_PLAYER_TURN_05DANDY43B_2)
        {
            $args['performerId'] = $owner->Id;
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05DANDY43B_2)
        {
            $musterable = $this->getMusterableValetClasses($game->theah, $owner->ControllerId);
            $args['valetOptions'] = array_values(array_map(
                fn(string $className) => [
                    'id' => $this->classToId($className),
                    'label' => $this->classLabel($className),
                    'className' => $className,
                ],
                $musterable
            ));
        }

        return $args;
    }

    /**
     * Create or remuster the Valet at Claude's current City location.
     */
    private function musterValet(Game $game, Character $owner, string $className): void
    {
        $playerId = $owner->ControllerId;
        $valet = $this->findOutOfPlayValet($game->theah, $playerId, $className);

        // WHY: Attendants cannot enter Approach/faction decks — first muster creates
        // them from out of play (Snow White / Nevermore createCardInLocation shape).
        if ($valet === null)
        {
            $valet = $game->createCardInLocation(
                $className,
                Game::LOCATION_PURGATORY,
                $playerId,
                $playerId
            );
            $game->theah->addCardToWorld($valet);
        }
        else
        {
            $game->theah->addCardToWorld($valet);

            $lockerName = $game->getPlayerLockerName($playerId);
            $discardName = $game->getPlayerDiscardDeckName($playerId);
            if ($valet->Location === $lockerName)
            {
                $remove = EventFactory::createCardRemovedFromLockerEvent($playerId, $valet->Id);
                $game->theah->queueEvent($remove);
            }
            else if ($valet->Location === $discardName)
            {
                $remove = EventFactory::createCardRemovedFromPlayerDiscardPileEvent($playerId, $valet->Id);
                $game->theah->queueEvent($remove);
            }
        }

        $game->notify->all("message", '${claude_inject_code}: ${player_name} Musters ${valet_inject_code} at ${location} from out of play.', [
            'i18n' => ['location'],
            'claude_inject_code' => $owner->getInjectCode(),
            'player_name' => $game->getPlayerNameById($playerId),
            'valet_inject_code' => $valet->getInjectCode(),
            'location' => $owner->Location,
        ]);

        $musterEvent = EventFactory::createCharacterMusteredEvent(
            $playerId,
            $valet->Id,
            $owner->Location
        );
        $game->theah->queueEvent($musterEvent);

        $game->theah->queueEvent(EventFactory::createActionResolvedEvent($playerId));
    }

    public function actFromActionWithIds(Game $game, int $state, string $stateName, array $ids): void
    {
        parent::actFromActionWithIds($game, $state, $stateName, $ids);

        if ($state != States::HIGH_DRAMA_PLAYER_TURN_05DANDY43B)
        {
            return;
        }

        $owner = $this->getOwningCharacter($game->theah);
        if (! $game->theah->cardInCity($owner))
        {
            throw new UserException("Claude must be in the City.");
        }

        $musterable = $this->getMusterableValetClasses($game->theah, $owner->ControllerId);
        if (count($musterable) === 0)
        {
            throw new UserException("There is no Valet available to muster from out of play.");
        }

        $this->queueWealthPayment($game, $owner, $ids, 2);

        if (count($musterable) === 1)
        {
            // WHY: Wealth discard is queued, not flushed — muster does not need the hand.
            // Both resolve when we return through EVENTS (same shape as pay-then-effect).
            $this->musterValet($game, $owner, $musterable[0]);
            $game->gamestate->nextState("done");
            return;
        }

        // WHY: Return through EVENTS so wealth leaves the hand before the Valet picker.
        $transition = EventFactory::createTransitionEvent(
            $owner->ControllerId,
            $owner->Id,
            "05Dandy43c_2",
            $this->Id
        );
        $game->theah->queueEvent($transition);
        $game->gamestate->nextState("done");
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state != States::HIGH_DRAMA_PLAYER_TURN_05DANDY43B_2)
        {
            return;
        }

        $owner = $this->getOwningCharacter($game->theah);
        if (! $game->theah->cardInCity($owner))
        {
            throw new UserException("Claude must be in the City.");
        }

        $className = $this->idToClass($id);
        if ($className === null
            || ! in_array($className, $this->getMusterableValetClasses($game->theah, $owner->ControllerId), true))
        {
            throw new UserException("Choose a Valet to muster from out of play.");
        }

        $this->musterValet($game, $owner, $className);
        $game->gamestate->nextState("done");
    }
}
