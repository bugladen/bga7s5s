<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CharacterAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Dandy43;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Retainer;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Steward;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Dandy43a;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Dandy43b;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Dandy43c;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDiscardedFromHand;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDrawn;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngaged;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterMustered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationClaimed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationPressureResult;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPressureOccuring;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRenownAddedToLocation;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTableSetup;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Card_05Dandy43_Test extends TestCase
{
    public function name(): string
    {
        return 'Card_05Dandy43';
    }

    private function trigger(TestWorld $world, _05Dandy43 $claude, CharacterAction $action): EventActionTriggered
    {
        $event = new EventActionTriggered();
        $event->playerId = $claude->ControllerId;
        $event->actionId = $action->Id;
        $event->theah = $world->theah;
        return $event;
    }

    public function tests(): array
    {
        return [
            'is a leader with three character actions and v4.3 stats' => function () {
                $claude = new _05Dandy43();
                Assert::same(7, $claude->Resolve, 'Resolve');
                Assert::same(2, $claude->Combat, 'Combat');
                Assert::same(1, $claude->Finesse, 'Finesse');
                Assert::same(2, $claude->Influence, 'Influence');
                Assert::same(7, $claude->CrewCap, 'CrewCap');
                Assert::same(6, $claude->Panache, 'Panache');
                Assert::true($claude->hasTrait('Leader'), 'Leader trait');
                Assert::count(3, $claude->getActions(), 'three actions');
                Assert::instanceOf(Action_05Dandy43a::class, $claude->getActions()[0], 'pressure');
                Assert::instanceOf(Action_05Dandy43b::class, $claude->getActions()[1], 'draw');
                Assert::instanceOf(Action_05Dandy43c::class, $claude->getActions()[2], 'muster');
            },

            'setup no longer draws cards' => function () {
                $world = new TestWorld();
                $claude = $world->placeCharacter(new _05Dandy43(), Game::LOCATION_PLAYER_HOME, 1);
                for ($i = 0; $i < 6; $i++)
                {
                    $world->placeCard(new GenericCharacter('Deck'), $world->game->getPlayerFactionDeckName(1), 1);
                }

                $setup = new EventTableSetup();
                $world->fireOn($claude, $setup);

                Assert::count(0, $world->theah->queuedOfType(EventCardDrawn::class), 'no setup draws');
            },

            'renown at his location no longer changes Influence' => function () {
                $world = new TestWorld();
                $claude = $world->placeCharacter(new _05Dandy43(), Game::LOCATION_CITY_DOCKS, 1);
                $world->theah->setLocationRenown(Game::LOCATION_CITY_DOCKS, 2);

                $added = new EventRenownAddedToLocation();
                $added->location = Game::LOCATION_CITY_DOCKS;
                $world->fireOn($claude, $added);

                Assert::count(0, $world->theah->queuedOfType(\Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterInfluenceModified::class), 'no InfMod');
                Assert::same(2, $claude->ModifiedInfluence, 'printed Influence');
            },

            'pressure action needs an unengaged Claude and a Valet in the City' => function () {
                $world = new TestWorld();
                $claude = $world->placeCharacter(new _05Dandy43(), Game::LOCATION_PLAYER_HOME, 1);
                /** @var Action_05Dandy43a $action */
                $action = $claude->getActions()[0];
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'no valet');

                $world->placeCharacter(new _05Steward(), Game::LOCATION_CITY_DOCKS, 1);
                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'valet in city');

                $claude->Engaged = true;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'engaged');
            },

            'single Valet site engages Claude and pressures that location' => function () {
                $world = new TestWorld();
                $claude = $world->placeCharacter(new _05Dandy43(), Game::LOCATION_PLAYER_HOME, 1);
                $world->placeCharacter(new _05Steward(), Game::LOCATION_CITY_FORUM, 1);
                /** @var Action_05Dandy43a $action */
                $action = $claude->getActions()[0];

                $world->fireOn($claude, $this->trigger($world, $claude, $action));

                Assert::count(1, $world->theah->queuedOfType(EventCardEngaged::class), 'engage');
                $pressures = $world->theah->queuedOfType(EventPressureOccuring::class);
                Assert::count(1, $pressures, 'pressure');
                Assert::same(Game::LOCATION_CITY_FORUM, $pressures[0]->location, 'valet site');
                Assert::same(0, (int) $world->game->globals->get(Game::CHOSEN_PERFORMER, -1), 'performer cleared');
                Assert::same(Game::LOCATION_CITY_FORUM, (string) $world->game->globals->get(Game::CHOSEN_LOCATION, ''), 'chosen location');
                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::true(
                    count(array_filter($transitions, fn($e) => $e->transition == 'pressureLocation')) === 1,
                    'pressureLocation transition'
                );
            },

            'multiple Valet sites open a Valet picker' => function () {
                $world = new TestWorld();
                $claude = $world->placeCharacter(new _05Dandy43(), Game::LOCATION_CITY_DOCKS, 1);
                $world->placeCharacter(new _05Steward(), Game::LOCATION_CITY_DOCKS, 1);
                $world->placeCharacter(new _05Retainer(), Game::LOCATION_CITY_FORUM, 1);
                /** @var Action_05Dandy43a $action */
                $action = $claude->getActions()[0];

                $world->fireOn($claude, $this->trigger($world, $claude, $action));

                Assert::count(0, $world->theah->queuedOfType(EventCardEngaged::class), 'not yet');
                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::true(
                    count(array_filter($transitions, fn($e) => $e->transition == '05Dandy43a')) === 1,
                    'picker'
                );
            },

            'successful pressure claims the Valet location and clears Used' => function () {
                $world = new TestWorld();
                $claude = $world->placeCharacter(new _05Dandy43(), Game::LOCATION_CITY_DOCKS, 1);
                /** @var Action_05Dandy43a $action */
                $action = $claude->getActions()[0];
                $action->setUsed($world->theah, true);
                $world->theah->setLocationCanBeClaimed(Game::LOCATION_CITY_FORUM, true);

                $result = new EventLocationPressureResult();
                $result->abilityId = $action->Id;
                $result->success = true;
                $result->location = Game::LOCATION_CITY_FORUM;
                $result->playerId = 1;

                $world->fireOn($claude, $result);

                Assert::count(1, $world->theah->queuedOfType(EventLocationClaimed::class), 'claim');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');
                Assert::false($action->Used, 'Unlimited clears Used');
            },

            'draw action requires City and at least one controlled City location' => function () {
                $world = new TestWorld();
                $claude = $world->placeCharacter(new _05Dandy43(), Game::LOCATION_PLAYER_HOME, 1);
                /** @var Action_05Dandy43b $action */
                $action = $claude->getActions()[1];
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'home');

                $claude->Location = Game::LOCATION_CITY_DOCKS;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'controls none');

                $world->game->setControllerForLocation(Game::LOCATION_CITY_DOCKS, 1);
                $world->game->setControllerForLocation(Game::LOCATION_CITY_FORUM, 1);
                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'controls two');
            },

            'draw action queues one draw per controlled City location' => function () {
                $world = new TestWorld();
                $claude = $world->placeCharacter(new _05Dandy43(), Game::LOCATION_CITY_DOCKS, 1);
                $world->game->setControllerForLocation(Game::LOCATION_CITY_DOCKS, 1);
                $world->game->setControllerForLocation(Game::LOCATION_CITY_BAZAAR, 1);
                $world->game->setControllerForLocation(Game::LOCATION_CITY_FORUM, 2);
                /** @var Action_05Dandy43b $action */
                $action = $claude->getActions()[1];

                $world->fireOn($claude, $this->trigger($world, $claude, $action));

                Assert::count(2, $world->theah->queuedOfType(EventCardDrawn::class), 'two draws');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');
            },

            'muster action needs City, 2 Wealth, and a Valet not in play' => function () {
                $world = new TestWorld();
                $claude = $world->placeCharacter(new _05Dandy43(), Game::LOCATION_CITY_DOCKS, 1);
                /** @var Action_05Dandy43c $action */
                $action = $claude->getActions()[2];
                // WHY: FakeGame defaults handWealthCount to 99 — override for real affordability.
                $world->game->handWealthOverride = 0;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'no wealth');

                $world->game->handWealthOverride = 2;
                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'can create Valet');

                $world->placeCharacter(new _05Steward(), Game::LOCATION_CITY_FORUM, 1);
                $world->placeCharacter(new _05Retainer(), Game::LOCATION_CITY_BAZAAR, 1);
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'both in play');
            },

            'paying 2 Wealth with one musterable Valet queues muster at Claude\'s location' => function () {
                $world = new TestWorld();
                $claude = $world->placeCharacter(new _05Dandy43(), Game::LOCATION_CITY_DOCKS, 1);
                $first = $world->placeCard(new GenericCharacter('Coin'), Game::LOCATION_HAND, 1);
                $second = $world->placeCard(new GenericCharacter('Coin'), Game::LOCATION_HAND, 1);
                // Only Steward missing — Retainer already in play.
                $world->placeCharacter(new _05Retainer(), Game::LOCATION_CITY_FORUM, 1);
                /** @var Action_05Dandy43c $action */
                $action = $claude->getActions()[2];

                $action->actFromActionWithIds(
                    $world->game,
                    States::HIGH_DRAMA_PLAYER_TURN_05DANDY43B,
                    'highDramaPhase05Dandy43b',
                    [$first->Id, $second->Id]
                );

                Assert::count(2, $world->theah->queuedOfType(EventCardDiscardedFromHand::class), 'paid');
                $musters = $world->theah->queuedOfType(EventCharacterMustered::class);
                Assert::count(1, $musters, 'muster');
                Assert::same(Game::LOCATION_CITY_DOCKS, $musters[0]->location, 'at Claude');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');
            },

            'paying 2 Wealth with two musterable Valets opens the picker' => function () {
                $world = new TestWorld();
                $claude = $world->placeCharacter(new _05Dandy43(), Game::LOCATION_CITY_DOCKS, 1);
                $first = $world->placeCard(new GenericCharacter('Coin'), Game::LOCATION_HAND, 1);
                $second = $world->placeCard(new GenericCharacter('Coin'), Game::LOCATION_HAND, 1);
                /** @var Action_05Dandy43c $action */
                $action = $claude->getActions()[2];

                $action->actFromActionWithIds(
                    $world->game,
                    States::HIGH_DRAMA_PLAYER_TURN_05DANDY43B,
                    'highDramaPhase05Dandy43b',
                    [$first->Id, $second->Id]
                );

                Assert::count(2, $world->theah->queuedOfType(EventCardDiscardedFromHand::class), 'paid');
                Assert::count(0, $world->theah->queuedOfType(EventCharacterMustered::class), 'not yet');
                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::true(
                    count(array_filter($transitions, fn($e) => $e->transition == '05Dandy43c_2')) === 1,
                    'picker'
                );
            },

            'muster picker remusters a Purgatory Valet at Claude\'s location' => function () {
                $world = new TestWorld();
                $claude = $world->placeCharacter(new _05Dandy43(), Game::LOCATION_CITY_BAZAAR, 1);
                $steward = $world->placeCharacter(new _05Steward(), Game::LOCATION_PURGATORY, 0);
                $steward->OwnerId = 1;
                $steward->ControllerId = 0;
                // Retainer already in play so only Steward is musterable.
                $world->placeCharacter(new _05Retainer(), Game::LOCATION_CITY_DOCKS, 1);
                /** @var Action_05Dandy43c $action */
                $action = $claude->getActions()[2];

                $action->actFromActionWithId(
                    $world->game,
                    States::HIGH_DRAMA_PLAYER_TURN_05DANDY43B_2,
                    'highDramaPhase05Dandy43b_2',
                    1
                );

                $musters = $world->theah->queuedOfType(EventCharacterMustered::class);
                Assert::count(1, $musters, 'muster');
                Assert::same($steward->Id, $musters[0]->characterId, 'steward id');
                Assert::same(Game::LOCATION_CITY_BAZAAR, $musters[0]->location, 'at Claude');
            },
        ];
    }
}
