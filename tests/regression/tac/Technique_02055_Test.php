<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01010;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01036;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01050;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01101;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\_04013;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\_03064;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\_02041;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\_02043;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\_02055;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\_02056;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\techniques\Technique_02055;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentEquipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardAddedToFactionDeck;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardRemovedFromPlay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTechniqueActivated;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Technique_02055_Test extends TestCase
{
    public function name(): string
    {
        return 'Technique_02055';
    }

    /**
     * @return array{0:_02055,1:Technique_02055,2:_01010,3:_02056}
     */
    private function scene(TestWorld $world, bool $attach = true): array
    {
        $actor = $world->placeCharacter(new _01010(), Game::LOCATION_CITY_DOCKS, 1);
        $dame = $world->placeCard(new _02055(), Game::LOCATION_CITY_DOCKS, 1);
        $gauche = $world->placeCard(new _02056(), Game::LOCATION_CITY_DOCKS, 1);
        if ($attach) {
            $dame->AttachedToId = $actor->Id;
            $actor->addAttachment($world->theah, $dame);
            $gauche->AttachedToId = $actor->Id;
            $actor->addAttachment($world->theah, $gauche);
        }
        $adversary = $world->placeCharacter(new GenericCharacter('Adversary'), Game::LOCATION_CITY_DOCKS, 2);
        $world->theah->duelActor = $actor;
        $world->theah->duelOpponent = $adversary;
        $world->game->globals->set(Game::IN_DUEL, true);
        /** @var Technique_02055 $technique */
        $technique = $dame->getTechniques()[0];
        return [$dame, $technique, $actor, $gauche];
    }

    public function tests(): array
    {
        return [
            'state constants' => function () {
                Assert::same(52102055, States::DUEL_CHOOSE_TECHNIQUE_02055, 'duel');
                Assert::same(45502055, States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_02055, 'challenge');
            },

            // WHY: Copy ignores the source technique's own availability. It refuses Dame
            // itself (by class, not just this instance) and anything already a temporary copy.
            // Challenge TechniqueAvailable has IN_DUEL=false — old hard gate hid Dame entirely
            // (05GaryFlipped / 04001 shape). Challenge uses performer host; duel still needs
            // actor==host + something copyable.
            'available on challenge and in duel when the host has some other technique' => function () {
                $world = new TestWorld();
                [$dame, $technique, $actor] = $this->scene($world);
                Assert::true($technique->isAvailableToPlayer(1, $world->theah), 'duel available');

                $world->game->globals->set(Game::IN_DUEL, false);
                Assert::true($technique->isAvailableToPlayer(1, $world->theah), 'challenge');
                $world->game->globals->set(Game::IN_DUEL, true);

                Assert::false($technique->isAvailableToPlayer(2, $world->theah), 'not the actor controller');

                $dame->AttachedToId = 0;
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'not attached');
                $dame->AttachedToId = $actor->Id;

                $world->theah->duelActor = $world->placeCharacter(new GenericCharacter('Other'), Game::LOCATION_CITY_DOCKS, 1);
                Assert::false($technique->isAvailableToPlayer(1, $world->theah), 'not the duel actor');
                $world->theah->duelActor = $actor;

                $onlyDame = new TestWorld();
                $host = $onlyDame->placeCharacter(new GenericCharacter('Plain'), Game::LOCATION_CITY_DOCKS, 1);
                $bare = $onlyDame->placeCard(new _02055(), Game::LOCATION_CITY_DOCKS, 1);
                $bare->AttachedToId = $host->Id;
                $host->addAttachment($onlyDame->theah, $bare);
                $onlyDame->theah->duelActor = $host;
                $onlyDame->game->globals->set(Game::IN_DUEL, true);
                Assert::false($bare->getTechniques()[0]->isAvailableToPlayer(1, $onlyDame->theah), 'nothing to copy');
            },

            'args list actor and attachment techniques, skipping Dame and temporary copies' => function () {
                $world = new TestWorld();
                [, $technique, $actor, $gauche] = $this->scene($world);
                $temp = clone $actor->getTechniques()[0];
                $temp->IsTemporaryCopy = true;
                $temp->Id = $actor->Id . '_temp';
                $actor->addTechnique($temp, $world->game, false);
                $world->game->activePlayerId = 2;

                $args = $technique->getArgsFromTechnique($world->game, States::DUEL_CHOOSE_TECHNIQUE_02055, 'duelChooseTechnique_02055');
                $ids = array_column($args['techniques'], 'id');
                Assert::same([
                    $actor->getTechniques()[0]->Id,
                    $gauche->getTechniques()[0]->Id,
                ], $ids, 'Sarafina and Main Gauche');

                // WHY: Challenge args filter out duel-only / Parry-Riposte-only techniques
                // (Main Gauche 02056 is Parry/Riposte-only), keeping Sarafina (01010).
                $world->game->globals->set(Game::IN_DUEL, false);
                $challengeArgs = $technique->getArgsFromTechnique(
                    $world->game,
                    States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_02055,
                    'highDramaChallengeActionResolveTechnique_02055'
                );
                Assert::same([$actor->getTechniques()[0]->Id], array_column($challengeArgs['techniques'], 'id'), 'challenge list filters Main Gauche');
            },

            'challenge filtering excludes R/P/T-cost, end-of-round, and Parry/Riposte techniques, and includes 02043b (with Flourish), 03064, 04013' => function () {
                // Host with only R/P/T-cost attachments (01050 -1 Thrust, 01101 -1 Parry) -> Dame unavailable on Challenge, available in Duel
                $world = new TestWorld();
                $host = $world->placeCharacter(new GenericCharacter('Host'), Game::LOCATION_CITY_DOCKS, 1);
                $dame = $world->placeCard(new _02055(), Game::LOCATION_CITY_DOCKS, 1);
                $dame->AttachedToId = $host->Id;
                $host->addAttachment($world->theah, $dame);
                $att01050 = $world->placeCard(new _01050(), Game::LOCATION_CITY_DOCKS, 1);
                $att01050->AttachedToId = $host->Id;
                $host->addAttachment($world->theah, $att01050);
                $gallegos = $world->placeCard(new _01101(), Game::LOCATION_CITY_DOCKS, 1);
                $gallegos->AttachedToId = $host->Id;
                $host->addAttachment($world->theah, $gallegos);
                $world->theah->duelActor = $host;
                /** @var Technique_02055 $dameTech */
                $dameTech = $dame->getTechniques()[0];

                $world->game->globals->set(Game::IN_DUEL, false);
                Assert::false($dameTech->isAvailableToPlayer(1, $world->theah), '01050 (-1 Thrust cost) and 01101 (-1 Parry cost) excluded on Challenge');
                $world->game->globals->set(Game::IN_DUEL, true);
                Assert::true($dameTech->isAvailableToPlayer(1, $world->theah), 'still copyable in Duel');

                // End-of-round (01036) excluded on Challenge
                $world2 = new TestWorld();
                $host2 = $world2->placeCharacter(new _01036(), Game::LOCATION_CITY_DOCKS, 1);
                $dame2 = $world2->placeCard(new _02055(), Game::LOCATION_CITY_DOCKS, 1);
                $dame2->AttachedToId = $host2->Id;
                $host2->addAttachment($world2->theah, $dame2);
                $world2->game->globals->set(Game::IN_DUEL, false);
                Assert::false($dame2->getTechniques()[0]->isAvailableToPlayer(1, $world2->theah), '01036 end-of-round excluded on Challenge');

                // Miyato & Ota (02043): 02043a excluded on Challenge; 02043b included ONLY when Flourish is in discard
                $world3 = new TestWorld();
                $twins = $world3->placeCharacter(new _02043(), Game::LOCATION_CITY_DOCKS, 1);
                $dame3 = $world3->placeCard(new _02055(), Game::LOCATION_CITY_DOCKS, 1);
                $dame3->AttachedToId = $twins->Id;
                $twins->addAttachment($world3->theah, $dame3);
                $world3->game->globals->set(Game::IN_DUEL, false);
                Assert::false($dame3->getTechniques()[0]->isAvailableToPlayer(1, $world3->theah), '02043a excluded and 02043b hidden with no Flourish in discard');

                $world3->placeCard(new _02041(), $world3->game->getPlayerDiscardDeckName(1), 1);
                Assert::true($dame3->getTechniques()[0]->isAvailableToPlayer(1, $world3->theah), '02043b available on Challenge when Flourish in discard');
                $args3 = $dame3->getTechniques()[0]->getArgsFromTechnique(
                    $world3->game,
                    States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_02055,
                    'highDramaChallengeActionResolveTechnique_02055'
                );
                Assert::same([$twins->getTechniques()[1]->Id], array_column($args3['techniques'], 'id'), 'only 02043b listed, not 02043a');

                // Tomas (04013) + Harpoon (03064) are both included on Challenge
                $world4 = new TestWorld();
                $tomas = $world4->placeCharacter(new _04013(), Game::LOCATION_CITY_DOCKS, 1);
                $dame4 = $world4->placeCard(new _02055(), Game::LOCATION_CITY_DOCKS, 1);
                $dame4->AttachedToId = $tomas->Id;
                $tomas->addAttachment($world4->theah, $dame4);
                $harpoon = $world4->placeCard(new _03064(), Game::LOCATION_CITY_DOCKS, 1);
                $harpoon->AttachedToId = $tomas->Id;
                $tomas->addAttachment($world4->theah, $harpoon);
                $world4->game->globals->set(Game::IN_DUEL, false);
                $args4 = $dame4->getTechniques()[0]->getArgsFromTechnique(
                    $world4->game,
                    States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_02055,
                    'highDramaChallengeActionResolveTechnique_02055'
                );
                Assert::same(
                    [$tomas->getTechniques()[0]->Id, $harpoon->getTechniques()[0]->Id],
                    array_column($args4['techniques'], 'id'),
                    '04013 and 03064 both copyable on Challenge'
                );
            },

            // WHY: Faction decks are omitted from buildCity, so a sunk Dame never sees DuelEnd.
            // Used is cleared in memory before the sink, and only while a host exists.
            // Activate records the Dame as ownerId even though the copy lives on the actor.
            // The sink player is OwnerId; unequip uses ControllerId.
            'copying a technique sinks Dame on the bottom of the faction deck' => function () {
                $world = new TestWorld();
                [$dame, $technique, $actor] = $this->scene($world);
                $dame->OwnerId = 1;
                $dame->ControllerId = 2;
                $technique->Used = true;
                $source = $actor->getTechniques()[0];

                $technique->actFromTechniqueWithIds(
                    $world->game,
                    States::DUEL_CHOOSE_TECHNIQUE_02055,
                    'duelChooseTechnique_02055',
                    [$source->Id]
                );

                $copyId = $actor->Id . '_copy_' . $source->ClassId;
                $copy = $actor->getTechniqueById($copyId);
                Assert::true($copy !== null, 'copied onto the actor');
                Assert::true($copy->IsTemporaryCopy, 'temporary');
                Assert::same($actor->Id, $copy->OwnerId, 'copy owner');
                Assert::false($technique->Used, 'cleared before sink');
                Assert::same($copyId, $world->game->globals->get(Game::CHOSEN_TECHNIQUE), 'chosen');
                Assert::false($world->game->globals->get(Game::CHOSEN_TECHNIQUE_IS_MAIN), 'not main');
                Assert::same($copyId, $world->game->globals->get(Game::TRANSITION_INTERNAL_ID), 'internal');

                $activated = $world->theah->queuedOfType(EventTechniqueActivated::class);
                $resolve = $world->theah->queuedOfType(EventResolveTechnique::class);
                $values = $world->theah->queuedOfType(EventDuelCalculateTechniqueValues::class);
                Assert::true($activated[0]->copied, 'marked copied');
                Assert::same($dame->Id, $activated[0]->ownerId, 'activated owner is Dame');
                Assert::same($copyId, $activated[0]->techniqueId, 'copy id');
                Assert::same($actor->ControllerId, $resolve[0]->playerId, 'actor controller');
                Assert::same($actor->Id, $resolve[0]->actorId, 'actor');
                Assert::same($world->theah->duelOpponent->Id, $resolve[0]->adversaryId, 'adversary');
                Assert::same($copyId, $values[0]->techniqueId, 'values use the copy');

                $unequip = $world->theah->queuedOfType(EventAttachmentUnequipped::class);
                $removed = $world->theah->queuedOfType(EventCardRemovedFromPlay::class);
                $sink = $world->theah->queuedOfType(EventCardAddedToFactionDeck::class);
                Assert::same(2, $unequip[0]->playerId, 'unequip uses controller');
                Assert::same($actor->Id, $unequip[0]->characterId, 'host');
                Assert::same($dame->Id, $unequip[0]->attachmentId, 'dame');
                Assert::same($dame->Location, $removed[0]->toLocation, 'removed from current location');
                Assert::same(1, $sink[0]->playerId, 'sink uses owner');
                Assert::false($sink[0]->onTop, 'bottom of the deck');
                Assert::same(['cardChosen'], $world->game->gamestate->transitions, 'named transition');
            },

            // WHY: The chooser filters copyable techniques. Confirm clones whatever id it is given,
            // including Dame's own technique.
            'confirm does not re-check that the chosen technique is copyable' => function () {
                $world = new TestWorld();
                [$dame, $technique, $actor] = $this->scene($world);
                $technique->actFromTechniqueWithIds(
                    $world->game,
                    States::DUEL_CHOOSE_TECHNIQUE_02055,
                    'duelChooseTechnique_02055',
                    [$technique->Id]
                );
                $copy = $actor->getTechniqueById($actor->Id . '_copy_Technique_02055');
                Assert::true($copy !== null, 'Dame copied herself');
                Assert::same($dame->Id, $world->theah->queuedOfType(EventCardAddedToFactionDeck::class)[0]->cardId, 'still sinks');
            },

            'an unattached Dame still copies, and does not clear Used or sink' => function () {
                $world = new TestWorld();
                [, $technique, $actor] = $this->scene($world, false);
                $technique->Used = true;
                $source = $actor->getTechniques()[0];
                $technique->actFromTechniqueWithIds(
                    $world->game,
                    States::DUEL_CHOOSE_TECHNIQUE_02055,
                    'duelChooseTechnique_02055',
                    [$source->Id]
                );
                Assert::true($technique->Used, 'Used stays');
                Assert::true($actor->getTechniqueById($actor->Id . '_copy_' . $source->ClassId) !== null, 'copied');
                Assert::count(0, $world->theah->queuedOfType(EventCardAddedToFactionDeck::class), 'no sink');
                Assert::same(['cardChosen'], $world->game->gamestate->transitions, 'still leaves');
            },

            // WHY: isAvailable() is checked before isAvailableToPlayer, so a Used Dame that
            // was sunk and redrawn would never heal there. Re-equip clears Used directly.
            'equipping a used Dame clears Used' => function () {
                $world = new TestWorld();
                [$dame, $technique] = $this->scene($world);
                $technique->Used = true;
                $dame->IsUpdated = false;
                $event = new EventAttachmentEquipped();
                $event->attachmentId = $dame->Id;
                $event->theah = $world->theah;
                $technique->handleEvent($event);
                Assert::false($technique->Used, 'healed');
                Assert::true($dame->IsUpdated, 'persisted');

                $technique->Used = true;
                $dame->IsUpdated = false;
                $event->attachmentId = 999;
                $technique->handleEvent($event);
                Assert::true($technique->Used, 'other attachment');
                Assert::false($dame->IsUpdated, 'untouched');
            },

            'duel resolve opens the copy chooser for the controller' => function () {
                $world = new TestWorld();
                [$dame, $technique] = $this->scene($world);
                $event = new EventResolveTechnique();
                $event->techniqueId = $technique->Id;
                $event->inDuel = true;
                $event->theah = $world->theah;
                $technique->handleEvent($event);
                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::same('02055', $transitions[0]->transition, 'name');
                Assert::same($dame->ControllerId, $transitions[0]->playerId, 'controller');
                Assert::same($dame->Id, $transitions[0]->sourceId, 'source');
                Assert::same($technique->Id, $transitions[0]->internalId, 'technique');
            },

            // WHY: Challenge Resolve is before Accept. Copy/sink must wait for Accept
            // (rulebook + 02026 / 04001 shape). Refuse must not prompt.
            'challenge resolve before Accept does not open the copy chooser' => function () {
                $world = new TestWorld();
                [, $technique] = $this->scene($world);
                $event = new EventResolveTechnique();
                $event->techniqueId = $technique->Id;
                $event->inDuel = false;
                $event->theah = $world->theah;
                $technique->handleEvent($event);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'deferred');
            },

            'challenge GenerateThreat after Accept opens the copy chooser' => function () {
                $world = new TestWorld();
                [$dame, $technique] = $this->scene($world);
                $world->game->globals->set(Game::CHALLENGE_ACCEPTED, true);
                $event = new EventGenerateChallengeThreat();
                $event->techniqueId = $technique->Id;
                $event->preview = false;
                $event->theah = $world->theah;
                $technique->handleEvent($event);
                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::same('02055', $transitions[0]->transition, 'name');
                Assert::same($dame->Id, $transitions[0]->sourceId, 'source');
            },

            'challenge GenerateThreat on Refuse or preview does not open the chooser' => function () {
                $world = new TestWorld();
                [, $technique] = $this->scene($world);

                $world->game->globals->set(Game::CHALLENGE_ACCEPTED, false);
                $refuse = new EventGenerateChallengeThreat();
                $refuse->techniqueId = $technique->Id;
                $refuse->preview = false;
                $refuse->theah = $world->theah;
                $technique->handleEvent($refuse);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'refuse');

                $world->game->globals->set(Game::CHALLENGE_ACCEPTED, true);
                $preview = new EventGenerateChallengeThreat();
                $preview->techniqueId = $technique->Id;
                $preview->preview = true;
                $preview->theah = $world->theah;
                $technique->handleEvent($preview);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'preview');
            },

            // WHY: Post-Accept pick replaces CHOSEN_TECHNIQUE and re-queues effects-only
            // GenerateChallengeThreat for the copy (Katain shape) so +Thrust lands without
            // double-counting Combat. No DuelCalculate on the challenge path.
            'challenge copy replaces chosen technique and reseeds threat without duel calculate' => function () {
                $world = new TestWorld();
                [$dame, $technique, $actor] = $this->scene($world);
                $world->game->globals->set(Game::IN_DUEL, false);
                $world->game->globals->set(Game::CHOSEN_TARGET, $world->theah->duelOpponent->Id);
                $world->game->globals->set(Game::CHALLENGER_THREAT, 3);
                $world->game->globals->set(Game::DEFENDER_THREAT, 3);
                $world->game->globals->set(Game::CHALLENGE_STAT, Game::STAT_COMBAT);
                $dame->OwnerId = 1;
                $dame->ControllerId = 1;
                $source = $actor->getTechniques()[0];

                $technique->actFromTechniqueWithIds(
                    $world->game,
                    States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_02055,
                    'highDramaChallengeActionResolveTechnique_02055',
                    [$source->Id]
                );

                $copyId = $actor->Id . '_copy_' . $source->ClassId;
                Assert::true($actor->getTechniqueById($copyId) !== null, 'copied onto host');
                Assert::same($copyId, $world->game->globals->get(Game::CHOSEN_TECHNIQUE), 'chosen is copy');
                Assert::false($world->game->globals->get(Game::CHOSEN_TECHNIQUE_IS_MAIN), 'not main');

                $resolve = $world->theah->queuedOfType(EventResolveTechnique::class);
                Assert::false($resolve[0]->inDuel, 'challenge resolve');
                Assert::same($world->theah->duelOpponent->Id, $resolve[0]->adversaryId, 'CHOSEN_TARGET');
                Assert::count(0, $world->theah->queuedOfType(EventDuelCalculateTechniqueValues::class), 'no duel calc');

                $threat = $world->theah->queuedOfType(EventGenerateChallengeThreat::class);
                Assert::count(1, $threat, 'reseed');
                Assert::same($copyId, $threat[0]->techniqueId, 'copy id');
                Assert::true($threat[0]->skipBaseStatThreat, 'effects only');
                Assert::same(3, $threat[0]->actorThreat, 'seeded challenger');
                Assert::same(3, $threat[0]->adversaryThreat, 'seeded defender');

                Assert::same($dame->Id, $world->theah->queuedOfType(EventCardAddedToFactionDeck::class)[0]->cardId, 'sinks');
                Assert::same([null], $world->game->gamestate->transitions, 'bare next state');
            },
        ];
    }
}
