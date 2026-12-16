<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01010;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques\Technique_01010;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Technique_01010_Test extends TestCase
{
    public function name(): string
    {
        return 'Technique_01010';
    }

    public function tests(): array
    {
        return [
            'resolve queues technique transition 01010' => function () {
                $world = new TestWorld();
                $sarafina = $world->placeCharacter(new _01010(), Game::LOCATION_CITY_DOCKS, 1);
                /** @var Technique_01010 $technique */
                $technique = $sarafina->getTechniques()[0];

                $event = new EventResolveTechnique();
                $event->techniqueId = $technique->Id;
                $event->theah = $world->theah;
                $technique->handleEvent($event);

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'transition queued');
                // Technique transitions use createTechniqueTransitionEvent — check transition field
                Assert::same($sarafina->Id, $transitions[0]->sourceId, 'source');
            },

            // WHY regression: audit fixed Strega check from getCharactersInPlayByPlayerId
            // (any location) to getCharactersAtLocationByPlayerId (same location only).
            'looks at 1 card without co-located Strega' => function () {
                $world = new TestWorld();
                $sarafina = $world->placeCharacter(new _01010(), Game::LOCATION_CITY_DOCKS, 1);
                // Strega at a DIFFERENT location must NOT grant the second card
                $world->placeCharacter(
                    new GenericCharacter('Far Strega', ['Strega', 'Sorcerer']),
                    Game::LOCATION_CITY_FORUM,
                    1
                );
                $adversary = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $world->game->globals->set(Game::IN_DUEL, true);
                $world->theah->duelOpponent = $adversary;

                $cardA = new GenericCharacter('Top1');
                $cardA->setId(501);
                $cardB = new GenericCharacter('Top2');
                $cardB->setId(502);
                $world->game->registerDbCard($cardA);
                $world->game->registerDbCard($cardB);
                $world->game->topFactionCards = [['id' => 501], ['id' => 502]];

                /** @var Technique_01010 $technique */
                $technique = $sarafina->getTechniques()[0];
                $args = $technique->getArgsFromTechnique(
                    $world->game,
                    States::DUEL_CHOOSE_TECHNIQUE_01010,
                    'duelChooseTechnique_01010'
                );

                Assert::count(1, $args['cards'], 'far Strega does not grant 2 cards');
            },

            'looks at 2 cards with Strega at Sarafina location' => function () {
                $world = new TestWorld();
                $sarafina = $world->placeCharacter(new _01010(), Game::LOCATION_CITY_DOCKS, 1);
                $world->placeCharacter(
                    new GenericCharacter('Ally Strega', ['Strega', 'Sorcerer']),
                    Game::LOCATION_CITY_DOCKS,
                    1
                );
                $adversary = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $world->game->globals->set(Game::IN_DUEL, true);
                $world->theah->duelOpponent = $adversary;

                $cardA = new GenericCharacter('Top1');
                $cardA->setId(601);
                $cardB = new GenericCharacter('Top2');
                $cardB->setId(602);
                $world->game->registerDbCard($cardA);
                $world->game->registerDbCard($cardB);
                $world->game->topFactionCards = [['id' => 601], ['id' => 602]];

                /** @var Technique_01010 $technique */
                $technique = $sarafina->getTechniques()[0];
                $args = $technique->getArgsFromTechnique(
                    $world->game,
                    States::DUEL_CHOOSE_TECHNIQUE_01010,
                    'duelChooseTechnique_01010'
                );

                Assert::count(2, $args['cards'], 'co-located Strega grants 2 cards');
            },

            'source uses location-scoped Strega check not in-play-wide' => function () {
                $src = file_get_contents(dirname(__DIR__, 3) . '/modules/php/cards/_7s5s/techniques/Technique_01010.php');
                Assert::contains('getCharactersAtLocationByPlayerId', $src, 'location-scoped helper');
                Assert::notContains('getCharactersInPlayByPlayerId', $src, 'must not use in-play-wide helper');
                // Both getArgs and actFromTechnique paths
                Assert::same(2, substr_count($src, 'getCharactersAtLocationByPlayerId'), 'both code paths');
            },

            // WHY: Challenge Resolve must NOT queue the picker — only inDuel Resolve does.
            // Challenge path queues via EventGenerateChallengeThreat + CHALLENGE_ACCEPTED.
            'resolve does not queue transition when not in duel' => function () {
                $world = new TestWorld();
                $sarafina = $world->placeCharacter(new _01010(), Game::LOCATION_CITY_DOCKS, 1);
                /** @var Technique_01010 $technique */
                $technique = $sarafina->getTechniques()[0];

                $event = new EventResolveTechnique();
                $event->techniqueId = $technique->Id;
                $event->inDuel = false;
                $event->theah = $world->theah;
                $technique->handleEvent($event);

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(0, $transitions, 'no transition on challenge Resolve');
            },

            // WHY: GENERATE_THREAT + CHALLENGE_ACCEPTED queues the picker.
            'GenerateChallengeThreat queues picker when accepted' => function () {
                $world = new TestWorld();
                $sarafina = $world->placeCharacter(new _01010(), Game::LOCATION_CITY_DOCKS, 1);
                /** @var Technique_01010 $technique */
                $technique = $sarafina->getTechniques()[0];

                $world->game->globals->set(Game::CHALLENGE_ACCEPTED, true);
                $event = new EventGenerateChallengeThreat();
                $event->theah = $world->theah;
                $event->techniqueId = $technique->Id;
                $event->actorId = $sarafina->Id;
                $event->adversaryId = 999;
                $event->preview = false;
                $technique->handleEvent($event);

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'transition queued');
                Assert::same('01010', $transitions[0]->transition, 'correct key');
            },

            // WHY: Refuse / preview must NOT queue the picker.
            'GenerateChallengeThreat does not queue on refuse or preview' => function () {
                $world = new TestWorld();
                $sarafina = $world->placeCharacter(new _01010(), Game::LOCATION_CITY_DOCKS, 1);
                /** @var Technique_01010 $technique */
                $technique = $sarafina->getTechniques()[0];

                // Not accepted
                $world->game->globals->set(Game::CHALLENGE_ACCEPTED, false);
                $event = new EventGenerateChallengeThreat();
                $event->theah = $world->theah;
                $event->techniqueId = $technique->Id;
                $event->actorId = $sarafina->Id;
                $event->adversaryId = 999;
                $event->preview = false;
                $technique->handleEvent($event);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'refuse');

                // Preview
                $world2 = new TestWorld();
                $sarafina2 = $world2->placeCharacter(new _01010(), Game::LOCATION_CITY_DOCKS, 1);
                $technique2 = $sarafina2->getTechniques()[0];
                $world2->game->globals->set(Game::CHALLENGE_ACCEPTED, true);
                $preview = new EventGenerateChallengeThreat();
                $preview->theah = $world2->theah;
                $preview->techniqueId = $technique2->Id;
                $preview->actorId = $sarafina2->Id;
                $preview->adversaryId = 999;
                $preview->preview = true;
                $technique2->handleEvent($preview);
                Assert::count(0, $world2->theah->queuedOfType(EventTransition::class), 'preview');
            },
        ];
    }
}
