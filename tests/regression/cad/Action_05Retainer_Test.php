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
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Retainer;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Retainer;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngaged;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Action_05Retainer_Test extends TestCase
{
    public function name(): string
    {
        return 'Action_05Retainer';
    }

    /**
     * @return array{world: TestWorld, retainer: _05Retainer, action: Action_05Retainer, diplomat: GenericCharacter, nonDip: GenericCharacter}
     */
    private function scene(): array
    {
        $world = new TestWorld();
        $retainer = $world->placeCharacter(new _05Retainer(), Game::LOCATION_CITY_DOCKS, 1);
        $diplomat = $world->placeCharacter(
            new GenericCharacter('Dip', ['Diplomat']),
            Game::LOCATION_CITY_DOCKS,
            1
        );
        $nonDip = $world->placeCharacter(new GenericCharacter('Thug'), Game::LOCATION_CITY_DOCKS, 1);
        /** @var Action_05Retainer $action */
        $action = $retainer->getActions()[0];

        return compact('world', 'retainer', 'action', 'diplomat', 'nonDip');
    }

    public function tests(): array
    {
        return [
            // WHY: City Action + Engage cost + Diplomat escort + adjacent City destination.
            'is only offered in city when ready with a Diplomat and an adjacent City' => function () {
                ['world' => $world, 'retainer' => $retainer, 'action' => $action, 'diplomat' => $diplomat] = $this->scene();

                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'baseline');

                $retainer->Location = Game::LOCATION_PLAYER_HOME;
                $diplomat->Location = Game::LOCATION_PLAYER_HOME;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'Home not City');
                $retainer->Location = Game::LOCATION_CITY_DOCKS;
                $diplomat->Location = Game::LOCATION_CITY_DOCKS;

                $retainer->Engaged = true;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'already Engaged');
                $retainer->Engaged = false;

                $diplomat->Location = Game::LOCATION_CITY_FORUM;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'no Diplomat here');
                $diplomat->Location = Game::LOCATION_CITY_DOCKS;

                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'restored');
            },

            'queues the Diplomat chooser on ActionTriggered' => function () {
                ['world' => $world, 'retainer' => $retainer, 'action' => $action] = $this->scene();

                $triggered = new EventActionTriggered();
                $triggered->actionId = $action->Id;
                $triggered->playerId = 1;
                $world->fireOn($retainer, $triggered);
                Assert::same('05Retainer', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'chooser');
            },

            // WHY: No "target" keyword — Diplomat pick is CHOSEN_CARD, not CharacterTargeted.
            // Engage deferred to location confirm so Back does not strand Engaged.
            'diplomat then location: engage + move both with shared batch' => function () {
                ['world' => $world, 'retainer' => $retainer, 'action' => $action, 'diplomat' => $diplomat, 'nonDip' => $nonDip] = $this->scene();

                $ids = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_05RETAINER, '')['ids'];
                Assert::true(in_array($diplomat->Id, $ids, true), 'Diplomat offered');
                Assert::false(in_array($retainer->Id, $ids, true), 'Retainer excluded');
                Assert::false(in_array($nonDip->Id, $ids, true), 'non-Diplomat excluded');

                $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05RETAINER, '', $diplomat->Id);
                Assert::same('diplomatChosen', end($world->game->gamestate->transitions), 'to location');
                Assert::same($diplomat->Id, (int)$world->game->globals->get(Game::CHOSEN_CARD), 'stashed');
                Assert::count(0, $world->theah->queuedOfType(EventCardEngaged::class), 'Engage deferred');

                $locationIds = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_05RETAINER_2, '')['locationIds'];
                Assert::true(count($locationIds) > 0, 'adjacent locations');
                $dest = $locationIds[0];

                $world->theah->queuedEvents = [];
                $action->actFromActionWithIds($world->game, States::HIGH_DRAMA_PLAYER_TURN_05RETAINER_2, '', [$dest]);
                Assert::same('locationChosen', end($world->game->gamestate->transitions), 'to EVENTS');

                $engages = $world->theah->queuedOfType(EventCardEngaged::class);
                Assert::count(1, $engages, 'Engage cost');
                Assert::same($retainer->Id, $engages[0]->cardId, 'engage Retainer');
                Assert::true($engages[0]->batchId === null || $engages[0]->batchId === 0, 'Engage unbatched');

                $moves = $world->theah->queuedOfType(EventCardMoving::class);
                Assert::count(2, $moves, 'both move');
                $moveIds = array_map(fn($e) => $e->cardId, $moves);
                Assert::true(in_array($retainer->Id, $moveIds, true), 'Retainer moves');
                Assert::true(in_array($diplomat->Id, $moveIds, true), 'Diplomat moves');
                Assert::same($dest, $moves[0]->toLocation, 'same dest 0');
                Assert::same($dest, $moves[1]->toLocation, 'same dest 1');
                Assert::false($moves[0]->engage, 'move engage false');
                Assert::false($moves[1]->engage, 'move engage false');
                Assert::true($moves[0]->batchId > 0, 'batched');
                Assert::same($moves[0]->batchId, $moves[1]->batchId, 'shared batch');

                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');
            },

            'rejects a non-Diplomat on the Diplomat pick' => function () {
                ['world' => $world, 'action' => $action, 'nonDip' => $nonDip] = $this->scene();
                $threw = false;
                try {
                    $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05RETAINER, '', $nonDip->Id);
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'non-Diplomat rejected');
            },
        ];
    }
}
