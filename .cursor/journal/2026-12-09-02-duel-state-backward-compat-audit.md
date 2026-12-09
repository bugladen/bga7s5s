# Duel state changes — backward compatibility constraints

Investigation into what "not breaking existing games" means for any changes to the duel combat-stats / ending-threat flow.

## 1. How duel_round stores combat_riposte/parry/thrust vs ending_*_threat

**DB schema** (`dbmodel.sql` lines 40–68):
- `combat_riposte`, `combat_parry`, `combat_thrust` — per-component R/P/T (also technique_*, maneuver_*)
- `ending_challenger_threat`, `ending_defender_threat` — computed ending threat pools
- `wounds_taken` — projection of actor leftover (= actor's ending threat)

**Three mode paths in `DB::updateRoundWithCombatStats`:**
- **combat** (line ~797): **incremental**. Reads current `ending_*` and applies event R/P/T delta on top. Does NOT rebuild from starting.
- **technique** (line ~696): **full rebuild**. Resets to `starting_*` then sums all stored combat+maneuver+technique R/P/T + event contribution.
- **maneuver** (line ~592): **full rebuild**. Same pattern as technique.

This asymmetry is load-bearing. The Leja journal (2026-08-20) documents why `updateRoundThreats` was changed to update `starting_*`: mid-round threat mods must survive a technique/maneuver rebuild.

**Key takeaway**: `ending_*` is rewritten on every updateRoundWithCombatStats call. It's a projection, not a ledger. The per-component columns (combat_riposte etc.) are the persistent source of truth. `stDuelEndOfRound` zeros actor's ending_* so `stDuelNextPlayer` empty-pool detection works.

## 2. Client dependency on immediate ending_* updates

**Yes — hard dependency.**

`notif_updateRoundWithCombatStats` (Notifications.js ~3246) immediately writes:
```
$(`duel_round_${args.round}_ending_challenger_threat`).innerHTML = args.endingChallengerThreatAfter;
$(`duel_round_${args.round}_ending_defender_threat`).innerHTML = args.endingDefenderThreatAfter;
$(`duel_round_${args.round}_wounds`).innerHTML = args.wounds;
```
Plus lethal skull decorations and `.addClass('_7sfs-threat-chip-threatened')`.

This runs for all three modes (combat, technique, maneuver). Every time `updateRoundWithCombatStats` fires from EventHub, the client updates the Ending Threat column cells. There is **no** separate "final recompute" notification — the client assumes each notify carries the authoritative ending values.

The separate `notif_updateRoundThreats` path also sets ending_* (for ThreatModified events like Leja 01203, Raise the Stakes 02039).

**Stale ending_* on the client happens already**: `stDuelEndOfRound` zeros actor ending_* via bare `DbQuery` with **no** notify. Clients keep the mid-round value until page reload. This is noted in journal 2026-11-29-01 as "Live UI caveat."

## 3. Prior journals about duel flow changes / migration / backward compatibility

Directly relevant journals:
- **2026-11-29-01** (ending-threat-wounds): Ending 0 after EoR is intentional for empty-pool detection.
- **2026-11-29-03** (hexenjagd-duel-end-threat): Fixed flee-ends-duel; empty pools only gate.
- **2026-12-09-01** (duel-continue-after-locker): Confirmed combat mode is incremental, technique/maneuver rebuild. Noted the "sending incorrectly" issue (book order: T/M then Combat Values as one RPT pass vs code's immediate-each-piece).
- **2026-08-20-01** (leja-threat-wiped): The fundamental discovery that ending is a projection of starting + R/P/T. Any mid-round mod must touch starting_* to survive rebuild.
- **2026-09-13-09** (comforting-excess): Added `rebuildDuelRoundEndingThreats()` helper for Maneuver cancel → restore starting → rebuild.
- **2026-11-05-04** (ending-threat-vs-wounds): Confirmed ending_* 0 + wounds 1 is correct post-EoR.

**No journals discuss BGA table migration or feature flags.** The Nov-02 GameState conversion journals cover moving state definitions, not data schema changes.

## 4. Could doneWithRound / DUEL_END_OF_ROUND host a final recompute?

**Yes, with caveats.**

Flow: `actDuelDoneRound` → transition `"doneWithRound"` → `States::DUEL_END_OF_ROUND` (529) → `stDuelEndOfRound`.

`stDuelEndOfRound` already:
1. Reads `duel_round` row
2. Location-nullifies adversary pool if actor moved
3. Reads again after nullify
4. Takes actor's ending_* as leftover wounds
5. Zeros actor's ending_* and lethal
6. Queues leftover → CharacterBeingWounded

A final recompute inserted at step 1.5 (before location check) or step 3.5 (after location nullify, before wound conversion) would see the same starting_* and all R/P/T columns that accumulated during the round. The rebuild math already exists in the maneuver/technique mode of `updateRoundWithCombatStats`.

**Safe**: Insert a `rebuildDuelRoundEndingThreats()` call in stDuelEndOfRound (between location-nullify and wound conversion). This would re-derive ending_* from starting_* + all R/P/T columns in the canonical full-rebuild way, ensuring any mid-round inconsistencies are flattened before they affect wound conversion.

**Risk**: If a card mid-round intentionally left ending_* in a state that diverges from the rebuild formula (none known, but hypothetical), the final recompute would override it. All known ThreatModified callers (Leja, Comforting, Raise the Stakes) route through starting_*, so they would survive a rebuild.

**Client**: The ending_* zero that follows (for actor pool) already has no notify. Adding a rebuild + notify before the zero would flash "correct" values then immediately zero — cosmetic churn. If the rebuild only adjusts adversary pool (which isn't zeroed), a notify there would be a net improvement.

## 5. Feature flags or version globals for mid-table migrations

**None exist.** Zero matches for `feature_flag`, `game_version`, `migration`, `BGA_COMPAT`, `table_version`, `globals.*version` across all PHP files.

BGA's migration hook `upgradeTableDb($from_version)` exists in `Game.php` but is entirely commented out / empty. No schema migrations have ever been used.

The game has no version-stamping of in-flight tables and no conditional code paths based on game version.

## Constraints for a safe fix

### SAFE approaches:

1. **Add a rebuild call in `stDuelEndOfRound`** — recompute `ending_*` from `starting_* + all R/P/T` before wound conversion. This is the `rebuildDuelRoundEndingThreats()` call that already exists for Comforting cancel. Zero state-machine change. Zero new states. Zero client change. In-progress tables hitting EoR after deploy would get correct ending_* from that point forward.

2. **Change per-component R/P/T storage at the point of creation** — if the fix is about *what* gets stored in `combat_riposte` etc., existing in-flight games would naturally pick up the new computation on their next duel round. No schema change needed; the columns are already populated incrementally.

3. **Add a notify after rebuild but before zero** — to fix the client-stale-ending_* issue (currently ending_* post-EoR shows mid-round value until reload). Would need a new or reused `updateRoundThreats` notify. Additive; old clients that don't know the notify would just ignore it (BGA framework behavior).

### UNSAFE approaches:

1. **Renumber state IDs** — `States::DUEL_END_OF_ROUND` = 529, `DUEL_NEXT_PLAYER` = 53, etc. These are persisted in the BGA state machine. Changing them would corrupt any table currently at one of those states. ALL state IDs must remain identical.

2. **Add new states in the DUEL_CHOOSE_ACTION → DUEL_END_OF_ROUND path** — inserting a new intermediate state (e.g. "DUEL_FINALIZE_COMBAT_STATS") between existing transitions would break tables currently at `DUEL_CHOOSE_ACTION` whose transition map doesn't include the new key.

3. **Change the notification name `updateRoundWithCombatStats`** — client code subscribes to exactly this name. Renaming would break all in-progress clients.

4. **Change the notification payload shape** — removing fields like `endingChallengerThreatAfter`, `endingDefenderThreatAfter`, `wounds`, or the per-mode fields would break `notif_updateRoundWithCombatStats`. Adding new fields is safe (JS ignores unknown keys).

5. **Alter `duel_round` schema (add/remove columns)** — `upgradeTableDb` has never been used, and in-flight tables would have the old schema. `ALTER TABLE` via `upgradeTableDb` is theoretically possible but untested for this codebase.

6. **Change the `doneWithRound` transition target** — currently sole path from `DUEL_CHOOSE_ACTION` to `DUEL_END_OF_ROUND`. Retargeting it to a new state would orphan tables already in that transition.

### Summary

The safest fix space is **PHP-only changes within existing state functions** (especially `stDuelEndOfRound`, `updateRoundWithCombatStats`, and the EventHub handlers) that do not alter state IDs, transition names, notification names, or DB schema. A final rebuild in `stDuelEndOfRound` before wound conversion is the highest-leverage safe insertion point. Adding new fields to existing notifications is safe. Everything else carries in-flight-table risk.
