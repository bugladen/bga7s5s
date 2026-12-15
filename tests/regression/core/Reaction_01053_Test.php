<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01030;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01033;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01053;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01069;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01172;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\reactions\Reaction_01053;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CardAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\_04058;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Card;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\ICancelReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoving;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterTargeted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventEnteringPayState;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRiskReactionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventSorcererAbilityStart;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Reaction_01053_Test extends TestCase
{
    public function name(): string
    {
        return 'Reaction_01053';
    }

    /**
     * Player 1 holds Hexenjagd and has `Mine` at Docks.
     * Player 2 holds Pull the Strand (a Sorcerer ability that targets characters) and has
     * `Caster` (Sorcerer) at Docks.
     *
     * @return array{0:_01053,1:Reaction_01053,2:Character,3:_01030,4:CardAction,5:Character}
     */
    private function scene(TestWorld $world): array
    {
        $hex = $world->placeCard(new _01053(), Game::LOCATION_HAND, 1);
        $mine = $world->placeCharacter(new GenericCharacter('Mine'), Game::LOCATION_CITY_DOCKS, 1);
        $caster = $world->placeCharacter(new GenericCharacter('Caster', traits: ['Sorcerer', 'Strega']), Game::LOCATION_CITY_DOCKS, 2);
        $sorcery = $world->placeCard(new _01030(), Game::LOCATION_HAND, 2);

        /** @var Reaction_01053 $reaction */
        $reaction = $hex->getReactions()[0];
        /** @var CardAction $ability */
        $ability = $sorcery->getActions()[0];
        return [$hex, $reaction, $mine, $sorcery, $ability, $caster];
    }

    private function sorcererStart(TestWorld $world, Card $source, CardAction $ability, int $targetId, int $performerId): EventSorcererAbilityStart
    {
        $event = new EventSorcererAbilityStart();
        $event->playerId = 2;
        $event->sourceId = $source->Id;
        $event->abilityId = $ability->Id;
        $event->performerId = $performerId;
        $event->targetId = $targetId;
        $event->theah = $world->theah;
        return $event;
    }

    private function characterTargeted(TestWorld $world, Card $source, object $ability, int $targetId, int $performerId = 0): EventCharacterTargeted
    {
        $event = new EventCharacterTargeted();
        $event->playerId = 2;
        $event->sourceId = $source->Id;
        $event->abilityId = $ability->Id;
        $event->targetId = $targetId;
        $event->performerId = $performerId;
        $event->theah = $world->theah;
        return $event;
    }

    private function woundEvent(TestWorld $world, int $characterId, int $batchId = 0): EventCharacterBeingWounded
    {
        $event = new EventCharacterBeingWounded();
        $event->characterId = $characterId;
        $event->wounds = 1;
        $event->batchId = $batchId;
        $event->theah = $world->theah;
        return $event;
    }

    public function tests(): array
    {
        return [
            'is a cancel reaction' => function () {
                Assert::instanceOf(ICancelReaction::class, new Reaction_01053(), 'ICancelReaction');
            },

            'offers on EventSorcererAbilityStart when you have a character at the sorcerer location' => function () {
                $world = new TestWorld();
                [$hex, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);

                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id));

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'offer');
                Assert::same('reaction', $transitions[0]->transition, 'reaction transition');
                Assert::same($reaction->Id, $transitions[0]->internalId, 'this reaction');
                Assert::same($hex->Id, $transitions[0]->sourceId, 'source is Hexenjagd');
            },

            'buttons offer one cancel per own character at the sorcerer location plus decline' => function () {
                $world = new TestWorld();
                [, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);
                $buddy = $world->placeCharacter(new GenericCharacter('Buddy'), Game::LOCATION_CITY_DOCKS, 1);
                $world->placeCharacter(new GenericCharacter('Away'), Game::LOCATION_CITY_FORUM, 1);
                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id));

                $ids = array_column($reaction->getReactionButtonProperties($world->theah), 'reaction');
                Assert::true(in_array("cancel-{$mine->Id}", $ids, true), 'cancel mine');
                Assert::true(in_array("cancel-{$buddy->Id}", $ids, true), 'cancel buddy');
                Assert::true(in_array('decline', $ids, true), 'decline');
                Assert::count(3, $ids, 'no characters from other locations');
            },

            'offers on EventCharacterTargeted for a Sorcerer ability on a character' => function () {
                $world = new TestWorld();
                [, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);

                $reaction->handleEvent($this->characterTargeted($world, $sorcery, $ability, $mine->Id, $caster->Id));

                Assert::count(1, $world->theah->queuedOfType(EventTransition::class), 'offer');
            },

            // WHY: only Sorcerer abilities may be cancelled; a plain Risk Action targeting a character must not offer.
            'does not offer on EventCharacterTargeted for a non-Sorcerer ability' => function () {
                $world = new TestWorld();
                [, $reaction, $mine, , , $caster] = $this->scene($world);
                $plain = $world->placeCard(new _01033(), Game::LOCATION_HAND, 2);
                $plainAbility = $plain->getActions()[0];

                $reaction->handleEvent($this->characterTargeted($world, $plain, $plainAbility, $mine->Id, $caster->Id));

                Assert::count(0, $world->theah->queuedEvents, 'no offer');
            },

            // WHY: Official ruling — "that location" is where the Sorcerer ability was
            // performed (sorcerer performer's location), NOT the target card's location.
            // A lone Sorcerer at Forum performing Pull targeting your character at Docks
            // must not let Hexenjagd cancel.
            'does not offer on Pull when sorcerer performer is alone at another location' => function () {
                $world = new TestWorld();
                [, $reaction, $mine] = $this->scene($world);
                $maxime = $world->placeCharacter(new _01069(), Game::LOCATION_CITY_FORUM, 2);
                $pull = $world->placeCard(new _01172(), Game::LOCATION_HAND, 2);
                $pullAbility = $pull->getActions()[0];
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $maxime->Id);

                $reaction->handleEvent($this->characterTargeted($world, $pull, $pullAbility, $mine->Id, $maxime->Id));
                $reaction->handleEvent($this->sorcererStart($world, $pull, $pullAbility, $mine->Id, $maxime->Id));

                Assert::count(0, $world->theah->queuedEvents, 'no offer when no performer at sorcerer location');
            },

            // WHY: When you DO have a character at Maxime's location (Forum) and another
            // character is Pull's target at Docks, Hexenjagd must offer ONLY characters at
            // Forum (Maxime's location), wound that character, and cancel Pull's move.
            'offers performers at sorcerer location, not target location, on Pull' => function () {
                $world = new TestWorld();
                [$hex, $reaction, $mine] = $this->scene($world);
                $maxime = $world->placeCharacter(new _01069(), Game::LOCATION_CITY_FORUM, 2);
                $forumBuddy = $world->placeCharacter(new GenericCharacter('ForumBuddy'), Game::LOCATION_CITY_FORUM, 1);
                $pull = $world->placeCard(new _01172(), Game::LOCATION_HAND, 2);
                $pullAbility = $pull->getActions()[0];
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $maxime->Id);

                $reaction->handleEvent($this->characterTargeted($world, $pull, $pullAbility, $mine->Id, $maxime->Id));
                Assert::count(1, $world->theah->queuedOfType(EventTransition::class), 'offer');

                $ids = array_column($reaction->getReactionButtonProperties($world->theah), 'reaction');
                Assert::true(in_array("cancel-{$forumBuddy->Id}", $ids, true), 'offers character at sorcerer location');
                Assert::false(in_array("cancel-{$mine->Id}", $ids, true), 'does not offer target at different location');
                Assert::count(2, $ids, 'only forumBuddy + decline');

                $reaction->performReaction($world->game, 0, $reaction->Id, "cancel-{$forumBuddy->Id}");
                $move = new EventCardMoving();
                $move->cardId = $mine->Id;
                $move->theah = $world->theah;
                $reaction->handleEvent($move);
                Assert::true($move->canceled, 'Pull move held');
                $world->theah->takeQueuedEvents();

                $triggered = new EventRiskReactionTriggered();
                $triggered->internalId = $reaction->Id;
                $triggered->reactionId = "cancel-{$forumBuddy->Id}";
                $triggered->theah = $world->theah;
                $reaction->handleEvent($triggered);

                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'cost wound queued');
                Assert::same($forumBuddy->Id, $wounds[0]->characterId, 'performer at sorcerer location wounded');
                Assert::same($hex->Id, $wounds[0]->sourceId, 'source Hexenjagd');
                Assert::true($reaction->Used, 'used');
            },

            // WHY: Pull can target a character at Home while the sorcerer is in the City.
            // Because "that location" is the sorcerer's location (Docks), Hexenjagd CAN
            // offer using your character at Docks.
            'offers on Pull targeting a character at Home when sorcerer is at your City location' => function () {
                $world = new TestWorld();
                [, $reaction, $mine] = $this->scene($world);
                $maxime = $world->placeCharacter(new _01069(), Game::LOCATION_CITY_DOCKS, 2);
                $homeTarget = $world->placeCharacter(new GenericCharacter('Homebody'), Game::LOCATION_PLAYER_HOME, 1);
                $pull = $world->placeCard(new _01172(), Game::LOCATION_HAND, 2);
                $pullAbility = $pull->getActions()[0];

                $reaction->handleEvent($this->characterTargeted($world, $pull, $pullAbility, $homeTarget->Id, $maxime->Id));

                Assert::count(1, $world->theah->queuedOfType(EventTransition::class), 'offers when sorcerer is in City');
                $ids = array_column($reaction->getReactionButtonProperties($world->theah), 'reaction');
                Assert::true(in_array("cancel-{$mine->Id}", $ids, true), 'offers own character at Docks');
            },

            'does not offer when sorcerer performer is at Home even if target is in the City' => function () {
                $world = new TestWorld();
                [, $reaction, $mine, $sorcery, $ability] = $this->scene($world);
                $homeCaster = $world->placeCharacter(new GenericCharacter('HomeCaster', traits: ['Sorcerer']), Game::LOCATION_PLAYER_HOME, 2);

                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $homeCaster->Id));
                $reaction->handleEvent($this->characterTargeted($world, $sorcery, $ability, $mine->Id, $homeCaster->Id));

                Assert::count(0, $world->theah->queuedEvents, 'Home sorcerer');
            },

            'does not offer when no character of yours is at the sorcerer location' => function () {
                $world = new TestWorld();
                [, $reaction, , $sorcery, $ability] = $this->scene($world);
                $farCaster = $world->placeCharacter(new GenericCharacter('FarCaster', traits: ['Sorcerer']), Game::LOCATION_CITY_FORUM, 2);
                $farTarget = $world->placeCharacter(new GenericCharacter('FarTarget'), Game::LOCATION_CITY_FORUM, 2);

                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $farTarget->Id, $farCaster->Id));

                Assert::count(0, $world->theah->queuedEvents, 'no performer');
            },

            // WHY: RiskReactions (Shield Rite / Teapot) fire during an outer action where
            // CHOSEN_PERFORMER may point to an unrelated character at another site.
            'uses EventCharacterTargeted performerId over stale CHOSEN_PERFORMER for RiskReaction' => function () {
                $world = new TestWorld();
                [, $reaction, $mine] = $this->scene($world);
                $docksOuter = $world->placeCharacter(new GenericCharacter('OuterPerformer'), Game::LOCATION_CITY_DOCKS, 2);
                $forumCaster = $world->placeCharacter(new GenericCharacter('ForumSorcerer', traits: ['Sorcerer']), Game::LOCATION_CITY_FORUM, 2);
                $shieldRite = $world->placeCard(new _04058(), Game::LOCATION_HAND, 2);
                $shieldReaction = $shieldRite->getReactions()[0];
                $world->game->globals->set(Game::CHOSEN_PERFORMER, $docksOuter->Id);

                // Player 1 has Mine at Docks (stale CHOSEN_PERFORMER's site) but nobody at Forum.
                $reaction->handleEvent($this->characterTargeted($world, $shieldRite, $shieldReaction, $mine->Id, $forumCaster->Id));

                Assert::count(0, $world->theah->queuedEvents, 'does not read stale CHOSEN_PERFORMER at Docks');
            },

            'does not offer when sorcerer start has no target' => function () {
                $world = new TestWorld();
                [, $reaction, , $sorcery, $ability, $caster] = $this->scene($world);

                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, 0, $caster->Id));

                Assert::count(0, $world->theah->queuedEvents, 'no target');
            },

            // WHY: reaction is played from hand — Hexenjagd in discard/play must not offer.
            'unavailable from discard' => function () {
                $world = new TestWorld();
                [$hex, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);
                $hex->Location = $world->game->getPlayerDiscardDeckName(1);

                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id));
                $reaction->handleEvent($this->characterTargeted($world, $sorcery, $ability, $mine->Id, $caster->Id));

                Assert::count(0, $world->theah->queuedEvents, 'discard');
            },

            'does not offer once used' => function () {
                $world = new TestWorld();
                [, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);
                $reaction->setUsed($world->theah, true);
                $world->theah->takeQueuedEvents();

                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id));

                Assert::count(0, $world->theah->queuedEvents, 'used');
            },

            'use queues pay state and holds the effects' => function () {
                $world = new TestWorld();
                [$hex, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);
                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id));
                $world->theah->takeQueuedEvents();

                $reaction->performReaction($world->game, 0, $reaction->Id, "cancel-{$mine->Id}");

                Assert::count(1, $world->theah->queuedOfType(EventEnteringPayState::class), 'pay');
                Assert::same(['done'], $world->game->gamestate->transitions, 'done');

                // While holding, a wound on the targeted card is intercepted.
                $wound = $this->woundEvent($world, $mine->Id, 11);
                $reaction->handleEvent($wound);
                Assert::true($wound->canceled, 'wound held');

                // Not re-offered while holding.
                $world->theah->takeQueuedEvents();
                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id));
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'no re-offer');
            },

            'held effects only intercept the targeted card' => function () {
                $world = new TestWorld();
                [, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);
                $other = $world->placeCharacter(new GenericCharacter('Other'), Game::LOCATION_CITY_DOCKS, 2);
                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id));
                $reaction->performReaction($world->game, 0, $reaction->Id, "cancel-{$mine->Id}");

                $wound = $this->woundEvent($world, $other->Id);
                $reaction->handleEvent($wound);

                Assert::false($wound->canceled, 'other card not held');
            },

            'held CardMoving on the target is cancelled' => function () {
                $world = new TestWorld();
                [, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);
                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id));
                $reaction->performReaction($world->game, 0, $reaction->Id, "cancel-{$mine->Id}");

                $move = new EventCardMoving();
                $move->cardId = $mine->Id;
                $move->theah = $world->theah;
                $reaction->handleEvent($move);

                Assert::true($move->canceled, 'move held');
            },

            'cost paid wounds the chosen performer, cancels the effects and marks used' => function () {
                $world = new TestWorld();
                [$hex, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);
                $buddy = $world->placeCharacter(new GenericCharacter('Buddy'), Game::LOCATION_CITY_DOCKS, 1);
                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id));
                $reaction->performReaction($world->game, 0, $reaction->Id, "cancel-{$buddy->Id}");
                $held = $this->woundEvent($world, $mine->Id, 5);
                $reaction->handleEvent($held);
                $world->theah->takeQueuedEvents();

                $triggered = new EventRiskReactionTriggered();
                $triggered->internalId = $reaction->Id;
                $triggered->reactionId = "cancel-{$buddy->Id}";
                $triggered->theah = $world->theah;
                $reaction->handleEvent($triggered);

                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'one wound queued');
                Assert::same($buddy->Id, $wounds[0]->characterId, 'performer wounded, not the target');
                Assert::same(1, $wounds[0]->wounds, 'one wound');
                Assert::same($hex->Id, $wounds[0]->sourceId, 'source Hexenjagd');
                Assert::true($reaction->Used, 'used');

                // Effects are gone: a later wound on the target is no longer held.
                $later = $this->woundEvent($world, $mine->Id);
                $reaction->handleEvent($later);
                Assert::false($later->canceled, 'hold released after resolution');
            },

            // WHY: Pull the Strand targets the character you wound. The cancel sweep
            // matches that id, so queueing the cost wound first deletes it. The only
            // performer at the location is often the target itself.
            'cost paid still wounds the targeted character and cancels Pull' => function () {
                $world = new TestWorld();
                [$hex, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);
                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id));
                $reaction->performReaction($world->game, 0, $reaction->Id, "cancel-{$mine->Id}");
                $world->theah->takeQueuedEvents();

                $world->theah->queueEvent(EventFactory::createTransitionEvent($sorcery->ControllerId, $sorcery->Id, '01030_2', $ability->Id));
                $world->theah->queueEvent($this->woundEvent($world, $mine->Id));

                $triggered = new EventRiskReactionTriggered();
                $triggered->internalId = $reaction->Id;
                $triggered->reactionId = "cancel-{$mine->Id}";
                $triggered->theah = $world->theah;
                $reaction->handleEvent($triggered);

                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'sorcerer wound cleared, cost wound kept');
                Assert::same($mine->Id, $wounds[0]->characterId, 'targeted performer wounded');
                Assert::same(1, $wounds[0]->wounds, 'one wound');
                Assert::same($hex->Id, $wounds[0]->sourceId, 'source Hexenjagd');
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'Pull transition cancelled');
                Assert::true($reaction->Used, 'used');

                $reaction->handleEvent($wounds[0]);
                Assert::false($wounds[0]->canceled, 'cost wound is not held');
            },

            'decline releases held effects' => function () {
                $world = new TestWorld();
                [, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);
                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id));
                $reaction->performReaction($world->game, 0, $reaction->Id, "cancel-{$mine->Id}");
                $reaction->handleEvent($this->woundEvent($world, $mine->Id, 5));
                $world->theah->takeQueuedEvents();
                $world->game->gamestate->transitions = [];

                $reaction->performReaction($world->game, 0, $reaction->Id, 'decline');

                $released = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $released, 'wound re-queued');
                Assert::same($mine->Id, $released[0]->characterId, 'same wound');
                Assert::false($reaction->Used, 'not used');
                Assert::same(['done'], $world->game->gamestate->transitions, 'done');
            },

            // WHY: starter decks run two Hexenjagd; cancel must drop the sibling offer so
            // Decline cannot overwrite REACTION_ID / re-prompt during hold+pay (Mireli 01135).
            'cancel clears sibling Hexenjagd reaction transitions in hand' => function () {
                $world = new TestWorld();
                [, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);
                $sibling = $world->placeCard(new _01053(), Game::LOCATION_HAND, 1);
                /** @var Reaction_01053 $siblingReaction */
                $siblingReaction = $sibling->getReactions()[0];

                $start = $this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id);
                $reaction->handleEvent($start);
                $siblingReaction->handleEvent($start);
                Assert::count(2, $world->theah->queuedOfType(EventTransition::class), 'two offers');

                $reaction->performReaction($world->game, 0, $reaction->Id, "cancel-{$mine->Id}");

                $siblingOffers = array_filter(
                    $world->theah->queuedOfType(EventTransition::class),
                    fn($t) => $t->internalId === $siblingReaction->Id || $t->sourceId === $sibling->Id
                );
                Assert::count(0, $siblingOffers, 'sibling cleared');
            },

            // WHY: sibling Decline can set REACTION_ID=decline before pay; sticky cancel-*
            // must still complete wound + sweep so Pull stays canceled.
            'RiskReactionTriggered with polluted decline id still cancels using sticky choice' => function () {
                $world = new TestWorld();
                [$hex, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);
                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id));
                $reaction->performReaction($world->game, 0, $reaction->Id, "cancel-{$mine->Id}");

                $move = new EventCardMoving();
                $move->cardId = $mine->Id;
                $move->batchId = 9;
                $move->theah = $world->theah;
                $reaction->handleEvent($move);
                Assert::true($move->canceled, 'move held');
                $world->theah->takeQueuedEvents();

                $triggered = new EventRiskReactionTriggered();
                $triggered->internalId = $reaction->Id;
                // Simulate actPayForReaction reading a sibling-overwritten REACTION_ID.
                $triggered->reactionId = 'decline';
                $triggered->theah = $world->theah;
                $reaction->handleEvent($triggered);

                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'cost wound');
                Assert::same($mine->Id, $wounds[0]->characterId, 'performer');
                Assert::same($hex->Id, $wounds[0]->sourceId, 'Hexenjagd');
                Assert::true($reaction->Used, 'used');
                Assert::count(0, $world->theah->queuedOfType(EventCardMoving::class), 'held move not released');
            },

            'decline on a never-engaged copy does not release or arm skipNext' => function () {
                $world = new TestWorld();
                [, $reaction, $mine, $sorcery, $ability, $caster] = $this->scene($world);
                $reaction->handleEvent($this->sorcererStart($world, $sorcery, $ability, $mine->Id, $caster->Id));
                $world->theah->takeQueuedEvents();
                $world->game->gamestate->transitions = [];

                $reaction->performReaction($world->game, 0, $reaction->Id, 'decline');

                Assert::count(0, $world->theah->queuedEvents, 'nothing released');
                Assert::false($reaction->Used, 'not used');
                Assert::same(['done'], $world->game->gamestate->transitions, 'done');
            },
        ];
    }
}
