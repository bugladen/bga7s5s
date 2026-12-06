<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCityCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Bloodpact;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Bloodpact;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardAddedToCityDeck;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngaged;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCityCardAddedToLocation;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventEnteringPayState;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationBecomesUncontrolled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveScheme;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Card_05Bloodpact_Test extends TestCase
{
    public function name(): string
    {
        return '_05Bloodpact Signed in Blood';
    }

    public function tests(): array
    {
        return [
            'constructs Bargain Duress scheme with Action' => function () {
                $scheme = new _05Bloodpact();
                Assert::same('Signed in Blood', $scheme->Name, 'name');
                Assert::same(54, $scheme->Initiative, 'initiative');
                Assert::same(0, $scheme->PanacheModifier, 'panache');
                Assert::true($scheme->hasTrait('Bargain'), 'Bargain');
                Assert::true($scheme->hasTrait('Duress'), 'Duress');
                Assert::instanceOf(Action_05Bloodpact::class, $scheme->getActions()[0], 'action');
            },

            'resolve queues MEDIUM two-location Renown pick' => function () {
                $world = new TestWorld();
                /** @var _05Bloodpact $scheme */
                $scheme = $world->placeCard(new _05Bloodpact(), Game::LOCATION_PLAYER_HOME, 1);

                $event = new EventResolveScheme();
                $event->playerId = 1;
                $event->playerName = 'Player One';
                $event->scheme = $scheme;
                $world->fireOn($scheme, $event);

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'location pick');
                Assert::same('05Bloodpact', $transitions[0]->transition, 'key');
                Assert::same(Event::MEDIUM_PRIORITY, $transitions[0]->priority, 'MEDIUM');
            },

            'Action wounds, reveals, and transitions when recruit is possible' => function () {
                $world = new TestWorld();
                /** @var _05Bloodpact $scheme */
                $scheme = $world->placeCard(new _05Bloodpact(), Game::LOCATION_PLAYER_HOME, 1);
                $performer = $world->placeCharacter(new GenericCharacter('Crew'), Game::LOCATION_CITY_FORUM, 1);
                $merc = $world->placeCard(new GenericCityCharacter('Hireling', true), Game::LOCATION_CITY_DECK, 0);
                $junk = $world->placeCard(new GenericCharacter('Junk'), Game::LOCATION_CITY_DECK, 0);
                $world->game->topCityCards = [['id' => $merc->Id], ['id' => $junk->Id]];
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 1);
                /** @var Action_05Bloodpact $action */
                $action = $scheme->getActions()[0];
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);

                $triggered = new EventActionTriggered();
                $triggered->playerId = 1;
                $triggered->actionId = $action->Id;
                $triggered->theah = $world->theah;
                $action->handleEvent($triggered);

                Assert::count(1, $world->theah->queuedOfType(EventCharacterBeingWounded::class), 'wound cost');
                Assert::same($performer->Id, $world->theah->queuedOfType(EventCharacterBeingWounded::class)[0]->characterId, 'performer');
                Assert::same('05Bloodpact', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'merc pick');
                $revealed = json_decode((string)$world->game->globals->get(Game::REVEALED_CARDS), true);
                Assert::count(2, $revealed, 'stored peek');
            },

            'Action sinks and resolves when no Mercenary revealed' => function () {
                $world = new TestWorld();
                /** @var _05Bloodpact $scheme */
                $scheme = $world->placeCard(new _05Bloodpact(), Game::LOCATION_PLAYER_HOME, 1);
                $performer = $world->placeCharacter(new GenericCharacter('Crew'), Game::LOCATION_CITY_FORUM, 1);
                $junk = $world->placeCard(new GenericCharacter('Junk'), Game::LOCATION_CITY_DECK, 0);
                $world->game->topCityCards = [['id' => $junk->Id]];
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 1);
                /** @var Action_05Bloodpact $action */
                $action = $scheme->getActions()[0];
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);

                $triggered = new EventActionTriggered();
                $triggered->playerId = 1;
                $triggered->actionId = $action->Id;
                $triggered->theah = $world->theah;
                $action->handleEvent($triggered);

                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'no pick');
                Assert::count(1, $world->theah->queuedOfType(EventCardAddedToCityDeck::class), 'sunk');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');
            },

            'Pass sinks all revealed cards' => function () {
                $world = new TestWorld();
                /** @var _05Bloodpact $scheme */
                $scheme = $world->placeCard(new _05Bloodpact(), Game::LOCATION_PLAYER_HOME, 1);
                $merc = $world->placeCard(new GenericCityCharacter('Hireling', true), Game::LOCATION_CITY_DECK, 0);
                $junk = $world->placeCard(new GenericCharacter('Junk'), Game::LOCATION_CITY_DECK, 0);
                $world->game->globals->set(Game::REVEALED_CARDS, json_encode([
                    $merc->getPropertyArray($world->game),
                    $junk->getPropertyArray($world->game),
                ]));
                /** @var Action_05Bloodpact $action */
                $action = $scheme->getActions()[0];

                $action->actFromActionPass($world->game, States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT);

                $sunk = array_map(fn($e) => $e->cardId, $world->theah->queuedOfType(EventCardAddedToCityDeck::class));
                Assert::same([$merc->Id, $junk->Id], $sunk, 'both sunk');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');
                Assert::same('pass', end($world->game->gamestate->transitions), 'pass');
            },

            'commit loses control, places merc, sinks rest, enters pay' => function () {
                $world = new TestWorld();
                /** @var _05Bloodpact $scheme */
                $scheme = $world->placeCard(new _05Bloodpact(), Game::LOCATION_PLAYER_HOME, 1);
                $performer = $world->placeCharacter(new GenericCharacter('Crew'), Game::LOCATION_CITY_FORUM, 1);
                $merc = $world->placeCard(new GenericCityCharacter('Hireling', true), Game::LOCATION_CITY_DECK, 0);
                $junk = $world->placeCard(new GenericCharacter('Junk'), Game::LOCATION_CITY_DECK, 0);
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 1);
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);
                $world->game->globals->set(Game::CHOSEN_CARD, $merc->Id);
                $world->game->globals->set(Game::CHOSEN_LOCATION, Game::LOCATION_CITY_DOCKS);
                $world->game->globals->set(Game::REVEALED_CARDS, json_encode([
                    $merc->getPropertyArray($world->game),
                    $junk->getPropertyArray($world->game),
                ]));
                /** @var Action_05Bloodpact $action */
                $action = $scheme->getActions()[0];

                // Non-Negotiable path via location confirm would skip Parley; force Parley No
                // through state 3 to exercise commitRecruitAndEnterPay.
                $action->actFromActionWithId(
                    $world->game,
                    States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT_3,
                    'highDramaPhase05Bloodpact_3',
                    2
                );

                Assert::same(Game::LOCATION_CITY_DOCKS, $world->theah->queuedOfType(EventLocationBecomesUncontrolled::class)[0]->location, 'lost');
                Assert::same($merc->Id, $world->theah->queuedOfType(EventCityCardAddedToLocation::class)[0]->cardId, 'placed');
                Assert::same(Game::LOCATION_CITY_DOCKS, $world->theah->queuedOfType(EventCityCardAddedToLocation::class)[0]->location, 'at lost loc');
                Assert::same([$junk->Id], array_map(fn($e) => $e->cardId, $world->theah->queuedOfType(EventCardAddedToCityDeck::class)), 'junk sunk');
                Assert::same(Game::BLOODPACT_RECRUIT_TYPE, $world->game->globals->get(Game::RECRUIT_TYPE), 'recruit type');
                Assert::same(1, $world->game->globals->get(Game::DISCOUNT), 'printed -1');
                Assert::count(0, $world->theah->queuedOfType(EventCardEngaged::class), 'No Parley → no engage');
                Assert::count(1, $world->theah->queuedOfType(EventEnteringPayState::class), 'pay');
                Assert::same('05Bloodpact_pay', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'pay key');
            },

            'Parley Yes engages the performer' => function () {
                $world = new TestWorld();
                /** @var _05Bloodpact $scheme */
                $scheme = $world->placeCard(new _05Bloodpact(), Game::LOCATION_PLAYER_HOME, 1);
                $performer = $world->placeCharacter(new GenericCharacter('Crew'), Game::LOCATION_CITY_FORUM, 1);
                $merc = $world->placeCard(new GenericCityCharacter('Hireling', true), Game::LOCATION_CITY_DECK, 0);
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 1);
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);
                $world->game->globals->set(Game::CHOSEN_CARD, $merc->Id);
                $world->game->globals->set(Game::CHOSEN_LOCATION, Game::LOCATION_CITY_DOCKS);
                $world->game->globals->set(Game::REVEALED_CARDS, json_encode([
                    $merc->getPropertyArray($world->game),
                ]));
                /** @var Action_05Bloodpact $action */
                $action = $scheme->getActions()[0];

                $action->actFromActionWithId(
                    $world->game,
                    States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT_3,
                    'highDramaPhase05Bloodpact_3',
                    1
                );

                $engage = $world->theah->queuedOfType(EventCardEngaged::class);
                Assert::count(1, $engage, 'Parley engages');
                Assert::same($performer->Id, $engage[0]->cardId, 'performer');
                Assert::true((bool)$world->game->globals->get(Game::PERFORMER_PARLEYED), 'flag');
                Assert::true($world->game->globals->get(Game::DISCOUNT) >= 1 + $performer->ModifiedInfluence, 'Influence + printed -1');
            },

            'engaged performer skips Parley offer' => function () {
                $world = new TestWorld();
                /** @var _05Bloodpact $scheme */
                $scheme = $world->placeCard(new _05Bloodpact(), Game::LOCATION_PLAYER_HOME, 1);
                $performer = $world->placeCharacter(new GenericCharacter('Crew'), Game::LOCATION_CITY_FORUM, 1);
                $performer->Engaged = true;
                $merc = $world->placeCard(new GenericCityCharacter('Hireling', true), Game::LOCATION_CITY_DECK, 0);
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 1);
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $performer->Id);
                $world->game->globals->set(Game::CHOSEN_CARD, $merc->Id);
                $world->game->globals->set(Game::REVEALED_CARDS, json_encode([
                    $merc->getPropertyArray($world->game),
                ]));
                /** @var Action_05Bloodpact $action */
                $action = $scheme->getActions()[0];

                $action->actFromActionWithIds(
                    $world->game,
                    States::HIGH_DRAMA_PLAYER_TURN_05BLOODPACT_2,
                    'highDramaPhase05Bloodpact_2',
                    [Game::LOCATION_CITY_DOCKS]
                );

                Assert::same('recruitNoParley', end($world->game->gamestate->transitions), 'skip Parley');
                Assert::count(0, $world->theah->queuedOfType(EventCardEngaged::class), 'no engage');
                Assert::false((bool)$world->game->globals->get(Game::PERFORMER_PARLEYED, false), 'not parleyed');
                Assert::same(1, $world->game->globals->get(Game::DISCOUNT), 'printed -1 only');
            },
        ];
    }
}
