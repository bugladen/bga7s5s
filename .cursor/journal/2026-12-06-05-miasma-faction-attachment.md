# _05Snek (Miasma) Faction Attachment

## Context

User asked to finish "Class 05Miasma" via create-faction-attachment skill; no translation wrappers (CAD test). Card lives as `_05Snek.php` (image `05Snek.jpg`, subtitle Ssssssssssnek, printed name Miasma / CAD-11). Not renaming to `_05Miasma` — CAD code-name file pattern matches Clap/Terraria/Wardog.

Prior session: `_05Clap` leave-play→hand + Covert Technique wound-self • wound-adversary.

## Text → patterns

1. **Stat mods** — Resolve +1; Riposte 1 / Parry −1 / Thrust 1 from art. Stub had Parry=1 — wrong.
2. **`<b>Reaction:</b> When the equipped character's adversary would resolve a Maneuver or Technique, wound the equipped character • Cancel the effects.`** — Pattern D hard cancel (01146b / 01047 bones) + wound cost (left of •), **not** Torres Cloak cancel-unless-discard (03044).

## WHY this reaction shape

- Listen `EventTechniqueActivated` / `EventManeuverActivated` + `HIGH_PRIORITY` — Resolve still queued; default REACTION_PRIORITY loses the race.
- Adversary gate = `_03044::isAdversaryActivating` (character id vs player id). Do **not** copy `Reaction_01047`'s broken compare.
- Cost = wound equipped host (Clap/Excalibur wound-as-cost). No engage. No survivability gate (Daniella).
- Effect = hard cancel like 01146b (`delete*Events` + clear `CHOSEN_*` + `*Canceled`). Capture `CHOSEN_TECHNIQUE_IS_MAIN` before delete.
- Pass clears ids, does not `setUsed`.
- Single-decision — no multi-stage threat; cancel-first-unless-discard is the wrong pattern here.

## Alternatives rejected

- **Copy 03044 multi-stage:** printed text has no "unless they discard."
- **Copy 01047 id compare:** mixes player/character ids.
- **Rename file to `_05Miasma`:** image/class scaffolding is Snek; CAD uses code names.

## Constructor notes

- WealthCost 1 from coin; CardNumber 11 (CAD-11); Title "Ssssssssssnek"; Vodacce.
- Traits: Sorcery / Animal / Serpent / Familiar / Unique — add **Serpent** to TraitNames (missing).

## Done

- `_05Snek` + `Reaction_05Snek` + TraitNames Serpent + `Card_05Snek_Test` (7 green).
- Skill: SKILL shape row + pattern-d wound-cost hard cancel + references row.
- Used `notify->all` (CAD style), not deprecated `notifyAllPlayers`.
