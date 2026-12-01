<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\DeckValidator;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\GenericCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasReactions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Steward;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\reactions\Reaction_05Steward;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCardMoved;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterMustered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPressureOccuring;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventTransition;

class Card_05Steward_Test extends TestCase
{
    public function name(): string
    {
        return 'Card_05Steward';
    }

    private function pressure(TestWorld $world, int $playerId, string $location): EventPressureOccuring
    {
        $event = new EventPressureOccuring();
        $event->playerId = $playerId;
        $event->location = $location;
        $event->performerId = 0;
        $event->pressureTypes = [Game::STAT_INFLUENCE];
        $event->theah = $world->theah;
        return $event;
    }

    private function moved(TestWorld $world, int $cardId, string $from, string $to): EventCardMoved
    {
        $event = new EventCardMoved();
        $event->cardId = $cardId;
        $event->fromLocation = $from;
        $event->toLocation = $to;
        $event->initiatingPlayerId = 1;
        $event->theah = $world->theah;
        return $event;
    }

    public function tests(): array
    {
        return [
            'constructs Montaigne Valet Clerk Attendant with Reaction' => function () {
                $card = new _05Steward();
                Assert::instanceOf(IHasReactions::class, $card, 'reactions');
                Assert::same('Montaigne', $card->Factions[0], 'faction');
                Assert::same(2, $card->Resolve, 'resolve');
                Assert::same(1, $card->Combat, 'combat');
                Assert::same(0, $card->Finesse, 'finesse');
                Assert::same(0, $card->Influence, 'influence');
                Assert::true($card->hasTrait('Valet'), 'Valet');
                Assert::true($card->hasTrait('Clerk'), 'Clerk');
                Assert::false($card->canEnterApproachDeck(), 'Attendant approach ban');
                Assert::instanceOf(Reaction_05Steward::class, $card->getReactions()[0], 'reaction');
            },

            // WHY: Explicit DeckValidator id bans (Steward Attendant + Snow White Orel/Volk).
            // Approach and Faction both reject with the same "cannot be included in a deck" line.
            'deck validator rejects Steward Orel Volk from approach and faction decks' => function () {
                $world = new TestWorld();
                $bans = [
                    '05Steward' => '05Steward - Steward cannot be included in a deck.',
                    '05Retainer' => '05Retainer - Retainer cannot be included in a deck.',
                    '05Orel' => '05Orel - Orel cannot be included in a deck.',
                    '05Volk' => '05Volk - Volk cannot be included in a deck.',
                ];
                $legalApproach = [
                    '01125', '01126', '01144', '01150', '01145',
                    '01123', '01124', '01118', '01122', '01120',
                ];

                foreach ($bans as $cardId => $ban) {
                    $approach = $legalApproach;
                    $approach[5] = $cardId;
                    $errors = [];
                    DeckValidator::validate($world->game, (object) [
                        'name' => 'Test',
                        'faction' => ($cardId === '05Steward' || $cardId === '05Retainer') ? 'Montaigne' : 'Ussura',
                        'leader' => ($cardId === '05Steward' || $cardId === '05Retainer') ? '01089' : '01116',
                        'approach_deck' => $approach,
                        'faction_deck' => [],
                    ], $errors);
                    Assert::true(in_array($ban, $errors, true), "approach ban for {$cardId}");

                    $errors = [];
                    DeckValidator::validate($world->game, (object) [
                        'name' => 'Test',
                        'faction' => ($cardId === '05Steward' || $cardId === '05Retainer') ? 'Montaigne' : 'Ussura',
                        'leader' => ($cardId === '05Steward' || $cardId === '05Retainer') ? '01089' : '01116',
                        'approach_deck' => $legalApproach,
                        'faction_deck' => [
                            (object) ['id' => $cardId, 'count' => 1],
                        ],
                    ], $errors);
                    Assert::true(in_array($ban, $errors, true), "faction ban for {$cardId}");
                }
            },

            // WHY: Attendant — cancel locker path, recreate at Purgatory, ControllerId 0.
            'destroy places Steward out of play in Purgatory' => function () {
                $world = new TestWorld();
                $steward = $world->placeCharacter(new _05Steward(), Game::LOCATION_CITY_DOCKS, 1);
                $stewardId = $steward->Id;

                $destroy = new EventCharacterDestroyed();
                $destroy->characterId = $stewardId;
                $destroy->playerId = 1;
                $destroy->reason = 'test';
                $world->fireOn($steward, $destroy);

                Assert::true($destroy->canceled, 'destroy canceled');
                $parked = $world->theah->getCardById($stewardId);
                Assert::instanceOf(_05Steward::class, $parked, 'same class');
                Assert::same(Game::LOCATION_PURGATORY, $parked->Location, 'purgatory');
                Assert::same(0, $parked->ControllerId, 'uncontrolled');
                Assert::same(1, $parked->OwnerId, 'owner kept');
                Assert::false($parked->GrantedDiplomat, 'fresh grants');
            },

            // WHY: "they" = Steward gains Diplomat/Merchant from a co-located controlled source.
            // Exclude self or a grant would self-sustain after the Diplomat leaves.
            'gains Diplomat while a controlled Diplomat is at his location' => function () {
                $world = new TestWorld();
                $steward = $world->placeCharacter(new _05Steward(), Game::LOCATION_CITY_DOCKS, 1);
                $diplomat = $world->placeCharacter(
                    new GenericCharacter('Dip', ['Diplomat']),
                    Game::LOCATION_CITY_DOCKS,
                    1
                );

                $muster = new EventCharacterMustered();
                $muster->theah = $world->theah;
                $muster->characterId = $diplomat->Id;
                $muster->location = Game::LOCATION_CITY_DOCKS;
                $steward->handleEvent($muster);

                Assert::true($steward->GrantedDiplomat, 'granted');
                Assert::true($steward->hasTrait('Diplomat'), 'has Diplomat');
            },

            'loses granted Diplomat when the source leaves' => function () {
                $world = new TestWorld();
                $steward = $world->placeCharacter(new _05Steward(), Game::LOCATION_CITY_DOCKS, 1);
                $diplomat = $world->placeCharacter(
                    new GenericCharacter('Dip', ['Diplomat']),
                    Game::LOCATION_CITY_DOCKS,
                    1
                );

                $muster = new EventCharacterMustered();
                $muster->theah = $world->theah;
                $muster->characterId = $diplomat->Id;
                $muster->location = Game::LOCATION_CITY_DOCKS;
                $steward->handleEvent($muster);
                Assert::true($steward->GrantedDiplomat, 'granted first');

                $steward->handleEvent($this->moved(
                    $world,
                    $diplomat->Id,
                    Game::LOCATION_CITY_DOCKS,
                    Game::LOCATION_CITY_FORUM
                ));
                Assert::false($steward->GrantedDiplomat, 'cleared');
                Assert::false($steward->hasTrait('Diplomat'), 'no Diplomat');
            },

            'does not gain Diplomat from an opposing Diplomat at his location' => function () {
                $world = new TestWorld();
                $steward = $world->placeCharacter(new _05Steward(), Game::LOCATION_CITY_DOCKS, 1);
                $enemy = $world->placeCharacter(
                    new GenericCharacter('EnemyDip', ['Diplomat']),
                    Game::LOCATION_CITY_DOCKS,
                    2
                );

                $muster = new EventCharacterMustered();
                $muster->theah = $world->theah;
                $muster->characterId = $enemy->Id;
                $muster->location = Game::LOCATION_CITY_DOCKS;
                $steward->handleEvent($muster);

                Assert::false($steward->GrantedDiplomat, 'opposing does not grant');
            },

            'Silence blank clears granted traits and unblank restores' => function () {
                $world = new TestWorld();
                $steward = $world->placeCharacter(new _05Steward(), Game::LOCATION_CITY_DOCKS, 1);
                $merchant = $world->placeCharacter(
                    new GenericCharacter('Merch', ['Merchant']),
                    Game::LOCATION_CITY_DOCKS,
                    1
                );

                $muster = new EventCharacterMustered();
                $muster->theah = $world->theah;
                $muster->characterId = $merchant->Id;
                $muster->location = Game::LOCATION_CITY_DOCKS;
                $steward->handleEvent($muster);
                Assert::true($steward->GrantedMerchant, 'granted');

                $steward->onAbilitiesBlanked($world->theah);
                Assert::false($steward->GrantedMerchant, 'blank clears');
                Assert::false($steward->hasTrait('Merchant'), 'no Merchant');

                $steward->onAbilitiesUnblanked($world->theah);
                Assert::true($steward->GrantedMerchant, 'unblank restores');
                Assert::true($steward->hasTrait('Merchant'), 'Merchant back');
            },

            'pressure reaction offers when pressure is at Steward location' => function () {
                $world = new TestWorld();
                $steward = $world->placeCharacter(new _05Steward(), Game::LOCATION_CITY_DOCKS, 1);
                /** @var Reaction_05Steward $reaction */
                $reaction = $steward->getReactions()[0];

                $reaction->handleEvent($this->pressure($world, 2, Game::LOCATION_CITY_DOCKS));

                $transitions = $world->theah->queuedOfType(EventTransition::class);
                Assert::count(1, $transitions, 'offered');
                Assert::same($steward->Id, $transitions[0]->sourceId, 'source');
            },

            'pressure reaction does not offer at a different location' => function () {
                $world = new TestWorld();
                $steward = $world->placeCharacter(new _05Steward(), Game::LOCATION_CITY_DOCKS, 1);
                /** @var Reaction_05Steward $reaction */
                $reaction = $steward->getReactions()[0];

                $reaction->handleEvent($this->pressure($world, 1, Game::LOCATION_CITY_FORUM));
                Assert::count(0, $world->theah->queuedEvents, 'wrong location');
            },

            'using the pressure reaction sets the STEWARD flag' => function () {
                $world = new TestWorld();
                $steward = $world->placeCharacter(new _05Steward(), Game::LOCATION_CITY_DOCKS, 1);
                /** @var Reaction_05Steward $reaction */
                $reaction = $steward->getReactions()[0];
                $reaction->handleEvent($this->pressure($world, 2, Game::LOCATION_CITY_DOCKS));

                $reaction->performReaction($world->game, 0, $reaction->Id, 'use');
                Assert::true($reaction->Used, 'spent');
                Assert::same(
                    Game::NORMAL_PRESSURE_TYPE | Game::STEWARD_PRESSURE_TYPE,
                    $world->game->globals->get(Game::PRESSURE_TYPE),
                    'flag'
                );
                Assert::same(1, $world->game->globals->get(Game::STEWARD_PLAYER_ID), 'player');
            },

            'pass does not spend the pressure reaction' => function () {
                $world = new TestWorld();
                $steward = $world->placeCharacter(new _05Steward(), Game::LOCATION_CITY_DOCKS, 1);
                /** @var Reaction_05Steward $reaction */
                $reaction = $steward->getReactions()[0];
                $reaction->handleEvent($this->pressure($world, 1, Game::LOCATION_CITY_DOCKS));

                $reaction->performReaction($world->game, 0, $reaction->Id, 'pass');
                Assert::false($reaction->Used, 'pass');
                Assert::same(Game::NORMAL_PRESSURE_TYPE, $world->game->globals->get(Game::PRESSURE_TYPE), 'unchanged');
            },
        ];
    }
}
