<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Cornered;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Cornered;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\ICancelReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\RiskReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventEnteringPayState;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRiskReactionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Reaction_05Cornered_Test extends TestCase
{
    public function name(): string
    {
        return 'Reaction_05Cornered';
    }

    /**
     * Duel at the Docks: player 1's participant vs player 2's adversary. Risk in hand.
     *
     * @return array{0: TestWorld, 1: _05Cornered, 2: Reaction_05Cornered, 3: GenericCharacter, 4: GenericCharacter}
     */
    private function duel(): array
    {
        $world = new TestWorld();
        $world->game->globals->set(Game::IN_DUEL, true);
        $world->game->globals->set(Game::DUEL_ID, 7);
        $world->game->globals->set(Game::DUEL_ROUND, 1);
        $risk = $world->placeCard(new _05Cornered(), Game::LOCATION_HAND, 1);
        $mine = $world->placeCharacter(new GenericCharacter('Mine'), Game::LOCATION_CITY_DOCKS, 1);
        $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
        $world->theah->duelActor = $mine;
        $world->theah->duelOpponent = $foe;
        /** @var Reaction_05Cornered $reaction */
        $reaction = $risk->getReactions()[0];

        return [$world, $risk, $reaction, $mine, $foe];
    }

    private function moving(
        TestWorld $world,
        int $cardId,
        string $from = Game::LOCATION_CITY_DOCKS,
        string $to = Game::LOCATION_CITY_FORUM
    ): EventCardMoving {
        $event = new EventCardMoving();
        $event->cardId = $cardId;
        $event->fromLocation = $from;
        $event->toLocation = $to;
        $event->initiatingPlayerId = 2;
        $event->theah = $world->theah;
        return $event;
    }

    public function tests(): array
    {
        return [
            'is a Risk cancel reaction' => function () {
                $reaction = new Reaction_05Cornered();
                Assert::instanceOf(ICancelReaction::class, $reaction, 'ICancelReaction');
                Assert::instanceOf(RiskReaction::class, $reaction, 'RiskReaction');
            },

            'buttons offer Cancel Movement and Decline' => function () {
                [$world, , $reaction] = $this->duel();
                $ids = array_column($reaction->getReactionButtonProperties($world->theah), 'reaction');
                Assert::same(['cancel', 'decline'], $ids, 'buttons');
            },

            'intercepts adversary moving during a duel: cancels and stacks the reaction offer' => function () {
                [$world, $risk, $reaction, , $foe] = $this->duel();

                $move = $this->moving($world, $foe->Id);
                $reaction->handleEvent($move);

                Assert::true($move->canceled, 'canceled in place');
                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'offer');
                Assert::same('reaction', $transitions[0]->transition, 'reaction');
                Assert::same($risk->Id, $transitions[0]->sourceId, 'Cornered');
                Assert::same($reaction->Id, $transitions[0]->internalId, 'reaction id');
                Assert::same($transitions[0], $world->theah->queuedEvents[0], 'stacked in front');
            },

            'does not offer for your own participant moving' => function () {
                [$world, , $reaction, $mine] = $this->duel();

                $move = $this->moving($world, $mine->Id);
                $reaction->handleEvent($move);

                Assert::false($move->canceled, 'not canceled');
                Assert::count(0, $world->theah->queuedEvents, 'no offer');
            },

            'does not offer outside a duel' => function () {
                [$world, , $reaction, , $foe] = $this->duel();
                $world->game->globals->set(Game::IN_DUEL, false);

                $move = $this->moving($world, $foe->Id);
                $reaction->handleEvent($move);

                Assert::false($move->canceled, 'not canceled');
                Assert::count(0, $world->theah->queuedEvents, 'no offer');
            },

            'does not offer when Cornered is not in hand' => function () {
                [$world, $risk, $reaction, , $foe] = $this->duel();
                $risk->Location = Game::LOCATION_PLAYER_HOME;

                $move = $this->moving($world, $foe->Id);
                $reaction->handleEvent($move);

                Assert::false($move->canceled, 'not canceled');
                Assert::count(0, $world->theah->queuedEvents, 'not in hand');
            },

            'does not offer once used' => function () {
                [$world, , $reaction, , $foe] = $this->duel();
                $reaction->Used = true;

                $move = $this->moving($world, $foe->Id);
                $reaction->handleEvent($move);

                Assert::false($move->canceled, 'not canceled');
                Assert::count(0, $world->theah->queuedEvents, 'used');
            },

            'does not offer for unstoppable moves' => function () {
                [$world, , $reaction, , $foe] = $this->duel();

                $move = $this->moving($world, $foe->Id);
                $move->unstoppable = true;
                $reaction->handleEvent($move);

                Assert::false($move->canceled, 'unstoppable');
                Assert::count(0, $world->theah->queuedEvents, 'no offer');
            },

            'cancel stacks EnteringPay then pay and marks Used' => function () {
                [$world, $risk, $reaction, , $foe] = $this->duel();
                $reaction->handleEvent($this->moving($world, $foe->Id));
                $world->theah->takeQueuedEvents();

                $reaction->performReaction($world->game, 0, $reaction->Id, 'cancel');

                $entering = $world->theah->queuedOfType(EventEnteringPayState::class);
                Assert::count(1, $entering, 'EnteringPay');
                Assert::same(Game::PAY_STATE_IN_HAND_REACTION, $entering[0]->payStateType, 'in-hand reaction');
                Assert::same($risk->Id, $entering[0]->cardId, 'Cornered');

                $pays = array_filter(
                    $world->theah->queuedOfType(EventTransition::class),
                    fn($t) => $t->transition === 'pay'
                );
                Assert::count(1, $pays, 'pay');
                Assert::true($reaction->Used, 'Used on cancel choice');
                Assert::same(['done'], $world->game->gamestate->transitions, 'done');
            },

            // WHY: Technique_03025b queues both on one batchId. extractEventBatch at
            // intercept (UL seat) must pull the actor sibling before CardMoved can fire.
            'intercept extracts sibling moves that share the batchId' => function () {
                [$world, , $reaction, $mine, $foe] = $this->duel();
                $batchId = 77;

                $actorMove = $this->moving($world, $mine->Id);
                $actorMove->batchId = $batchId;
                $world->theah->queueEvent($actorMove);

                $adversaryMove = $this->moving($world, $foe->Id);
                $adversaryMove->batchId = $batchId;
                $reaction->handleEvent($adversaryMove);

                Assert::true($adversaryMove->canceled, 'canceled in place');
                Assert::count(0, $world->theah->queuedOfType(EventCardMoving::class), 'sibling extracted');
                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'offer still stacked');
                Assert::same('reaction', $transitions[0]->transition, 'reaction');
            },

            'decline re-queues adversary and extracted batch siblings' => function () {
                [$world, , $reaction, $mine, $foe] = $this->duel();
                $batchId = 88;

                $actorMove = $this->moving($world, $mine->Id);
                $actorMove->batchId = $batchId;
                $world->theah->queueEvent($actorMove);

                $adversaryMove = $this->moving($world, $foe->Id);
                $adversaryMove->batchId = $batchId;
                $reaction->handleEvent($adversaryMove);
                $world->theah->takeQueuedEvents();

                $reaction->performReaction($world->game, 0, $reaction->Id, 'decline');

                $moves = $world->theah->queuedOfType(EventCardMoving::class);
                Assert::count(2, $moves, 'adversary released + actor sibling');
                $cardIds = array_map(fn($m) => $m->cardId, $moves);
                Assert::true(in_array($foe->Id, $cardIds, true), 'adversary');
                Assert::true(in_array($mine->Id, $cardIds, true), 'actor');
                Assert::false($reaction->Used, 'not used');
            },

            'revertCancellation re-queues held move and batch siblings' => function () {
                [$world, , $reaction, $mine, $foe] = $this->duel();
                $batchId = 99;

                $actorMove = $this->moving($world, $mine->Id);
                $actorMove->batchId = $batchId;
                $world->theah->queueEvent($actorMove);

                $adversaryMove = $this->moving($world, $foe->Id);
                $adversaryMove->batchId = $batchId;
                $reaction->handleEvent($adversaryMove);
                $world->theah->takeQueuedEvents();

                $reaction->revertCancellation($world->theah);

                $moves = $world->theah->queuedOfType(EventCardMoving::class);
                Assert::count(2, $moves, 'full package restored');
                $cardIds = array_map(fn($m) => $m->cardId, $moves);
                Assert::true(in_array($foe->Id, $cardIds, true), 'adversary');
                Assert::true(in_array($mine->Id, $cardIds, true), 'actor');
            },

            'decline re-queues the move marked declined and does not mark Used' => function () {
                [$world, $risk, $reaction, , $foe] = $this->duel();
                $reaction->handleEvent($this->moving($world, $foe->Id));
                $world->theah->takeQueuedEvents();

                $reaction->performReaction($world->game, 0, $reaction->Id, 'decline');

                $released = $world->theah->queuedOfType(EventCardMoving::class);
                Assert::count(1, $released, 'released');
                Assert::same($foe->Id, $released[0]->cardId, 'same character');
                Assert::true(in_array($risk->Id, $released[0]->cancelDeclinedByCardIds, true), 'declined stamp');
                Assert::false($reaction->Used, 'not used');
            },

            'triggered cancel after pay wounds the adversary' => function () {
                [$world, , $reaction, , $foe] = $this->duel();
                $reaction->handleEvent($this->moving($world, $foe->Id));
                $world->theah->takeQueuedEvents();

                $triggered = new EventRiskReactionTriggered();
                $triggered->internalId = $reaction->Id;
                $triggered->theah = $world->theah;
                $reaction->handleEvent($triggered);

                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'wound');
                Assert::same($foe->Id, $wounds[0]->characterId, 'adversary');
                Assert::same(1, $wounds[0]->wounds, 'one wound');
            },

            'revertCancellation re-queues the held move when unbatched' => function () {
                [$world, , $reaction, , $foe] = $this->duel();
                $reaction->handleEvent($this->moving($world, $foe->Id));
                $world->theah->takeQueuedEvents();

                $reaction->revertCancellation($world->theah);

                $released = $world->theah->queuedOfType(EventCardMoving::class);
                Assert::count(1, $released, 'released');
                Assert::same($foe->Id, $released[0]->cardId, 'same character');
            },
        ];
    }
}
