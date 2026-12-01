<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CharacterAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

// Covert Action: Send a character in your discard pile to The Locker • Draw a card.
class Action_05Sawbonesb extends CharacterAction
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Covert: Send discarded character to Locker; Draw";
    }

    /**
     * Characters in the controller's discard pile.
     *
     * @return list<Character>
     */
    private function getEligibleDiscardCharacters(Theah $theah, Character $owner): array
    {
        $discardName = $theah->game->getPlayerDiscardDeckName($owner->ControllerId);
        $eligible = [];
        foreach ($theah->getCardObjectsAtLocation($discardName) as $card)
        {
            if ($card instanceof Character)
            {
                $eligible[] = $card;
            }
        }

        return $eligible;
    }

    private function isCovertSite(Theah $theah, Character $owner): bool
    {
        if (! $theah->cardInCity($owner))
        {
            return false;
        }

        $cityLocation = $theah->getCityLocation($owner->Location);
        return $cityLocation !== null && ! $cityLocation->isControlled();
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        if (! $this->isCovertSite($theah, $owner))
        {
            return false;
        }

        // WHY: Left of • is the only cost. Do not gate on being able to draw (effects L→R).
        return count($this->getEligibleDiscardCharacters($theah, $owner)) > 0;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $transition = EventFactory::createTransitionEvent($owner->ControllerId, $owner->Id, "05Sawbonesb", $this->Id);
            $event->theah->queueEvent($transition);
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        $owner = $this->getOwningCharacter($game->theah);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESB)
        {
            $args['performerId'] = $owner->Id;
            // WHY array_values: non-sequential keys JSON-encode as objects; chooseList.forEach breaks.
            $args['cards'] = array_values(array_map(
                fn(Character $character) => $character->getPropertyArray($game),
                $this->getEligibleDiscardCharacters($game->theah, $owner)
            ));
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESB)
        {
            $owner = $this->getOwningCharacter($game->theah);

            // WHY: Keep Covert honest if control flipped between announce and resolve.
            if (! $this->isCovertSite($game->theah, $owner))
            {
                throw new UserException("Covert Actions can only be used at uncontrolled City locations.");
            }

            $card = $game->theah->getCardById($id);
            if ($card === null)
            {
                $card = $game->getCardObjectFromDb($id);
            }
            if ($card === null || ! ($card instanceof Character))
            {
                throw new UserException("Character not found.");
            }

            $discardName = $game->getPlayerDiscardDeckName($owner->ControllerId);
            if ($card->Location != $discardName)
            {
                throw new UserException("Character is not in your discard pile.");
            }

            $batchId = $game->getNextEventBatchId();

            $game->notify->all("message", '${owner_inject_code}: ${card_inject_code} is sent to The Locker from the discard pile.', [
                "owner_inject_code" => $owner->getInjectCode(),
                "card_inject_code" => $card->getInjectCode(),
            ]);

            // WHY: Locker is left of • (cost). Draw is right of • (effect). No "target"
            // keyword — no CharacterTargeted cancel seat; both resolve on pick (Serenissima
            // Pass path shape without a second step).
            $removeEvent = EventFactory::createCardRemovedFromPlayerDiscardPileEvent($card->OwnerId, $card->Id);
            $removeEvent->batchId = $batchId;
            $game->theah->queueEvent($removeEvent);

            $lockerEvent = EventFactory::createCardSentToLockerEvent($card->OwnerId, $card->Id);
            $lockerEvent->batchId = $batchId;
            $game->theah->queueEvent($lockerEvent);

            $drawEvent = EventFactory::createCardDrawnEvent($owner->ControllerId, $owner->getInjectCode());
            $drawEvent->batchId = $batchId;
            $game->theah->queueEvent($drawEvent);

            // ActionResolved stays unbatched (01160 convention).
            $game->theah->queueEvent(EventFactory::createActionResolvedEvent($owner->ControllerId));

            $game->gamestate->nextState("done");
        }
    }
}
