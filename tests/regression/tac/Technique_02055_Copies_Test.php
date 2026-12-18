<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\techniques\Technique;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques\Technique_01013;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques\Technique_01036;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques\Technique_01039;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques\Technique_01063Swap;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques\Technique_01066;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\techniques\Technique_01093;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\techniques\Technique_04031;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\techniques\Technique_04cd29;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\techniques\Technique_04033;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\techniques\Technique_04013;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\techniques\Technique_04021a;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques\Technique_05Bogeyman;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques\Technique_05Clap;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques\Technique_05Pocketknife;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\techniques\Technique_05Robin;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\techniques\Technique_03002;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\techniques\Technique_03018;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\techniques\Technique_03064;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\_02041;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\techniques\Technique_02006;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\techniques\Technique_02011;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\techniques\Technique_02023;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\techniques\Technique_02043a;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\techniques\Technique_02043b;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventAttachmentUnequipped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterBeingWounded;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengerSwapped;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateTechniqueValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventThreatModified;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

/**
 * WHY: Dame of Swords re-queues the copied technique's events with inDuel=false on an accepted
 * Challenge (Resolve, then GenerateChallengeThreat with skipBaseStatThreat). These suites pin
 * what a copy does on that path, plus the printed conditions that copies must still check.
 */
class Technique_02055_Copies_Test extends TestCase
{
    public function name(): string
    {
        return 'Technique_02055_Copies';
    }

    /** @return array{0:TestWorld,1:Character,2:Character} */
    private function world(): array
    {
        $world = new TestWorld();
        $host = $world->placeCharacter(new GenericCharacter('Host'), Game::LOCATION_CITY_DOCKS, 1);
        $adversary = $world->placeCharacter(new GenericCharacter('Adversary'), Game::LOCATION_CITY_DOCKS, 2);
        $world->theah->duelActor = $host;
        $world->theah->duelOpponent = $adversary;
        return [$world, $host, $adversary];
    }

    /** Same identity fields Dame of Swords sets when it copies a technique. */
    private function copyOf(Character $host, Technique $template): Technique
    {
        $template->setOwnerId($host->Id);
        $template->Id = $host->Id . '_copy_' . $template->ClassId;
        $template->IsTemporaryCopy = true;
        return $template;
    }

    private function resolve(TestWorld $world, Technique $technique, bool $inDuel, int $adversaryId): void
    {
        $world->game->globals->set(Game::IN_DUEL, $inDuel);
        $event = new EventResolveTechnique();
        $event->techniqueId = $technique->Id;
        $event->playerId = 1;
        $event->actorId = $technique->OwnerId;
        $event->adversaryId = $adversaryId;
        $event->inDuel = $inDuel;
        $event->theah = $world->theah;
        $technique->handleEvent($event);
    }

    private function threat(TestWorld $world, Technique $technique, int $actorId, int $adversaryId, bool $accepted, int $adversaryThreat = 3, bool $preview = false): EventGenerateChallengeThreat
    {
        $world->game->globals->set(Game::IN_DUEL, false);
        $world->game->globals->set(Game::CHALLENGE_ACCEPTED, $accepted);
        $event = new EventGenerateChallengeThreat();
        $event->techniqueId = $technique->Id;
        $event->actorId = $actorId;
        $event->adversaryId = $adversaryId;
        $event->actorThreat = 0;
        $event->adversaryThreat = $adversaryThreat;
        $event->preview = $preview;
        $event->theah = $world->theah;
        $technique->handleEvent($event);
        return $event;
    }

    private function calc(TestWorld $world, Technique $technique): EventDuelCalculateTechniqueValues
    {
        $world->game->globals->set(Game::IN_DUEL, true);
        $event = new EventDuelCalculateTechniqueValues();
        $event->techniqueId = $technique->Id;
        $event->actorId = $technique->OwnerId;
        $event->theah = $world->theah;
        $technique->handleEvent($event);
        return $event;
    }

    public function tests(): array
    {
        return [
            // WHY: Duel-only Resolve transitions must not fire for a Challenge copy. Those hubs
            // only exist in the duel, so queuing them crashes BGA with an impossible transition.
            'challenge copies of duel-only Resolve techniques queue no transition' => function () {
                $templates = [
                    Technique_01013::class,
                    Technique_01036::class,
                    Technique_01093::class,
                    Technique_02006::class,
                    Technique_02011::class,
                    Technique_02043a::class,
                    Technique_02043b::class,
                    Technique_03064::class,
                    Technique_05Bogeyman::class,
                    Technique_01063Swap::class,
                ];
                foreach ($templates as $class) {
                    [$world, $host, $adversary] = $this->world();
                    $copy = $this->copyOf($host, new $class());
                    $this->resolve($world, $copy, false, $adversary->Id);
                    Assert::count(0, $world->theah->queuedOfType(EventTransition::class), $class);
                }
            },

            // WHY: The same copies still open their pickers in a duel, so the gate only removes
            // the Challenge path.
            'duel copies of the same Resolve techniques still open their picker' => function () {
                // WHY: 01093's picker also needs a card in the adversary's hand, so it is not used here.
                foreach ([Technique_01013::class, Technique_01063Swap::class] as $class) {
                    [$world, $host, $adversary] = $this->world();
                    $copy = $this->copyOf($host, new $class());
                    $this->resolve($world, $copy, true, $adversary->Id);
                    Assert::count(1, $world->theah->queuedOfType(EventTransition::class), $class);
                }
            },

            // WHY: 01039 used getDuelOpponentId(), which has no duel on a Challenge. The Resolve event
            // carries the chosen adversary, so the wound must target it.
            'challenge copy of Mercenary wound uses the event adversary' => function () {
                [$world, $host, $adversary] = $this->world();
                $world->placeCharacter(new GenericCharacter('Merc', ['Mercenary']), Game::LOCATION_CITY_DOCKS, 1);
                $adversary->Engaged = true;
                $copy = $this->copyOf($host, new Technique_01039());
                $this->resolve($world, $copy, false, $adversary->Id);

                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'wound queued');
                Assert::same($adversary->Id, $wounds[0]->characterId, 'wounds the chosen adversary');
            },

            // WHY: 01093 is duel-only, but a copy on a Challenge must not read the duel opponent.
            // Calling getDuelRoundOpponent() on a Challenge throws, so this checks the gate covers the
            // Resolve handler as a whole.
            'challenge copy of 01093 does not discard or read the duel opponent' => function () {
                [$world, $host, $adversary] = $this->world();
                $world->theah->duelOpponent = null;
                $copy = $this->copyOf($host, new Technique_01093());
                $this->resolve($world, $copy, false, $adversary->Id);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), 'no discard picker');
            },

            // WHY (P2): Clap's self-wound is its cost (left of the •). A copy takes only the effect,
            // so the host is never wounded. The adversary wound waits for Accept.
            'copy of Clap wounds the adversary on accepted threat, never the host' => function () {
                [$world, $host, $adversary] = $this->world();
                $copy = $this->copyOf($host, new Technique_05Clap());

                $this->resolve($world, $copy, false, $adversary->Id);
                Assert::count(0, $world->theah->queuedOfType(EventCharacterBeingWounded::class), 'no cost wound on resolve');

                $this->threat($world, $copy, $host->Id, $adversary->Id, false);
                Assert::count(0, $world->theah->queuedOfType(EventCharacterBeingWounded::class), 'refuse: no wound');

                $this->threat($world, $copy, $host->Id, $adversary->Id, true);
                $wounds = $world->theah->queuedOfType(EventCharacterBeingWounded::class);
                Assert::count(1, $wounds, 'accepted: adversary wound');
                Assert::same($adversary->Id, $wounds[0]->characterId, 'adversary');
                Assert::true($wounds[0]->characterId !== $host->Id, 'never the host');
            },

            // WHY (P2): Pocketknife's unequip is the attachment's own effect. A copy sits on the
            // character, and Dame sinks herself, so the copy must not unequip the character.
            'copy of Pocketknife does not unequip the host' => function () {
                [$world, $host, $adversary] = $this->world();
                $copy = $this->copyOf($host, new Technique_05Pocketknife());
                $this->resolve($world, $copy, true, $adversary->Id);
                Assert::count(0, $world->theah->queuedOfType(EventAttachmentUnequipped::class), 'no unequip');
            },

            // WHY: Thrust-only threat copies. 01013 takes its only useful choice (Thrust) on a
            // Challenge. Robin is unconditional. Bogeyman's wounded clause is a cost, so copies skip it.
            'copies of plain Thrust techniques add threat on a challenge' => function () {
                foreach ([Technique_01013::class, Technique_05Robin::class, Technique_05Bogeyman::class] as $class) {
                    [$world, $host, $adversary] = $this->world();
                    $copy = $this->copyOf($host, new $class());
                    $event = $this->threat($world, $copy, $host->Id, $adversary->Id, false, 3);
                    Assert::same(4, $event->adversaryThreat, $class);
                }
            },

            // WHY: "+2 Thrust if Adversary is only Enemy at Location" is an effect condition. Copies
            // skip isAvailableToPlayer, so the check must live with the effect.
            'copy of 01066 adds Thrust only while the adversary is the only enemy at the location' => function () {
                [$world, $host, $adversary] = $this->world();
                $copy = $this->copyOf($host, new Technique_01066());
                Assert::same(5, $this->threat($world, $copy, $host->Id, $adversary->Id, false, 3)->adversaryThreat, 'only enemy');

                $world->placeCharacter(new GenericCharacter('Extra'), Game::LOCATION_CITY_DOCKS, 2);
                Assert::same(3, $this->threat($world, $copy, $host->Id, $adversary->Id, false, 3)->adversaryThreat, 'second enemy');

                [$world2, $host2, $adversary2] = $this->world();
                $copy2 = $this->copyOf($host2, new Technique_01066());
                $calc = $this->calc($world2, $copy2);
                Assert::same(2, $calc->thrust, 'duel Calculate applies the same condition (only enemy)');

                $world2->placeCharacter(new GenericCharacter('Extra'), Game::LOCATION_CITY_DOCKS, 2);
                $calc2 = $this->calc($world2, $copy2);
                Assert::same(0, $calc2->thrust, 'duel Calculate: second enemy at location adds nothing');
            },

            // WHY: "Thug or Mercenary" and "Sorcerer" are effect conditions checked on the effect.
            'copies of 02023 and 03018 add threat only against the matching trait' => function () {
                [$world, $host, $adversary] = $this->world();
                $copy = $this->copyOf($host, new Technique_02023());
                Assert::same(3, $this->threat($world, $copy, $host->Id, $adversary->Id, false, 3)->adversaryThreat, 'no trait');

                $thug = $world->placeCharacter(new GenericCharacter('Thug', ['Thug']), Game::LOCATION_CITY_DOCKS, 2);
                Assert::same(4, $this->threat($world, $copy, $host->Id, $thug->Id, false, 3)->adversaryThreat, 'thug');

                [$world2, $host2, $adversary2] = $this->world();
                $sorc = $world2->placeCharacter(new GenericCharacter('Sorc', ['Sorcerer']), Game::LOCATION_CITY_DOCKS, 2);
                $copy2 = $this->copyOf($host2, new Technique_03018());
                Assert::same(3, $this->threat($world2, $copy2, $host2->Id, $adversary2->Id, false, 3)->adversaryThreat, 'not a sorcerer');
                Assert::same(4, $this->threat($world2, $copy2, $host2->Id, $sorc->Id, false, 3)->adversaryThreat, 'sorcerer');
            },

            // WHY: "If the adversary is wounded, Gain Lethal" only grants Lethal when the adversary is wounded,
            // and only on an accepted Challenge.
            'copy of 03002 grants Lethal only on accept, when the adversary is wounded' => function () {
                [$world, $host, $adversary] = $this->world();
                $copy = $this->copyOf($host, new Technique_03002());

                $adversary->Wounds = 0;
                $this->threat($world, $copy, $host->Id, $adversary->Id, true);
                Assert::count(0, $world->theah->queuedOfType(EventThreatModified::class), 'unwounded');

                $adversary->Wounds = 1;
                $this->threat($world, $copy, $host->Id, $adversary->Id, false);
                Assert::count(0, $world->theah->queuedOfType(EventThreatModified::class), 'refuse');

                $this->threat($world, $copy, $host->Id, $adversary->Id, true);
                Assert::count(1, $world->theah->queuedOfType(EventThreatModified::class), 'accept and wounded');
            },

            // WHY: Engaged-only Lethal (04031) is an effect, so it waits for Accept.
            'copy of 04031 grants Lethal only on accept while the owner is Engaged' => function () {
                [$world, $host, $adversary] = $this->world();
                $copy = $this->copyOf($host, new Technique_04031());

                $host->Engaged = false;
                $this->threat($world, $copy, $host->Id, $adversary->Id, true);
                Assert::count(0, $world->theah->queuedOfType(EventThreatModified::class), 'not engaged');

                $host->Engaged = true;
                $this->threat($world, $copy, $host->Id, $adversary->Id, false);
                Assert::count(0, $world->theah->queuedOfType(EventThreatModified::class), 'refuse');

                $this->threat($world, $copy, $host->Id, $adversary->Id, true);
                Assert::count(1, $world->theah->queuedOfType(EventThreatModified::class), 'engaged and accepted');
            },

            // WHY: "If the adversary has lower Finesse" wounds the adversary, which is an effect that waits for Accept.
            'copy of 04cd29 wounds the adversary on accept only when it has lower Finesse' => function () {
                [$world, $host, $adversary] = $this->world();
                $host->ModifiedFinesse = 3;
                $adversary->ModifiedFinesse = 1;
                $copy = $this->copyOf($host, new Technique_04cd29());

                $this->threat($world, $copy, $host->Id, $adversary->Id, false);
                Assert::count(0, $world->theah->queuedOfType(EventCharacterBeingWounded::class), 'refuse');

                $this->threat($world, $copy, $host->Id, $adversary->Id, true);
                Assert::count(1, $world->theah->queuedOfType(EventCharacterBeingWounded::class), 'accept, lower finesse');

                $adversary->ModifiedFinesse = 5;
                $this->threat($world, $copy, $host->Id, $adversary->Id, true);
                Assert::count(1, $world->theah->queuedOfType(EventCharacterBeingWounded::class), 'higher finesse adds nothing');
            },

            // WHY: 01063 Swap must never redirect the challenger from a copy. The clone inherits the
            // original's swapId, which is only set by the direct Challenge picker.
            'copy of 01063 Swap never swaps the challenger on threat' => function () {
                [$world, $host, $adversary] = $this->world();
                $copy = $this->copyOf($host, new Technique_01063Swap());
                $this->threat($world, $copy, $host->Id, $adversary->Id, true);
                Assert::count(0, $world->theah->queuedOfType(EventChallengerSwapped::class), 'no swap');
            },

            // WHY: 04021a is duel-only and must stay silent on a Challenge copy;
            // 04013 copy skips destroy-attachment cost on Resolve and adds +2 Threat.
            'duel-only copy (04021a) queues nothing; 04013 copy skips cost and adds +2 threat' => function () {
                [$world, $host, $adversary] = $this->world();
                $copy4021 = $this->copyOf($host, new Technique_04021a());
                $this->resolve($world, $copy4021, false, $adversary->Id);
                Assert::count(0, $world->theah->queuedOfType(EventTransition::class), '04021a silent');

                [$world2, $host2, $adversary2] = $this->world();
                $copy4013 = $this->copyOf($host2, new Technique_04013());
                $this->resolve($world2, $copy4013, false, $adversary2->Id);
                Assert::count(0, $world2->theah->queuedOfType(EventTransition::class), '04013 copy skips destroy picker');
                $threat = $this->threat($world2, $copy4013, $host2->Id, $adversary2->Id, true, 3);
                Assert::same(5, $threat->adversaryThreat, '04013 copy adds +2 threat');
            },

            // WHY: 02043b copy opens Flourish picker on accepted Challenge when discard has a Flourish.
            'copy of 02043b opens Flourish picker post-Accept on Challenge' => function () {
                [$world, $host, $adversary] = $this->world();
                $world->placeCard(new _02041(), $world->game->getPlayerDiscardDeckName(1), 1);
                $copy = $this->copyOf($host, new Technique_02043b());

                $this->threat($world, $copy, $host->Id, $adversary->Id, true, 3);
                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'opens 02043b picker');
                Assert::same('02043b', $transitions[0]->transition, 'transition');
            },

            // WHY: 03064 copy applies Harpoon post-Accept on Challenge without engaging host.
            'copy of 03064 applies Harpoon post-Accept on Challenge' => function () {
                [$world, $host, $adversary] = $this->world();
                $copy = $this->copyOf($host, new Technique_03064());

                $this->threat($world, $copy, $host->Id, $adversary->Id, true, 3);
                Assert::true($adversary->hasCondition(Game::HARPOON_CONDITION), 'adversary harpooned');
            },
        ];
    }
}
