# Roadmap

**Now: v0.1** (the free scope in SPEC §7, and every **v0.1** row of the parity table in SPEC §4). The planner fills this repo's queue with `ready` issues from SPEC.md; the developer takes the highest-priority, then oldest, pickable one (factory DECISIONS rows 90, 94 and 108).

**Build order:** Milestone 1: `Plugin`, `Field_Names`, `Form_Detector`, `Submission_Cleaner` and the Contact Form 7 adapter (F2, F3); §15 item 2 is settled first. Milestone 2: `Script_Loader` and the script's `Tag_Reader` and `Field_Filler` (F1, F5). Milestone 3: `Consent_Gate` and `Session_Store` (F4). Milestone 4: the Fluent Forms adapter, `Privacy_Text`, the page-weight budget and the nothing-else suite (F5, §10).

**Then: v0.2** (SPEC §7, "Scope of v0.2": WPForms, F6 and F7). v0.2 issues do not wait for a v0.1 release.

**v0.2 build order:** Step 1: `Field_Filler` fills a text input inside a `perflead-<name>` container, with its JS unit test and the size check (F6). Step 2: `WPForms_Adapter` detection through `Form_Detector` and the script loading (F6). Step 3: `WPForms_Adapter` clean-up through `Submission_Cleaner` (F7). Step 4: the WPForms Playwright spec and the nothing-else suite re-run with WPForms active (F5, §10).

**Held for Mike:** other click ids (`fbclid`, `msclkid`) and more form plugins (SPEC §15 item 6). `gclid` is decided: v0.2, opt-in (SPEC §7, issue #70).

**Next:** feedback from the first users, then the Pro candidates in SPEC §7 (in the Pro repo, once v0.1 ships).
