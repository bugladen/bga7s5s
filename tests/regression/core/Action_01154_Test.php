<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01105;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01154;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01154_RiskClone;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01172;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01105;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01154;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01172;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCards;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ISorcererAbility;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\AttachmentAction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardAddedToHand;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDiscardedFromHand;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngaged;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngarded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardRemovedFromPlayerDiscardPile;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardSentToLocker;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventEnteringPayState;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventSorcererAbilityPlayed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventSorcererAbilityStart;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Action_01154_Test extends TestCase
{
    private const DISCARD = 'Discard-1';

    public function name(): string
    {
        return 'Action_01154';
    }

    /**
     * Corpse Speak on a ready Sorcerer; playable Risk in discard.
     *
     * @return array{0:_01154,1:Action_01154,2:GenericCharacter,3:_01105}
     */
    private function scene(TestWorld $world): array
    {
        $host = $world->placeCharacter(
            new GenericCharacter('Witch', ['Sorcerer']),
            Game::LOCATION_CITY_DOCKS,
            1
        );
        /** @var _01154 $speak */
        $speak = $world->placeCard(new _01154(), Game::LOCATION_CITY_DOCKS, 1);
        $speak->AttachedToId = $host->Id;
        $host->Attachments[] = $speak->Id;
        $risk = $world->placeCard(new _01105(), self::DISCARD, 1);
        /** @var Action_01154 $action */
        $action = $speak->getActions()[0];
        return [$speak, $action, $host, $risk];
    }

    public function tests(): array
    {
        return [
            'is an AttachmentAction Sorcerer ability that targets cards' => function () {
                $action = new Action_01154();
                Assert::instanceOf(AttachmentAction::class, $action, 'AttachmentAction');
                Assert::instanceOf(ISorcererAbility::class, $action, 'ISorcererAbility');
                Assert::instanceOf(IAbilityThatTargetsCards::class, $action, 'targets cards');
            },

            'available when host is ready and discard has a playable Risk' => function () {
                $world = new TestWorld();
                [, $action] = $this->scene($world);
                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'available');
            },

            'unavailable when host is engaged' => function () {
                $world = new TestWorld();
                [, $action, $host] = $this->scene($world);
                $host->Engaged = true;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'engaged');
            },

            'unavailable when discard has no Risks' => function () {
                $world = new TestWorld();
                [, $action, , $risk] = $this->scene($world);
                $risk->Location = Game::LOCATION_HAND;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'empty');
            },

            'trigger engages host then queues 01154 chooser' => function () {
                $world = new TestWorld();
                [$speak, $action, $host] = $this->scene($world);

                $event = new EventActionTriggered();
                $event->actionId = $action->Id;
                $event->playerId = 1;
                $event->theah = $world->theah;
                $action->handleEvent($event);

                $engages = $world->theah->queuedOfType(EventCardEngaged::class);
                Assert::count(1, $engages, 'engage cost');
                Assert::same($host->Id, $engages[0]->cardId, 'host');

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'chooser');
                Assert::same('01154', $transitions[0]->transition, 'name');
                Assert::same($speak->Id, $transitions[0]->sourceId, 'source');
            },

            'args list discard Risks and their available actions' => function () {
                $world = new TestWorld();
                [, $action, $host, $risk] = $this->scene($world);

                $args = $action->getArgsFromAction(
                    $world->game,
                    States::HIGH_DRAMA_PLAYER_TURN_01154,
                    'highDramaPlayerTurn_01154'
                );

                Assert::same($host->Id, $args['performerId'], 'performer');
                Assert::count(1, $args['cards'], 'one risk');
                Assert::same($risk->Id, $args['cards'][0]['id'], 'Drinking Games');
                Assert::true(count($args['actions']) >= 1, 'actions');
            },

            'actWithActionId queues Sorcery start and 01154_2' => function () {
                $world = new TestWorld();
                [$speak, $action, , $risk] = $this->scene($world);
                /** @var Action_01105 $riskAction */
                $riskAction = $risk->getActions()[0];

                $action->actFromActionWithActionId(
                    $world->game,
                    States::HIGH_DRAMA_PLAYER_TURN_01154,
                    'highDramaPlayerTurn_01154',
                    $risk->Id,
                    $riskAction->Id
                );

                Assert::same($riskAction->Id, $world->game->globals->get(Game::CHOSEN_ACTION), 'action');
                Assert::same($risk->Id, $world->game->globals->get(Game::CHOSEN_CARD), 'card');
                Assert::count(1, $world->theah->queuedOfType(EventSorcererAbilityStart::class), 'sorcery start');
                Assert::same('01154_2', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'step 2');
                Assert::same([null], $world->game->gamestate->transitions, 'bare nextState');
            },

            // WHY (journal 2026-06-05-01): ActionResolved must NOT fire from stateFromAction —
            // it races inHandActionPay and breaks active-player handoff. Clone discard owns it.
            'stateFromAction clones Risk into hand without queueing ActionResolved' => function () {
                $world = new TestWorld();
                [$speak, $action, , $risk] = $this->scene($world);
                /** @var Action_01105 $riskAction */
                $riskAction = $risk->getActions()[0];
                $world->game->globals->set(Game::CHOSEN_CARD, $risk->Id);
                $world->game->globals->set(Game::CHOSEN_ACTION, $riskAction->Id);

                $action->stateFromAction(
                    $world->game,
                    States::HIGH_DRAMA_PLAYER_TURN_01154_2,
                    'highDramaPlayerTurn_01154_2'
                );

                Assert::same(Game::LOCATION_PERMANENTLY_HIDDEN, $risk->Location, 'original hidden');
                Assert::count(1, $world->theah->queuedOfType(EventCardRemovedFromPlayerDiscardPile::class), 'removed');

                $clones = array_filter(
                    $world->game->createdCardsInLocation,
                    fn($c) => $c instanceof _01154_RiskClone
                );
                Assert::count(1, $clones, 'one clone');
                /** @var _01154_RiskClone $clone */
                $clone = array_values($clones)[0];
                Assert::same(Game::LOCATION_HAND, $clone->Location, 'in hand');
                Assert::same($risk->Id, $clone->ClonedCardId, 'cloned id');
                Assert::same($speak->Id, $clone->AttachmentId, 'attachment');
                Assert::count(1, $world->theah->queuedOfType(EventCardAddedToHand::class), 'added');
                Assert::true($world->game->globals->get(Game::ABNORMAL_FLOW), 'abnormal');
                Assert::same(
                    'inHandActionChoosePerformer',
                    $world->theah->queuedOfType(EventTransition::class)[0]->transition,
                    'performer chooser'
                );
                Assert::count(1, $world->theah->queuedOfType(EventSorcererAbilityPlayed::class), 'sorcery played');
                Assert::count(0, $world->theah->queuedOfType(EventActionResolved::class), 'no ActionResolved yet');
                Assert::count(0, $world->theah->queuedOfType(EventEnteringPayState::class), 'pay deferred');
            },

            // WHY: Discard-from-hand is pay-time, not resolve-time. Shell must stay in
            // Discard (buildCity) so multi-step Risks (e.g. Pull 01172) still receive
            // EventCharacterTargeted. Cleanup runs on EventActionResolved for this shell.
            'RiskClone discard marks PendingCleanup and defers hide/restore/locker' => function () {
                $world = new TestWorld();
                [$speak, , , $risk] = $this->scene($world);
                $risk->Location = Game::LOCATION_PERMANENTLY_HIDDEN;

                /** @var _01154_RiskClone $clone */
                $clone = $world->placeCard(new _01154_RiskClone(), Game::LOCATION_HAND, 1);
                $clone->ClonedCardId = $risk->Id;
                $clone->AttachmentId = $speak->Id;

                $event = new EventCardDiscardedFromHand();
                $event->cardId = $clone->Id;
                $event->ownerId = 1;
                $world->fireOn($clone, $event);

                Assert::true($clone->PendingCleanup, 'pending');
                Assert::true($clone->IsUpdated, 'persist flag');
                Assert::same(Game::LOCATION_HAND, $clone->Location, 'hub still to run');
                Assert::same(Game::LOCATION_PERMANENTLY_HIDDEN, $risk->Location, 'original not restored yet');
                Assert::count(0, $world->theah->queuedOfType(EventCardRemovedFromPlayerDiscardPile::class), 'no hide yet');
                Assert::count(0, $world->theah->queuedOfType(EventAttachmentUnequipped::class), 'no unequip yet');
                Assert::count(0, $world->theah->queuedOfType(EventCardSentToLocker::class), 'no locker yet');
                Assert::count(0, $world->theah->queuedOfType(EventActionResolved::class), 'no resolve yet');
            },

            'RiskClone ActionResolved hides clone, restores original, and lockers Corpse Speak' => function () {
                $world = new TestWorld();
                [$speak, , $host, $risk] = $this->scene($world);
                $risk->Location = Game::LOCATION_PERMANENTLY_HIDDEN;

                /** @var _01154_RiskClone $clone */
                $clone = $world->placeCard(new _01154_RiskClone(), self::DISCARD, 1);
                $clone->ClonedCardId = $risk->Id;
                $clone->AttachmentId = $speak->Id;
                $clone->PendingCleanup = true;

                $world->game->globals->set(Game::CHOSEN_ACTION, $clone->Id . '_Action_01172');

                $resolved = new EventActionResolved();
                $resolved->playerId = 1;
                $world->fireOn($clone, $resolved);

                Assert::false($clone->PendingCleanup, 'cleared');
                Assert::same(self::DISCARD, $risk->Location, 'original restored');

                $removed = $world->theah->queuedOfType(EventCardRemovedFromPlayerDiscardPile::class);
                Assert::count(1, $removed, 'clone removed');
                Assert::same($clone->Id, $removed[0]->cardId, 'clone id');
                Assert::true($removed[0]->permanentlyHide, 'hide after resolve');

                $unequip = $world->theah->queuedOfType(EventAttachmentUnequipped::class);
                Assert::count(1, $unequip, 'unequip');
                Assert::same($speak->Id, $unequip[0]->attachmentId, 'speak');
                Assert::same($host->Id, $unequip[0]->characterId, 'host');

                $locker = $world->theah->queuedOfType(EventCardSentToLocker::class);
                Assert::count(1, $locker, 'locker');
                Assert::same($speak->Id, $locker[0]->cardId, 'speak to locker');

                Assert::count(0, $world->theah->queuedOfType(EventActionResolved::class), 'no second resolve');
            },

            'RiskClone ignores ActionResolved for a different chosen action' => function () {
                $world = new TestWorld();
                [$speak, , , $risk] = $this->scene($world);
                $risk->Location = Game::LOCATION_PERMANENTLY_HIDDEN;

                /** @var _01154_RiskClone $clone */
                $clone = $world->placeCard(new _01154_RiskClone(), self::DISCARD, 1);
                $clone->ClonedCardId = $risk->Id;
                $clone->AttachmentId = $speak->Id;
                $clone->PendingCleanup = true;

                $world->game->globals->set(Game::CHOSEN_ACTION, '999_Action_01172');

                $resolved = new EventActionResolved();
                $resolved->playerId = 1;
                $world->fireOn($clone, $resolved);

                Assert::true($clone->PendingCleanup, 'still pending');
                Assert::count(0, $world->theah->queuedEvents, 'ignored');
            },

            // Regression: Corpse Speak playing Pull (01172) from discard — after pay
            // discards the clone, shell stays in Discard so CharacterTargeted reaches
            // cloned Action_01172 and moves the target to the performer's location.
            'Corpse Speak Pull still moves target after clone discard then cleans up on ActionResolved' => function () {
                $world = new TestWorld();
                $daniella = $world->placeCharacter(
                    new GenericCharacter('Daniella', ['Sorcerer']),
                    Game::LOCATION_CITY_FORUM,
                    1
                );
                $angeline = $world->placeCharacter(
                    new GenericCharacter('Angeline'),
                    Game::LOCATION_CITY_BAZAAR,
                    2
                );
                /** @var _01154 $speak */
                $speak = $world->placeCard(new _01154(), Game::LOCATION_CITY_FORUM, 1);
                $speak->AttachedToId = $daniella->Id;
                $daniella->Attachments[] = $speak->Id;
                $pull = $world->placeCard(new _01172(), Game::LOCATION_PERMANENTLY_HIDDEN, 1);

                /** @var _01154_RiskClone $clone */
                $clone = $world->placeCard(new _01154_RiskClone(), Game::LOCATION_HAND, 1);
                $clone->ClonedCardId = $pull->Id;
                $clone->AttachmentId = $speak->Id;
                $clonedPull = clone $pull->getActions()[0];
                $clonedPull->setOwnerId($clone->Id);
                $clone->addAction($clonedPull, $world->game, false);

                $world->game->globals->set(Game::CHOSEN_ACTION, $clonedPull->Id);
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $daniella->Id);

                // Pay step discards clone into Discard-1; hub writes Discard-1.
                $discarded = EventFactory::createCardDiscardedFromHandEvent(1, $clone->Id, 0, false, true);
                $world->fireOn($clone, $discarded);
                $world->applyHub($discarded);

                Assert::true($clone->PendingCleanup, 'awaiting resolve');
                Assert::same(self::DISCARD, $clone->Location, 'shell still in discard for buildCity');

                // Target pick on Pull queues EventCharacterTargeted.
                $clonedPull->actFromActionWithId(
                    $world->game,
                    States::HIGH_DRAMA_PLAYER_TURN_01172,
                    'highDramaPhase01172',
                    $angeline->Id
                );

                $targeted = $world->theah->queuedOfType(EventCharacterTargeted::class);
                Assert::count(1, $targeted, 'targeted queued');
                $world->theah->queuedEvents = [];

                // Dispatch EventCharacterTargeted to the shell still in Discard-1.
                $world->fireOn($clone, $targeted[0]);

                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'performer wounded');
                Assert::same($daniella->Id, $wounds[0]->characterId, 'Daniella wounded');

                $moves = $world->theah->queuedOfType(EventCardMoving::class);
                Assert::count(1, $moves, 'target moved');
                Assert::same($angeline->Id, $moves[0]->cardId, 'Angeline');
                Assert::same(Game::LOCATION_CITY_BAZAAR, $moves[0]->fromLocation, 'from Bazaar');
                Assert::same(Game::LOCATION_CITY_FORUM, $moves[0]->toLocation, 'to Forum');

                $resolvedEvents = $world->theah->queuedOfType(EventActionResolved::class);
                Assert::count(1, $resolvedEvents, 'Pull emitted ActionResolved');
                $world->theah->queuedEvents = [];

                // ActionResolved triggers Corpse Speak cleanup.
                $world->fireOn($clone, $resolvedEvents[0]);
                Assert::false($clone->PendingCleanup, 'cleaned');
                Assert::same(self::DISCARD, $pull->Location, 'Pull back in discard');
                Assert::count(1, $world->theah->queuedOfType(EventCardSentToLocker::class), 'Corpse Speak lockered');
            },

            // WHY: cancel path (no usable actions) must NOT queue ActionResolved — action never resolved.
            'cancel after engage en gardes host, refunds Used, grants extra action, no ActionResolved' => function () {
                $world = new TestWorld();
                [$speak, $action, $host] = $this->scene($world);
                $action->Used = true;

                $action->actFromActionWithId(
                    $world->game,
                    States::HIGH_DRAMA_PLAYER_TURN_01154,
                    'highDramaPlayerTurn_01154',
                    0
                );

                $engardes = $world->theah->queuedOfType(EventCardEngarded::class);
                Assert::count(1, $engardes, 'en garde');
                Assert::same($host->Id, $engardes[0]->cardId, 'host');
                Assert::false($action->Used, 'refunded');
                Assert::same(1, $world->game->globals->get(Game::EXTRA_ACTIONS), 'extra');
                Assert::count(0, $world->theah->queuedOfType(EventActionResolved::class), 'not resolved');
                Assert::same([null], $world->game->gamestate->transitions, 'bare nextState');
            },

            'state constants registered' => function () {
                Assert::same(401154, States::HIGH_DRAMA_PLAYER_TURN_01154, 'chooser');
                Assert::same(4011542, States::HIGH_DRAMA_PLAYER_TURN_01154_2, 'clone');
            },
        ];
    }
}
