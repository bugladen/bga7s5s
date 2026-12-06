# _05Aurora scheme implementation

## Ask
Finish `_05Aurora` from Text. Test class — no `clienttranslate` / `$game->translate` / `_()`.

## Printed text → patterns
1. **Resolve:** Add Renown to Bazaar + Forum → Pattern A trivial (SnowWhite / Crash the Party)
2. **Passive:** Unequipped enemies at Docks have -1 Influence → scheme-at-Home aura (Contempt / Seadog / Adrift shape)
3. **Two identical Reactions:** When equipping an attachment, if you control Docks • -1 cost → Yevgeni/Daniella `IPayTimeCostDiscount` on `EventEnteringPayState` scoped to `PAY_STATE_EQUIP_ATTACHMENT` + Docks control. Dual classes `Reaction_05Auroraa` / `Reaction_05Aurorab` so Ids stay unique after `setOwnerId`.

## Design decisions / WHY
- CardNumber stays 13 (scaffold). Collides with SnowWhite stub 13 but Aurora needs no GameState ids (trivial resolve + button reactions).
- Unequipped = `count(Attachments) == 0` per helpers.md.
- Two printed Reactions are intentional duplicates (not copy-paste) — each once/day; both can Activate on the same equip for -2.
- Condition + Started/Ended notifs for Influence aura tooltip (Seadog/Contempt).
- `Reaction_05Aurorab extends Reaction_05Auroraa` — DRY Activate/discount; ClassId differs for setOwnerId.
- Equip-only gate: `PAY_STATE_EQUIP_ATTACHMENT` + Docks `Controller == owner` (cost left of •).
- Zero printed WealthCost: do not offer (Yevgeni/Daniella/Cooper). Printed cost, not post-discount effective — same as those exemplars.
- Aura recompute: ResolveScheme apply; CardMoved to/from Docks (use from/to — Location stale); Equipped/Unequipped (hub already mutated Attachments); locker clear Contempt-style incl. locker rows.

## Follow-up 2026-12-06 (zero-cost gate)
User: Reactions must not trigger if cost is 0. Gate was already in `Reaction_05Auroraa` (`getWealthCost() <= 0`); added regression covering both a/b. WHY keep printed WealthCost not effective at queue time: matches Yevgeni/Cooper.

## Follow-up 2026-12-06 (sibling after Activate floors cost)
User: both reactions queue; if first Activate brings cost to 0, second must not prompt.
WHY: EnteringPayState still stacks both (cost may be ≥2 and both −1 are legal). On Activate, after `calculateInHandPayDiscount` / `getEquipDiscount`, if `WealthCost - discount <= 0`, `deleteTransitionEvents($sibling->Id)`. Objection/Embarrassing sibling-clear idiom — but only when remaining is 0, and only by reaction Id (not BySourceId — shared scheme sourceId would wipe both). Sibling stays unused for a later equip. Cost ≥2: sibling prompt kept.

## Shipped
- `_05Aurora` resolve (Bazaar+Forum) + Docks unequipped-enemy −1 Influence aura
- `Reaction_05Auroraa` / `Reaction_05Aurorab` IPayTimeCostDiscount + sibling clear when Activate zeros cost
- `Game::AURORA_INFLUENCE_REDUCTION_CONDITION` + FakeGame + JS + Notifications
- `Card_05Aurora_Test` — zero-WealthCost no-offer; sibling clear vs keep

## Unfinished
None for this card.

## Skill update 2026-12-06
Folded Aurora into create-scheme: SKILL shape rows (unequipped-enemy Influence aura; equip-discount Reaction + dual ClassId + sibling clear); reactions.md sections; references; checklist 57/70–72; helpers (Unequipped/dual/equip-discount/Equipped timing/locker Influence); walkthrough `_05Aurora`.
