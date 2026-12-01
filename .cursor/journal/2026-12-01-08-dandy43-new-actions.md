# _05Dandy43 text rewrite — drop setup/renown, three new Actions

## Ask
Eddie: Dandy43 text changed. No longer draws during setup, no longer has Influence ± Renown at location. Remove old two Actions; implement the three new ones from Text.

## New Text (already on the card)
1. **Action:** Engage Claude • Pressure your Valet's location with Influence. If successful, claim it. Unlimited.
2. **City Action:** Draw a card for each City location you control.
3. **City Action:** Pay 2 Wealth • Muster a Valet at this location from out of play.

## WHY decisions

### Strip passives hard
Deleted the entire UnclampedInfluence / AppliedRenownPenalty / foldAttachmentInfluence / setup-draw stack from `_05Dandy43`. Also removed `_05Dandy43` from Éventail `_02027` absorbImmediateInfluenceDelta — that hook only existed because Dandy43 shared the Renown chip rebuild. Leaving it would call a method that no longer exists.

### Action a — pressure Valet site, not Claude's
Printed "Pressure your **Valet's** location". Claude engages (cost) but the pressure site can differ from Claude. `resolvePressureLocation` returns `performer->Location` when `CHOSEN_PERFORMER` is set, so we clear performer to 0 and set `CHOSEN_LOCATION` (Pack Tactics / Action_03054 destroy path). Claude still contributes Influence only if he is at the Valet site (standard location totals).

Multiple Valets at different City sites → picker state (`05Dandy43a`). One unique site → engage+pressure on trigger. Valets at Home ignored (no claimable City pressure).

Unlimited → `setUsed(false)` on `EventLocationPressureResult` after ActionResolved (04cd09 shape). No win-ties bit — text does not say succeed if tied.

### Action b — draw per controlled City
Gate offer on ≥1 controlled City (drawing 0 is a no-op). Count via `getControllerForLocation` (Control_ global), not `CityLocation->Controller`. No sub-state.

### Action c — muster Steward / Retainer from OOP
Known Valet classes: `05Steward`, `05Retainer` (Attendants). Musterable = that class not already in play for the player. First muster creates via `createCardInLocation(Purgatory)` (Snow White / Nevermore). Remuster finds Purgatory / locker / discard.

Reuse state ids: `05DANDY43B` = wealth pay (`05Dandy43c` transition), `05DANDY43B_2` = Valet class buttons when both musterable. Single musterable → muster inline after pay queue (discard+muster both flush through EVENTS). Wealth already paid → no Back on step 2.

Deleted `State_highDramaPhase05Dandy43a_2` / `05DANDY43A_2` constant (old renown destination picker).

### Stats
Left constructor stats as on the card file (Resolve 7 / Combat 2 / Finesse 1 / Influence 2 / CrewCap 7 / Panache 6). Old tests expected clone-era 8/4/6 — updated.

## Files
- `_05Dandy43.php` — lean Leader + three Actions
- `Action_05Dandy43a/b/c.php` — pressure / draw / muster
- States a, b, b_2 rewritten; a_2 deleted
- `states.inc.php` keys `05Dandy43a` / `05Dandy43c` / `05Dandy43c_2`
- JS cad enter/leave/buttons + EventHandlers wealth only on b
- `_02027.php` — drop Dandy43 absorb
- `Card_05Dandy43_Test.php` — 13/13 PASS

## Skill update (same day, later)
Eddie asked to fold session learnings into create-character:
- SKILL rows: remote-site pressure + Unlimited; draw per controlled City; muster Trait from OOP; Unlimited keyword
- pattern-c: three new subsections + Action_05Dandy43a/b/c in the exemplar table
- references: `_05Dandy43` + three Actions (and note Éventail absorb not needed)
- checklist 129–132 + CAD id list includes `_05Dandy43` / `_05Retainer`

## Unfinished
- Real v4.3 art upload still pending from clone journal
