# Santa first delay → 1–2 min

Eddie: increase first Santa delay to between 1 and 2 minutes.

Was `FIRST_DELAY_MS = 2000` (hardcoded) so Santa was obviously alive on boot — testing leftover that felt too in-your-face. Now mirrors `betweenDelay`: `FIRST_DELAY_MS_MIN/MAX` 60–120s, random via `firstDelay()` at `armVisit`.

Between-visits already at 2–3 min (120–180s) from earlier tweak; first delay intentionally shorter band (1–2) so first appearance isn't as rare as later ones.
