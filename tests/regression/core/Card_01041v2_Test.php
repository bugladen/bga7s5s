<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01041v2;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01073;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01041v2;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterInfluenceModified;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTraitAdded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTraitRemoved;

class Card_01041v2_Test extends TestCase
{
    public function name(): string
    {
        return '_01041v2 Rosine Friese';
    }

    public function tests(): array
    {
        return [
            'constructs Character with Action_01041v2' => function () {
                $rosine = new _01041v2();
                Assert::instanceOf(IHasActions::class, $rosine, 'actions');
                Assert::same(4, $rosine->Resolve, 'Resolve');
                Assert::same(2, $rosine->Combat, 'Combat');
                Assert::same(2, $rosine->Finesse, 'Finesse');
                Assert::same(1, $rosine->Influence, 'Influence');
                Assert::true($rosine->hasTrait('Academic'), 'Academic');
                Assert::true($rosine->hasFaction('Eisen'), 'Eisen');
                Assert::instanceOf(Action_01041v2::class, $rosine->getActions()[0], 'Action_01041v2');
            },

            // WHY: LOCATION_PLAYER_HOME is shared — getOpposingSorcererCount short-circuits to 0
            'getOpposingSorcererCount is 0 at Player Home' => function () {
                $world = new TestWorld();
                $rosine = $world->placeCharacter(new _01041v2(), Game::LOCATION_PLAYER_HOME, 1);
                $world->placeCharacter(
                    new GenericCharacter('Enemy Sorcerer', ['Sorcerer']),
                    Game::LOCATION_PLAYER_HOME,
                    2
                );

                Assert::same(0, $rosine->getOpposingSorcererCount($world->theah, Game::LOCATION_PLAYER_HOME), 'home');
            },

            'moving into city with opposing Sorcerer queues +1 Influence' => function () {
                $world = new TestWorld();
                $rosine = $world->placeCharacter(new _01041v2(), Game::LOCATION_PLAYER_HOME, 1);
                $world->placeCharacter(
                    new GenericCharacter('Enemy Sorcerer', ['Sorcerer']),
                    Game::LOCATION_CITY_DOCKS,
                    2
                );

                $event = new EventCardMoved();
                $event->cardId = $rosine->Id;
                $event->fromLocation = Game::LOCATION_PLAYER_HOME;
                $event->toLocation = Game::LOCATION_CITY_DOCKS;
                $world->fireOn($rosine, $event);

                $mods = $world->theah->queuedOfType(EventCharacterInfluenceModified::class);
                Assert::count(1, $mods, 'influence');
                Assert::same($rosine->ModifiedInfluence + 1, $mods[0]->NewInfluence, '+1');
            },

            'blanked removes aura when opposing Sorcerer present' => function () {
                $world = new TestWorld();
                $rosine = $world->placeCharacter(new _01041v2(), Game::LOCATION_CITY_DOCKS, 1);
                $world->placeCharacter(
                    new GenericCharacter('Enemy Sorcerer', ['Sorcerer']),
                    Game::LOCATION_CITY_DOCKS,
                    2
                );
                $rosine->onAbilitiesBlanked($world->theah);

                Assert::count(1, $world->theah->queuedOfType(EventCharacterInfluenceModified::class), 'blank -1');
            },

            // WHY: EventCardMoved fires for attachments too; getCharacterById is null and used
            // to fatal on hasTrait() (server crash at _01041v2.php:156 fromLocation branch).
            'EventCardMoved for a non-character card does not fatal (null-safe)' => function () {
                $world = new TestWorld();
                $rosine = $world->placeCharacter(new _01041v2(), Game::LOCATION_CITY_DOCKS, 1);
                $hat = $world->placeCard(new _01073(), Game::LOCATION_CITY_DOCKS, 2);

                $event = new EventCardMoved();
                $event->cardId = $hat->Id;
                $event->fromLocation = Game::LOCATION_CITY_DOCKS;
                $event->toLocation = Game::LOCATION_PLAYER_HOME;
                $world->fireOn($rosine, $event);

                Assert::count(0, $world->theah->queuedOfType(EventCharacterInfluenceModified::class), 'attachment ignored');
            },

            // WHY: Action_03013 / similar grants Sorcerer in place — no move. TraitAdded is
            // the signal; count==1 means this was the first opposing Sorcerer at the location.
            'opposing character gaining Sorcerer at location queues +1 Influence' => function () {
                $world = new TestWorld();
                $rosine = $world->placeCharacter(new _01041v2(), Game::LOCATION_CITY_DOCKS, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $foe->addTrait($world->game, 'Sorcerer', true);

                $event = new EventCharacterTraitAdded();
                $event->characterId = $foe->Id;
                $event->trait = 'Sorcerer';
                $world->fireOn($rosine, $event);

                $mods = $world->theah->queuedOfType(EventCharacterInfluenceModified::class);
                Assert::count(1, $mods, 'influence');
                Assert::same($rosine->ModifiedInfluence + 1, $mods[0]->NewInfluence, '+1');
            },

            // WHY: Use a temporary grant, not a printed-only Sorcerer. removeTrait on a
            // character whose Traits is only ["Sorcerer"] leaves ModifiedTraits empty, and
            // hasTrait()'s empty-ModifiedTraits hack re-copies Traits — restoring Sorcerer.
            'opposing character losing last Sorcerer at location queues -1 Influence' => function () {
                $world = new TestWorld();
                $rosine = $world->placeCharacter(new _01041v2(), Game::LOCATION_CITY_DOCKS, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe', ['Mercenary']), Game::LOCATION_CITY_DOCKS, 2);
                $foe->addTrait($world->game, 'Sorcerer', true);
                $foe->removeTrait($world->game, 'Sorcerer');
                Assert::false($foe->hasTrait('Sorcerer'), 'temp grant cleared');

                $event = new EventCharacterTraitRemoved();
                $event->characterId = $foe->Id;
                $event->trait = 'Sorcerer';
                $world->fireOn($rosine, $event);

                Assert::count(1, $world->theah->queuedOfType(EventCharacterInfluenceModified::class), 'influence -1');
            },

            'second opposing Sorcerer gaining the trait does not double the aura' => function () {
                $world = new TestWorld();
                $rosine = $world->placeCharacter(new _01041v2(), Game::LOCATION_CITY_DOCKS, 1);
                $world->placeCharacter(
                    new GenericCharacter('Already Sorcerer', ['Sorcerer']),
                    Game::LOCATION_CITY_DOCKS,
                    2
                );
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $foe->addTrait($world->game, 'Sorcerer', true);

                $event = new EventCharacterTraitAdded();
                $event->characterId = $foe->Id;
                $event->trait = 'Sorcerer';
                $world->fireOn($rosine, $event);

                Assert::count(0, $world->theah->queuedOfType(EventCharacterInfluenceModified::class), 'aura already live');
            },
        ];
    }
}
