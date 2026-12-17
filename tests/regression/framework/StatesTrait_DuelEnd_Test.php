<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression\Framework;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01042;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\_04054;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericAttachment;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\StatesTraitGame;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionResolved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardAddedToHand;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardDiscardedFromHand;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEndOfRound;

/** StatesTrait: resolve threat, end of a duel round, next actor, and tearing the duel down. */
class StatesTrait_DuelEnd_Test extends TestCase
{
    public function name(): string
    {
        return 'StatesTrait: duel resolve threat / end of round / next player / end';
    }

    /**
     * A duel at the Docks between challenger (player 1) and defender (player 2).
     * $actorIsChallenger picks whose round is ending.
     *
     * @return array{0:GenericCharacter,1:GenericCharacter,2:GenericCharacter,3:GenericCharacter} challenger, defender, actor, adversary
     */
    private function duel(StatesTraitGame $game, bool $actorIsChallenger = true, array $roundRow = []): array
    {
        $c = $game->place(new GenericCharacter('Challenger'), Game::LOCATION_CITY_DOCKS, 1);
        $t = $game->place(new GenericCharacter('Defender'), Game::LOCATION_CITY_DOCKS, 2);
        $actor = $actorIsChallenger ? $c : $t;
        $adversary = $actorIsChallenger ? $t : $c;

        $game->globals->set(Game::DUEL_ID, 5);
        $game->globals->set(Game::DUEL_ROUND, 3);
        $game->globals->set(Game::CHALLENGE_STAT, Game::STAT_COMBAT);
        $game->duelRow = [
            'challenging_player_id' => 1,
            'challenger_id' => $c->Id,
            'defending_player_id' => 2,
            'defender_id' => $t->Id,
        ];
        $game->duelRoundRow = $roundRow + [
            'actor_id' => $actor->Id,
            'starting_challenger_threat' => 0,
            'starting_defender_threat' => 0,
            'ending_challenger_threat' => 0,
            'ending_defender_threat' => 0,
            'challenger_threat_is_lethal' => 0,
            'defender_threat_is_lethal' => 0,
            'combat_riposte' => 0,
            'combat_parry' => 0,
            'combat_thrust' => 0,
            'maneuver_riposte' => 0,
            'maneuver_parry' => 0,
            'maneuver_thrust' => 0,
            'technique_riposte' => 0,
            'technique_parry' => 0,
            'technique_thrust' => 0,
        ];
        // WHY: Resolve Threat rebuilds from starting_* + R/P/T. Leftover-wound suites
        // that only set ending_* would commit back to 0 without this mirror.
        if (!array_key_exists('starting_challenger_threat', $roundRow)) {
            $game->duelRoundRow['starting_challenger_threat'] = (int) $game->duelRoundRow['ending_challenger_threat'];
        }
        if (!array_key_exists('starting_defender_threat', $roundRow)) {
            $game->duelRoundRow['starting_defender_threat'] = (int) $game->duelRoundRow['ending_defender_threat'];
        }
        $game->globals->set(Game::DUEL_CURRENT_PLAYER, $actor->ControllerId);
        $game->theah->duelActor = $actor;
        $game->theah->duelOpponent = $adversary;
        // The harness stub treats the actor as the challenger unless told otherwise.
        $game->theah->duelChallengerIdOverride = $c->Id;
        return [$c, $t, $actor, $adversary];
    }

    public function tests(): array
    {
        return [
            // ---- stDuelResolveThreat: commit + leftover → wounds --------------------------------

            'stDuelResolveThreat wounds the actor with the leftover threat and resets their pool' => function () {
                $game = new StatesTraitGame();
                [$c, $t] = $this->duel($game, true, ['ending_challenger_threat' => 1]);

                $game->stDuelResolveThreat();

                $wounds = $game->queued(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'one wound event');
                Assert::same([$c->Id, $t->Id, 1], [$wounds[0]->characterId, $wounds[0]->sourceId, $wounds[0]->wounds], 'actor wounded by the adversary');
                Assert::contains('1 Threat was left over', $wounds[0]->reason, 'reason');
                Assert::false(str_contains($wounds[0]->reason, 'Restricted Hostilities'), 'no cap needed');
                Assert::same(Event::HIGH_PRIORITY, $wounds[0]->priority, 'wound before EndOfRound movers');
                Assert::same(0, $game->duelRoundRow['ending_challenger_threat'], 'pool reset');
                Assert::same(0, $game->duelRoundRow['challenger_threat_is_lethal'], 'lethal flag reset');
                Assert::same([null], $game->gamestate->transitions, 'bare nextState to EndOfRound');
            },

            'stDuelResolveThreat applies Restricted Hostilities: wounds are capped at the adversary stat for the duel stat' => function () {
                foreach ([
                    'combat' => [Game::STAT_COMBAT, 'ModifiedCombat', 'Combat'],
                    'finesse' => [Game::STAT_FINESSE, 'ModifiedFinesse', 'Finesse'],
                    'influence' => [Game::STAT_INFLUENCE, 'ModifiedInfluence', 'Influence'],
                ] as $label => [$stat, $modified, $name]) {
                    $game = new StatesTraitGame();
                    [$c, $t, $actor, $adversary] = $this->duel($game, true, ['ending_challenger_threat' => 5]);
                    $game->globals->set(Game::CHALLENGE_STAT, $stat);
                    $adversary->$modified = 2;

                    $game->stDuelResolveThreat();

                    $wound = $game->queued(EventCharacterBeingWounded::class)[0];
                    Assert::same(2, $wound->wounds, "{$label}: capped at 2");
                    Assert::contains('Restricted Hostilities (Stat value of 2)', $wound->reason, "{$label}: reduction explained");
                    Assert::contains("Stat Used for Duel is {$name}", $wound->reason, "{$label}: stat named");
                }
            },

            // WHY: Destroy recreates printed Modified* (Joern Finesse 2). Leftover RH must
            // use Last Known Information (attachment → Finesse 3), not the locker corpse.
            'stDuelResolveThreat Restricted Hostilities uses Last Known Information when the adversary is destroyed' => function () {
                $game = new StatesTraitGame();
                [$c, $t, $actor, $adversary] = $this->duel($game, true, ['ending_challenger_threat' => 5]);
                $game->globals->set(Game::CHALLENGE_STAT, Game::STAT_FINESSE);
                $adversary->ModifiedFinesse = 2;
                $adversary->Location = 'Locker-2';
                $game->discardOrLockerByCardId[$adversary->Id] = true;

                $snapshot = new GenericCharacter('Joern (last known)');
                $snapshot->Id = $adversary->Id;
                $snapshot->ModifiedFinesse = 3;
                $game->lastKnownCharacters[$adversary->Id] = $snapshot;

                $game->stDuelResolveThreat();

                $wound = $game->queued(EventCharacterBeingWounded::class)[0];
                Assert::same(3, $wound->wounds, 'capped at last-known Finesse 3, not printed 2');
                Assert::contains('Restricted Hostilities (Stat value of 3)', $wound->reason, 'LKI explained');
            },

            'stDuelResolveThreat does not cap LETHAL threat' => function () {
                $game = new StatesTraitGame();
                $this->duel($game, true, ['ending_challenger_threat' => 5, 'challenger_threat_is_lethal' => 1]);

                $game->stDuelResolveThreat();

                $wound = $game->queued(EventCharacterBeingWounded::class)[0];
                Assert::same(5, $wound->wounds, 'full wounds');
                Assert::contains('Threat was LETHAL', $wound->reason, 'lethal noted');
            },

            'stDuelResolveThreat uses the defender fields when the defender is the actor' => function () {
                $game = new StatesTraitGame();
                [$c, $t] = $this->duel($game, false, ['ending_defender_threat' => 1, 'ending_challenger_threat' => 0]);

                $game->stDuelResolveThreat();

                $wound = $game->queued(EventCharacterBeingWounded::class)[0];
                Assert::same([$t->Id, $c->Id, 1], [$wound->characterId, $wound->sourceId, $wound->wounds], 'defender wounded by the challenger');
                Assert::same(0, $game->duelRoundRow['ending_defender_threat'], 'defender pool reset');
            },

            'stDuelResolveThreat queues no wound when the actor has no threat left' => function () {
                $game = new StatesTraitGame();
                $this->duel($game);

                $game->stDuelResolveThreat();

                Assert::count(0, $game->queued(EventCharacterBeingWounded::class), 'no wound');
                Assert::count(0, $game->queued(EventDuelEndOfRound::class), 'EndOfRound is the next state');
            },

            // WHY: Mid-round projection can land Riposte/Thrust before a Technique lockers
            // the adversary. Commit rebuilds with live Absent — bounce/thrust discarded.
            'stDuelResolveThreat discards projected Riposte bounce and Thrust when the adversary is in the Locker' => function () {
                $game = new StatesTraitGame();
                [$c, $t, $actor, $adversary] = $this->duel($game, true, [
                    'starting_challenger_threat' => 4,
                    'starting_defender_threat' => 0,
                    // Visual projection after combat card while adversary was still present.
                    'combat_riposte' => 2,
                    'combat_thrust' => 3,
                    'ending_challenger_threat' => 2,
                    'ending_defender_threat' => 5,
                ]);
                $adversary->Location = 'Locker-2';
                $adversary->ModifiedCombat = 5;
                $game->discardOrLockerByCardId[$adversary->Id] = true;

                $game->stDuelResolveThreat();

                // Commit: riposte still reduces actor (4→2); bounce + thrust discarded.
                Assert::same(0, $game->duelRoundRow['ending_defender_threat'], 'no threat carried onto locker adversary');
                $wound = $game->queued(EventCharacterBeingWounded::class)[0];
                Assert::same(2, $wound->wounds, 'actor leftover after committed Riposte');
                $commitNotifies = array_values(array_filter(
                    $game->notify->messages,
                    fn($m) => ($m['type'] ?? '') === 'updateRoundWithCombatStats'
                ));
                Assert::true(count($commitNotifies) >= 1, 'table synced when commit differs from projection');
            },

            'stDuelResolveThreat keeps starting adversary carry when co-located (commit matches projection)' => function () {
                $game = new StatesTraitGame();
                $this->duel($game, true, [
                    'starting_challenger_threat' => 0,
                    'starting_defender_threat' => 4,
                    'ending_challenger_threat' => 0,
                    'ending_defender_threat' => 4,
                ]);

                $game->stDuelResolveThreat();

                Assert::same(4, $game->duelRoundRow['ending_defender_threat'], 'adversary pool untouched');
                Assert::count(0, $game->queued(EventCharacterBeingWounded::class), 'no actor leftover');
            },

            // Absent discards *new* sends only — starting carry stays (cannot escape pool).
            'stDuelResolveThreat keeps starting adversary carry when living participants are split' => function () {
                $game = new StatesTraitGame();
                [$c, $t, $actor, $adversary] = $this->duel($game, true, [
                    'starting_challenger_threat' => 1,
                    'starting_defender_threat' => 4,
                    'combat_thrust' => 2,
                    'ending_challenger_threat' => 1,
                    'ending_defender_threat' => 6,
                ]);
                $adversary->Location = 'Elsewhere';

                $game->stDuelResolveThreat();

                Assert::same(4, $game->duelRoundRow['ending_defender_threat'], 'starting carry kept; thrust discarded');
                Assert::count(1, $game->queued(EventCharacterBeingWounded::class), 'actor still takes leftover');
            },

            'stDuelResolveThreat keeps adversary threat when only the actor died elsewhere' => function () {
                $game = new StatesTraitGame();
                [, , $actor] = $this->duel($game, true, [
                    'starting_defender_threat' => 4,
                    'ending_defender_threat' => 4,
                ]);
                $actor->Location = 'Locker-1';

                $game->stDuelResolveThreat();

                Assert::same(4, $game->duelRoundRow['ending_defender_threat'], 'dead actor does not wipe the pool');
            },

            'stDuelResolveThreat clears adversary pool when both characters are dead' => function () {
                $game = new StatesTraitGame();
                [, , $actor, $adversary] = $this->duel($game, true, [
                    'starting_defender_threat' => 4,
                    'ending_defender_threat' => 4,
                ]);
                $actor->Location = 'Locker-1';
                $adversary->Location = 'Locker-2';
                $game->discardOrLockerByCardId[$adversary->Id] = true;

                $game->stDuelResolveThreat();

                Assert::same(0, $game->duelRoundRow['ending_defender_threat'], 'both dead -> cleared');
            },

            'stDuelResolveThreat: a Brute is dead in the Discard pile, not the Locker' => function () {
                $game = new StatesTraitGame();
                $c = $game->place(new GenericCharacter('Brute', ['Brute']), 'Discard-1', 1);
                $t = $game->place(new GenericCharacter('Foe'), 'Locker-2', 2);
                $game->globals->set(Game::DUEL_ID, 5);
                $game->globals->set(Game::DUEL_ROUND, 1);
                $game->globals->set(Game::CHALLENGE_STAT, Game::STAT_COMBAT);
                $game->duelRow = ['challenger_id' => $c->Id, 'defender_id' => $t->Id];
                $game->duelRoundRow = [
                    'actor_id' => $c->Id,
                    'starting_challenger_threat' => 0,
                    'starting_defender_threat' => 3,
                    'ending_challenger_threat' => 0,
                    'ending_defender_threat' => 3,
                    'challenger_threat_is_lethal' => 0,
                    'defender_threat_is_lethal' => 0,
                    'combat_riposte' => 0,
                    'combat_parry' => 0,
                    'combat_thrust' => 0,
                    'maneuver_riposte' => 0,
                    'maneuver_parry' => 0,
                    'maneuver_thrust' => 0,
                    'technique_riposte' => 0,
                    'technique_parry' => 0,
                    'technique_thrust' => 0,
                ];
                $game->theah->duelActor = $c;
                $game->theah->duelOpponent = $t;
                $game->theah->duelChallengerIdOverride = $c->Id;
                $game->discardOrLockerByCardId[$t->Id] = true;

                $game->stDuelResolveThreat();

                Assert::same(0, $game->duelRoundRow['ending_defender_threat'], 'both dead -> cleared');
            },

            // ---- stDuelEndOfRound: movers + globals only ----------------------------------------

            'stDuelEndOfRound queues DuelEndOfRound and clears per-round globals' => function () {
                $game = new StatesTraitGame();
                [$c, $t, $actor] = $this->duel($game);
                foreach ([
                    Game::CHOSEN_TECHNIQUE_IS_MAIN, Game::CHOSEN_TECHNIQUE, Game::CHOSEN_MANEUVER, Game::CHOSEN_CARD,
                    Game::CHOSEN_CARD_COST, Game::NEXT_COMBAT_CARD, Game::UNRAVEL_THE_THREAD_CONTROLLER_ID, Game::DISCOUNT,
                    Game::REVEALED_CARDS, Game::DUEL_GAMBLED, Game::DUEL_MANUEVER_ID, Game::GAMBLE_TYPE,
                    Game::ROLL_THE_BONES_ACTIVATED, Game::ROLL_THE_BONES_CARD_ID, Game::GAMBLE_REVEAL_COUNT,
                    Game::GAMBLE_REVEAL_EXPLANATIONS, Game::GAMBLE_REVEAL_FROM_BOTTOM,
                ] as $key) {
                    $game->globals->set($key, 1);
                }
                $game->globals->set(Game::MIRELIS_REVISION_PENDING_THRUST_REDUCTIONS, [
                    ['adversaryId' => $actor->Id],
                    ['adversaryId' => 9999],
                ]);

                $game->stDuelEndOfRound();

                $end = $game->queued(EventDuelEndOfRound::class);
                Assert::same([1, $c->Id], [$end[0]->playerId, $end[0]->actorId], 'DuelEndOfRound for the actor controller');
                foreach ([
                    Game::CHOSEN_TECHNIQUE_IS_MAIN, Game::CHOSEN_TECHNIQUE, Game::CHOSEN_MANEUVER, Game::CHOSEN_CARD,
                    Game::CHOSEN_CARD_COST, Game::NEXT_COMBAT_CARD, Game::UNRAVEL_THE_THREAD_CONTROLLER_ID, Game::DISCOUNT,
                    Game::REVEALED_CARDS, Game::DUEL_GAMBLED, Game::DUEL_MANUEVER_ID, Game::GAMBLE_TYPE,
                    Game::ROLL_THE_BONES_ACTIVATED, Game::ROLL_THE_BONES_CARD_ID, Game::GAMBLE_REVEAL_COUNT,
                    Game::GAMBLE_REVEAL_EXPLANATIONS, Game::GAMBLE_REVEAL_FROM_BOTTOM,
                ] as $key) {
                    Assert::false($game->globals->has($key), "{$key} cleared");
                }
                Assert::same(
                    [['adversaryId' => 9999]],
                    $game->globals->get(Game::MIRELIS_REVISION_PENDING_THRUST_REDUCTIONS),
                    "only the finished actor's Mireli's Revision entry expires"
                );
                Assert::true($game->globals->has(Game::DUEL_ID), 'the duel itself continues');
                Assert::same([null], $game->gamestate->transitions, 'bare nextState');
            },

            'stDuelEndOfRound does not wipe committed adversary threat (movers run afterwards)' => function () {
                $game = new StatesTraitGame();
                $this->duel($game, true, [
                    'ending_defender_threat' => 4,
                    'starting_defender_threat' => 4,
                ]);

                $game->stDuelEndOfRound();

                Assert::same(4, $game->duelRoundRow['ending_defender_threat'], 'pool untouched by EndOfRound');
                Assert::count(0, $game->queued(EventCharacterBeingWounded::class), 'wounds belong to Resolve Threat');
            },

            // ---- stDuelNextPlayer -----------------------------------------------------------------

            'stDuelNextPlayer ends the duel when no threat remains anywhere' => function () {
                $game = new StatesTraitGame();
                $this->duel($game);
                $game->globals->set(Game::DUEL_CURRENT_PLAYER, 1);

                $game->stDuelNextPlayer();

                Assert::same(['endOfDuel'], $game->gamestate->transitions, 'transition');
                Assert::same([], $game->gamestate->activePlayerChanges, 'no player change');
                Assert::contains('No Threat remains', $game->notify->messages[0]['message'], 'message');
                Assert::same([1], $game->extraTimeGiven, 'extra time to the player who just acted');
            },

            'stDuelNextPlayer continues when either pool still has threat: challenger actor hands over to the defender' => function () {
                $game = new StatesTraitGame();
                $this->duel($game, true, ['ending_defender_threat' => 2]);
                $game->globals->set(Game::DUEL_CURRENT_PLAYER, 1);

                $game->stDuelNextPlayer();

                Assert::same(['newRound'], $game->gamestate->transitions, 'transition');
                Assert::same([2], $game->gamestate->activePlayerChanges, 'defending player becomes active');
                Assert::same(2, $game->globals->get(Game::DUEL_CURRENT_PLAYER), 'current duel player');
            },

            'stDuelNextPlayer: a defender actor hands over to the challenging player' => function () {
                $game = new StatesTraitGame();
                $this->duel($game, false, ['ending_challenger_threat' => 1]);
                $game->globals->set(Game::DUEL_CURRENT_PLAYER, 2);

                $game->stDuelNextPlayer();

                Assert::same(['newRound'], $game->gamestate->transitions, 'transition');
                Assert::same([1], $game->gamestate->activePlayerChanges, 'challenging player becomes active');
                Assert::same(1, $game->globals->get(Game::DUEL_CURRENT_PLAYER), 'current duel player');
            },

            'stDuelNextPlayer: carry-over pending threat alone keeps the duel going' => function () {
                foreach ([Game::PENDING_CHALLENGER_THREAT, Game::PENDING_DEFENDER_THREAT] as $key) {
                    $game = new StatesTraitGame();
                    $this->duel($game);
                    $game->globals->set($key, 2);

                    $game->stDuelNextPlayer();

                    Assert::same(['newRound'], $game->gamestate->transitions, "{$key} continues");
                }
            },

            // WHY: Comprehensive Rulebook p.24–27 — duel ends only when pools are empty.
            // Destroyed adversary (Final Strike) / flee-Home (Hexenjagd Forced) leave
            // existing pool threat in place; next actor must mitigate or take it as wounds.
            'stDuelNextPlayer continues when the adversary has left play but pool threat remains' => function () {
                $game = new StatesTraitGame();
                [, , $actor, $adversary] = $this->duel($game, true, ['ending_defender_threat' => 2]);
                $game->discardOrLockerByCardId[$adversary->Id] = true;

                $game->stDuelNextPlayer();

                Assert::same(['newRound'], $game->gamestate->transitions, 'Final Strike continues');
                Assert::same([2], $game->gamestate->activePlayerChanges, 'defender next');
            },

            'stDuelNextPlayer continues when a living actor fled (Hexenjagd Home) and adversary pool has threat' => function () {
                $game = new StatesTraitGame();
                [, , $actor, $adversary] = $this->duel($game, true, ['ending_defender_threat' => 2]);
                $actor->Location = Game::LOCATION_PLAYER_HOME;

                $game->stDuelNextPlayer();

                Assert::same(['newRound'], $game->gamestate->transitions, 'flee does not end the duel');
                Assert::same([2], $game->gamestate->activePlayerChanges, 'defender next');
            },

            'stDuelNextPlayer continues when participants are split across city locations' => function () {
                $game = new StatesTraitGame();
                [, , $actor, $adversary] = $this->duel($game, true, ['ending_defender_threat' => 2]);
                $adversary->Location = 'Elsewhere';

                $game->stDuelNextPlayer();

                Assert::same(['newRound'], $game->gamestate->transitions, 'split locations continue');
            },

            'stDuelNextPlayer continues when the actor died but the adversary is still present' => function () {
                $game = new StatesTraitGame();
                [, , $actor, $adversary] = $this->duel($game, true, ['ending_defender_threat' => 2]);
                $actor->Location = 'Locker-1';
                $game->discardOrLockerByCardId[$actor->Id] = true;

                $game->stDuelNextPlayer();

                Assert::same(['newRound'], $game->gamestate->transitions, 'duel continues');
                Assert::same([2], $game->gamestate->activePlayerChanges, 'defender next');
            },

            // WHY: Production fatal — getDuelRoundActor() null after actor→Locker (buildCity
            // omits Locker-*; Resolve Threat leftover / EoR destroy). Must use duel_round.actor_id.
            'stDuelNextPlayer continues when getDuelRoundActor is null but round actor_id remains' => function () {
                $game = new StatesTraitGame();
                $this->duel($game, true, ['ending_defender_threat' => 2]);
                $game->theah->duelActor = null;

                $game->stDuelNextPlayer();

                Assert::same(['newRound'], $game->gamestate->transitions, 'duel continues from actor_id');
                Assert::same([2], $game->gamestate->activePlayerChanges, 'defender next');
            },

            // ---- stDuelEnd --------------------------------------------------------------------------

            'stDuelEnd queues DuelEnd and ActionResolved for the challenging player, then advances' => function () {
                $game = new StatesTraitGame();
                [$c, $t] = $this->duel($game);

                $game->stDuelEnd();

                $end = $game->queued(EventDuelEnd::class);
                Assert::count(1, $end, 'DuelEnd');
                Assert::same([1, $c->Id, 2, $t->Id], [$end[0]->challengingPlayerId, $end[0]->challengerId, $end[0]->defendingPlayerId, $end[0]->defenderId], 'participants');
                $resolved = $game->queued(EventActionResolved::class);
                Assert::same(1, $resolved[0]->playerId, 'challenger controller');
                Assert::same(
                    [EventDuelEnd::class, EventActionResolved::class],
                    array_map(fn($e) => $e::class, $game->theah->queuedEvents),
                    'DuelEnd precedes ActionResolved'
                );
                Assert::same([null], $game->gamestate->transitions, 'bare nextState');
            },

            'stDuelEnd clears every duel-scoped global' => function () {
                $game = new StatesTraitGame();
                $this->duel($game);
                $keys = [
                    Game::CHALLENGE_CANCELLED, Game::DUEL_CURRENT_PLAYER, Game::CHALLENGER_THREAT, Game::DEFENDER_THREAT,
                    Game::DEFENDER_THREAT_IS_LETHAL, Game::CHALLENGE_ACCEPTED, Game::DUEL_CHALLENGER, Game::DUEL_DEFENDER,
                    Game::DUEL_GAMBLED, Game::GAMBLE_TYPE, Game::ROLL_THE_BONES_ACTIVATED, Game::ROLL_THE_BONES_CARD_ID,
                    Game::GAMBLE_REVEAL_COUNT, Game::GAMBLE_REVEAL_EXPLANATIONS, Game::GAMBLE_REVEAL_FROM_BOTTOM,
                    Game::ABNORMAL_FLOW, Game::PENDING_CHALLENGER_THREAT, Game::PENDING_DEFENDER_THREAT,
                    Game::MIRELIS_REVISION_PENDING_THRUST_REDUCTIONS, Game::BORETS_MANEUVER_TECHNIQUE_LOCK,
                    Game::DUEL_PENDING_MANEUVER_CARD, Game::DUEL_MANUEVER_ID, Game::NEXT_COMBAT_CARD,
                ];
                foreach ($keys as $key) {
                    $game->globals->set($key, 1);
                }
                $game->globals->set(Game::IN_DUEL, true);

                // DUEL_ID / DUEL_ROUND / CHALLENGE_STAT are read for the duel row first, then removed.
                $game->stDuelEnd();

                foreach ($keys as $key) {
                    Assert::false($game->globals->has($key), "{$key} cleared");
                }
                foreach ([Game::DUEL_ID, Game::DUEL_ROUND, Game::CHALLENGE_STAT] as $key) {
                    Assert::false($game->globals->has($key), "{$key} cleared");
                }
                Assert::false($game->globals->get(Game::IN_DUEL), 'no longer in a duel');
                Assert::same(1, $game->clearLastKnownCalls, 'last-known participants cleared');
            },

            'stDuelEnd discards every card left in the Dueling Line to its owner' => function () {
                $game = new StatesTraitGame();
                [$c, $t] = $this->duel($game);
                $mine = $game->place(new GenericAttachment('Mine'), Game::LOCATION_DUELING_LINE, 1);
                $theirs = $game->place(new GenericAttachment('Theirs'), Game::LOCATION_DUELING_LINE, 2);
                $game->duelingLineRows = [['id' => $mine->Id], ['id' => $theirs->Id]];

                $game->stDuelEnd();

                $discards = $game->queued(EventCardDiscardedFromHand::class);
                Assert::same(
                    [[1, $mine->Id, 0], [2, $theirs->Id, 0]],
                    array_map(fn($e) => [$e->ownerId, $e->cardId, $e->sourceId], $discards),
                    'owner discards, framework source'
                );
                Assert::count(0, $game->queued(EventCardAddedToHand::class), 'nothing returned to hand');
            },

            'stDuelEnd (Terrell Brandt) returns his own attachments to hand; everything else is discarded' => function () {
                $game = new StatesTraitGame();
                $terrell = $game->place(new _01042(), Game::LOCATION_CITY_DOCKS, 1);
                $foe = $game->place(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $game->globals->set(Game::DUEL_ID, 5);
                $game->duelRow = [
                    'challenging_player_id' => 1, 'challenger_id' => $terrell->Id,
                    'defending_player_id' => 2, 'defender_id' => $foe->Id,
                ];
                $weapon = $game->place(new GenericAttachment('His weapon'), Game::LOCATION_DUELING_LINE, 1);
                $foeWeapon = $game->place(new GenericAttachment('Their weapon'), Game::LOCATION_DUELING_LINE, 2);
                $combatCard = $game->place(new GenericCharacter('Not an attachment'), Game::LOCATION_DUELING_LINE, 1);
                $game->duelingLineRows = [['id' => $weapon->Id], ['id' => $foeWeapon->Id], ['id' => $combatCard->Id]];

                $game->stDuelEnd();

                $returned = $game->queued(EventCardAddedToHand::class);
                Assert::same([$weapon->Id], array_map(fn($e) => $e->cardId, $returned), 'only Terrell attachment returns');
                Assert::same(1, $returned[0]->playerId, 'to Terrell controller');
                $discarded = array_map(fn($e) => $e->cardId, $game->queued(EventCardDiscardedFromHand::class));
                Assert::same([$foeWeapon->Id, $combatCard->Id], $discarded, 'the rest are discarded');
                Assert::contains('Attachments in his dueling line will be returned', $game->notify->messages[0]['message'], 'announced');
            },

            'stDuelEnd (Terrell Brandt as defender) also keeps his attachments' => function () {
                $game = new StatesTraitGame();
                $foe = $game->place(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 1);
                $terrell = $game->place(new _01042(), Game::LOCATION_CITY_DOCKS, 2);
                $game->duelRow = [
                    'challenging_player_id' => 1, 'challenger_id' => $foe->Id,
                    'defending_player_id' => 2, 'defender_id' => $terrell->Id,
                ];
                $game->globals->set(Game::DUEL_ID, 5);
                $weapon = $game->place(new GenericAttachment('His weapon'), Game::LOCATION_DUELING_LINE, 2);
                $game->duelingLineRows = [['id' => $weapon->Id]];

                $game->stDuelEnd();

                Assert::same([$weapon->Id], array_map(fn($e) => $e->cardId, $game->queued(EventCardAddedToHand::class)), 'returned');
            },

            'stDuelEnd discards even Terrell attachments once he has been destroyed' => function () {
                $game = new StatesTraitGame();
                $terrell = $game->place(new _01042(), 'Locker-1', 1);
                $foe = $game->place(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $game->discardOrLockerByCardId[$terrell->Id] = true;
                $game->globals->set(Game::DUEL_ID, 5);
                $game->duelRow = [
                    'challenging_player_id' => 1, 'challenger_id' => $terrell->Id,
                    'defending_player_id' => 2, 'defender_id' => $foe->Id,
                ];
                $weapon = $game->place(new GenericAttachment('His weapon'), Game::LOCATION_DUELING_LINE, 1);
                $game->duelingLineRows = [['id' => $weapon->Id]];

                $game->stDuelEnd();

                Assert::count(0, $game->queued(EventCardAddedToHand::class), 'nothing returned');
                Assert::same([$weapon->Id], array_map(fn($e) => $e->cardId, $game->queued(EventCardDiscardedFromHand::class)), 'discarded');
            },

            'stDuelEnd discards Terrell attachments while he is blanked by Fate\'s Silence' => function () {
                $game = new StatesTraitGame();
                $terrell = $game->place(new _01042(), Game::LOCATION_CITY_DOCKS, 1);
                $terrell->addCondition(Game::FATES_SILENCE_CONDITION);
                $foe = $game->place(new GenericCharacter('Foe'), Game::LOCATION_CITY_DOCKS, 2);
                $game->globals->set(Game::DUEL_ID, 5);
                $game->duelRow = [
                    'challenging_player_id' => 1, 'challenger_id' => $terrell->Id,
                    'defending_player_id' => 2, 'defender_id' => $foe->Id,
                ];
                $weapon = $game->place(new GenericAttachment('His weapon'), Game::LOCATION_DUELING_LINE, 1);
                $game->duelingLineRows = [['id' => $weapon->Id]];

                $game->stDuelEnd();

                Assert::count(0, $game->queued(EventCardAddedToHand::class), 'nothing returned when blanked');
                Assert::same([$weapon->Id], array_map(fn($e) => $e->cardId, $game->queued(EventCardDiscardedFromHand::class)), 'discarded when blanked');
            },

            // WHY: Challenge Technique Used must not stick across duels (Sabre +1 Thrust report).
            // stDuelEnd safety-net clears ResetOnDuelEnd Techniques on participants + attachments
            // even before EventDuelEnd is drained.
            'stDuelEnd reopens a Used Sabre +1 Thrust Technique for the next challenge' => function () {
                $game = new StatesTraitGame();
                [$c, $t] = $this->duel($game);
                $sabre = $game->place(new _04054(), Game::LOCATION_CITY_DOCKS, 1);
                $sabre->AttachedToId = $c->Id;
                $c->Attachments[] = $sabre->Id;
                $technique = $sabre->getTechniques()[0];
                $technique->Used = true;

                $game->stDuelEnd();

                Assert::true($technique->isAvailable(), 'Sabre thrust available again');
            },

            // ---- stFromCard ---------------------------------------------------------------------------

            'stFromCard hands the transition source, state name and internal id to the card' => function () {
                $game = new StatesTraitGame();
                $probe = new class extends GenericCharacter {
                    /** @var list<array> */
                    public array $calls = [];

                    public function stateFromCard(Game $game, int $state, string $stateName, string $internalId): void
                    {
                        $this->calls[] = [$state, $stateName, $internalId];
                    }
                };
                $game->place($probe, Game::LOCATION_CITY_DOCKS, 1);
                $game->gamestate->currentMainStateId = 4321;
                $game->gamestate->currentMainStateName = 'someState';
                $game->globals->set(Game::TRANSITION_SOURCE_ID, $probe->Id);
                $game->globals->set(Game::TRANSITION_INTERNAL_ID, 'abc');

                $game->stFromCard();

                Assert::same([[4321, 'someState', 'abc']], $probe->calls, 'delegated once');
                Assert::same(1, $game->theah->buildCityCalls, 'city rebuilt first');
            },

            'stFromCard defaults the internal id to an empty string' => function () {
                $game = new StatesTraitGame();
                $probe = new class extends GenericCharacter {
                    public ?string $seen = null;

                    public function stateFromCard(Game $game, int $state, string $stateName, string $internalId): void
                    {
                        $this->seen = $internalId;
                    }
                };
                $game->place($probe, Game::LOCATION_CITY_DOCKS, 1);
                $game->globals->set(Game::TRANSITION_SOURCE_ID, $probe->Id);

                $game->stFromCard();

                Assert::same('', $probe->seen, 'empty internal id');
            },
        ];
    }
}
