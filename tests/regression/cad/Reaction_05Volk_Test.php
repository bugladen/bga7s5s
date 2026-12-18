<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Volk;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Volk;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Reaction_05Volk_Test extends TestCase
{
    public function name(): string
    {
        return 'Reaction_05Volk';
    }

    private function moved(TestWorld $world, int $cardId, string $from, string $to): EventCardMoved
    {
        $event = new EventCardMoved();
        $event->cardId = $cardId;
        $event->fromLocation = $from;
        $event->toLocation = $to;
        $event->theah = $world->theah;
        return $event;
    }

    /** @return array{0:_05Volk,1:GenericCharacter,2:Reaction_05Volk} */
    private function armedAt(TestWorld $world, string $volkLocation): array
    {
        $volk = $world->placeCharacter(new _05Volk(), $volkLocation, 1);
        // Post-move board: foe already at Forum when EventCardMoved is handled.
        $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_FORUM, 2);
        /** @var Reaction_05Volk $reaction */
        $reaction = $volk->getReactions()[0];
        return [$volk, $foe, $reaction];
    }

    public function tests(): array
    {
        return [
            // WHY: "opposing character" is city-scoped — Home has no opposing characters.
            'does not offer when Volk is at Home' => function () {
                $world = new TestWorld();
                [, $foe, $reaction] = $this->armedAt($world, Game::LOCATION_PLAYER_HOME);

                $reaction->handleEvent($this->moved($world, $foe->Id, Game::LOCATION_PLAYER_HOME, Game::LOCATION_CITY_FORUM));

                Assert::count(0, $world->theah->queuedEvents, 'Home has no opposing');
            },

            // WHY: Leaving Home is never "opposing" — they weren't at Volk's location.
            'does not offer when an opponent leaves Home' => function () {
                $world = new TestWorld();
                [, $foe, $reaction] = $this->armedAt($world, Game::LOCATION_CITY_DOCKS);

                $reaction->handleEvent($this->moved($world, $foe->Id, Game::LOCATION_PLAYER_HOME, Game::LOCATION_CITY_FORUM));

                Assert::count(0, $world->theah->queuedEvents, 'not opposing');
            },

            'follow from city moves Volk to the destination without engaging' => function () {
                $world = new TestWorld();
                [$volk, $foe, $reaction] = $this->armedAt($world, Game::LOCATION_CITY_DOCKS);
                $reaction->handleEvent($this->moved($world, $foe->Id, Game::LOCATION_CITY_DOCKS, Game::LOCATION_CITY_FORUM));

                $reaction->performReaction($world->game, 0, $reaction->Id, 'followCharacter');

                $moves = $world->theah->queuedOfType(EventCardMoving::class);
                Assert::count(1, $moves, 'move');
                Assert::same($volk->Id, $moves[0]->cardId, 'Volk moves');
                Assert::same(Game::LOCATION_CITY_DOCKS, $moves[0]->fromLocation, 'from Docks');
                Assert::same(Game::LOCATION_CITY_FORUM, $moves[0]->toLocation, 'to Forum');
                Assert::false($moves[0]->engage, 'no engage');
                Assert::true($reaction->Used, 'used');
            },

            'offers when an opposing character leaves Volk city location' => function () {
                $world = new TestWorld();
                [$volk, $foe, $reaction] = $this->armedAt($world, Game::LOCATION_CITY_DOCKS);

                $reaction->handleEvent($this->moved($world, $foe->Id, Game::LOCATION_CITY_DOCKS, Game::LOCATION_CITY_BAZAAR));

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'offered');
                Assert::same($volk->Id, $transitions[0]->sourceId, 'source');
            },

            // WHY: Volk cannot follow Home — dead prompt if offered.
            'does not offer when opposing leaves Volk for Home' => function () {
                $world = new TestWorld();
                [, $foe, $reaction] = $this->armedAt($world, Game::LOCATION_CITY_DOCKS);

                $reaction->handleEvent($this->moved($world, $foe->Id, Game::LOCATION_CITY_DOCKS, Game::LOCATION_PLAYER_HOME));

                Assert::count(0, $world->theah->queuedEvents, 'cannot follow Home');
            },

            'does not offer when an enemy arrives at Volk without leaving from here' => function () {
                $world = new TestWorld();
                [, $foe, $reaction] = $this->armedAt($world, Game::LOCATION_CITY_FORUM);

                $reaction->handleEvent($this->moved($world, $foe->Id, Game::LOCATION_CITY_BAZAAR, Game::LOCATION_CITY_FORUM));

                Assert::count(0, $world->theah->queuedEvents, 'arrive is not leave-from-here');
            },

            'does not offer for own characters moving' => function () {
                $world = new TestWorld();
                [, , $reaction] = $this->armedAt($world, Game::LOCATION_CITY_DOCKS);
                $ally = $world->placeCharacter(new GenericCharacter('Ally'), Game::LOCATION_CITY_FORUM, 1);

                $reaction->handleEvent($this->moved($world, $ally->Id, Game::LOCATION_CITY_DOCKS, Game::LOCATION_CITY_FORUM));

                Assert::count(0, $world->theah->queuedEvents, 'friendly');
            },

            'does not offer for a non-play destination' => function () {
                $world = new TestWorld();
                [, $foe, $reaction] = $this->armedAt($world, Game::LOCATION_CITY_DOCKS);

                $reaction->handleEvent($this->moved($world, $foe->Id, Game::LOCATION_CITY_DOCKS, 'Discard-2'));

                Assert::count(0, $world->theah->queuedEvents, 'discard');
            },

            'does not offer once used' => function () {
                $world = new TestWorld();
                [, $foe, $reaction] = $this->armedAt($world, Game::LOCATION_CITY_DOCKS);
                $reaction->Used = true;

                $reaction->handleEvent($this->moved($world, $foe->Id, Game::LOCATION_CITY_DOCKS, Game::LOCATION_CITY_FORUM));

                Assert::count(0, $world->theah->queuedEvents, 'used');
            },

            'does not offer when Harpooned' => function () {
                $world = new TestWorld();
                [$volk, $foe, $reaction] = $this->armedAt($world, Game::LOCATION_CITY_DOCKS);
                $volk->addCondition(Game::HARPOON_CONDITION);

                $reaction->handleEvent($this->moved($world, $foe->Id, Game::LOCATION_CITY_DOCKS, Game::LOCATION_CITY_FORUM));

                Assert::count(0, $world->theah->queuedEvents, 'harpooned');
            },
        ];
    }
}
