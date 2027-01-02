<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01053;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01122;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01186;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\_04041;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\_04047;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\_04058;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\reactions\Reaction_04058;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Wardog;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Wardoga;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\_02018;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventEnteringPayState;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRiskReactionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventSorcererAbilityPlayed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventSorcererAbilityStart;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Reaction_04058_Test extends TestCase
{
    public function name(): string
    {
        return 'Reaction_04058';
    }

    public function tests(): array
    {
        return [
            // WHY: Opponent ability wound on your en garde Sorcerer, with an opposing
            // character here. Empty abilityId is not an ability. Decline puts the wound
            // back on the performer and skips the requeue. Redirect pays, then the
            // triggered reaction releases the wound onto the chosen character.
            'redirects the wound onto an opposing character' => function () {
                $world = new TestWorld();
                $risk = $world->placeCard(new _04058(), Game::LOCATION_HAND, 1);
                $sorcerer = $world->placeCharacter(new _04041(), Game::LOCATION_CITY_DOCKS, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $source = $world->placeCard(new _04047(), Game::LOCATION_HAND, 2);
                /** @var Reaction_04058 $reaction */
                $reaction = $risk->getReactions()[0];

                $wound = new EventCharacterBeingWounded();
                $wound->characterId = $sorcerer->Id;
                $wound->sourceId = $source->Id;
                $wound->abilityId = '';
                $wound->wounds = 1;
                $world->fireOn($risk, $wound);
                Assert::false($wound->canceled, 'threat wound');

                $wound->abilityId = $source->getActions()[0]->Id;
                $world->fireOn($risk, $wound);
                Assert::true($wound->canceled, 'intercepted');
                Assert::same($sorcerer->Id, $reaction->performerId, 'performer');
                Assert::same('reaction', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'offered');

                $reaction->performReaction($world->game, 0, '', 'decline');
                Assert::false($reaction->Used, 'decline');
                $released = $world->theah->queuedOfType(EventCharacterBeingWounded::class)[0];
                Assert::same($sorcerer->Id, $released->characterId, 'back on the performer');
                $world->theah->takeQueuedEvents();
                $world->fireOn($risk, $released);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'skip once');

                $wound->canceled = false;
                $sorcerer->Engaged = true;
                $world->fireOn($risk, $wound);
                Assert::false($wound->canceled, 'engaged sorcerer');
                $sorcerer->Engaged = false;

                $world->fireOn($risk, $wound);
                $reaction->performReaction($world->game, 0, '', 'redirect-' . $foe->Id);
                Assert::same($foe->Id, $reaction->chosenTargetId, 'stored before pay');
                Assert::same(Game::PAY_STATE_IN_HAND_REACTION, $world->theah->queuedOfType(EventEnteringPayState::class)[0]->payStateType, 'pay');

                $triggered = new EventRiskReactionTriggered();
                $triggered->internalId = $reaction->Id;
                $triggered->reactionId = 'redirect-' . $foe->Id;
                $world->fireOn($risk, $triggered);
                Assert::true($reaction->Used, 'spent');

                // WHY: pay completion queues ONLY CharacterTargeted; Sorcerer start, the wound
                // and Sorcerer played wait for it to survive (Cloud Bottle / UL / Maryam).
                $targeted = $world->theah->queuedOfType(EventCharacterTargeted::class);
                Assert::count(1, $targeted, 'one targeting');
                Assert::same($foe->Id, $targeted[0]->targetId, 'target');
                Assert::same($risk->Id, $targeted[0]->sourceId, 'source');
                Assert::same($reaction->Id, $targeted[0]->abilityId, 'ability');
                Assert::true($targeted[0]->batchId > 0, 'batched');
                Assert::count(0, $world->theah->queuedOfType(EventCharacterBeingWounded::class), 'no wound yet');
                Assert::count(0, $world->theah->queuedOfType(EventSorcererAbilityStart::class), 'no start yet');
                Assert::count(0, $world->theah->queuedOfType(EventSorcererAbilityPlayed::class), 'no played yet');

                $survived = $targeted[0];
                $survived->theah = $world->theah;
                $world->fireOn($risk, $survived);
                $redirected = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $redirected, 'wound released');
                Assert::same($foe->Id, $redirected[0]->characterId, 'wound moved');
                Assert::same($survived->batchId, $redirected[0]->batchId, 'shares batch');
                Assert::count(1, $world->theah->queuedOfType(EventSorcererAbilityStart::class), 'start');
                Assert::count(1, $world->theah->queuedOfType(EventSorcererAbilityPlayed::class), 'played');
                Assert::same(null, $reaction->chosenTargetId, 'state reset after survive');
                Assert::same(null, $reaction->performerId, 'performer reset');
            },

            // WHY: Interceptors mark targeting canceled while their player decides. Passing
            // re-queues it, so the redirect must still happen.
            'targeting re-queued after a tentative cancel still redirects' => function () {
                $world = new TestWorld();
                [$risk, $reaction, , , $foe, $targeted] = $this->paidRedirect($world);

                $held = clone $targeted;
                $held->canceled = true;
                $world->fireOn($risk, $held);
                Assert::count(0, $world->theah->queuedEvents, 'nothing while held');
                Assert::same($foe->Id, $reaction->chosenTargetId, 'state kept');

                $world->fireOn($risk, $targeted);
                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'redirected');
                Assert::same($foe->Id, $wounds[0]->characterId, 'on target');
            },

            // WHY: Canceling Shield Rite's effects cancels the replacement, so the original
            // wound lands on the performer. Covers both handler orders.
            'hexenjagd cancel restores the original wound' => function () {
                foreach ([false, true] as $shieldRiteFirst) {
                    $world = new TestWorld();
                    [$risk, $reaction, $sorcerer, , $foe, $targeted] = $this->paidRedirect($world);
                    $hex = $world->placeCard(new _01053(), Game::LOCATION_HAND, 2);
                    $hexReaction = $hex->getReactions()[0];

                    $order = $shieldRiteFirst ? [$risk, $hex] : [$hex, $risk];
                    foreach ($order as $card) {
                        $world->fireOn($card, $targeted);
                    }
                    Assert::count(1, $world->theah->queuedOfType(EventTransition::class), 'hexenjagd offered');
                    $world->theah->deleteTransitionEvents($hexReaction->Id);

                    $hexReaction->performReaction($world->game, 0, '', 'cancel-' . $foe->Id);
                    foreach ($world->theah->takeQueuedEvents() as $event) {
                        foreach ($order as $card) {
                            $world->fireOn($card, $event);
                        }
                    }

                    $triggered = new EventRiskReactionTriggered();
                    $triggered->internalId = $hexReaction->Id;
                    $triggered->reactionId = 'cancel-' . $foe->Id;
                    $world->fireOn($hex, $triggered);

                    $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                    Assert::count(2, $wounds, 'original wound + hexenjagd wound');
                    $restored = array_values(array_filter($wounds, fn($w) => $w->sourceId != $hex->Id));
                    Assert::count(1, $restored, 'one original wound');
                    Assert::same($sorcerer->Id, $restored[0]->characterId, 'back on the performer');
                    Assert::same(null, $reaction->chosenTargetId, 'state reset');
                    Assert::same(null, $reaction->performerId, 'performer reset');

                    Reaction_04058::restoreWoundAfterCancel($world->theah, $risk->Id);
                    Assert::count(2, $world->theah->queuedOfType(EventCharacterBeingWounded::class), 'restored once');
                }
            },

            'torsten and maryam cancels restore the original wound' => function () {
                foreach ([new _01122(), new _01186()] as $canceler) {
                    $world = new TestWorld();
                    [$risk, , $sorcerer, , , $targeted] = $this->paidRedirect($world, $canceler);
                    $world->fireOn($canceler, $targeted);
                    $world->fireOn($risk, $targeted);
                    if ($canceler instanceof _01122) {
                        $canceler->getReactions()[0]->performReaction($world->game, 0, '', 'cancel');
                    }
                    $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                    Assert::count(1, $wounds, $canceler->Name);
                    Assert::same($sorcerer->Id, $wounds[0]->characterId, 'back on the performer');
                }
            },

            'canceling a cesca copy does not wound the performer' => function () {
                $world = new TestWorld();
                $risk = $world->placeCard(new _04058(), Game::LOCATION_HAND, 1);
                $sorcerer = $world->placeCharacter(new _04041(), Game::LOCATION_CITY_DOCKS, 1);
                $foe = $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $reaction = $risk->getReactions()[0];
                $reaction->beginCopy($world->game, $sorcerer->Id);
                $this->pay($world, $risk, $foe->Id);

                Reaction_04058::restoreWoundAfterCancel($world->theah, $risk->Id);
                Assert::count(0, $world->theah->queuedOfType(EventCharacterBeingWounded::class), 'no wound');
                Assert::false($reaction->isCescaCopy, 'reset');
            },

            // WHY: Divine Discipline queues every wound before the prompt opens. One Shield
            // Rite protects one Sorcerer and prompts once at a time.
            'mass wound holds one sorcerer and lets the other be wounded' => function () {
                $world = new TestWorld();
                [$risk, $reaction, $first, $second, $foe] = $this->massWound($world);

                $reaction->performReaction($world->game, 0, '', 'redirect-' . $foe->Id);
                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'second wound released');
                Assert::same($second->Id, $wounds[0]->characterId, 'second sorcerer wounded');
                $world->fireOn($risk, $wounds[0]);
                Assert::false($wounds[0]->canceled, 'not intercepted again');
                Assert::same($first->Id, $reaction->performerId, 'performer unchanged');
            },

            'declining during a mass wound offers the next sorcerer' => function () {
                $world = new TestWorld();
                [$risk, $reaction, $first, $second] = $this->massWound($world);
                $copy = $world->placeCard(new _04058(), Game::LOCATION_HAND, 1);

                $reaction->performReaction($world->game, 0, '', 'decline');
                $wounds = $world->theah->takeQueuedEvents();
                Assert::count(2, $wounds, 'both released');
                Assert::same($first->Id, $wounds[0]->characterId, 'declined wound first');

                $world->fireOn($risk, $wounds[0]);
                $world->fireOn($copy, $wounds[0]);
                Assert::false($wounds[0]->canceled, 'no repeat offer from either copy');

                $world->fireOn($risk, $wounds[1]);
                Assert::true($wounds[1]->canceled, 'next sorcerer offered');
                Assert::same($second->Id, $reaction->performerId, 'second performer');
            },

            // WHY: Smuggled Long Rifle Covert Reaction wounds from an equipped attachment
            // (sourceId = attachment, abilityId = Reaction_05Wardoga). Shield Rite must treat
            // that as an opponent's ability — same ControllerId branch as hand Risks.
            'redirects a Smuggled Long Rifle reaction wound' => function () {
                $world = new TestWorld();
                $risk = $world->placeCard(new _04058(), Game::LOCATION_HAND, 1);
                $sorcerer = $world->placeCharacter(new _04041(), Game::LOCATION_CITY_FORUM, 1);
                $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_FORUM, 2);
                $host = $world->placeCharacter(new GenericCharacter('Sniper'), Game::LOCATION_CITY_DOCKS, 2);
                $rifle = $world->placeCard(new _05Wardog(), Game::LOCATION_CITY_DOCKS, 2);
                $rifle->AttachedToId = $host->Id;
                /** @var Reaction_05Wardoga $wardog */
                $wardog = $rifle->getReactions()[0];
                /** @var Reaction_04058 $reaction */
                $reaction = $risk->getReactions()[0];

                $wardog->EnemyIds = [$sorcerer->Id];
                $wardog->performReaction($world->game, 0, $wardog->Id, 'wound');
                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'rifle wound');
                Assert::same($rifle->Id, $wounds[0]->sourceId, 'attachment source');
                Assert::same($wardog->Id, $wounds[0]->abilityId, 'reaction ability');

                $world->fireOn($risk, $wounds[0]);
                Assert::true($wounds[0]->canceled, 'shield rite intercepts rifle wound');
                Assert::same($sorcerer->Id, $reaction->performerId, 'performer');
                Assert::same('reaction', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'offered');
            },

            // WHY: A Cesca copy has no intercepted wound. Decline must not wound the performer.
            'a cesca copy decline does not wound the performer' => function () {
                $world = new TestWorld();
                $risk = $world->placeCard(new _04058(), Game::LOCATION_HAND, 1);
                $sorcerer = $world->placeCharacter(new _04041(), Game::LOCATION_CITY_DOCKS, 1);
                $world->placeCharacter(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                /** @var Reaction_04058 $reaction */
                $reaction = $risk->getReactions()[0];
                $reaction->beginCopy($world->game, $sorcerer->Id);
                Assert::true($reaction->isCescaCopy, 'copy');
                Assert::same('reaction', $world->theah->queuedOfType(EventTransition::class)[0]->transition, 'chooser');

                $reaction->performReaction($world->game, 0, '', 'decline');
                Assert::count(0, $world->theah->queuedOfType(EventCharacterBeingWounded::class), 'no synthetic wound released');
                Assert::false($reaction->isCescaCopy, 'reset');
            },
        ];
    }

    private function wound(int $characterId, $source): EventCharacterBeingWounded
    {
        $wound = new EventCharacterBeingWounded();
        $wound->characterId = $characterId;
        $wound->sourceId = $source->Id;
        $wound->abilityId = $source->getActions()[0]->Id;
        $wound->wounds = 1;
        return $wound;
    }

    private function pay(TestWorld $world, $risk, int $targetId): EventCharacterTargeted
    {
        $reaction = $risk->getReactions()[0];
        $reaction->performReaction($world->game, 0, '', 'redirect-' . $targetId);
        $triggered = new EventRiskReactionTriggered();
        $triggered->internalId = $reaction->Id;
        $triggered->reactionId = 'redirect-' . $targetId;
        $world->fireOn($risk, $triggered);
        $targeted = $world->theah->queuedOfType(EventCharacterTargeted::class)[0];
        $world->theah->takeQueuedEvents();
        return $targeted;
    }

    private function massWound(TestWorld $world, $foe = null): array
    {
        $risk = $world->placeCard(new _04058(), Game::LOCATION_HAND, 1);
        $first = $world->placeCharacter(new GenericCharacter('First', traits: ['Sorcerer']), Game::LOCATION_CITY_DOCKS, 1);
        $second = $world->placeCharacter(new GenericCharacter('Second', traits: ['Sorcerer']), Game::LOCATION_CITY_DOCKS, 1);
        $foe = $world->placeCharacter($foe ?? new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
        $source = $world->placeCard(new _02018(), Game::LOCATION_HAND, 2);
        $reaction = $risk->getReactions()[0];

        foreach ([$first, $second] as $sorcerer) {
            $wound = $this->wound($sorcerer->Id, $source);
            $world->fireOn($risk, $wound);
            Assert::true($wound->canceled, 'held');
        }
        Assert::same($first->Id, $reaction->performerId, 'first sorcerer kept');
        Assert::count(1, $world->theah->takeQueuedEvents(), 'one prompt');
        Assert::contains('First', $reaction->getReactionDescription($world->theah), 'prompt names performer');

        return [$risk, $reaction, $first, $second, $foe];
    }

    private function paidRedirect(TestWorld $world, $foe = null): array
    {
        $scene = $this->massWound($world, $foe);
        $scene[] = $this->pay($world, $scene[0], $scene[4]->Id);
        return $scene;
    }
}
