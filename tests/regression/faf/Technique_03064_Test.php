<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\_03064;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardEngaged;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterFinesseModifed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelNewRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRangedAbilityPlayed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueCanceled;

class Technique_03064_Test extends TestCase
{
    public function name(): string
    {
        return 'Technique_03064';
    }

    public function tests(): array
    {
        return [
            // WHY: Gambling, the harpoon unengaged, and the equipped character is the actor.
            // Resolve engages the harpoon, drops Finesse by 1, and stamps the condition.
            // Cancel and duel end put the Finesse back. A second end does not.
            'harpoons the adversary until the duel ends' => function () {
                $world = new TestWorld();
                $actor = $world->placeCharacter(new GenericCharacter('Actor'), Game::LOCATION_CITY_DOCKS, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $harpoon = $world->placeCard(new _03064(), Game::LOCATION_CITY_DOCKS, 1);
                $harpoon->AttachedToId = $actor->Id;
                $actor->Attachments[] = $harpoon->Id;
                $technique = $harpoon->getTechniques()[0];
                $world->theah->duelActor = $actor;
                $world->theah->duelOpponent = $foe;
                $world->game->globals->set(Game::IN_DUEL, true);

                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'not gambled');
                $world->game->globals->set(Game::DUEL_GAMBLED, true);
                Assert::true($technique->isAvailableToPlayer(1, $world->theah), 'available');
                $harpoon->Engaged = true;
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'engaged');
                $harpoon->Engaged = false;
                $world->theah->duelActor = $foe;
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'not actor');
                $world->theah->duelActor = $actor;

                $resolve = new EventResolveTechnique();
                $resolve->theah = $world->theah;
                $resolve->techniqueId = $technique->Id;
                $resolve->playerId = 1;
                $technique->handleEvent($resolve);
                Assert::same($harpoon->Id, $world->theah->queuedOfType(EventCardEngaged::class)[0]->cardId, 'engage');
                $finesse = $world->theah->queuedOfType(EventCharacterFinesseModifed::class)[0];
                Assert::same($foe->ModifiedFinesse - 1, $finesse->NewFinesse, 'minus one');
                Assert::true($foe->hasCondition(Game::HARPOON_CONDITION), 'condition');

                $cancel = new EventTechniqueCanceled();
                $cancel->theah = $world->theah;
                $cancel->techniqueId = $technique->Id;
                $technique->handleEvent($cancel);
                Assert::false($foe->hasCondition(Game::HARPOON_CONDITION), 'cancel cleared');
                Assert::same($foe->ModifiedFinesse + 1, $world->theah->queuedOfType(EventCharacterFinesseModifed::class)[1]->NewFinesse, 'restored');

                $technique->handleEvent($resolve);
                $end = new EventDuelEnd();
                $end->theah = $world->theah;
                $technique->handleEvent($end);
                Assert::false($foe->hasCondition(Game::HARPOON_CONDITION), 'duel end');

                $technique->handleEvent($resolve);
                $world->game->discardOrLockerByCardId[$foe->Id] = true;
                $technique->handleEvent($end);
                Assert::true($foe->hasCondition(Game::HARPOON_CONDITION), 'locker keeps the stamp');
                $world->game->discardOrLockerByCardId[$foe->Id] = false;
                $before = count($world->theah->queuedOfType(EventCharacterFinesseModifed::class));
                $technique->handleEvent($end);
                Assert::same($before, count($world->theah->queuedOfType(EventCharacterFinesseModifed::class)), 'forgotten id does not restore');
                Assert::true($foe->hasCondition(Game::HARPOON_CONDITION), 'still stamped');
            },

            // WHY: Dame of Swords copies effects only (skips Gambling + Engage cost) and
            // must survive EventDuelNewRound while Harpoon is active so EventDuelEnd cleans up.
            'Dame copy applies Harpoon on accepted challenge and in duel without engaging host, and clears on duel end' => function () {
                $world = new TestWorld();
                $host = $world->placeCharacter(new GenericCharacter('Host'), Game::LOCATION_CITY_DOCKS, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $harpoon = $world->placeCard(new _03064(), Game::LOCATION_CITY_DOCKS, 1);
                $copy = clone $harpoon->getTechniques()[0];
                $copy->setOwnerId($host->Id);
                $copy->Id = $host->Id . '_copy_' . $copy->ClassId;
                $copy->IsTemporaryCopy = true;
                $host->addTechnique($copy, $world->game, false);

                // Challenge path: post-Accept applies Harpoon without engaging host
                $world->game->globals->set(Game::IN_DUEL, false);
                $world->game->globals->set(Game::CHALLENGE_ACCEPTED, true);
                $threat = new EventGenerateChallengeThreat();
                $threat->theah = $world->theah;
                $threat->techniqueId = $copy->Id;
                $threat->actorId = $host->Id;
                $threat->adversaryId = $foe->Id;
                $threat->preview = false;
                $copy->handleEvent($threat);

                Assert::count(0, $world->theah->queuedOfType(EventCardEngaged::class), 'challenge copy does not engage host');
                Assert::true($foe->hasCondition(Game::HARPOON_CONDITION), 'challenge copy stamps condition');
                Assert::same($foe->ModifiedFinesse - 1, $world->theah->queuedOfType(EventCharacterFinesseModifed::class)[0]->NewFinesse, 'minus 1 finesse');

                // Controller's DuelNewRound must NOT remove the copy while Harpoon is active
                $newRound = new EventDuelNewRound();
                $newRound->theah = $world->theah;
                $newRound->playerId = 1;
                $newRound->actorId = $host->Id;
                $copy->handleEvent($newRound);
                Assert::true($host->getTechniqueById($copy->Id) !== null, 'copy survives DuelNewRound while active');

                // DuelEnd restores Finesse, clears condition, and removes the copy
                $end = new EventDuelEnd();
                $end->theah = $world->theah;
                $copy->handleEvent($end);
                Assert::false($foe->hasCondition(Game::HARPOON_CONDITION), 'cleared on duel end');
                Assert::true($host->getTechniqueById($copy->Id) === null, 'copy removed on duel end');

                // Duel copy path: skips Engage cost too
                $world2 = new TestWorld();
                $host2 = $world2->placeCharacter(new GenericCharacter('Host2'), Game::LOCATION_CITY_DOCKS, 1);
                $foe2 = $world2->placeCharacter(new GenericCharacter('Foe2'), Game::LOCATION_CITY_DOCKS, 2);
                $harpoon2 = $world2->placeCard(new _03064(), Game::LOCATION_CITY_DOCKS, 1);
                $copy2 = clone $harpoon2->getTechniques()[0];
                $copy2->setOwnerId($host2->Id);
                $copy2->Id = $host2->Id . '_copy_' . $copy2->ClassId;
                $copy2->IsTemporaryCopy = true;
                $world2->theah->duelActor = $host2;
                $world2->theah->duelOpponent = $foe2;
                $world2->game->globals->set(Game::IN_DUEL, true);

                $resolve = new EventResolveTechnique();
                $resolve->theah = $world2->theah;
                $resolve->techniqueId = $copy2->Id;
                $resolve->playerId = 1;
                $resolve->inDuel = true;
                $copy2->handleEvent($resolve);

                Assert::count(0, $world2->theah->queuedOfType(EventCardEngaged::class), 'duel copy does not engage host');
                Assert::true($foe2->hasCondition(Game::HARPOON_CONDITION), 'duel copy stamps condition');
                Assert::count(1, $world2->theah->queuedOfType(EventRangedAbilityPlayed::class), 'ranged ability played');
            },

            'two stacked Harpoons (Katain copy) both restore Finesse on duel end' => function () {
                $world = new TestWorld();
                $actor = $world->placeCharacter(new GenericCharacter('Katain'), Game::LOCATION_CITY_DOCKS, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $harpoon = $world->placeCard(new _03064(), Game::LOCATION_CITY_DOCKS, 1);
                $harpoon->AttachedToId = $actor->Id;
                $actor->Attachments[] = $harpoon->Id;
                $orig = $harpoon->getTechniques()[0];

                $copy = new \Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\techniques\Technique_03064();
                $copy->setOwnerId($actor->Id);
                $copy->IsEffectsOnlyCopy = true;
                $actor->addTechnique($copy, $world->game, false);

                $world->theah->duelActor = $actor;
                $world->theah->duelOpponent = $foe;
                $world->game->globals->set(Game::IN_DUEL, true);

                foreach ([$orig, $copy] as $tech) {
                    $resolve = new EventResolveTechnique();
                    $resolve->theah = $world->theah;
                    $resolve->techniqueId = $tech->Id;
                    $resolve->playerId = 1;
                    $resolve->actorId = $actor->Id;
                    $resolve->adversaryId = $foe->Id;
                    $resolve->inDuel = true;
                    $tech->handleEvent($resolve);
                }

                $world->theah->takeQueuedEvents();
                $end = new EventDuelEnd();
                $end->theah = $world->theah;
                $orig->handleEvent($end);
                Assert::true($foe->hasCondition(Game::HARPOON_CONDITION), 'condition kept while copy still active');
                $copy->handleEvent($end);
                Assert::false($foe->hasCondition(Game::HARPOON_CONDITION), 'condition cleared after last copy');

                $restores = $world->theah->queuedOfType(EventCharacterFinesseModifed::class);
                Assert::count(2, $restores, 'both copies restore +1 Finesse');
            },
        ];
    }
}
