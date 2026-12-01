# _05Retainer finish

## Ask
Finish `_05Retainer` from Text. Prototype — no `clienttranslate`. Use create-character skill.

## Classification
1. **Attendant** — cannot enter any decks + destroy → out of play (Purgatory). Mirror `_05Steward`.
2. **City Action:** Engage Retainer • Move them and your Diplomat at this location to the same adjacent City.

## WHY decisions
- **Attendant = Steward copy** — cancel Destroy → Purgatory recreate (`ControllerId=0`, keep `OwnerId`, `cardRemovedFromPlay`), `canEnterApproachDeck=false`, DeckValidator Approach+Faction id bans (same message style as Steward/Orel/Volk).
- **Diplomat is after `•` but gate availability on ≥1 Diplomat.** Bundled "move them and your Diplomat … to the same" — without a Diplomat the Action would degrade into Engage + solo Retainer move. Exclude Retainer from Diplomat list ("them" ≠ the Diplomat).
- **No `IAbilityThatTargetsCharacters`** — text says "your Diplomat", not "target". Stash via `CHOSEN_CARD`.
- **Engage at final location confirm, not on trigger.** Multi-step picker + Back — engaging on trigger strands Engaged on Back (01044 / Sawbones cost-at-confirm). Moves use `engage=false`; Engage is its own unbatched `createCardEngagedEvent`.
- **Shared `batchId` on both moves** (Depose 04028) so a late cancel strips them together. ActionResolved unbatched (01160).
- **`hasTrait("Diplomat", $owner)`** — queryCard for Patricia/Serenissima fiction (checklist 18b).
- **State ids 405025 / 4050252** — CardNumber 25. Only `"05Retainer"` on EVENTS; step 2 via local `diplomatChosen`. Named transitions on both states (`diplomatChosen`/`locationChosen` + `back` + `zombie`) — empty `""` illegal with Back.

## Files
- `_05Retainer.php` — Attendant destroy→Purgatory + ActionTrait
- `Action_05Retainer.php` — Diplomat pick → adjacent City → Engage + move both
- `State_highDramaPhase05Retainer.php` / `_2.php` + States.php + states.inc.php
- JS OnEntering/Update/Leaving cad
- DeckValidator Approach+Faction `05Retainer`
- `Card_05Retainer_Test.php` / `Action_05Retainer_Test.php` (7 PASS); Steward deck-ban loop includes Retainer

## Unfinished / follow-ups
- None for Retainer. Skill table already covers Attendant + Engage cost + move-both; no novel row needed unless Eddie wants an explicit "Engage • escort Trait to adjacent" pattern entry.
