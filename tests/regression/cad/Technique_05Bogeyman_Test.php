<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Bogeyman;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques\Technique_05Bogeyman;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Technique_05Bogeyman_Test extends TestCase
{
    public function name(): string
    {
        return 'Technique_05Bogeyman';
    }

    /**
     * @return array{0:_05Bogeyman,1:Technique_05Bogeyman,2:GenericCharacter}
     */
    private function scene(TestWorld $world): array
    {
        $ragno = $world->placeCharacter(new _05Bogeyman(), Game::LOCATION_CITY_DOCKS, 1);
        $adversary = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
        $adversary->Wounds = 1;
        $world->theah->duelActor = $ragno;
        $world->theah->duelOpponent = $adversary;
        $world->game->globals->set(Game::IN_DUEL, true);
        /** @var Technique_05Bogeyman $technique */
        $technique = $ragno->getTechniques()[0];
        return [$ragno, $technique, $adversary];
    }

    public function tests(): array
    {
        return [
            'is a technique' => function () {
                Assert::instanceOf(Technique::class, new Technique_05Bogeyman(), 'technique');
            },

            // WHY: Adversary before • → IN_DUEL + actor + wounded adversary (Aja Technique_03002).
            'available only while Il Ragno is the actor and the adversary is wounded' => function () {
                $world = new TestWorld();
                [$ragno, $technique, $adversary] = $this->scene($world);
                Assert::true($technique->isAvailableToPlayer(1, $world->theah), 'available');

                $world->game->globals->set(Game::IN_DUEL, false);
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'not in a duel');
                $world->game->globals->set(Game::IN_DUEL, true);

                $adversary->Wounds = 0;
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'adversary unwounded');
                $adversary->Wounds = 1;

                $world->theah->duelActor = $adversary;
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'he is not the actor');
                unset($ragno);
            },

            'resolve queues Thrust/Riposte choice transition' => function () {
                $world = new TestWorld();
                [$ragno, $technique] = $this->scene($world);
                $event = new EventResolveTechnique();
                $event->techniqueId = $technique->Id;
                $event->theah = $world->theah;
                $technique->handleEvent($event);

                Assert::false($technique->UseThrust, 'defaults to riposte until chosen');
                $transition = $world->theah->queuedOfType(EventTransition::class)[0];
                Assert::same('05Bogeyman', $transition->transition, 'choice key');
                Assert::same($ragno->Id, $transition->sourceId, 'ragno source');
            },

            'actFromTechniqueWithId sets UseThrust from id' => function () {
                $world = new TestWorld();
                [, $technique] = $this->scene($world);

                $technique->actFromTechniqueWithId($world->game, States::DUEL_CHOOSE_TECHNIQUE_05BOGEYMAN, 'x', 1);
                Assert::true($technique->UseThrust, 'thrust');

                $technique->actFromTechniqueWithId($world->game, States::DUEL_CHOOSE_TECHNIQUE_05BOGEYMAN, 'x', 0);
                Assert::false($technique->UseThrust, 'riposte');
            },

            'calculate adds thrust or riposte based on UseThrust' => function () {
                $world = new TestWorld();
                [, $technique] = $this->scene($world);

                $technique->UseThrust = true;
                $event = new EventDuelCalculateTechniqueValues();
                $event->techniqueId = $technique->Id;
                $event->theah = $world->theah;
                $technique->handleEvent($event);
                Assert::same(1, $event->thrust, 'thrust');
                Assert::same(0, $event->riposte, 'no riposte');

                $technique->UseThrust = false;
                $event = new EventDuelCalculateTechniqueValues();
                $event->techniqueId = $technique->Id;
                $event->theah = $world->theah;
                $technique->handleEvent($event);
                Assert::same(0, $event->thrust, 'no thrust');
                Assert::same(1, $event->riposte, 'riposte');
            },

            'duel end resets UseThrust' => function () {
                $world = new TestWorld();
                [, $technique] = $this->scene($world);
                $technique->UseThrust = true;
                $event = new EventDuelEnd();
                $event->theah = $world->theah;
                $technique->handleEvent($event);
                Assert::false($technique->UseThrust, 'reset');
            },
        ];
    }
}
