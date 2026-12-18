# Miyato and Ota (`Technique_02043a`) — `EventManeuverActivated` transitions audit

Audited every Maneuver in `modules/php/cards/` that handles `EventManeuverActivated` to verify all state transitions they can trigger are registered on `DUEL_CHOOSE_TECHNIQUE_EVENTS` in `states.inc.php`.

## Findings
Only 5 maneuvers trigger a state transition from `EventManeuverActivated`:
- `Maneuver_01135` (`"01135"`) — already registered.
- `Maneuver_03024` (`"03024"`) — already registered.
- `Maneuver_03035` (`"03035"` normal, `"03035_2"` when activation costs are waived via `areManeuverActivationCostsWaived`) — `"03035"` was registered, **`"03035_2"` was missing**.
- `Maneuver_03059` (`"03059"`, `"03059_2"`, `"03059_3"`, `"03059_4"`) — all 4 already registered.
- `Maneuver_04030` (`"04030"`) — already registered.

(Other maneuvers referencing `EventManeuverActivated` — `01033`, `01059`, `01129`, `01164`, `03069a` — only run `eventCheck` / static guards on `EventManeuverActivated`, no transition.)

## Fix
Added `"03035_2" => States::DUEL_RESOLVE_MANEUVER_03035_2` to `DUEL_CHOOSE_TECHNIQUE_EVENTS` in `states.inc.php`. WHY: when Vissenta waives activation costs, `Maneuver_03035` skips `"03035"` and stacks `"03035_2"` directly from `EventManeuverActivated` while `stRunEvents` is still in `DUEL_CHOOSE_TECHNIQUE_EVENTS`; without it, Miyato and Ota copying `Maneuver_03035` under a cost waiver would throw an impossible transition.

Regression suite passes cleanly.

## Future-card documentation
- Added `.cursor/rules/maneuver-miyato-ota-compatibility.mdc` (glob-scoped to `**/cards/**/maneuvers/Maneuver_*.php`) with the Miyato and Ota (`Technique_02043a`) compatibility checklist: mirroring `EventManeuverActivated`/`EventResolveManeuver` transitions (including cost-waived shortcuts like `"03035_2"`) under `DUEL_CHOOSE_TECHNIQUE_EVENTS`, not assuming `$owner` is a `Risk`/`Attachment`, re-checking chooser/pool preconditions inside handlers, and persisting multi-round/rest-of-duel effects via globals so they survive Locker + clone removal.
- Updated `.claude/skills/create-risk/wiring.md` to match.

