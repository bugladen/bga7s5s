<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ActionTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Risk;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\RiskClonePropertyTrait;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDiscardedFromHand;

class _01124_RiskClone extends Risk implements IHasActions
{
    use ActionTrait;
    use RiskClonePropertyTrait;

    public int $ClonedCardId = 0;
    // WHY: Card text — "After it resolves, send it to The Locker." Discard-from-hand is
    // pay-time, not resolve-time. Multi-step Sorceries (e.g. Pull 01172) still need this
    // shell in buildCity (discard) so their handleEvent sees EventCharacterTargeted and
    // can queue their effects.
    public bool $PendingCleanup = false;

    public function __construct()
    {
        parent::__construct();
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventCardDiscardedFromHand && $event->cardId == $this->Id)
        {
            $this->PendingCleanup = true;
            $this->IsUpdated = true;
            return;
        }

        if (
            $event instanceof EventActionResolved
            && $this->PendingCleanup
            && $event->playerId == $this->ControllerId
        )
        {
            // WHY CHOSEN_ACTION prefix: only clean up when *this* shell's cloned action
            // is the one resolving. Another ActionResolved for the same player (or a
            // stale global) must not hide/locker early.
            $chosenAction = (string) $event->theah->game->globals->get(Game::CHOSEN_ACTION, '');
            if ($chosenAction === '' || ! str_starts_with($chosenAction, $this->Id . '_'))
            {
                return;
            }

            $this->queueVedmaCleanup($event);
        }
    }

    private function queueVedmaCleanup(Event $event): void
    {
        $this->PendingCleanup = false;
        $this->IsUpdated = true;

        $game = $event->theah->game;

        // WHY permanentlyHide queued (not moveCard here): see _01106_RiskClone —
        // cleanup now runs on ActionResolved (shell already in Owner discard);
        // permanentlyHide on the remove event is still the safe hide.
        $removeEvent = EventFactory::createCardRemovedFromPlayerDiscardPileEvent(
            $this->OwnerId,
            $this->Id,
            $messageHidden = true,
            $permanentlyHide = true
        );
        $event->theah->queueEvent($removeEvent);

        // Move the cloned card to the locker
        if ($this->ClonedCardId > 0)
        {
            $clonedCard = $game->getCardObjectFromDb($this->ClonedCardId);
            if ($clonedCard !== null)
            {
                $lockerEvent = EventFactory::createCardSentToLockerEvent($clonedCard->ControllerId, $clonedCard->Id);
                $event->theah->queueEvent($lockerEvent);
            }
        }

        // WHY no createActionResolvedEvent here: cleanup is driven by the cloned
        // action's (or cancel's) ActionResolved. Queuing another would double-fire.
    }
}
