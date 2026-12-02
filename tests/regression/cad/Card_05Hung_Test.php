<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericAttachment;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\UtilitiesTraitHost;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Hung;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Hung;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardAddedToHand;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardRemovedFromPlayerDiscardPile;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPressureOccuring;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRenownAddedToLocation;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveScheme;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Card_05Hung_Test extends TestCase
{
    public function name(): string
    {
        return '_05Hung The Measure of a Man';
    }

    public function tests(): array
    {
        return [
            'constructs Fashion Commerce scheme with Merchant Reaction' => function () {
                $scheme = new _05Hung();
                Assert::same('The Measure of a Man', $scheme->Name, 'name');
                Assert::same(51, $scheme->Initiative, 'initiative');
                Assert::same(-1, $scheme->PanacheModifier, 'panache');
                Assert::true($scheme->hasTrait('Fashion'), 'Fashion');
                Assert::true($scheme->hasTrait('Commerce'), 'Commerce');
                Assert::instanceOf(Reaction_05Hung::class, $scheme->getReactions()[0], 'reaction');
            },

            'resolve queues Forum Renown then MEDIUM location pick' => function () {
                $world = new TestWorld();
                /** @var _05Hung $scheme */
                $scheme = $world->placeCard(new _05Hung(), Game::LOCATION_PLAYER_HOME, 1);

                $event = new EventResolveScheme();
                $event->playerId = 1;
                $event->scheme = $scheme;
                $world->fireOn($scheme, $event);

                $renown = $world->theah->queuedOfType(EventRenownAddedToLocation::class);
                Assert::count(1, $renown, 'Forum only at resolve');
                Assert::same(Game::LOCATION_CITY_FORUM, $renown[0]->location, 'Forum');

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'location pick');
                Assert::same('05Hung', $transitions[0]->transition, 'key');
                Assert::same(Event::MEDIUM_PRIORITY, $transitions[0]->priority, 'MEDIUM');
            },

            'other location pick queues Renown and Attire discard transition' => function () {
                $world = new TestWorld();
                /** @var _05Hung $scheme */
                $scheme = $world->placeCard(new _05Hung(), Game::LOCATION_PLAYER_HOME, 1);

                $scheme->actFromCardWithIds(
                    $world->game,
                    States::PLANNING_PHASE_RESOLVE_SCHEMES_05HUNG,
                    'planningPhaseResolveSchemes_05Hung',
                    '',
                    [Game::LOCATION_CITY_DOCKS]
                );

                $renown = $world->theah->queuedOfType(EventRenownAddedToLocation::class);
                Assert::count(1, $renown, 'second Renown');
                Assert::same(Game::LOCATION_CITY_DOCKS, $renown[0]->location, 'Docks');

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'discard pick');
                Assert::same('05Hung_2', $transitions[0]->transition, 'key');
                Assert::same(Event::MEDIUM_PRIORITY, $transitions[0]->priority, 'MEDIUM');
            },

            'Attire discard pick queues remove and hand add' => function () {
                $world = new TestWorld();
                /** @var _05Hung $scheme */
                $scheme = $world->placeCard(new _05Hung(), Game::LOCATION_PLAYER_HOME, 1);
                $attire = new GenericAttachment('Coat');
                $attire->Traits = ['Attire'];
                $attire->resetCard();
                $placed = $world->placeCard($attire, $world->game->getPlayerDiscardDeckName(1), 1);

                $scheme->actFromCardWithId(
                    $world->game,
                    States::PLANNING_PHASE_RESOLVE_SCHEMES_05HUNG_2,
                    'planningPhaseResolveSchemes_05Hung_2',
                    '',
                    $placed->Id
                );

                Assert::count(1, $world->theah->queuedOfType(EventCardRemovedFromPlayerDiscardPile::class), 'remove');
                Assert::count(1, $world->theah->queuedOfType(EventCardAddedToHand::class), 'hand');
            },

            'offers Merchant Reaction when Merchant at pressured location' => function () {
                $world = new TestWorld();
                $scheme = $world->placeCard(new _05Hung(), Game::LOCATION_PLAYER_HOME, 1);
                $world->placeCharacter(new GenericCharacter('Tailor', ['Merchant']), Game::LOCATION_CITY_FORUM, 1);
                /** @var Reaction_05Hung $reaction */
                $reaction = $scheme->getReactions()[0];

                $pressure = new EventPressureOccuring();
                $pressure->theah = $world->theah;
                $pressure->location = Game::LOCATION_CITY_FORUM;
                $pressure->playerId = 2;
                $reaction->handleEvent($pressure);

                Assert::count(1, $world->theah->queuedOfType(EventTransition::class), 'offered');
            },

            'does not offer without Merchant at location' => function () {
                $world = new TestWorld();
                $scheme = $world->placeCard(new _05Hung(), Game::LOCATION_PLAYER_HOME, 1);
                $world->placeCharacter(new GenericCharacter('Clerk'), Game::LOCATION_CITY_FORUM, 1);
                /** @var Reaction_05Hung $reaction */
                $reaction = $scheme->getReactions()[0];

                $pressure = new EventPressureOccuring();
                $pressure->theah = $world->theah;
                $pressure->location = Game::LOCATION_CITY_FORUM;
                $pressure->playerId = 1;
                $reaction->handleEvent($pressure);

                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'no Merchant');
            },

            'use sets Measure of a Man pressure type' => function () {
                $world = new TestWorld();
                $scheme = $world->placeCard(new _05Hung(), Game::LOCATION_PLAYER_HOME, 1);
                $world->placeCharacter(new GenericCharacter('Tailor', ['Merchant']), Game::LOCATION_CITY_FORUM, 1);
                /** @var Reaction_05Hung $reaction */
                $reaction = $scheme->getReactions()[0];

                $pressure = new EventPressureOccuring();
                $pressure->theah = $world->theah;
                $pressure->location = Game::LOCATION_CITY_FORUM;
                $pressure->playerId = 1;
                $reaction->handleEvent($pressure);

                $reaction->performReaction($world->game, 0, '', 'use');

                Assert::true($reaction->Used, 'spent');
                Assert::same(
                    Game::NORMAL_PRESSURE_TYPE | Game::MEASURE_OF_A_MAN_PRESSURE_TYPE,
                    $world->game->globals->get(Game::PRESSURE_TYPE),
                    'flag'
                );
            },

            'MEASURE_OF_A_MAN ignores characters without Attire' => function () {
                $host = new UtilitiesTraitHost();
                $host->globals->set(Game::PRESSURE_TYPE, Game::NORMAL_PRESSURE_TYPE);
                $host->setGlobalFlag(Game::PRESSURE_TYPE, Game::MEASURE_OF_A_MAN_PRESSURE_TYPE);

                $dressed = $host->place(new GenericCharacter('Dressed'), Game::LOCATION_CITY_DOCKS, 1);
                $dressed->Influence = 1;
                $dressed->resetCard();
                $coat = new GenericAttachment('Coat');
                $coat->Traits = ['Attire'];
                $coat->resetCard();
                $placedCoat = $host->place($coat, Game::LOCATION_CITY_DOCKS, 1);
                $placedCoat->AttachedToId = $dressed->Id;
                $dressed->Attachments[] = $placedCoat->Id;

                $naked = $host->place(new GenericCharacter('Naked'), Game::LOCATION_CITY_DOCKS, 2);
                $naked->Influence = 9;
                $naked->resetCard();

                [$ok, $totals] = $host->pressureLocation(1, $dressed, Game::LOCATION_CITY_DOCKS, Game::STAT_INFLUENCE);
                Assert::true($ok, 'naked ignored so dressed wins');
                Assert::contains('Player Two:(0)', $totals, 'no Attire contribution dropped');
            },
        ];
    }
}
