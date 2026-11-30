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
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\_04039;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Serenissima;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Serenissima;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngarded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardRemovedFromPlayerDiscardPile;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardSentToLocker;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Action_05Serenissima_Test extends TestCase
{
    public function name(): string
    {
        return 'Action_05Serenissima';
    }

    /**
     * @return array{world: TestWorld, patricia: _05Serenissima, action: Action_05Serenissima, discovery: _04039, engaged: GenericCharacter, ready: GenericCharacter}
     */
    private function scene(): array
    {
        $world = new TestWorld();
        $patricia = $world->placeCharacter(new _05Serenissima(), Game::LOCATION_CITY_DOCKS, 1);
        $discovery = $world->placeCard(new _04039(), $world->game->getPlayerDiscardDeckName(1), 1);
        $discovery->OwnerId = 1;
        $engaged = $world->placeCharacter(new GenericCharacter('Engaged Foe'), Game::LOCATION_CITY_DOCKS, 2);
        $engaged->Engaged = true;
        $ready = $world->placeCharacter(new GenericCharacter('Ready Foe'), Game::LOCATION_CITY_DOCKS, 2);
        $ready->Engaged = false;
        /** @var Action_05Serenissima $action */
        $action = $patricia->getActions()[0];

        return compact('world', 'patricia', 'action', 'discovery', 'engaged', 'ready');
    }

    public function tests(): array
    {
        return [
            // WHY: Covert = uncontrolled City. Left of • = Bureaucracy/Discovery in own
            // discard (only availability cost). Right of • = En Garde effect — Engaged
            // filters the picker, but missing Engaged does NOT grey the Action (Pass on
            // step 2). No Engage printed on the Action.
            'is only offered at an uncontrolled city with a discard Bureaucracy/Discovery' => function () {
                ['world' => $world, 'patricia' => $patricia, 'action' => $action, 'discovery' => $discovery, 'engaged' => $engaged] = $this->scene();

                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'baseline');

                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 2);
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'controlled is not Covert');
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 0);

                $patricia->Location = Game::LOCATION_PLAYER_HOME;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'Home is not Covert');
                $patricia->Location = Game::LOCATION_CITY_DOCKS;

                $discovery->Location = Game::LOCATION_HAND;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'not in discard');
                $discovery->Location = $world->game->getPlayerDiscardDeckName(1);

                // WHY: Engaged is effect-only — Action still offered with nobody to En Garde.
                $engaged->Engaged = false;
                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'no Engaged still offered');
                $engaged->Engaged = true;

                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'restored');
            },

            'queues the discard chooser on ActionTriggered' => function () {
                ['world' => $world, 'patricia' => $patricia, 'action' => $action] = $this->scene();

                $triggered = new EventActionTriggered();
                $triggered->actionId = $action->Id;
                $triggered->playerId = 1;
                $world->fireOn($patricia, $triggered);
                Assert::same('05Serenissima', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'chooser');
            },

            'discard pick then Engaged target sends to Locker and Engardes; ready not highlighted' => function () {
                ['world' => $world, 'patricia' => $patricia, 'action' => $action, 'discovery' => $discovery, 'engaged' => $engaged, 'ready' => $ready] = $this->scene();

                $cards = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SERENISSIMA, '')['cards'];
                Assert::same([$discovery->Id], array_map(fn($c) => $c['id'], $cards), 'discovery listed');

                $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SERENISSIMA, '', $discovery->Id);
                Assert::same('cardChosen', end($world->game->gamestate->transitions), 'to target');
                Assert::same($discovery->Id, (int)$world->game->globals->get(Game::CHOSEN_CARD), 'stashed');

                $ids = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SERENISSIMA_2, '')['ids'];
                Assert::true(in_array($engaged->Id, $ids, true), 'engaged offered');
                Assert::false(in_array($ready->Id, $ids, true), 'ready excluded');

                [$ok] = $action->isValidTargetForAbility($world->game, $ready);
                Assert::false($ok, 'ready rejected');

                $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SERENISSIMA_2, '', $engaged->Id);

                // Pick queues ONLY CharacterTargeted; locker / engarde wait for the survive hook.
                $targeted = $world->theah->queuedOfType(EventCharacterTargeted::class);
                Assert::count(1, $targeted, 'one targeting');
                Assert::same($engaged->Id, $targeted[0]->targetId, 'target');
                Assert::same($patricia->Id, $targeted[0]->sourceId, 'source');
                Assert::same($action->Id, $targeted[0]->abilityId, 'ability');
                Assert::true($targeted[0]->batchId > 0, 'batched');
                Assert::count(1, $world->theah->queuedEvents, 'nothing else at pick');

                // Canceled hook: nothing (discard card stays put). Foreign ability: ignored.
                $world->theah->queuedEvents = [];
                $hook = new EventCharacterTargeted();
                $hook->abilityId = $action->Id;
                $hook->targetId = $engaged->Id;
                $hook->canceled = true;
                $hook->theah = $world->theah;
                $action->handleEvent($hook);
                Assert::count(0, $world->theah->queuedEvents, 'cancel queues nothing');
                $hook->canceled = false;
                $hook->abilityId = 'other';
                $action->handleEvent($hook);
                Assert::count(0, $world->theah->queuedEvents, 'foreign ignored');

                // Survive: locker + engarde share the batch.
                $hook->abilityId = $action->Id;
                $hook->batchId = 77;
                $action->handleEvent($hook);
                Assert::same(77, $world->theah->queuedOfType(EventCardSentToLocker::class)[0]->batchId, 'locker batch');
                Assert::same(77, $world->theah->queuedOfType(EventCardEngarded::class)[0]->batchId, 'engarde batch');
                Assert::count(1, $world->theah->queuedOfType(EventCardRemovedFromPlayerDiscardPile::class), 'remove');
                Assert::count(1, $world->theah->queuedOfType(EventCardSentToLocker::class), 'locker');
                Assert::same($engaged->Id, $world->theah->queuedOfType(EventCardEngarded::class)[0]->cardId, 'engarde');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');
                Assert::same('characterChosen', end($world->game->gamestate->transitions), 'done');
            },

            'rejects Covert resolve after the location becomes controlled' => function () {
                ['world' => $world, 'action' => $action, 'discovery' => $discovery, 'engaged' => $engaged] = $this->scene();

                $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SERENISSIMA, '', $discovery->Id);
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 2);

                $threw = false;
                try {
                    $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SERENISSIMA_2, '', $engaged->Id);
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'Covert recheck');
            },

            // WHY: Empty Engaged → Pass pays locker cost, skips Engarde, resolves Action.
            // Pass is rejected when an Engaged target exists (effect mandatory, not "you may").
            'Pass with no Engaged pays locker without Engarde; Pass rejected when Engaged exists' => function () {
                ['world' => $world, 'action' => $action, 'discovery' => $discovery, 'engaged' => $engaged] = $this->scene();

                $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SERENISSIMA, '', $discovery->Id);

                $threw = false;
                try {
                    $action->actFromActionPass($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SERENISSIMA_2);
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'Pass blocked while Engaged exists');

                $engaged->Engaged = false;
                $ids = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SERENISSIMA_2, '')['ids'];
                Assert::same([], $ids, 'empty Engaged ids');

                $world->theah->queuedEvents = [];
                $action->actFromActionPass($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SERENISSIMA_2);

                Assert::count(1, $world->theah->queuedOfType(EventCardRemovedFromPlayerDiscardPile::class), 'remove');
                Assert::count(1, $world->theah->queuedOfType(EventCardSentToLocker::class), 'locker');
                Assert::count(0, $world->theah->queuedOfType(EventCardEngarded::class), 'no Engarde');
                Assert::count(0, $world->theah->queuedOfType(EventCharacterTargeted::class), 'no targeting');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');
                Assert::same('pass', end($world->game->gamestate->transitions), 'pass transition');
            },
        ];
    }
}
