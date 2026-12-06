<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericLeader;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Bloodbond;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Bloodbond;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterLostBrute;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskEndOfDay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuskPhaseEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRenownAddedToLocation;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveScheme;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Card_05Bloodbond_Test extends TestCase
{
    public function name(): string
    {
        return '_05Bloodbond Il Taglio che Lega';
    }

    public function tests(): array
    {
        return [
            'constructs Oath Conscription scheme with Reaction' => function () {
                $scheme = new _05Bloodbond();
                Assert::same('Il Taglio che Lega', $scheme->Name, 'name');
                Assert::same(29, $scheme->Initiative, 'initiative');
                Assert::same(1, $scheme->PanacheModifier, 'panache');
                Assert::true($scheme->hasTrait('Oath'), 'Oath');
                Assert::true($scheme->hasTrait('Conscription'), 'Conscription');
                Assert::instanceOf(Reaction_05Bloodbond::class, $scheme->getReactions()[0], 'reaction');
            },

            'resolve queues Forum Renown, arms Leader, MEDIUM location pick' => function () {
                $world = new TestWorld();
                /** @var _05Bloodbond $scheme */
                $scheme = $world->placeCard(new _05Bloodbond(), Game::LOCATION_PLAYER_HOME, 1);
                $leader = $world->placeCharacter(new GenericLeader('Cesca'), Game::LOCATION_PLAYER_HOME, 1);
                $world->theah->leadersByPlayerId[1] = $leader;

                $event = new EventResolveScheme();
                $event->playerId = 1;
                $event->scheme = $scheme;
                $world->fireOn($scheme, $event);

                $renown = $world->theah->queuedOfType(EventRenownAddedToLocation::class);
                Assert::count(1, $renown, 'Forum only at resolve');
                Assert::same(Game::LOCATION_CITY_FORUM, $renown[0]->location, 'Forum');

                Assert::true($leader->hasCondition(Game::BLOODBOND_ACTIVE), 'Leader armed');

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'location pick');
                Assert::same('05Bloodbond', $transitions[0]->transition, 'key');
                Assert::same(Event::MEDIUM_PRIORITY, $transitions[0]->priority, 'MEDIUM');
            },

            'other location pick queues Renown and Thug shuffle when Thugs in discard' => function () {
                $world = new TestWorld();
                /** @var _05Bloodbond $scheme */
                $scheme = $world->placeCard(new _05Bloodbond(), Game::LOCATION_PLAYER_HOME, 1);
                $thug = new GenericCharacter('Thuggo', ['Thug']);
                $thug->resetCard();
                $world->placeCard($thug, $world->game->getPlayerDiscardDeckName(1), 1);

                $scheme->actFromCardWithIds(
                    $world->game,
                    States::PLANNING_PHASE_RESOLVE_SCHEMES_05BLOODBOND,
                    'planningPhaseResolveSchemes_05Bloodbond',
                    '',
                    [Game::LOCATION_CITY_DOCKS]
                );

                $renown = $world->theah->queuedOfType(EventRenownAddedToLocation::class);
                Assert::count(1, $renown, 'second Renown');
                Assert::same(Game::LOCATION_CITY_DOCKS, $renown[0]->location, 'Docks');

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'Thug pick');
                Assert::same('05Bloodbond_2', $transitions[0]->transition, 'key');
                Assert::same(Event::MEDIUM_PRIORITY, $transitions[0]->priority, 'MEDIUM');
            },

            'other location pick skips Thug state when discard has no Thugs' => function () {
                $world = new TestWorld();
                /** @var _05Bloodbond $scheme */
                $scheme = $world->placeCard(new _05Bloodbond(), Game::LOCATION_PLAYER_HOME, 1);

                $scheme->actFromCardWithIds(
                    $world->game,
                    States::PLANNING_PHASE_RESOLVE_SCHEMES_05BLOODBOND,
                    'planningPhaseResolveSchemes_05Bloodbond',
                    '',
                    [Game::LOCATION_CITY_BAZAAR]
                );

                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'no Thug pick');
            },

            'Thug shuffle moves cards to deck and shuffles' => function () {
                $world = new TestWorld();
                /** @var _05Bloodbond $scheme */
                $scheme = $world->placeCard(new _05Bloodbond(), Game::LOCATION_PLAYER_HOME, 1);
                $thug = new GenericCharacter('Thuggo', ['Thug']);
                $thug->resetCard();
                $placed = $world->placeCard($thug, $world->game->getPlayerDiscardDeckName(1), 1);

                $scheme->actFromCardWithIds(
                    $world->game,
                    States::PLANNING_PHASE_RESOLVE_SCHEMES_05BLOODBOND_2,
                    'planningPhaseResolveSchemes_05Bloodbond_2',
                    '',
                    [$placed->Id]
                );

                Assert::same(
                    $world->game->getPlayerFactionDeckName(1),
                    $placed->Location,
                    'in faction deck'
                );
                Assert::true(in_array($world->game->getPlayerFactionDeckName(1), $world->game->deckShuffles, true), 'shuffled');
            },

            'dusk Reaction offers when armed, hand <= 3' => function () {
                $world = new TestWorld();
                $scheme = $world->placeCard(new _05Bloodbond(), $world->game->getPlayerLockerName(1), 1);
                $leader = $world->placeCharacter(new GenericLeader('Cesca'), Game::LOCATION_PLAYER_HOME, 1);
                $world->theah->leadersByPlayerId[1] = $leader;
                $leader->addCondition(Game::BLOODBOND_ACTIVE);
                $world->placeCharacter(new GenericCharacter('Bruto', ['Brute']), Game::LOCATION_CITY_FORUM, 1);
                /** @var Reaction_05Bloodbond $reaction */
                $reaction = $scheme->getReactions()[0];

                $dusk = new EventDuskPhaseEnd();
                $dusk->theah = $world->theah;
                $reaction->handleEvent($dusk);

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'reaction offer');
                Assert::same('reaction', $transitions[0]->transition, 'reaction key');
            },

            'dusk Reaction skips when hand > 3 and clears arming' => function () {
                $world = new TestWorld();
                $scheme = $world->placeCard(new _05Bloodbond(), $world->game->getPlayerLockerName(1), 1);
                $leader = $world->placeCharacter(new GenericLeader('Cesca'), Game::LOCATION_PLAYER_HOME, 1);
                $world->theah->leadersByPlayerId[1] = $leader;
                $leader->addCondition(Game::BLOODBOND_ACTIVE);
                for ($i = 0; $i < 4; $i++) {
                    $world->placeCard(new GenericCharacter("Hand$i"), Game::LOCATION_HAND, 1);
                }
                /** @var Reaction_05Bloodbond $reaction */
                $reaction = $scheme->getReactions()[0];

                $dusk = new EventDuskPhaseEnd();
                $dusk->theah = $world->theah;
                $reaction->handleEvent($dusk);

                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'no offer');
                Assert::false($leader->hasCondition(Game::BLOODBOND_ACTIVE), 'arming cleared');
            },

            'dusk Reaction does not double-queue when already queued' => function () {
                $world = new TestWorld();
                $scheme = $world->placeCard(new _05Bloodbond(), $world->game->getPlayerLockerName(1), 1);
                $leader = $world->placeCharacter(new GenericLeader('Cesca'), Game::LOCATION_PLAYER_HOME, 1);
                $world->theah->leadersByPlayerId[1] = $leader;
                $leader->addCondition(Game::BLOODBOND_ACTIVE);
                /** @var Reaction_05Bloodbond $reaction */
                $reaction = $scheme->getReactions()[0];

                $dusk = new EventDuskPhaseEnd();
                $dusk->theah = $world->theah;
                $reaction->handleEvent($dusk);
                $reaction->handleEvent($dusk);

                Assert::count(1, $world->theah->queuedOfType(EventTransition::class), 'single offer');
            },

            'performReaction removes Brute and bumps Leader Crew Cap' => function () {
                $world = new TestWorld();
                $scheme = $world->placeCard(new _05Bloodbond(), $world->game->getPlayerLockerName(1), 1);
                /** @var GenericLeader $leader */
                $leader = $world->placeCharacter(new GenericLeader('Cesca'), Game::LOCATION_PLAYER_HOME, 1);
                $world->theah->leadersByPlayerId[1] = $leader;
                $leader->CrewCap = 5;
                $leader->ModifiedCrewCap = 5;
                $leader->addCondition(Game::BLOODBOND_ACTIVE);
                // WHY: Extra Mercenary trait — Card::hasTrait restores printed Traits when
                // ModifiedTraits is emptied, so a Brute-only character would look like it
                // still has Brute after removeTrait.
                $brute = $world->placeCharacter(new GenericCharacter('Bruto', ['Mercenary', 'Brute']), Game::LOCATION_CITY_FORUM, 1);
                /** @var Reaction_05Bloodbond $reaction */
                $reaction = $scheme->getReactions()[0];

                $reaction->performReaction(
                    $world->game,
                    0,
                    $reaction->Id,
                    'loseBrute-' . $brute->Id
                );

                Assert::false($brute->hasTrait('Brute'), 'Brute removed');
                Assert::true($brute->hasCondition(Game::BLOODBOND_LOST_BRUTE_CONDITION), 'Brute strip tracked');
                Assert::count(1, $world->theah->queuedOfType(EventCharacterLostBrute::class), 'LostBrute');
                Assert::same(6, $leader->ModifiedCrewCap, 'Cap +1');
                Assert::true($leader->hasCondition(Game::BLOODBOND_CREW_CAP_CONDITION), 'Cap condition');
                Assert::false($leader->hasCondition(Game::BLOODBOND_ACTIVE), 'arming cleared');
                Assert::false($reaction->isAvailable(), 'Used');
            },

            // WHY: Rulebook Duration — lasting effects end at End of Day (parenthetical on
            // both Reaction halves). Restore after stDuskEndOfDay Brute-discard snapshot.
            'EndOfDay restores Brute stripped by Bloodbond' => function () {
                $world = new TestWorld();
                $brute = $world->placeCharacter(
                    new GenericCharacter('Bruto', ['Mercenary', 'Brute']),
                    Game::LOCATION_CITY_FORUM,
                    1
                );
                $brute->removeTrait($world->game, 'Brute');
                $brute->addCondition(Game::BLOODBOND_LOST_BRUTE_CONDITION);

                $world->fireOn($brute, new EventDuskEndOfDay());

                Assert::true($brute->hasTrait('Brute'), 'Brute restored');
                Assert::false(
                    $brute->hasCondition(Game::BLOODBOND_LOST_BRUTE_CONDITION),
                    'strip condition cleared'
                );
            },
        ];
    }
}
