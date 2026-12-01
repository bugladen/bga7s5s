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
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Sawbones;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Sawbonesa;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingHealed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Action_05Sawbonesa_Test extends TestCase
{
    public function name(): string
    {
        return 'Action_05Sawbonesa';
    }

    /**
     * @return array{world: TestWorld, dmitri: _05Sawbones, action: Action_05Sawbonesa, ally: GenericCharacter, foe: GenericCharacter}
     */
    private function scene(): array
    {
        $world = new TestWorld();
        $dmitri = $world->placeCharacter(new _05Sawbones(), Game::LOCATION_CITY_DOCKS, 1);
        $ally = $world->placeCharacter(new GenericCharacter('Ally'), Game::LOCATION_CITY_DOCKS, 1);
        $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
        $foe->Wounds = 2;
        /** @var Action_05Sawbonesa $action */
        $action = $dmitri->getActions()[0];

        return compact('world', 'dmitri', 'action', 'ally', 'foe');
    }

    /** Deliver the queued CharacterTargeted back as a surviving hook (batchId kept). */
    private function survive(TestWorld $world, Action_05Sawbonesa $action): void
    {
        $targeted = $world->theah->queuedOfType(EventCharacterTargeted::class);
        $hook = $targeted[count($targeted) - 1];
        $hook->theah = $world->theah;
        $hook->canceled = false;
        $action->handleEvent($hook);
    }

    public function tests(): array
    {
        return [
            // WHY: City Action — city only. Need your character + another at location.
            // Heal usefulness is not an availability gate (effects L→R if possible).
            'is only offered in city with your character and another present' => function () {
                ['world' => $world, 'dmitri' => $dmitri, 'action' => $action, 'ally' => $ally, 'foe' => $foe] = $this->scene();

                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'baseline');

                $dmitri->Location = Game::LOCATION_PLAYER_HOME;
                $ally->Location = Game::LOCATION_PLAYER_HOME;
                $foe->Location = Game::LOCATION_PLAYER_HOME;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'Home not City');
                $dmitri->Location = Game::LOCATION_CITY_DOCKS;
                $ally->Location = Game::LOCATION_CITY_DOCKS;
                $foe->Location = Game::LOCATION_CITY_DOCKS;

                $ally->Location = Game::LOCATION_CITY_FORUM;
                $foe->Location = Game::LOCATION_CITY_FORUM;
                Assert::false($action->isAvailableToPlayer(1, $world->theah), 'alone');
                $ally->Location = Game::LOCATION_CITY_DOCKS;
                $foe->Location = Game::LOCATION_CITY_DOCKS;

                $foe->Wounds = 0;
                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'unwounded target still offered');
                $foe->Wounds = 2;

                Assert::true($action->isAvailableToPlayer(1, $world->theah), 'restored');
            },

            'queues the wound-source chooser on ActionTriggered' => function () {
                ['world' => $world, 'dmitri' => $dmitri, 'action' => $action] = $this->scene();

                $triggered = new EventActionTriggered();
                $triggered->actionId = $action->Id;
                $triggered->playerId = 1;
                $world->fireOn($dmitri, $triggered);
                Assert::same('05Sawbonesa', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'chooser');
            },

            // WHY: Wound is left-of-• cost (unbatched). Heal is effect on CharacterTargeted
            // survive only — cancel leaves the wound queued but no heal (Dante / 01026 seat).
            'wound cost at pick; heal only on survive; cancel keeps cost' => function () {
                ['world' => $world, 'dmitri' => $dmitri, 'action' => $action, 'ally' => $ally, 'foe' => $foe] = $this->scene();

                $ids = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESA, '')['ids'];
                Assert::true(in_array($dmitri->Id, $ids, true), 'self offered');
                Assert::true(in_array($ally->Id, $ids, true), 'ally offered');
                Assert::false(in_array($foe->Id, $ids, true), 'foe not a wound source');

                $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESA, '', $ally->Id);
                Assert::same('characterChosen', end($world->game->gamestate->transitions), 'to target');
                Assert::same($ally->Id, (int)$world->game->globals->get(Game::CHOSEN_CARD), 'stashed');

                $targetIds = $action->getArgsFromAction($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESA_2, '')['ids'];
                Assert::true(in_array($foe->Id, $targetIds, true), 'foe offered');
                Assert::true(in_array($dmitri->Id, $targetIds, true), 'self offered as heal target');
                Assert::false(in_array($ally->Id, $targetIds, true), 'wound source excluded');

                $world->theah->queuedEvents = [];
                $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESA_2, '', $foe->Id);
                Assert::same('targetChosen', end($world->game->gamestate->transitions), 'to EVENTS');

                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'wound cost');
                Assert::same($ally->Id, $wounds[0]->characterId, 'wound ally');
                Assert::same(1, $wounds[0]->wounds, 'one wound');
                Assert::true($wounds[0]->batchId === null || $wounds[0]->batchId === 0, 'wound unbatched');

                $targeted = $world->theah->queuedOfType(EventCharacterTargeted::class);
                Assert::count(1, $targeted, 'one targeting');
                Assert::same($foe->Id, $targeted[0]->targetId, 'target');
                Assert::same($dmitri->Id, $targeted[0]->sourceId, 'source');
                Assert::true($targeted[0]->batchId > 0, 'targeting batched');
                Assert::count(0, $world->theah->queuedOfType(EventCharacterBeingHealed::class), 'no heal at pick');

                $world->theah->queuedEvents = [];
                $hook = new EventCharacterTargeted();
                $hook->abilityId = $action->Id;
                $hook->targetId = $foe->Id;
                $hook->canceled = true;
                $hook->theah = $world->theah;
                $action->handleEvent($hook);
                Assert::count(0, $world->theah->queuedEvents, 'cancel: no heal / resolved');

                $hook->canceled = false;
                $hook->abilityId = 'other';
                $action->handleEvent($hook);
                Assert::count(0, $world->theah->queuedEvents, 'foreign ignored');

                $hook->abilityId = $action->Id;
                $hook->batchId = 77;
                $action->handleEvent($hook);
                $heals = $world->theah->queuedOfType(EventCharacterBeingHealed::class);
                Assert::count(1, $heals, 'heal');
                Assert::same($foe->Id, $heals[0]->characterId, 'heal foe');
                Assert::same(2, $heals[0]->wounds, 'two wounds');
                Assert::same(77, $heals[0]->batchId, 'heal batch');
                Assert::count(1, $world->theah->queuedOfType(EventActionResolved::class), 'resolved');
            },

            'rejects targeting the wound source' => function () {
                ['world' => $world, 'action' => $action, 'ally' => $ally] = $this->scene();
                $world->game->globals->set(Game::CHOSEN_CARD, $ally->Id);
                [$ok] = $action->isValidTargetForAbility($world->game, $ally);
                Assert::false($ok, 'same character rejected');
            },

            'rejects wounding an opposing character' => function () {
                ['world' => $world, 'action' => $action, 'foe' => $foe] = $this->scene();
                $threw = false;
                try {
                    $action->actFromActionWithId($world->game, States::HIGH_DRAMA_PLAYER_TURN_05SAWBONESA, '', $foe->Id);
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'opposing wound source');
            },
        ];
    }
}
