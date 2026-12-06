# _05Bloodpact (Signed in Blood) implementation

## Ask
Finish `_05Bloodpact` from Text. Test class — no `clienttranslate` / `$game->translate` / `_()`.

## Printed text → patterns
1. **Resolve:** Add a Renown to two different locations → Pattern A `actCityLocationsForRenownSelected` (`_04015` / `_03006`)
2. **Action:** Wound your performer • Reveal top 6 City Deck. You may lose control of a location to recruit a revealed Mercenary to this location at -1 cost. Sink the rest. (Your performer may Parley.)

## Design decisions / WHY

### Base class: SchemeAction (not SchemeCityAction)
Printed keyword is **Action:** not City Action. Recruit destination is the lost-control location (not performer location), so Home performers can wound/reveal. Override `getPerformersForAction` to all in-play chars with `canPerformRiskAndSchemeAbilities`.

### "this location" = the lost-control location
Antecedent of "lose control of a location to recruit … to this location" is the surrendered City location. Not performer's location (Kaspar contrast).

### Lose-control timing
Apply lose-control + place merc + sink rest only when committing to pay (after location + optional Parley). Hide Back on PAY for `BLOODPACT_RECRUIT_TYPE` (Cirilo/Silver Tongue shape) so we never need to undo an unclaim. Back still works on merc/location/parley states before commit.

### -1 cost
`DISCOUNT = getParleyDiscount(performer, parleyed) + 1` with explanation. Non-parley still gets the printed +1 on top of any non-parley discounts from the board.

### RECRUIT_TYPE
New `BLOODPACT_RECRUIT_TYPE = 5` in Game / FakeGame / JS. No Back transitions on PAY (unlike Kaspar).

### State ids
CardNumber 7 → resolve `2605007`, HD `405007` / `4050072` / `4050073`. Transition keys `"05Bloodpact"` / `"05Bloodpact_2"` / `"05Bloodpact_3"`.

## Shipped
- `_05Bloodpact` resolve (two-location Renown) + `Action_05Bloodpact`
- States: `State_planningPhaseResolveSchemes05Bloodpact`, `State_highDramaPhase05Bloodpact{,_2,_3}`
- Wire: States.php `2605007` / `405007*`, states.inc resolve+HD+`05Bloodpact_pay`→PAY, cad.js triple, PlayerActions map, EventHandlers merc filter
- `BLOODPACT_RECRUIT_TYPE = 5` in Game / FakeGame / JS (no Back on PAY)
- Regression `Card_05Bloodpact_Test` — 6 pass

## Unfinished
None for this card.

## Follow-up 2026-12-06 — Parley must engage
Eddie: Parleying did not engage the performer.

**Cause:** NORMAL recruit engages in `actHighDramaRecruitActionMercenaryChosen` only when `RECRUIT_TYPE == NORMAL`. Bloodpact uses `BLOODPACT_RECRUIT_TYPE` and jumps to PAY via `05Bloodpact_pay`, so that engage never ran. Silver Tongue is the only intentional no-engage Parley.

**Fix:** In `commitRecruitAndEnterPay`, when `$parleying` and performer is unengaged non-Mercenary, queue `createCardEngagedEvent` (rulebook Parley cost). Regression added.

## Follow-up 2026-12-06 — no Parley if engaged
Eddie: Parley should not be offered if the performer is engaged.

Same gate as `stRecruit` Parleyable (`!Engaged && !Mercenary`). Location confirm only transitions to Parley state when `canPerformerParley`; else `recruitNoParley`.

## Follow-up 2026-12-06 — skill update
Eddie asked to update Create Scheme skill. Added **Pattern P** to SKILL.md shape table + combination blurb, full Pattern P section in actions.md (with SchemeAction+performer base-table note), references.md rows, checklist 34/68, helpers.md Action/Parley/lose-control bullets.

## Follow-up 2026-12-06 — skill update gaps closed
Prior pass left the combination paragraph ending at Bloodbond (Pattern P table row existed) and walkthroughs.md had no `_05Bloodpact` entry despite the index claiming `..05Bloodpact`. Closed those: combo sentence for Signed in Blood; walkthrough after `_05Rum`; fireOn-vs-handleEvent regression note in actions.md / helpers.md / checklist 69 (WHY: `TestWorld::fireOn` typehints `Card` — Bloodpact suite hits the Action directly).
