Architecture
============

A question whose answer is a map. The learner draws in the editor of mod_vimipad; the answer is the map as JSON.

| Actor | Does | Decided by |
|---|---|---|
| Learner | draws and changes an answer in an attempt | the activity, usually a quiz |
| Teacher | writes questions, uploads a reference map, looks at attempts, regrades | rights on questions and on the quiz |
| Moodle | question bank, attempts, behaviours, marks, backup | core |

| Part | Where | Task |
|---|---|---|
| Question type | `questiontype.php` | settings, versions, import, export, files, the reference map |
| Question | `question.php` | whether an answer is complete, comparing it with the reference map, minimum numbers |
| Form | `edit_vimipad_form.php` | settings and upload of the reference map |
| Output | `renderer.php`, `amd/src/` | mounts the editor on a hidden field, or a map to look at |

An answer without any element is no answer. With a reference map the mark comes from
`\mod_vimipad\api\score`, without one from the minimum numbers. A question that has neither needs a teacher.

The reference map belongs to a version of a question. A new version takes it over from the version that Moodle
has opened, and a copy only if its author may see that question. It is not sent to learners.

Interfaces to the outside
-------------------------

| Interface | Direction | Description |
|---|---|---|
| Question type of Moodle | in | the methods that `question_type`, `question_graded_automatically` and `qtype_renderer` define |
| Fields of the form in an attempt | in | `answer`: a map as JSON, see https://github.com/ralferlebach/moodle-mod_vimipad/blob/main/docs/design/public-api.md |
| `\mod_vimipad\api`, `\mod_vimipad\profile`, `mod_vimipad/editor_lazy` | out | checking, scoring and drawing maps |
| Moodle XML, backup | in and out | settings and reference map |

The question type has no web services and no pages of its own, and opens no connections to other servers.
