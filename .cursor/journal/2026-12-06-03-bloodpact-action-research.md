# _05Bloodpact (Signed in Blood) — Action research

## Ask
Research the closest existing patterns for implementing Bloodpact's Action:
"Action: Wound your performer • Reveal the top six cards of the City Deck. You may lose control of a location to recruit a revealed Mercenary to this location at -1 cost. Sink the rest. (Your performer may parley.)"

## Key findings

### 1. Base class: SchemeAction (not SchemeCityAction)
Printed keyword is **Action:** (not City Action). The card text says "your performer" — but the **performer doesn't need to be in the City**. The reveal is from the City Deck (global), not tied to performer's location. The recruit destination is "this location" = the lost-control location (see below). "Wound your performer" is a cost, the performer could be Home or City.

Per `actions.md` Pattern docs: `SchemeCityAction::isAvailableToPlayer` requires `count(getCharactersInCityByPlayerId) > 0`. A plain **Action:** that doesn't require a city performer uses `SchemeAction`. Since the performer can wound from anywhere and the recruit goes to the lost-control location (not performer's location), this needs `SchemeAction` with `RequiresPerformerSelected = true`.

BUT: Parley — if performer may parley, they normally must be at the location with the mercenary. And the Mercenary doesn't exist in the city yet — it's being recruited directly from revealed cards. So "your performer may parley" is a custom parley (the discount channel, not the normal city parley flow). Need to decide: `SchemeAction` with custom performer filter.

### 2. "this location" = the location you lose control of
The text: "You may lose control of a location to recruit a revealed Mercenary **to this location**". The antecedent of "this location" is "a location" = the one you lose control of. NOT the performer's location.

This is unique — Kaspar recruits to performer's location; this recruits to the surrendered location.

### 3. -1 cost = set DISCOUNT to 1 before entering pay state
The `-1 cost` is printed on the card itself, not from getParleyDiscount. It applies regardless of parley. When parley is chosen, the discount is computed as: `getParleyDiscount(performer, true) + 1` (the printed -1). The `+1` is the fixed scheme discount.

Pattern: `Game::DISCOUNT` is set before `createEnteringPayStateEvent`. The `-1` adds to whatever parley discount exists. In `stRecruitComputeDiscount` the discount is recomputed from `getParleyDiscount` — but that only runs for NORMAL_RECRUIT_TYPE flow. For custom flows (Kaspar/Silver Tongue), the action sets DISCOUNT directly.

For Bloodpact: custom RECRUIT_TYPE needed, set DISCOUNT = 1 (or 1 + parley discount) before entering pay.

### 4. No existing stub for Action_05Bloodpact
No `Action_05Bloodpact.php` exists. No `HIGH_DRAMA_PLAYER_TURN_05BLOODPACT` in States.php. No transitions in states.inc.php.

### 5. State ID: 405007
CardNumber = 7, Expansion 5. Natural slot = `405007`. GaryFlipped also has CardNumber=7 but uses `45505007` (challenge space) and `52105007` (duel space) — the `405007` HD player turn slot is free.

Sub-states: `4050072`, `4050073`, `4050074`, `4050075` all free.

### 6. Flow design

Multi-step HD states needed:
1. **State 1 (405007)**: After wound + reveal, show 6 revealed cards. If any Mercenaries found: "Choose a Mercenary to recruit" or Pass. If none: auto-sink, resolve.
2. **State 2 (4050072)**: Choose location to lose control of. `getLocationsPlayerCanLoseControl` from `Action_04039`.
3. **State 3**: Enter recruit pay flow? Or custom pay state? 

Alternative simpler flow:
1. `handleEvent(EventActionTriggered)`: wound performer, reveal top 6 → stash in REVEALED_CARDS/CHOSEN_CARD → transition "05Bloodpact"
2. State 1: show revealed cards, filter to Mercenaries. Player picks one or Passes.
3. If Pass: sink all, ActionResolved.
4. If pick: State 2 → choose location to lose control of.
5. After lose control: set up recruit globals (CHOSEN_CARD=merc, DISCOUNT=1, PERFORMER_PARLEYED if parley, RECRUIT_TYPE=BLOODPACT_TYPE) → enter standard recruit pay state.

### 7. Parley handling
"Your performer may parley" = Parley Yes/No choice before pay. If yes: add performer's Influence as discount. If no: just the -1.

Options:
A. Add a Parley Yes/No state between merc pick and location pick (like Kaspar 01035)
B. Add Parley Yes/No after location pick, before pay
C. Enter PARLEYABLE framework state (like Silver Tongue 04059)

Silver Tongue enters `HIGH_DRAMA_RECRUIT_ACTION_PARLEYABLE` which checks Negotiable. But Bloodpact's merc isn't at a location yet — it's being recruited from revealed cards.

Best approach: custom Parley Yes/No state (like Kaspar 01035_4) after merc selection. If merc is Negotiable → show Parley choice. If not → skip to location pick.

### 8. Reference files ranked

| File | Pattern used |
|---|---|
| `Action_01035v2` | Closest: reveal from city deck → pick mercenary → parley → recruit. Single merc (first found), not chooser. |
| `Action_01180` | Multi-card reveal → choose one → sink rest. Equip, not recruit. |
| `Action_04037` | Multi-card peek → choose one to add or sink all. City deck top N. |
| `Action_04039` | Lose control of location as cost. `getLocationsPlayerCanLoseControl`. |
| `Action_04034` | Opponent loses control (SchemeCityAction). |
| `Action_04059` | Custom RECRUIT_TYPE + enters PARLEYABLE framework. Silver Tongue. |
| `Action_01134` | Multi-card city deck peek → choose among them. Stored as JSON in CHOSEN_CARD. |

### 9. Sink mechanics
`EventFactory::createCardAddedToCityDeckEvent($playerId, $cardId, false)` — the `false` = bottom of deck (sink). Used in Action_01180, Action_04037, Action_01035v2.

### 10. RECRUIT_TYPE needed
New `BLOODPACT_RECRUIT_TYPE = 5` in Game.php. Back from pay needs to return to Bloodpact states, not basic recruit states. Same pattern as `KASPAR_V2_RECRUIT_TYPE` → `backKasparV2`.
