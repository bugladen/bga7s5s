# Santa debug immediate flag

Eddie: debug flag so Santa flies across immediately (no 1–2 min first wait / 2–3 min between).

Added `window.SANTA_DEBUG_IMMEDIATE` next to `CITY_HALLOWEEN` / `CITY_CHRISTMAS` (default `0`). When `1`, `firstDelay()` and `betweenDelay()` return 0 — flyby still uses normal ARRIVE/PARK/SPEECH/DEPART timings so we can see the animation, just without sitting on the long timers.

WHY a dedicated window flag instead of tying to `window.isDebug`: studio always has isDebug true, and we don't want every studio table to spam Santa on boot. Flip intentionally when tuning, leave 0 for deploy.
