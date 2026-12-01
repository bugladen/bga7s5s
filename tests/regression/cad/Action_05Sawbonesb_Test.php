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
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Sawbones;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Sawbonesb;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDrawn;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardRemovedFromPlayerDiscardPile;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardSentToLocker;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Action_05Sawbonesb_Test extends TestCase
{
    public function name(): string
    {
        return 'Action_05Sawbonesb';
    }

    /**
     * @return array{world: TestWorld, dmitri: _05Sawbones, action: Action_05Sawbonesb, discarded: GenericCharacter, attachment: _04039}
     */
    private function scene(): array
    {
        $world = new TestWorld();
        $dmitri = $world->placeCharacter(new _05Sawbones(), Game::LOCATION_CITY_DOCKS, 1);
        $discarded = $world->placeCharacter(new GenericCharacter('Discarded'), $world->game->getPlayerDiscardDeckName(1), 1);
        $discarded->OwnerId = 1;
        $attachment = $world->placeCard(new _04039(), $world->game->getPlayerDiscardDeckName(1), 1);
        $attachment->OwnerId = 1;
        /** @var Action_05Sawbonesb $action */
        $action = $dmitri->getActions()[1];

        return compact('world', 'dmitri', 'action', 'discarded', 'attachment');
    }

    public function tests(): array
    {
        return [
            // WHY: Covert = uncontrolled City. Left of • = character in own discard.
            // Draw is effect — empty deck does not grey the Action.
            'is only offered at an uncontrolled city with a discarded character' => function () {
                ['world' => $world, 'dmitri' => $dmitri, 'action' => $action, 'discarded' => $discarded] = $this->scene();

                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'baseline');

                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 2);
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'controlled is not Covert');
                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 0);

                $dmitri->Location = Game::LOCATION_PLAYER_HOME;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'Home is not Covert');
                $dmitri->Location = Game::LOCATION_CITY_DOCKS;

                $discarded->Location = Game::LOCATION_HAND;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'not in discard');
                $discarded->Location = $world->game->getPlayerDiscardDeckName(1);

                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'restored');
            },

            'queues the discard chooser on ActionTriggered' => function () {
                ['world' => $world, 'dmitri' => $dmitri, 'action' => $action] = $this->scene();

                $triggered = new EventActionTriggered();
                $triggered->actionId = $action->Id;
                $triggered->playerId = 1;
                $world->fireOn($dmitri, $triggered);
                Assert::same('05Sawbonesb', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'chooser');
            },

            'lists only characters from discard; pick sends to locker and draws' => function () {
                ['world' => $world, 'action' => $action, 'discarded' => $discarded, 'attachment' => $attachment] = $this->scene();

                $cards = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESB, '')['cards'];
                $ids = array_map(fn($c) => $c['id'], $cards);
                Assert::true(in_array($discarded->Id, $ids, true), 'character listed');
                Assert::false(in_array($attachment->Id, $ids, true), 'attachment excluded');

                $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESB, '', $discarded->Id);

                Assert::count(1, $world->theah->queuedOfType(EventCardRemovedFromPlayerDiscardPile::class), 'remove');
                Assert::count(1, $world->theah->queuedOfType(EventCardSentToLocker::class), 'locker');
                Assert::same($discarded->Id, $world->theah->queuedOfType(EventCardSentToLocker::class)[0]->cardId, 'locker id');
                Assert::count(1, $world->theah->queuedOfType(EventCardDrawn::class), 'draw');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');
                Assert::same('done', end($world->game->gamestate->transitions), 'done');
            },

            'rejects Covert resolve after the location becomes controlled' => function () {
                ['world' => $world, 'action' => $action, 'discarded' => $discarded] = $this->scene();

                $world->theah->setLocationController(Game::LOCATION_CITY_DOCKS, 2);

                $threw = false;
                try {
                    $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESB, '', $discarded->Id);
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'Covert recheck');
            },

            'rejects a non-character discard pick' => function () {
                ['world' => $world, 'action' => $action, 'attachment' => $attachment] = $this->scene();

                $threw = false;
                try {
                    $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESB, '', $attachment->Id);
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'attachment rejected');
            },
        ];
    }
}
