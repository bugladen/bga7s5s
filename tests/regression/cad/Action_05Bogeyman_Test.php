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
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CharacterAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Bogeyman;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Bogeyman;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Action_05Bogeyman_Test extends TestCase
{
    public function name(): string
    {
        return 'Action_05Bogeyman';
    }

    /**
     * @return array{0:_05Bogeyman,1:Action_05Bogeyman,2:GenericCharacter}
     */
    private function scene(TestWorld $world): array
    {
        $ragno = $world->placeCharacter(new _05Bogeyman(), Game::LOCATION_CITY_DOCKS, 1);
        $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
        $foe->Wounds = 1;
        /** @var Action_05Bogeyman $action */
        $action = $ragno->getActions()[0];
        return [$ragno, $action, $foe];
    }

    public function tests(): array
    {
        return [
            'is a CharacterAction that targets characters' => function () {
                $action = new Action_05Bogeyman();
                Assert::instanceOf(CharacterAction::class, $action, 'CharacterAction');
                Assert::instanceOf(IAbilityThatTargetsCharacters::class, $action, 'targets characters');
            },

            // WHY: No Engage cost — engaged Il Ragno remains eligible (trichotomy c).
            // Target must be opposing wounded at his City location.
            'issues a Combat challenge to opposing wounded when available' => function () {
                $world = new TestWorld();
                [$ragno, $action, $foe] = $this->scene($world);
                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'available');

                $ragno->Engaged = true;
                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'engaged still legal');
                $ragno->Engaged = false;

                $ragno->Location = Game::LOCATION_PLAYER_HOME;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'not in the city');
                $ragno->Location = Game::LOCATION_CITY_DOCKS;

                $ragno->DashedCombat = true;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'dashed combat');
                $ragno->DashedCombat = false;

                $foe->Wounds = 0;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'unwounded only');
                [$unwounded] = $action->isValidTargetForAbility($world->game, $foe);
                Assert::false($unwounded, 'unwounded rejected');
                $foe->Wounds = 1;

                $triggered = new EventActionTriggered();
                $triggered->theah = $world->theah;
                $triggered->actionId = $action->Id;
                $triggered->playerId = 1;
                $world->theah->takeQueuedEvents();
                $action->handleEvent($triggered);
                Assert::same('05Bogeyman', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'target step');

                $args = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_05BOGEYMAN, 'x');
                Assert::same([$foe->Id], $args['ids'], 'the foe');
                $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05BOGEYMAN, 'x', $foe->Id);
                Assert::same($foe->Id, $world->game->globals->get(Game::CHOSEN_TARGET), 'target');
                $targeted = $world->theah->queuedOfType(EventCharacterTargeted::class);
                Assert::count(1, $targeted, 'CharacterTargeted hook');
                Assert::same($foe->Id, $targeted[0]->targetId, 'foe targeted');
                Assert::same($ragno->Id, $targeted[0]->sourceId, 'ragno source');
                Assert::same($action->Id, $targeted[0]->abilityId, 'ability');
                Assert::count(1, $world->theah->queuedOfType(EventTransition::class), 'no hub-exit yet');
                Assert::count(0, $world->theah->queuedOfType(EventActionResolved::class), 'challenge flow resolves it');
                Assert::same(['targetChosen'], array_slice($world->game->gamestate->transitions, -1), 'target chosen');
            },

            // WHY: Dabney/Sanjay shape — challenge globals + 05Bogeyman_2 only after targeting survives.
            'surviving CharacterTargeted stamps BOGEYMAN type and queues 05Bogeyman_2' => function () {
                $world = new TestWorld();
                [$ragno, $action, $foe] = $this->scene($world);

                $targeted = new EventCharacterTargeted();
                $targeted->theah = $world->theah;
                $targeted->abilityId = $action->Id;
                $targeted->targetId = $foe->Id;
                $targeted->canceled = false;
                $action->handleEvent($targeted);

                Assert::same($ragno->Id, $world->game->globals->get(Game::CHOSEN_PERFORMER), 'ragno');
                Assert::same($foe->Id, $world->game->globals->get(Game::CHOSEN_TARGET), 'target');
                Assert::same(Game::STAT_COMBAT, $world->game->globals->get(Game::CHALLENGE_STAT), 'combat');
                Assert::same(Game::BOGEYMAN_CHALLENGE_TYPE, $world->game->globals->get(Game::CHALLENGE_TYPE), 'bogeyman type');
                $transition = $world->theah->queuedOfType(EventTransition::class)[0];
                Assert::same('05Bogeyman_2', $transition->transition, 'challenge flow');
                Assert::same($ragno->Id, $transition->sourceId, 'ragno is the source');
            },

            'canceled CharacterTargeted queues no hub-exit' => function () {
                $world = new TestWorld();
                [, $action, $foe] = $this->scene($world);

                $targeted = new EventCharacterTargeted();
                $targeted->theah = $world->theah;
                $targeted->abilityId = $action->Id;
                $targeted->targetId = $foe->Id;
                $targeted->canceled = true;
                $action->handleEvent($targeted);

                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'no 05Bogeyman_2');
            },

            'an uncontrolled character and a friendly character are rejected' => function () {
                $world = new TestWorld();
                [$ragno, $action, $foe] = $this->scene($world);
                $foe->ControllerId = 0;
                [$wild] = $action->isValidTargetForAbility($world->game, $foe);
                Assert::false($wild, 'uncontrolled');
                [$self] = $action->isValidTargetForAbility($world->game, $ragno);
                Assert::false($self, 'not an opponent');
                $threw = false;
                try {
                    $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05BOGEYMAN, 'x', $ragno->Id);
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'confirm rejects him');
            },
        ];
    }
}
