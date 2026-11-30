# Maneuver_05Henry → +1 Parry (match printed Text)

## Ask
Eddie: Maneuver_05Henry has changed. Check card text and update.

## What / Why
`_05Henry::$Text` already reads **Duelist Maneuver: +1 [Parry]. Put Carlo into play at this location.** Maneuver still did the old **Wound the adversary → muster** path.

Updated `Maneuver_05Henry` to the Bruno `Maneuver_05Thomas` shape:
- Name: `+1 Parry. Put Carlo into play at this location`
- `EventDuelCalculateManeuverValues`: `$event->parry += 1` + explanation
- `EventResolveManeuver`: muster at actor location (unchanged)
- Dropped wound + adversary-liveness skip

Availability gates unchanged (IN_DUEL, Duelist actor via queryCard, owner on DUELING_LINE).

Also fixed `pattern-e.md` which still documented Henry as the wound+muster exemplar — would re-break this next time an agent mirrors the skill.

## Not touched
Card stats / Traits / intervene / hand→play bans — only asked for Maneuver. Image vision also claimed Wound + different Riposte/Parry strip; trusted `$this->Text` per ask.

## Unfinished
No `Maneuver_05Henry` regression suite yet (Thomas/Coleman also lack dedicated suites).
