<?php

declare(strict_types=1);

namespace Bga\Games\SeventhSeaCityOfFiveSails\Tests\Regression;

use Bga\Games\SeventhSeaCityOfFiveSails\DeckValidator;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\Assert;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestCase;
use Bga\Games\SeventhSeaCityOfFiveSails\Tests\Harness\TestWorld;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IHasActions;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\_05Retainer;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05Retainer;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterDestroyed;

class Card_05Retainer_Test extends TestCase
{
    public function name(): string
    {
        return 'Card_05Retainer';
    }

    public function tests(): array
    {
        return [
            'constructs Montaigne Valet Attendant with City Action' => function () {
                $card = new _05Retainer();
                Assert::instanceOf(IHasActions::class, $card, 'actions');
                Assert::same('Montaigne', $card->Factions[0], 'faction');
                Assert::same(25, $card->CardNumber, 'card number');
                Assert::same(3, $card->Resolve, 'resolve');
                Assert::same(1, $card->Combat, 'combat');
                Assert::same(2, $card->Finesse, 'finesse');
                Assert::same(0, $card->Influence, 'influence');
                Assert::true($card->DashedInfluence, 'dashed Influence');
                Assert::true($card->hasTrait('Valet'), 'Valet');
                Assert::true($card->hasTrait('Duelist'), 'Duelist');
                Assert::true($card->hasTrait('Bodyguard'), 'Bodyguard');
                Assert::true($card->hasTrait('Mercenary'), 'Mercenary');
                Assert::false($card->canEnterApproachDeck(), 'Attendant approach ban');
                Assert::instanceOf(Action_05Retainer::class, $card->getActions()[0], 'action');
            },

            // WHY: Explicit DeckValidator id bans (Steward Attendant shape).
            'deck validator rejects Retainer from approach and faction decks' => function () {
                $world = new TestWorld();
                $ban = '05Retainer - Retainer cannot be included in a deck.';
                $legalApproach = [
                    '01125', '01126', '01144', '01150', '01145',
                    '01123', '01124', '01118', '01122', '01120',
                ];

                $approach = $legalApproach;
                $approach[5] = '05Retainer';
                $errors = [];
                DeckValidator::validate($world->game, (object) [
                    'name' => 'Test',
                    'faction' => 'Montaigne',
                    'leader' => '01089',
                    'approach_deck' => $approach,
                    'faction_deck' => [],
                ], $errors);
                Assert::true(in_array($ban, $errors, true), 'approach ban');

                $errors = [];
                DeckValidator::validate($world->game, (object) [
                    'name' => 'Test',
                    'faction' => 'Montaigne',
                    'leader' => '01089',
                    'approach_deck' => $legalApproach,
                    'faction_deck' => [
                        (object) ['id' => '05Retainer', 'count' => 1],
                    ],
                ], $errors);
                Assert::true(in_array($ban, $errors, true), 'faction ban');
            },

            // WHY: Attendant — cancel locker path, recreate at Purgatory, ControllerId 0.
            'destroy places Retainer out of play in Purgatory' => function () {
                $world = new TestWorld();
                $retainer = $world->placeCharacter(new _05Retainer(), Game::LOCATION_CITY_DOCKS, 1);
                $retainerId = $retainer->Id;

                $destroy = new EventCharacterDestroyed();
                $destroy->characterId = $retainerId;
                $destroy->playerId = 1;
                $destroy->reason = 'test';
                $world->fireOn($retainer, $destroy);

                Assert::true($destroy->canceled, 'destroy canceled');
                $parked = $world->theah->getCardById($retainerId);
                Assert::instanceOf(_05Retainer::class, $parked, 'same class');
                Assert::same(Game::LOCATION_PURGATORY, $parked->Location, 'purgatory');
                Assert::same(0, $parked->ControllerId, 'uncontrolled');
                Assert::same(1, $parked->OwnerId, 'owner kept');
            },
        ];
    }
}
