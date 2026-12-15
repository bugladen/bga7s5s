<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Cooper41;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Montoya;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Cooper41;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\_02059;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\maneuvers\Maneuver_02059;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEndOfRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskEndOfDay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventEnteringPayState;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPlayerTurnEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Reaction_05Cooper41_Test extends TestCase
{
    public function name(): string
    {
        return 'Reaction_05Cooper41';
    }

    /**
     * @return array{
     *   world: TestWorld,
     *   vissenta: _05Cooper41,
     *   reaction: Reaction_05Cooper41,
     *   actor: GenericCharacter,
     *   risk: _05Montoya
     * }
     */
    private function duelPayScene(int $actorPlayer = 1, string $actorLocation = Game::LOCATION_CITY_DOCKS): array
    {
        $world = new TestWorld();
        $world->game->globals->set(Game::IN_DUEL, true);
        $vissenta = $world->placeCharacter(new _05Cooper41(), Game::LOCATION_CITY_DOCKS, 1);
        $actor = $world->placeCharacter(new GenericCharacter('Participant'), $actorLocation, $actorPlayer);
        $adversary = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
        $world->theah->duelActor = $actor;
        $world->theah->duelOpponent = $adversary;
        $risk = $world->placeCard(new _05Montoya(), Game::LOCATION_DUELING_LINE, 1);
        /** @var Reaction_05Cooper41 $reaction */
        $reaction = $vissenta->getReactions()[0];

        return compact('world', 'vissenta', 'reaction', 'actor', 'risk');
    }

    private function enteringManeuverPay(TestWorld $world, int $playerId, int $cardId): EventEnteringPayState
    {
        $event = new EventEnteringPayState();
        $event->playerId = $playerId;
        $event->cardId = $cardId;
        $event->payStateType = Game::PAY_STATE_USE_MANEUVER_FROM_COMBAT_CARD;
        $event->internalId = '';
        $event->theah = $world->theah;
        return $event;
    }

    public function tests(): array
    {
        return [
            'buttons offer Wound and Pass' => function () {
                ['world' => $world, 'reaction' => $reaction] = $this->duelPayScene();
                $ids = array_column($reaction->getReactionButtonProperties($world->theah), 'reaction');
                Assert::same(['wound', 'pass'], $ids, 'buttons');
            },

            'offers when your co-located participant pays for a Maneuver' => function () {
                ['world' => $world, 'vissenta' => $vissenta, 'reaction' => $reaction, 'risk' => $risk] = $this->duelPayScene();
                $filler = new EventPlayerTurnEnd();
                $world->theah->queueEvent($filler);

                $reaction->handleEvent($this->enteringManeuverPay($world, 1, $risk->Id));

                Assert::instanceOf(EventTransition::class, $world->theah->queuedEvents[0], 'stacked in front');
                Assert::same($reaction->Id, $world->theah->queuedEvents[0]->internalId, 'this reaction');
                Assert::same($vissenta->Id, $world->theah->queuedEvents[0]->sourceId, 'source');
                Assert::same($filler, $world->theah->queuedEvents[1], 'filler behind');
            },

            'does not offer for non-Maneuver pay states' => function () {
                ['world' => $world, 'reaction' => $reaction, 'risk' => $risk] = $this->duelPayScene();
                $event = $this->enteringManeuverPay($world, 1, $risk->Id);
                $event->payStateType = Game::PAY_STATE_IN_HAND_ACTION;

                $reaction->handleEvent($event);

                Assert::count(0, $world->theah->queuedEvents, 'not maneuver pay');
            },

            'does not offer when participant is not at Vissenta\'s location' => function () {
                ['world' => $world, 'reaction' => $reaction, 'risk' => $risk] = $this->duelPayScene(
                    1,
                    Game::LOCATION_CITY_FORUM
                );

                $reaction->handleEvent($this->enteringManeuverPay($world, 1, $risk->Id));

                Assert::count(0, $world->theah->queuedEvents, 'not co-located');
            },

            'does not offer for an opponent\'s Maneuver payment' => function () {
                ['world' => $world, 'reaction' => $reaction, 'risk' => $risk] = $this->duelPayScene(2);

                $reaction->handleEvent($this->enteringManeuverPay($world, 2, $risk->Id));

                Assert::count(0, $world->theah->queuedEvents, 'not our participant');
            },

            'does not offer once used' => function () {
                ['world' => $world, 'reaction' => $reaction, 'risk' => $risk] = $this->duelPayScene();
                $reaction->Used = true;

                $reaction->handleEvent($this->enteringManeuverPay($world, 1, $risk->Id));

                Assert::count(0, $world->theah->queuedEvents, 'used');
            },

            'wound marks Used, wounds Vissenta, and discounts full WealthCost' => function () {
                ['world' => $world, 'vissenta' => $vissenta, 'reaction' => $reaction, 'risk' => $risk] = $this->duelPayScene();
                $reaction->handleEvent($this->enteringManeuverPay($world, 1, $risk->Id));
                $world->theah->takeQueuedEvents();

                $reaction->performReaction($world->game, 0, $reaction->Id, 'wound');

                Assert::true($reaction->Used, 'used');
                Assert::true($world->game->globals->get(Game::ABNORMAL_FLOW) === true, 'abnormal flow');
                Assert::same(['done'], $world->game->gamestate->transitions, 'done');

                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'wound queued');
                Assert::same($vissenta->Id, $wounds[0]->characterId, 'Vissenta');
                Assert::same(1, $wounds[0]->wounds, 'one wound');

                $explanations = [];
                Assert::same(
                    $risk->getWealthCost(),
                    $reaction->getManeuverFromCombatCardDiscount($world->theah, $risk, $explanations),
                    'full cost ignored'
                );
                Assert::count(1, $explanations, 'explained');
            },

            'discount does not apply to a different combat card' => function () {
                ['world' => $world, 'reaction' => $reaction, 'risk' => $risk] = $this->duelPayScene();
                $other = $world->placeCard(new _05Montoya(), Game::LOCATION_DUELING_LINE, 1);
                $reaction->handleEvent($this->enteringManeuverPay($world, 1, $risk->Id));
                $world->theah->takeQueuedEvents();
                $reaction->performReaction($world->game, 0, $reaction->Id, 'wound');
                $world->theah->takeQueuedEvents();

                $explanations = [];
                Assert::same(0, $reaction->getManeuverFromCombatCardDiscount($world->theah, $other, $explanations), 'other');
            },

            'pass leaves discount inactive and does not set Used' => function () {
                ['world' => $world, 'reaction' => $reaction, 'risk' => $risk] = $this->duelPayScene();
                $reaction->handleEvent($this->enteringManeuverPay($world, 1, $risk->Id));
                $world->theah->takeQueuedEvents();

                $reaction->performReaction($world->game, 0, $reaction->Id, 'pass');

                Assert::false($reaction->Used, 'not used');
                $explanations = [];
                Assert::same(0, $reaction->getManeuverFromCombatCardDiscount($world->theah, $risk, $explanations), 'no discount');
                Assert::same(['done'], $world->game->gamestate->transitions, 'done');
            },

            'DuelEndOfRound clears an active discount' => function () {
                ['world' => $world, 'reaction' => $reaction, 'risk' => $risk] = $this->duelPayScene();
                $reaction->handleEvent($this->enteringManeuverPay($world, 1, $risk->Id));
                $world->theah->takeQueuedEvents();
                $reaction->performReaction($world->game, 0, $reaction->Id, 'wound');
                $world->theah->takeQueuedEvents();

                $event = new EventDuelEndOfRound();
                $event->theah = $world->theah;
                $reaction->handleEvent($event);

                $explanations = [];
                Assert::same(0, $reaction->getManeuverFromCombatCardDiscount($world->theah, $risk, $explanations), 'cleared');
            },

            'Dusk resets Used' => function () {
                ['world' => $world, 'reaction' => $reaction] = $this->duelPayScene();
                $reaction->setUsed($world->theah, true);

                $dusk = new EventDuskEndOfDay();
                $dusk->theah = $world->theah;
                $reaction->handleEvent($dusk);

                Assert::false($reaction->Used, 'reset');
            },

            // WHY: Quick Reflexes WealthCost=0 but unmet 3+ Finesse — "Ignore all costs" must
            // still offer and waive activation costs after wound.
            'offers for zero-Wealth Maneuver with unmet activation costs' => function () {
                $world = new TestWorld();
                $world->game->globals->set(Game::IN_DUEL, true);
                $vissenta = $world->placeCharacter(new _05Cooper41(), Game::LOCATION_CITY_DOCKS, 1);
                $actor = $world->placeCharacter(new GenericCharacter('Carlo'), Game::LOCATION_CITY_DOCKS, 1);
                $actor->ModifiedFinesse = 2;
                $world->theah->duelActor = $actor;
                $world->theah->duelOpponent = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $risk = $world->placeCard(new _02059(), Game::LOCATION_DUELING_LINE, 1);
                /** @var Maneuver_02059 $maneuver */
                $maneuver = $risk->getManeuvers()[0];
                /** @var Reaction_05Cooper41 $reaction */
                $reaction = $vissenta->getReactions()[0];
                $world->game->globals->set(Game::CHOSEN_MANEUVER, $maneuver->Id);

                Assert::true($maneuver->isAvailableToPlayer(1, $world->theah), 'optimistic available');

                $reaction->handleEvent($this->enteringManeuverPay($world, 1, $risk->Id));

                Assert::instanceOf(EventTransition::class, $world->theah->queuedEvents[0], 'offered');
                Assert::same($reaction->Id, $world->theah->queuedEvents[0]->internalId, 'this reaction');

                $world->theah->takeQueuedEvents();
                $reaction->performReaction($world->game, 0, $reaction->Id, 'wound');

                Assert::true(
                    $reaction->areManeuverActivationCostsWaived($world->theah, $maneuver, 1),
                    'activation costs waived'
                );
                Assert::true(
                    $world->theah->areManeuverActivationCostsWaived($maneuver, 1),
                    'Theah sees waiver'
                );
            },

            'does not offer zero-Wealth when activation costs are already met' => function () {
                $world = new TestWorld();
                $world->game->globals->set(Game::IN_DUEL, true);
                $vissenta = $world->placeCharacter(new _05Cooper41(), Game::LOCATION_CITY_DOCKS, 1);
                $actor = $world->placeCharacter(new GenericCharacter('Carlo'), Game::LOCATION_CITY_DOCKS, 1);
                $actor->ModifiedFinesse = 3;
                $world->theah->duelActor = $actor;
                $world->theah->duelOpponent = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $risk = $world->placeCard(new _02059(), Game::LOCATION_DUELING_LINE, 1);
                /** @var Maneuver_02059 $maneuver */
                $maneuver = $risk->getManeuvers()[0];
                /** @var Reaction_05Cooper41 $reaction */
                $reaction = $vissenta->getReactions()[0];
                $world->game->globals->set(Game::CHOSEN_MANEUVER, $maneuver->Id);

                $reaction->handleEvent($this->enteringManeuverPay($world, 1, $risk->Id));

                Assert::count(0, $world->theah->queuedEvents, 'nothing to ignore');
            },
        ];
    }
}
