<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01101;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques\Technique_01101;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengeRejected;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterIntervened;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEndOfRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelNewRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueCanceled;

class Technique_01101_Test extends TestCase
{
    public function name(): string
    {
        return 'Technique_01101';
    }

    /**
     * Host wears Gallegos Blade; duel is live.
     *
     * @return array{0:_01101,1:GenericCharacter,2:GenericCharacter,3:Technique_01101}
     */
    private function duel(TestWorld $world): array
    {
        $host = $world->placeCharacter(new GenericCharacter('Host'), Game::LOCATION_CITY_DOCKS, 1);
        $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
        $blade = $world->placeCard(new _01101(), Game::LOCATION_CITY_DOCKS, 1);
        $blade->AttachedToId = $host->Id;
        $host->Attachments[] = $blade->Id;
        $world->game->globals->set(Game::IN_DUEL, true);
        $world->theah->duelActor = $host;
        $world->theah->duelOpponent = $foe;
        /** @var Technique_01101 $technique */
        $technique = $blade->getTechniques()[0];
        return [$blade, $host, $foe, $technique];
    }

    private function activated(Technique_01101 $technique): bool
    {
        $prop = new \ReflectionProperty(Technique_01101::class, 'IsActivated');
        $prop->setAccessible(true);
        return (bool)$prop->getValue($technique);
    }

    private function resolve(TestWorld $world, Technique_01101 $technique, int $adversaryId = 0): void
    {
        $event = new EventResolveTechnique();
        $event->techniqueId = $technique->Id;
        $event->adversaryId = $adversaryId;
        $event->theah = $world->theah;
        $technique->handleEvent($event);
    }

    public function tests(): array
    {
        return [
            'available in a duel when actor is host' => function () {
                $world = new TestWorld();
                [, , , $technique] = $this->duel($world);
                Assert::true($technique->isAvailableToPlayer(1, $world->theah), 'in duel');
            },

            // WHY: Group 2 — available on challenge (outside duel). Performer host
            // is set by getAvailableCharacterTechniques, not the Technique layer.
            'available outside a duel (challenge)' => function () {
                $world = new TestWorld();
                [, , , $technique] = $this->duel($world);
                $world->game->globals->set(Game::IN_DUEL, false);
                Assert::true($technique->isAvailableToPlayer(1, $world->theah), 'challenge');
            },

            // WHY: Soft actor gate — unavailable when duel actor is NOT the host.
            'unavailable in duel when actor is the foe' => function () {
                $world = new TestWorld();
                [, , $foe, $technique] = $this->duel($world);
                $world->theah->duelActor = $foe;
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'foe is actor');
            },

            'resolve activates the technique and captures adversaryId' => function () {
                $world = new TestWorld();
                [, , $foe, $technique] = $this->duel($world);
                $this->resolve($world, $technique, $foe->Id);
                Assert::true($this->activated($technique), 'activated');
                Assert::same($foe->Id, $technique->AdversaryId, 'captured');
                Assert::true($technique->AwaitingAdversaryRound, 'awaiting');
            },

            'resolve for another technique id does not activate' => function () {
                $world = new TestWorld();
                [, , , $technique] = $this->duel($world);
                $event = new EventResolveTechnique();
                $event->techniqueId = 'someOtherTechnique';
                $event->theah = $world->theah;
                $technique->handleEvent($event);
                Assert::false($this->activated($technique), 'not activated');
            },

            'calculate subtracts 1 Parry for this technique' => function () {
                $world = new TestWorld();
                [, , , $technique] = $this->duel($world);

                $mine = new EventDuelCalculateTechniqueValues();
                $mine->techniqueId = $technique->Id;
                $mine->parry = 3;
                $mine->thrust = 2;
                $mine->theah = $world->theah;
                $technique->handleEvent($mine);
                Assert::same(2, $mine->parry, '-1 Parry');
                Assert::same(2, $mine->thrust, 'Thrust untouched');
                Assert::count(1, $mine->explanations, 'explained');

                $other = new EventDuelCalculateTechniqueValues();
                $other->techniqueId = 'other';
                $other->parry = 3;
                $other->theah = $world->theah;
                $technique->handleEvent($other);
                Assert::same(3, $other->parry, 'other technique untouched');
            },

            // WHY: -1 gamble reveal is adversary-only so same-round host Gamble does
            // not cancel the blade's passive +1. Now uses AdversaryId match + AwaitingAdversaryRound.
            'activated technique lowers only the captured adversary gamble reveal after their round starts' => function () {
                $world = new TestWorld();
                [$blade, $host, $foe, $technique] = $this->duel($world);
                $this->resolve($world, $technique, $foe->Id);

                // Before adversary's round starts (AwaitingAdversaryRound=true) — no -1.
                [$foeRevealBefore] = $world->theah->getNumberOfGambleCardsToReveal($foe);
                Assert::same(2, $foeRevealBefore, 'awaiting — no -1 yet');

                // Adversary's NewRound clears Awaiting.
                $newRound = new EventDuelNewRound();
                $newRound->actorId = $foe->Id;
                $newRound->theah = $world->theah;
                $technique->handleEvent($newRound);
                Assert::false($technique->AwaitingAdversaryRound, 'awaiting cleared');

                [$foeReveal, $foeWhy] = $world->theah->getNumberOfGambleCardsToReveal($foe);
                Assert::same(1, $foeReveal, 'adversary -1');
                Assert::contains($blade->getInjectCode(), $foeWhy, 'explained by blade');

                [$hostReveal] = $world->theah->getNumberOfGambleCardsToReveal($host);
                Assert::same(3, $hostReveal, 'host keeps +1 passive, no technique -1');
            },

            'inactive technique does not change adversary reveal' => function () {
                $world = new TestWorld();
                [, , $foe] = $this->duel($world);
                [$foeReveal] = $world->theah->getNumberOfGambleCardsToReveal($foe);
                Assert::same(2, $foeReveal, 'base');
            },

            // WHY: Clears after the adversary's round ends (EndOfRound actorId == AdversaryId).
            'adversary end of round deactivates' => function () {
                $world = new TestWorld();
                [, $host, $foe, $technique] = $this->duel($world);
                $this->resolve($world, $technique, $foe->Id);

                $event = new EventDuelEndOfRound();
                $event->actorId = $foe->Id;
                $event->theah = $world->theah;
                $technique->handleEvent($event);

                Assert::false($this->activated($technique), 'cleared after adversary round');
            },

            'owning character end of round keeps the technique activated' => function () {
                $world = new TestWorld();
                [, $host, $foe, $technique] = $this->duel($world);
                $this->resolve($world, $technique, $foe->Id);

                $event = new EventDuelEndOfRound();
                $event->actorId = $host->Id;
                $event->theah = $world->theah;
                $technique->handleEvent($event);

                Assert::true($this->activated($technique), 'still active through host round');
            },

            'technique cancel clears activation' => function () {
                $world = new TestWorld();
                [, , $foe, $technique] = $this->duel($world);
                $this->resolve($world, $technique, $foe->Id);

                $cancel = new EventTechniqueCanceled();
                $cancel->techniqueId = $technique->Id;
                $cancel->theah = $world->theah;
                $technique->handleEvent($cancel);

                Assert::false($this->activated($technique), 'canceled');
                Assert::same(0, $technique->AdversaryId, 'adversary cleared');
            },

            'duel end clears activation' => function () {
                $world = new TestWorld();
                [, , $foe, $technique] = $this->duel($world);
                $this->resolve($world, $technique, $foe->Id);

                $end = new EventDuelEnd();
                $end->theah = $world->theah;
                $technique->handleEvent($end);

                Assert::false($this->activated($technique), 'duel end');
            },

            'unequipping the blade clears activation' => function () {
                $world = new TestWorld();
                [$blade, , $foe, $technique] = $this->duel($world);
                $this->resolve($world, $technique, $foe->Id);

                $unequip = new EventAttachmentUnequipped();
                $unequip->attachmentId = $blade->Id;
                $unequip->theah = $world->theah;
                $technique->handleEvent($unequip);

                Assert::false($this->activated($technique), 'unequipped');
            },

            // WHY: Challenge Refuse clears so the flag does not leak into a later duel (01186 shape).
            'ChallengeRejected clears activation when challenger is owner' => function () {
                $world = new TestWorld();
                [, $host, $foe, $technique] = $this->duel($world);
                $world->game->globals->set(Game::IN_DUEL, false);
                $this->resolve($world, $technique, $foe->Id);

                $reject = new EventChallengeRejected();
                $reject->challengerId = $host->Id;
                $reject->theah = $world->theah;
                $technique->handleEvent($reject);

                Assert::false($this->activated($technique), 'cleared on reject');
                Assert::same(0, $technique->AdversaryId, 'adversary cleared');
            },

            // WHY: Intervene retargets AdversaryId (01204 shape).
            'Intervene retargets AdversaryId' => function () {
                $world = new TestWorld();
                [, , $foe, $technique] = $this->duel($world);
                $this->resolve($world, $technique, $foe->Id);
                $newDefender = $world->placeCharacter(new GenericCharacter('Intervener'), Game::LOCATION_CITY_DOCKS, 2);

                $intervene = new EventCharacterIntervened();
                $intervene->oldTargetId = $foe->Id;
                $intervene->newTargetId = $newDefender->Id;
                $intervene->theah = $world->theah;
                $technique->handleEvent($intervene);

                Assert::same($newDefender->Id, $technique->AdversaryId, 'retargeted');
            },

            // WHY: AwaitingAdversaryRound prevents premature clear on challenger's round-1 (01186).
            'challenger round-1 NewRound does not clear the technique' => function () {
                $world = new TestWorld();
                [, $host, $foe, $technique] = $this->duel($world);
                $this->resolve($world, $technique, $foe->Id);
                Assert::true($technique->AwaitingAdversaryRound, 'awaiting');

                // Challenger's round-1 NewRound
                $newRound = new EventDuelNewRound();
                $newRound->actorId = $host->Id;
                $newRound->theah = $world->theah;
                $technique->handleEvent($newRound);

                Assert::true($this->activated($technique), 'still active');
                Assert::true($technique->AwaitingAdversaryRound, 'still awaiting');
            },
        ];
    }
}
