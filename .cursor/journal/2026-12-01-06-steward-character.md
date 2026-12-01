# _05Steward finish

## Ask
Finish `_05Steward` from Text. Prototype — no `clienttranslate`. Use create-character skill.

## Classification
1. **Attendant** keyword — cannot enter decks + destroy → out of play (not locker)
2. **Passive** — while you control Diplomat or Merchant at Steward's location, Steward gains that trait
3. **Reaction** — when pressure initiated at this location • +1 to your total

## WHY decisions
- **"they gain that trait" = Steward gains Diplomat and/or Merchant.** If "they" were the Diplomat/Merchant, "gain that trait" is tautological (they already have it). Exclude Steward himself from the source count or a granted Diplomat would self-sustain after the real Diplomat leaves.
- **Attendant destroy = Timebomb cancel + Purgatory, not locker.** Printed "placed out of play when destroyed" + Dandy43 remusters Valets from out of play. Snow White already finds Purgatory via `!cardInPlay`. Recreate same Id (EventHub destroy shape) so wounds/traits wipe. ControllerId=0; keep OwnerId for remuster ownership. `cardRemovedFromPlay` notif (not `characterDestroyed` → locker fly).
- **Approach ban via `canEnterApproachDeck()=false`.** Faction already rejects non-Brute Characters — no DeckValidator hardcode needed (unlike TimebombB Attachment).
- **Reaction = Wardogb/Loyal PRESSURE_TYPE bit**, not Orel passive aura. Player choice + Pass. Mint `STEWARD_PRESSURE_TYPE` / `STEWARD_PLAYER_ID` — do not reuse Wardog bit. Plain Reaction (not City) — Home legal; gate on `event.location == owner.Location`.
- **CardNumber 24 collides with Seadog** — Reaction-only, no HD state ids. Left as stub.

## Files
- `_05Steward.php` — Attendant destroy→Purgatory, Diplomat/Merchant grant sync, ReactionTrait
- `Reaction_05Steward.php` — EventPressureOccuring + STEWARD_PRESSURE_TYPE
- `Game.php` / FakeGame / UtilitiesTrait / StatesTrait — pressure bit + player id + cleanup
- `TraitNames` — Valet, Clerk
- `Card_05Steward_Test.php` — 10/10 PASS

## DeckValidator follow-up (same day)
Eddie asked for explicit id bans for Steward + Orel + Volk (not only canEnterApproachDeck / non-Brute). Added approach + faction hardcodes with plain "cannot be included in a deck" messages (Overcoat/Timebomb shape). Test covers all three on both piles.

## Skill update (same day, later)
Folded Steward into create-character:
- SKILL rows: Attendant Purgatory destroy; Diplomat/Merchant copy grammar; Reaction pressure +1; DeckValidator any-deck hardcodes; Approach-ban row points at Steward/Orel/Volk
- pattern-a: Attendant destroy→Purgatory; copy co-located traits; DeckValidator out-of-play bans
- pattern-d: pressure +1 Reaction (vs Orel passive / FunkyCheese wound)
- references + checklist 110/110a–c + 126–128; helpers Purgatory; CAD id list notes Steward CardNumber 24

## Unfinished / follow-ups
- Dandy43 Valet muster Action still stubbed separately — Steward out-of-play placement is what that Action will find.
