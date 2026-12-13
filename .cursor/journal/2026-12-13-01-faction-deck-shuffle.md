# Faction deck shuffle / "two same cards in a row"

## Report
Player felt decks often deal both copies of a 2-of back-to-back (listed 7 pairs in one game: Broken Time, Gallant Deeds, Valroux, QR, Valiant Spirit, Bleed Out, Main Gauche).

## What the code does
- `buildDecks` inserts faction copies in a tight loop (`for count`), then `$this->cards->shuffle($location)`.
- City deck and discard→deck reshuffles already used the one-arg shuffle.
- `createCardInLocation` used to stamp `card_location_arg = $controllerId` on every insert — including Faction-/City piles where location_arg means **stack order**, not player id.

## Stats
Monte Carlo on a 35-card deck with 7 two-ofs: P(all 7 pairs adjacent after fair shuffle) ≈ 0%. Unshuffled creation order yields exactly those 7 adjacent pairs. So if they literally saw seven adjacent draw-pairs in one game, shuffle failed; if they meant "I held both copies of each," that is normal for a 2-of-heavy deck over a full game.

## Impression amplifier (not a shuffle bug)
Hand stock sorts Scheme/Attachment first, then **by card id**. Two copies are created sequentially → consecutive auto-increment ids → whenever both are in hand they always sit next to each other in the UI. That looks like "pairs in a row" even with a perfect shuffle.

## Fixes applied
1. `buildDecks`: `shuffle($location)` only — dropped spurious `$playerId` second arg (not in BGA Deck API; discard paths already one-arg).
2. `createCardInLocation`: pile locations (Faction-/Discard-/Locker-/City Deck/Discard) insert with `location_arg = 0`; Hand/Approach/Home still use controller id. WHY: if shuffle ever no-ops, identical player-id args + pickCard tie-break on card_id = creation clumps.
3. Test harness MemoryDeck `shuffle` is one-arg; Move_Test asserts hand vs Faction location_arg.

## Unfinished / watch
- Did not change hand sort (name sort would still group duplicates; draw-order sort would reduce the false impression).
- Cannot prove production Deck::shuffle was no-op'ing from code alone; the second-arg cleanup + location_arg fix are defensive correctness.
