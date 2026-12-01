<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\Attachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Character;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Leader;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Risk;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Scheme;

class DeckValidator
{
    public static function validate(Game $game, mixed $deck, &$errors): bool
    {
        if (! isset($deck->name))
        {
            $errors[] = clienttranslate('The deck has no name.');
        }

        if (! isset($deck->faction))
        {
            $errors[] = clienttranslate('The deck has no faction.');
            return false;
        }

        $validFactions = [ "Castille", "Eisen", "Montaigne", "Ussura", "Vodacce", "Neutral" ];
        if (! in_array($deck->faction, $validFactions))
        {
            $errors[] = sprintf(clienttranslate('The deck has an invalid faction: %s.'), $deck->faction);
            return false;
        }

        $faction = $deck->faction;
        $uniquelyNamedCards = [];

        self::validateLeader($game, $deck, $faction, $uniquelyNamedCards, $errors);

        self::validateApproachDeck($game, $deck, $faction, $uniquelyNamedCards, $errors);

        self::validateFactionDeck($game, $deck, $faction, $errors);
        
        return count($errors) == 0;
    }

    private static function validateLeader(Game $game, mixed $deck, string $faction, array &$uniquelyNamedCards, &$errors): bool
    {
        if (! isset($deck->leader))
        {
            $errors[] = clienttranslate('The deck has no leader.');
            return false;
        }

        // Check if the class exists before attempting to instantiate it
        // This prevents fatal errors that cannot be caught by try-catch
        $className = $game->getCardClassName($deck->leader);
        
        if (! class_exists($className))
        {
            $errors[] = sprintf(clienttranslate('The leader card %s is not available.'), $deck->leader);
            return false;
        }

        $card = $game->instantiateCard($deck->leader);
        if (! $card instanceof Leader)
        {
            $errors[] = sprintf(clienttranslate('The leader card %s is not of type Leader.'), $deck->leader);
            return false;
        }

        if (!$card->hasFaction($faction) && !$card->hasFaction("Neutral"))
        {
            $errors[] = sprintf(clienttranslate('The leader card %s does not belong to the %s faction and is not Neutral.'), $deck->leader, $faction);
            return false;
        }

        if ($deck->leader == '05GaryFlipped')
        {
            $errors[] ='05GaryFlipped - Rena Klingenhalter "Wrathful" cannot be the leader of a deck.';
            return false;
        }

        $uniquelyNamedCards[] = $card->Name;  

        return true;
    }

    private static function validateApproachDeck(Game $game, mixed $deck, string $faction, array &$uniquelyNamedCards, &$errors): bool
    {
        if (! isset($deck->approach_deck))
        {
            $errors[] = clienttranslate('The deck has no approach deck.');
            return false;
        }

        if (count($deck->approach_deck) != 10)
        {
            $errors[] = clienttranslate('The approach deck must contain 10 cards.');
            return false;
        }

        $schemeCount = 0;
        $characterCount = 0;

            foreach ($deck->approach_deck as $approachCard)
        {
            // WHY temporary: 05Overcoat (Varvara) is gated out of decks until its CAD playtest issues are resolved.
            // Mirror 05GaryFlipped leader ban — plain string, no clienttranslate (prototype CAD).
            if ($approachCard == '05Overcoat')
            {
                $errors[] = '05Overcoat - Varvara Kurakina cannot be included in a deck.';
                continue;
            }

            // WHY: Out-of-play muster tokens / Attendant — not deckbuildable (Snow White Orel/Volk,
            // Dandy Steward). canEnterApproachDeck also bans them; this is the explicit id gate
            // with a clear "any deck" message. Plain string, no clienttranslate (prototype CAD).
            if ($approachCard === '05Steward' || $approachCard === '05Retainer' || $approachCard === '05Orel' || $approachCard === '05Volk')
            {
                $errors[] = match ($approachCard) {
                    '05Steward' => '05Steward - Steward cannot be included in a deck.',
                    '05Retainer' => '05Retainer - Retainer cannot be included in a deck.',
                    '05Orel' => '05Orel - Orel cannot be included in a deck.',
                    '05Volk' => '05Volk - Volk cannot be included in a deck.',
                };
                continue;
            }

            $className = $game->getCardClassName($approachCard);
            if (! class_exists($className))
            {
                $errors[] = sprintf(clienttranslate('The approach card %s is not available.'), $approachCard);
                continue;
            }

            $card = $game->instantiateCard($approachCard);
            if (! $card instanceof Scheme && ! $card instanceof Character)
            {
                $errors[] = sprintf(clienttranslate('The approach card %s is not of type Scheme or Character.'), $approachCard);
            }

            if ($card instanceof Scheme)
            {
                $schemeCount++;
            }
            else if ($card instanceof Character)
            {
                $characterCount++;
            }

            // WHY: canEnterApproachDeck covers Brutes, Damned (_02032), Orel (_05Orel).
            // Brute keeps its trait-specific message; others share a name-based ban.
            if ($card instanceof Character && ! $card->canEnterApproachDeck())
            {
                if ($card->hasTrait("Brute"))
                {
                    $errors[] = sprintf(clienttranslate('The approach card %s has the Brute trait, which is not allowed in the Approach deck.'), $approachCard);
                }
                else
                {
                    $errors[] = sprintf(clienttranslate('%s cannot be in an Approach deck.'), $card->Name);
                }
            }

            if (!$card->hasFaction($faction) && !$card->hasFaction("Neutral"))
            {
                $errors[] = sprintf(clienttranslate('The approach card %s does not belong to the %s faction and is not Neutral.'), $approachCard, $faction);
            }

            if (in_array($card->Name, $uniquelyNamedCards))
            {
                $errors[] = sprintf(clienttranslate('There is more than one card with the name "%s" in the Approach deck.'), $card->Name);
            }

            $uniquelyNamedCards[] = $card->Name;
        }
        if ($schemeCount != 5)
        {
            $errors[] = clienttranslate('The approach deck must contain 5 Scheme cards.');
            return false;
        }

        if ($characterCount != 5)
        {
            $errors[] = clienttranslate('The approach deck must contain 5 Character cards.');
            return false;
        }

        return count($errors) == 0;
    }

    private static function validateFactionDeck(Game $game, mixed $deck, string $faction, &$errors): bool
    {
        if (! isset($deck->faction_deck))
        {
            $errors[] = clienttranslate('The deck has no faction deck.');
            return false;
        }

        $uniqueCardIds = [];
        $totalCount = 0;

        foreach ($deck->faction_deck as $factionCard)
        {
            $cardId = $factionCard->id;
            $cardCount = $factionCard->count;
            $totalCount += $cardCount;

            // WHY: Klim / Porcelain Heart are Nevermore out-of-play muster tokens (Snow White
            // Orel/Volk shape) — not deckbuildable. A-side is a non-Brute Character (already
            // blocked below) but B-side is a FactionAttachment that would otherwise be legal.
            // Plain string, no clienttranslate (prototype CAD — GaryFlipped / Overcoat).
            // WHY: B-side class id is 05TimebombB (varchar(16) — Flipped overflows).
            if ($cardId === '05Timebomb' || $cardId === '05TimebombB')
            {
                $errors[] = '05Timebomb - Klim Grabiezca / The Porcelain Heart cannot be included in a Faction deck.';
                continue;
            }

            // WHY: Same out-of-play / Attendant shape as approach — Steward, Orel, Volk are
            // mustered from out of play, not built into faction decks. Non-Brute Character
            // rule would also catch them; explicit id gives the Attendant/"any deck" message.
            if ($cardId === '05Steward' || $cardId === '05Retainer' || $cardId === '05Orel' || $cardId === '05Volk')
            {
                $errors[] = match ($cardId) {
                    '05Steward' => '05Steward - Steward cannot be included in a deck.',
                    '05Retainer' => '05Retainer - Retainer cannot be included in a deck.',
                    '05Orel' => '05Orel - Orel cannot be included in a deck.',
                    '05Volk' => '05Volk - Volk cannot be included in a deck.',
                };
                continue;
            }

            $className = $game->getCardClassName($factionCard->id);
            if (! class_exists($className))
            {
                $errors[] = sprintf(clienttranslate('The faction card %s is not available.'), $factionCard->id);
                continue;
            }

            $card = $game->instantiateCard($factionCard->id);
            if (! $card instanceof Character && ! $card instanceof Risk && ! $card instanceof Attachment)
            {
                $errors[] = sprintf(clienttranslate('The faction card %s - "%s" is not of type Character, Risk or Attachment.'), $factionCard->id, $card->Name);
            }

            if (in_array($cardId, $uniqueCardIds))
            {
                $errors[] = sprintf(clienttranslate('There is more than one line item entry for card %s - "%s" in the Faction deck.'), $factionCard->id, $card->Name);
            }

            if (!$card->hasFaction($faction) && !$card->hasFaction("Neutral"))
            {
                $errors[] = sprintf(clienttranslate('The faction card %s - "%s" does not belong to the %s faction and is not Neutral.'), $factionCard->id, $card->Name, $faction);
            }

            if ($card instanceof Character && ! $card->hasTrait("Brute"))
            {
                $errors[] = sprintf(clienttranslate('The faction card %s - "%s" is a Character and must have the Brute trait to be included in the Faction deck.'), $factionCard->id, $card->Name);
            }   

            if ($cardCount > 2)
            {
                $errors[] = sprintf(clienttranslate('The faction card %s - "%s" can only be included in the Faction deck up to 2 times.'), $factionCard->id, $card->Name);
            }

            if ($card->hasTrait("Unique") && $cardCount > 1)
            {
                $errors[] = sprintf(clienttranslate('The faction card %s - "%s" is a Unique card and can only be included in the Faction deck once.'), $factionCard->id, $card->Name);
            }

            $uniqueCardIds[] = $cardId;
        }

        if ($totalCount < 40)
        {
            $errors[] = sprintf(clienttranslate('The Faction Deck must contain at least 40 cards. It contains %d cards.'), $totalCount);
            return false;
        }

        return count($errors) == 0;
    }
}