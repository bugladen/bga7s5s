<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Cooper41;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques\Technique_05Cooper41;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingHealed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Technique_05Cooper41_Test extends TestCase
{
    public function name(): string
    {
        return 'Technique_05Cooper41';
    }

    /**
     * Vissenta dueling with a co-located Red Hand; optional starting wounds.
     *
     * @return array{0:_05Cooper41,1:Technique_05Cooper41,2:GenericCharacter}
     */
    private function duel(TestWorld $world, int $vissentaWounds = 1): array
    {
        $vissenta = $world->placeCharacter(new _05Cooper41(), Game::LOCATION_CITY_DOCKS, 1);
        $vissenta->Wounds = $vissentaWounds;
        $redHand = $world->placeCharacter(
            new GenericCharacter('Red Hand', ['Red Hand']),
            Game::LOCATION_CITY_DOCKS,
            1
        );
        $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);

        $world->theah->duelActor = $vissenta;
        $world->theah->duelOpponent = $foe;
        $world->game->globals->set(Game::IN_DUEL, true);

        /** @var Technique_05Cooper41 $technique */
        $technique = $vissenta->getTechniques()[0];
        return [$vissenta, $technique, $redHand];
    }

    public function tests(): array
    {
        return [
            'available in duel when wounded with a Red Hand at location' => function () {
                $world = new TestWorld();
                [, $technique] = $this->duel($world);
                Assert::true($technique->isAvailableToPlayer(1, $world->theah), 'available');
            },

            // WHY: Move needs a wound on Vissenta — old wound-Red-Hand text did not.
            'unavailable when Vissenta has no wounds' => function () {
                $world = new TestWorld();
                [, $technique] = $this->duel($world, 0);
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'unwounded');
            },

            'unavailable without a Red Hand at location' => function () {
                $world = new TestWorld();
                $vissenta = $world->placeCharacter(new _05Cooper41(), Game::LOCATION_CITY_DOCKS, 1);
                $vissenta->Wounds = 1;
                $world->placeCharacter(new GenericCharacter('Thug', ['Thug']), Game::LOCATION_CITY_DOCKS, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $world->theah->duelActor = $vissenta;
                $world->theah->duelOpponent = $foe;
                $world->game->globals->set(Game::IN_DUEL, true);
                /** @var Technique_05Cooper41 $technique */
                $technique = $vissenta->getTechniques()[0];
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'no Red Hand');
            },

            'unavailable outside a duel' => function () {
                $world = new TestWorld();
                [, $technique] = $this->duel($world);
                $world->game->globals->set(Game::IN_DUEL, false);
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'not in duel');
            },

            'resolve queues technique transition 05Cooper41' => function () {
                $world = new TestWorld();
                [$vissenta, $technique] = $this->duel($world);

                $event = new EventResolveTechnique();
                $event->techniqueId = $technique->Id;
                $event->playerId = 1;
                $event->theah = $world->theah;
                $technique->handleEvent($event);

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'transition');
                Assert::same('05Cooper41', $transitions[0]->transition, 'name');
                Assert::same($vissenta->Id, $transitions[0]->sourceId, 'source');
            },

            // WHY: printed +1 Riposte (was +2 under old wound-Red-Hand text).
            'duel calc adds +1 Riposte' => function () {
                $world = new TestWorld();
                [, $technique] = $this->duel($world);

                $event = new EventDuelCalculateTechniqueValues();
                $event->techniqueId = $technique->Id;
                $event->riposte = 0;
                $event->explanations = [];
                $event->theah = $world->theah;
                $technique->handleEvent($event);

                Assert::same(1, $event->riposte, 'riposte');
                Assert::count(1, $event->explanations, 'explained');
            },

            'args list co-located Red Hands excluding Vissenta' => function () {
                $world = new TestWorld();
                [$vissenta, $technique, $redHand] = $this->duel($world);
                $world->placeCharacter(
                    new GenericCharacter('Far Red Hand', ['Red Hand']),
                    Game::LOCATION_CITY_FORUM,
                    1
                );

                $args = $technique->getArgsFromTechnique(
                    $world->game,
                    States::DUEL_CHOOSE_TECHNIQUE_05COOPER41,
                    'duelChooseTechnique_05Cooper41'
                );

                Assert::same($vissenta->Id, $args['performerId'], 'performer');
                Assert::same([$redHand->Id], $args['ids'], 'red hand only');
            },

            'act rejects Vissenta as destination' => function () {
                $world = new TestWorld();
                [$vissenta, $technique] = $this->duel($world);

                $threw = false;
                try {
                    $technique->actFromTechniqueWithId(
                        $world->game,
                        States::DUEL_CHOOSE_TECHNIQUE_05COOPER41,
                        'duelChooseTechnique_05Cooper41',
                        $vissenta->Id
                    );
                } catch (UserException $e) {
                    $threw = true;
                }
                Assert::true($threw, 'rejected');
                Assert::count(0, $world->theah->queuedEvents, 'no heal/wound');
            },

            'act rejects non-Red Hand' => function () {
                $world = new TestWorld();
                [, $technique] = $this->duel($world);
                $thug = $world->placeCharacter(
                    new GenericCharacter('Thug', ['Thug']),
                    Game::LOCATION_CITY_DOCKS,
                    1
                );

                $threw = false;
                try {
                    $technique->actFromTechniqueWithId(
                        $world->game,
                        States::DUEL_CHOOSE_TECHNIQUE_05COOPER41,
                        'duelChooseTechnique_05Cooper41',
                        $thug->Id
                    );
                } catch (UserException $e) {
                    $threw = true;
                }
                Assert::true($threw, 'rejected');
            },

            // WHY: Move = heal Vissenta then wound Red Hand (not wound-only like old text).
            'act heals Vissenta and wounds the Red Hand' => function () {
                $world = new TestWorld();
                [$vissenta, $technique, $redHand] = $this->duel($world);

                $technique->actFromTechniqueWithId(
                    $world->game,
                    States::DUEL_CHOOSE_TECHNIQUE_05COOPER41,
                    'duelChooseTechnique_05Cooper41',
                    $redHand->Id
                );

                $heals = $world->theah->queuedOfType(EventCharacterBeingHealed::class);
                Assert::count(1, $heals, 'heal');
                Assert::same($vissenta->Id, $heals[0]->characterId, 'heal Vissenta');
                Assert::same(1, $heals[0]->wounds, 'one heal');

                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'wound');
                Assert::same($redHand->Id, $wounds[0]->characterId, 'wound Red Hand');
                Assert::same(1, $wounds[0]->wounds, 'one wound');
                Assert::same($vissenta->Id, $wounds[0]->sourceId, 'source');
                Assert::same([null], $world->game->gamestate->transitions, 'next state');
            },
        ];
    }
}
