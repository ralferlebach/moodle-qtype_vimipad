# Changelog — qtype_vimipad

All notable changes to this plugin are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/) and the project uses plain
incremental release numbers.



## 1.2.0, build 2027010200

Needs mod_vimipad 2027010200. A candidate for 1.2.0, still MATURITY_ALPHA. The plugin itself works as in build 2027010100.

### Development
- A release now needs one start: the workflow "Release orchestrator" takes a tag, uses or starts the required checks on its commit, and publishes
  only if all of them are green. Files that are already published are never replaced. CONTRIBUTING.md describes it.
- Releases come with a bill of materials in the format CycloneDX 1.6.
- The test tools use glob 15, as versions before 15.0.14 have two known weaknesses. They are not part of the package.

### Documentation
- The README is shorter. It no longer repeats which combinations the pipeline tests, and no longer explains how to verify signed packages that are
  not there yet. It says where releases are published. The text of a signed release will have the command to verify it.

## 1.2.0-dev, build 2027010100

Needs mod_vimipad 2027010100. A state for development, not for real use.

### Changed
- In an answer, the copy of a concept stays in the containers of its original. If they are full, there is no copy but a message. This comes with
  mod_vimipad, and a browser story tests it here as well. (ralferlebach/moodle-mod_vimipad#60)

## 1.2.0-dev, build 2026123100

Needs mod_vimipad 2026123100. A state for development, not for real use.

### Changed
- In an answer, new and copied concepts get a free place. (ralferlebach/moodle-mod_vimipad#60)

## 1.2.0-dev, build 2026123002

Needs mod_vimipad 2026123002. A state for development, not for real use.

### Changed
- The canvas has no end, and tidying up works for the whole map or a part of it, gently or anew. Two buttons show the whole map
  or bring back the regular size of 100 %, in the review as well. (#18)
- An answer is drawn by its own diagram form, also if the question has another one by now. (#18)
- The review no longer shows greyed-out buttons for changes. (#18)

### Build and tests
- A browser story follows the 20 reference maps of mod_vimipad through an attempt and the review. (#18)

## 1.2.0-dev, build 2026123000

A state for development, not for real use.

### Fixed
- Size, display, message and points of an answer all go by the same value now, the one that Moodle has stored. Spaces
  around a map count towards the limit of 5 MB. Before, an answer that only spaces made too large got its points, but
  was not shown, and nothing said why. (#17)
- An answer of nothing but spaces is an empty one, whatever its size. (#17)
- Whoever had emptied their answer got an earlier map back if something that cannot be shown was stored after that. The
  answer stays empty now. (#17)
- The summary for reports counts no concepts in an answer that cannot be shown. (#17)

## 1.2.0-dev, build 2026122907

No changes to the plugin itself. A state for development, not for real use.

### Build and tests
- A test for answers that Moodle saves by itself in between: one that is too large or broken does not get into the page. (#17)

## 1.2.0-dev, build 2026122906

A state for development, not for real use.

### Fixed
- An answer that is too large or no map at all does not get into the page any more. Moodle stores such answers
  before the question can refuse them. Whoever is still working gets a message and their last map that can be
  shown, a review shows the message. There were no points for such answers before, and there are none now. (#17)

### Build and tests
- Tests with stored attempts for answers of the permitted size, one byte more, and for broken ones. (#17)

## 1.2.0-dev, build 2026122905

No changes to the plugin itself. A state for development, not for real use.

### Documentation
- GOVERNANCE.md says who decides, who has which role and who has access. CODE_OF_CONDUCT.md says how
  people treat each other here. (mod_vimipad #32)
- Commits have to be signed off, see CONTRIBUTING.md. It also says how dependencies are chosen. (mod_vimipad #32)
- docs/architecture.md describes the parts and interfaces, docs/security.md what is protected and how.
- The README has a quick start and says how to verify a download.

### Build and tests
- A release is signed: a statement by Sigstore says from which commit and by which workflow the ZIP was
  built. (mod_vimipad #32)

## 1.1.1, build 2026122904

A maintenance release after an external review. Works with mod_vimipad from build 2026122800.

### Fixed
- A new version of a question keeps the reference map of the question that Moodle has opened
  for editing. A copy takes the right to see the question it is made from. The question type
  relied on what the form said before. (#15)
- A map from which everything has been deleted again is no answer. It got points: all of them in
  a question without minimum numbers, half of them in one with a single minimum number. Attempts
  that are finished keep their points until somebody regrades them.
- An empty reference map is refused, and an answer is not compared with one. Every answer got
  no points. A question that has one asks a teacher to grade.

### Build and tests
- Browser stories for a map from which everything has been deleted, and for the preview.
- Tests for the rights on reference maps, through the page of Moodle and without it.
- Updates of the test tools and the GitHub actions.

## 1.1.0, build 2026122800

The first stable release after 1.0.0. The entries below, from "1.1.0-dev", say in detail what
has changed since then. Needs mod_vimipad 2026122800.

### After an update from 1.0.0
- In version 1.0.0 a question lost its reference map when it was edited or duplicated without
  a new file. Answers were then graded without it, mostly too high. The older version of the
  question still has the file. Upload it to the new version and then decide whether to regrade.
  Nothing is regraded by itself.

### Added
- A switch between canvas and list. The list shows the map in words, and everything can be
  done there with the keyboard. Until now an answer could not be read without seeing it.

### Documentation
- SECURITY.md promises a first response to a report within seven calendar days. (#4)

### Build and tests
- Checked once with the screen reader Orca. The same way is a browser story.
- The browser stories read a stored map in the list as well, where nothing can be changed.

## 1.1.0-dev, build 2026122502

### Build and tests
- A pull request from development to main is tested with mod_vimipad as it is on
  development. After the merge main is checked against main.

## 1.1.0-dev, build 2026122501

### Build and tests
- No known vulnerability of any level in the packages for testing. parse5 is at 8.1.1, so
  that no exception is left. Findings of a lower level are named in the log. (#4)

## 1.1.0-dev, build 2026122402

### Changed
- Profile, shapes and reference map are checked whenever a question is saved, by the form,
  by an import or by other code. What does not fit is refused with a message, and nothing
  of the question is stored. A backup is restored as it is, with a note in the log.
- An answer that does not count gets no score, instead of one that looks like a result. If
  the reference map cannot be used, a teacher has to grade. Attempts that were already
  graded change only when they are regraded.

### Fixed
- Editing or duplicating a question without a new file lost the reference map, and answers
  were then graded without it. Questions that have lost it need the file again.
- An import from Moodle XML lost the reference map.
- Pictures in the question text and in the general feedback were not shown.

### Build and tests
- A coverage figure that has a floor and is missing, or that has nothing to count, now fails
  the check, and so does code without a floor. Exceptions need a written reason.
- After each measurement the pipeline checks that every test file has run.

## 1.1.0-dev, build 2026122401

### Fixed
- Moving one element of an answer dropped the stored places and sizes of all others.
  Needs mod_vimipad 2026122401.

### Build and tests
- Every coverage figure is at least 90 %, and the pipelines fail below that. This holds
  for lines and branches, code that decides about access, AMD modules and changed lines.
- The measurement no longer crashes with Xdebug 3.5: only files of the plugin are
  measured, not what the tests put in place of the database.
- The browser stories run when somebody starts them, no longer at every push. They must
  have run on the commit before a release.
- The browser stories log in again at once if Moodle has emptied the password field.

## 1.1.0-dev, build 2026122400

### Changed
- A model solution without relations is met in full by the same concepts. Until now
  an identical answer got 40 %. Needs mod_vimipad 2026122400. Attempts that were
  already graded change only when they are regraded.

### Fixed
- Answers in Cyrillic, Greek, Arabic, Chinese, Japanese and Korean are compared by
  their letters. See the changelog of mod_vimipad.

### Build and tests
- The pipelines wait up to ten minutes for a branch of mod_vimipad that is behind,
  and then say which build is missing. Every job of a run uses the same commit.
- Coverage has separate figures for the code that decides about access and stored
  data.

## 1.1.0-dev, build 2026122301

### Build and tests
- Coverage counts lines and branches, separately for PHP and JavaScript, and shows
  the changed lines on their own. A missing report, one from another commit, or one
  that leaves out a file of the plugin stops the pipeline. The floors in
  .github/coverage.json warn until the maintainer confirms them.
- PHPCompatibility for PHP 8.2 to 8.4, and Semgrep with own rules for the ways data
  enters and leaves a Moodle plugin. Both are tried on examples first.
- The browser stories run on development as well, on Moodle 4.5 and 5.3.
- A release also needs the security workflow and the browser stories of both
  Moodle versions. A skipped PHP unit test fails the run.
- Tests for the question page, the editing form and saving. Load test of whole
  attempts up to the mark: tests/load/attempts.php.

## 1.1.0-dev, build 2026122300

### Fixed
- The list "Allowed shapes" in the question form was empty, so shapes could not
  be restricted. All shapes now have a name.

### Build and tests
- PHP 8.1 is no longer tested. The supported Moodle range is unchanged.
- The pipelines pin their actions, moodle-plugin-ci and PHPStan, keep coverage
  reports for PHP and JavaScript, and have a separate security workflow (npm
  audit, workflow checks, CodeQL, Scorecard) and Dependabot.
- mod_vimipad is resolved once per run, to one commit, for every job. The release
  check refuses runs with different commits, or a commit without a tag.
- A tagged release needs every check in .github/release-requirements.json,
  successful and on the commit that is packed. Missing, skipped or neutral checks
  stop it, and the published ZIP must be the one that was installed for the test.
- Developer scripts answer the web with 404 and an empty page, and are tested for
  it. Development files stay out of the release ZIP.
- PHPStan (level 5, with a baseline of reviewed findings) runs against a real
  Moodle code base.
- Accessibility stories: WCAG 2.2 A and AA rules with axe, use by keyboard alone,
  and use at 200 % zoom.
- Browser stories for creating a question and for an attempt up to the mark;
  JavaScript unit tests for the attempt.
- SECURITY.md and CONTRIBUTING.md; the README names the tested combinations, and
  its badge shows the release pipeline of main.

## 1.1.0-dev, builds up to 2026100601

- Development line after 1.0.0: MATURITY_ALPHA, release 1.1.0-dev. Version
  numbers now advance with every delivered build.

### Added
- Browser stories for drawing an answer: two concepts both appear and are in
  the submitted answer with real ids (S3), and a concept can be dragged (S4).

### Added
- Plugin logo added as pix/qtype_vimipad-icon-color-200.png and .svg. The
  monochrome icon now matches mod_vimipad's: pix/monologo.svg, and pix/icon.svg
  with the same drawing, because Moodle shows a question type's "icon" - the
  monologo fallback applies to activity modules only.

## 1.0.0 (2026-10-05)

### Changed
- First stable release: MATURITY_STABLE, release 1.0.0, build 2026100500. The
  whole ViMi Pad family moves to stable together and carries the same build.
- Declared and tested Moodle support extended to 5.3 ($plugin->supported =
  [405, 503]). Moodle 5.3 is now part of every PHPUnit, Behat and release matrix,
  excluded on PHP 8.1 and 8.2 because its composer.json requires PHP >= 8.3.
- README rewritten along the plugin template, with the family overview, the
  capabilities and scheduled tasks each plugin actually ships, and a badge
  linking to the project site.

## 1.0.0-RC1 - 2026-09-11

First release candidate. Maturity raised to MATURITY_RC.



### Added
- PHPUnit privacy tests (tests/privacy_provider_test.php). The plugin declared a
  privacy provider but had no test for it, so a broken reason string or a
  mismatched provider signature would only have surfaced when an administrator
  actually ran a data subject request.
- Playwright user-story suite (Teacher, Student) with a seed, a workflow and a
  video recorded on every run. See tests/playwright.
- Moodle 5.1 in development and release CI.
- The release workflow can pin the mod_vimipad dependency to an immutable tag or
  SHA and records the qualified SHA in the job summary; development runs still
  float on development.

## 0.2.6 - 2026-08-13

### Fixed
- The backup/restore test looked for the restored question in the course context.
  From Moodle 5.0 a question category can live in a question bank module inside
  the course, so the category context is no longer the course context and the
  test found nothing. It now matches the whole context subtree.
- The attempt scenario asserted the question's bank name, which an attempt page
  does not show; it now asserts the question text.

## 0.2.5 - 2026-08-12

### Fixed
- Added the missing CamelCaseNamespace exclusion to phpmd.xml.
- validation() delegates the reference check to reference_error(); the helper it
  was already calling had not actually been added, which would have been a fatal
  error the linters do not catch.

### Changed
- The AMD target can refresh the browserslist database with
  BROWSERSLIST_UPDATE=1 (off by default).

## 0.2.4 - 2026-08-12

### Fixed
- Allowed shapes were a free-text field carrying a vocabulary the editor does not
  use. They are now a multiselect built from the parent plugin's real shape set,
  validated against the chosen profile, so the browser and the server can no
  longer disagree about what the question permits.
- An existing reference map is revalidated when the profile or the shape
  restriction changes. Previously only a newly uploaded file was checked, so a
  teacher could switch the profile and leave a reference behind that learners'
  answers would be scored against despite being a different diagram type.
- Reference uploads are bounded before the file is read: the picker carries a
  maxbytes limit and the size is checked ahead of get_content(), since a draft
  area can be manipulated independently of the form.
- Removed the unused stubhint string left over from the preview version.

## 0.2.3 - 2026-08-12

### Changed
- Added phpmd.xml, a curated PHPMD ruleset; the plugin reports zero findings
  against it. Boolean web-service parameters and the vimipadform accessor naming
  are excluded with their reasons, since both are prescribed by published APIs.

## 0.2.2 - 2026-08-12

### Fixed
- The load seed pointed one directory too high when including config.php, so it
  could never bootstrap Moodle from question/type/vimipad/tests/load.
- The load targets in the makefile carried doubled line-continuation backslashes,
  which made the shell fail with "unexpected end of file".
- `make load-seed` now fails when the seed script fails, instead of reporting
  success and writing an empty .load-env.

## 0.2.1 - 2026-08-12

### Added
- Load-test harness (tests/load): seed, JMeter plan and k6 script, plus a README.
  This plugin exposes no web service, so the runs are session-based: they log in
  (handling Moodle one-time logintoken) and request the pages a learner actually
  meets. Not distributed (export-ignore), downloads and results gitignored.

## 0.2.0 - 2026-08-12

First beta. Maturity raised from ALPHA to BETA.

### Tests
- Boundary coverage for what a response may be: oversized, malformed, wrong
  profile, disallowed shape, unrestricted shapes, and shape-list parsing.
- Backup and restore roundtrip proving the reference map, profile and shape
  restriction survive a course backup into a new course.
- A behat scenario covering a real quiz attempt showing the embedded editor.
- The test helper now provides edit form data for the reference template, so
  generator-created questions can exercise the scored and constrained path.

## 0.1.7 - 2026-08-12

### Fixed
- Attempt responses are validated against the public ViMi Pad map policy before
  they are accepted or graded. A forged quiz POST could previously store any
  string that merely parsed as JSON, including documents the editor could never
  produce and that the scorer then partly ignored.
- Allowed node shapes are now actually applied: they constrain the embedded
  editor and are enforced server-side. The setting was stored, backed up and
  restored but never used, so the UI promised a restriction that did not exist.
- Reference map uploads are validated the same way rather than only being checked
  for parseable JSON.
- Corrected docblocks that still described the question as manually graded with a
  plain-text response area.

## 0.1.6 - 2026-08-10

### Added
- Behat scenarios (tests/behat/edit.feature): a generated ViMi Pad question
  appears in the course question bank, and a teacher can create one through the
  question form. Fills the previously empty behat CI job.

## 0.1.5 - 2026-08-10

### Fixed
- The embedded editor now receives the profile form config (via the new
  mod_vimipad 0.9.4 embed), so nodes and relations can actually be created and
  the arrange action no longer pushes new nodes off the canvas.
- The learner journal and the graphic export are hidden in the embedded editor
  (mod_vimipad embedded mode). The map is auto-captured on every edit; there is
  no separate submit/snapshot step.
- Dependency raised to mod_vimipad 2026080804 (0.9.4).

## 0.1.4 - 2026-08-10

### Added
- Question-engine walkthrough tests (deferred feedback): structural full/partial,
  reference full/partial and the empty-response (gaveup) path, driving a whole
  attempt lifecycle through the engine. Test helper gains 'structural' and
  'reference' question variants.

## 0.1.3 - 2026-08-10

### Changed
- The attempt response area now embeds the interactive ViMi Pad editor
  (mod_vimipad/editor_lazy mountValue) instead of a plain-text field. The map is
  a hidden value mirrored on every edit; submitted attempts render read-only.
  Editor language strings are preloaded from mod_vimipad, not duplicated here.
- Dependency raised to mod_vimipad 2026080802 (0.9.2), which provides the
  value-backed editor embed.

## 0.1.2 - 2026-08-10

### Changed
- Reference grading is now delegated to the mod_vimipad public scoring facade
  (`\mod_vimipad\api\score`) instead of a scorer local to this plugin, so a
  question is graded by exactly the same engine as the ViMi Pad activity. The
  question-type-specific structural-minimum grading (used when no reference map
  is set) stays local.
- Dependency raised to mod_vimipad 2026080801 (0.9.1), which introduces the
  scoring facade.

## 0.1.1 - 2026-08-10

### Changed
- Question-type icon redrawn as a neutral monochrome glyph so it matches the
  other icons in the question-type chooser.
- The reference map (Musterloesung) is now provided by uploading a ViMi Pad JSON
  export instead of pasting into a free-text field. Invalid JSON is rejected in
  the editing form; an existing reference map is preserved when a question is
  edited without uploading a new file.

## 0.1.0 — 2026-08-10

First public stub of the ViMi Pad question type.

### Added
- Question type scaffold: `questiontype.php`, `question.php`, editing form,
  renderer, options table (`qtype_vimipad_options`) and backup/restore.
- Automatic grading: a self-contained, deterministic structural scorer
  (`\qtype_vimipad\local\scorer`) grading the learner's map against an
  author reference map (recall of nodes and relation triples) or, when none is
  set, against configurable minimum node/relation counts.
- Consumption of the mod_vimipad public API: the diagram-profile list in the
  editing form comes from `\mod_vimipad\profile\profiles`.
- Hard dependency on `mod_vimipad` (2026080800 / 0.9.0), English and German
  language packs at parity, and a null privacy provider.

### Known limitations (next steps)
- The response area is a plain-text field carrying the serialised map; the
  interactive editor embed (ViMi Pad `ServiceTransport` bound to the attempt)
  is not wired yet.
- Grading uses a scorer local to this plugin because mod_vimipad's real scorers
  (`vimipadassess`) are not yet exposed through its stable public API. Delegating
  to a public scoring facade is the intended long-term design.
