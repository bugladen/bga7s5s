<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Molotov;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Molotova;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Molotovb;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngarded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationBecomesUncontrolled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationClaimed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPressureOccuring;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Card_05Molotov_Test extends TestCase
{
    public function name(): string
    {
        return 'Card_05Molotov';
    }

    private function pressure(TestWorld $world, int $playerId, string $location): EventPressureOccuring
    {
        $event = new EventPressureOccuring();
        $event->playerId = $playerId;
        $event->location = $location;
        $event->performerId = 0;
        $event->pressureTypes = [Game::STAT_INFLUENCE];
        $event->theah = $world->theah;
        return $event;
    }

    private function loseControl(TestWorld $world, int $previousControllerId, string $location): EventLocationBecomesUncontrolled
    {
        $event = new EventLocationBecomesUncontrolled();
        $event->playerId = 2;
        $event->location = $location;
        // WHY: fire() skips EventHub — stamp what the hub would capture before clear.
        $event->previousControllerId = $previousControllerId;
        $event->theah = $world->theah;
        return $event;
    }

    private function claim(TestWorld $world, int $claimerId, int $previousControllerId, string $location): EventLocationClaimed
    {
        $event = new EventLocationClaimed();
        $event->playerId = $claimerId;
        $event->performerId = null;
        $event->location = $location;
        $event->previousControllerId = $previousControllerId;
        $event->theah = $world->theah;
        return $event;
    }

    public function tests(): array
    {
        return [
            'wires both reactions' => function () {
                $molotov = new _05Molotov();
                Assert::count(2, $molotov->getReactions(), 'two reactions');
                Assert::true($molotov->getReactions()[0] instanceof Reaction_05Molotova, 'a');
                Assert::true($molotov->getReactions()[1] instanceof Reaction_05Molotovb, 'b');
            },

            // ---- City Reaction: lose control → En Garde ------------------------------------

            'lose-control reaction offers when you lose control and Volya is Engaged in City' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_CITY_DOCKS, 1);
                $volya->Engaged = true;
                /** @var Reaction_05Molotova $reaction */
                $reaction = $volya->getReactions()[0];

                $reaction->handleEvent($this->loseControl($world, 1, Game::LOCATION_CITY_FORUM));
                Assert::count(1, $world->theah->queuedOfType(EventTransition::class), 'offered');
            },

            'lose-control reaction offers when an opponent claims your location' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_CITY_DOCKS, 1);
                $volya->Engaged = true;
                /** @var Reaction_05Molotova $reaction */
                $reaction = $volya->getReactions()[0];

                $reaction->handleEvent($this->claim($world, 2, 1, Game::LOCATION_CITY_BAZAAR));
                Assert::count(1, $world->theah->queuedOfType(EventTransition::class), 'claim steal');
            },

            'lose-control reaction does not offer when you already control and re-claim' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_CITY_DOCKS, 1);
                $volya->Engaged = true;
                /** @var Reaction_05Molotova $reaction */
                $reaction = $volya->getReactions()[0];

                $reaction->handleEvent($this->claim($world, 1, 1, Game::LOCATION_CITY_DOCKS));
                Assert::count(0, $world->theah->queuedEvents, 'own claim');
            },

            'lose-control reaction does not offer when someone else lost control' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_CITY_DOCKS, 1);
                $volya->Engaged = true;
                /** @var Reaction_05Molotova $reaction */
                $reaction = $volya->getReactions()[0];

                $reaction->handleEvent($this->loseControl($world, 2, Game::LOCATION_CITY_FORUM));
                Assert::count(0, $world->theah->queuedEvents, 'not your loss');
            },

            'lose-control reaction does not offer when Volya is already En Garde' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_CITY_DOCKS, 1);
                $volya->Engaged = false;
                /** @var Reaction_05Molotova $reaction */
                $reaction = $volya->getReactions()[0];

                $reaction->handleEvent($this->loseControl($world, 1, Game::LOCATION_CITY_FORUM));
                Assert::count(0, $world->theah->queuedEvents, 'already ready');
            },

            'lose-control reaction does not offer from Home' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_PLAYER_HOME, 1);
                $volya->Engaged = true;
                /** @var Reaction_05Molotova $reaction */
                $reaction = $volya->getReactions()[0];

                $reaction->handleEvent($this->loseControl($world, 1, Game::LOCATION_CITY_FORUM));
                Assert::count(0, $world->theah->queuedEvents, 'City Reaction');
            },

            'using lose-control reaction queues En Garde and spends' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_CITY_DOCKS, 1);
                $volya->Engaged = true;
                /** @var Reaction_05Molotova $reaction */
                $reaction = $volya->getReactions()[0];
                $reaction->handleEvent($this->loseControl($world, 1, Game::LOCATION_CITY_FORUM));

                $reaction->performReaction($world->game, 0, $reaction->Id, 'enGarde');
                Assert::true($reaction->Used, 'spent');
                // WHY: Engarded factory (Yevgeni/Stash) — hub sets Engaged=false.
                $engarded = $world->theah->queuedOfType(EventCardEngarded::class);
                Assert::count(1, $engarded, 'engarde');
                Assert::same($volya->Id, $engarded[0]->cardId, 'self');
            },

            'pass does not spend lose-control reaction' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_CITY_DOCKS, 1);
                $volya->Engaged = true;
                /** @var Reaction_05Molotova $reaction */
                $reaction = $volya->getReactions()[0];
                $reaction->handleEvent($this->loseControl($world, 1, Game::LOCATION_CITY_FORUM));

                $reaction->performReaction($world->game, 0, $reaction->Id, 'pass');
                Assert::false($reaction->Used, 'pass');
                Assert::count(0, $world->theah->queuedOfType(EventCardEngarded::class), 'no engarde');
            },

            'EventHub stamps previousControllerId on Uncontrolled before clear' => function () {
                $world = new TestWorld();
                $world->theah->setLocationController(Game::LOCATION_CITY_FORUM, 1);
                $world->game->setControllerForLocation(Game::LOCATION_CITY_FORUM, 1);
                $event = EventFactory::createLocationBecomesUncontrolledEvent(2, Game::LOCATION_CITY_FORUM);
                $world->applyHub($event);
                Assert::same(1, $event->previousControllerId, 'stamped');
                Assert::same(0, $world->theah->getCityLocation(Game::LOCATION_CITY_FORUM)->Controller, 'cleared');
            },

            // ---- Covert Reaction: initiate pressure → win ties ------------------------------

            'win-ties reaction offers when you initiate at uncontrolled co-location' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_CITY_DOCKS, 1);
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 0);
                /** @var Reaction_05Molotovb $reaction */
                $reaction = $volya->getReactions()[1];

                $reaction->handleEvent($this->pressure($world, 1, Game::LOCATION_CITY_DOCKS));
                Assert::count(1, $world->theah->queuedOfType(EventTransition::class), 'offered');
            },

            'win-ties reaction does not offer when opponent initiates' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_CITY_DOCKS, 1);
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 0);
                /** @var Reaction_05Molotovb $reaction */
                $reaction = $volya->getReactions()[1];

                $reaction->handleEvent($this->pressure($world, 2, Game::LOCATION_CITY_DOCKS));
                Assert::count(0, $world->theah->queuedEvents, 'not initiator');
            },

            'win-ties reaction does not offer when location is claimed' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_CITY_DOCKS, 1);
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 1);
                /** @var Reaction_05Molotovb $reaction */
                $reaction = $volya->getReactions()[1];

                $reaction->handleEvent($this->pressure($world, 1, Game::LOCATION_CITY_DOCKS));
                Assert::count(0, $world->theah->queuedEvents, 'not Covert');
            },

            'win-ties reaction does not offer when pressure is elsewhere' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_CITY_DOCKS, 1);
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 0);
                /** @var Reaction_05Molotovb $reaction */
                $reaction = $volya->getReactions()[1];

                $reaction->handleEvent($this->pressure($world, 1, Game::LOCATION_CITY_FORUM));
                Assert::count(0, $world->theah->queuedEvents, 'elsewhere');
            },

            'using win-ties reaction sets MOLOTOV_WIN_TIES flag' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_CITY_DOCKS, 1);
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 0);
                /** @var Reaction_05Molotovb $reaction */
                $reaction = $volya->getReactions()[1];
                $reaction->handleEvent($this->pressure($world, 1, Game::LOCATION_CITY_DOCKS));

                $reaction->performReaction($world->game, 0, $reaction->Id, 'use');
                Assert::true($reaction->Used, 'spent');
                Assert::same(
                    Game::NORMAL_PRESSURE_TYPE | Game::MOLOTOV_WIN_TIES_PRESSURE_TYPE,
                    $world->game->globals->get(Game::PRESSURE_TYPE),
                    'flag'
                );
            },

            'pass does not spend win-ties reaction' => function () {
                $world = new TestWorld();
                $volya = $world->placeCharacter(new _05Molotov(), Game::LOCATION_CITY_DOCKS, 1);
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 0);
                /** @var Reaction_05Molotovb $reaction */
                $reaction = $volya->getReactions()[1];
                $reaction->handleEvent($this->pressure($world, 1, Game::LOCATION_CITY_DOCKS));

                $reaction->performReaction($world->game, 0, $reaction->Id, 'pass');
                Assert::false($reaction->Used, 'pass');
                Assert::same(Game::NORMAL_PRESSURE_TYPE, $world->game->globals->get(Game::PRESSURE_TYPE), 'unchanged');
            },
        ];
    }
}
