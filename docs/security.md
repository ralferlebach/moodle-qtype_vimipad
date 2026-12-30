Security
========

The assurance case of the question type. What it takes from the activity is described in https://github.com/ralferlebach/moodle-mod_vimipad/blob/main/docs/security.md

What users can expect
---------------------

1. Learners do not get the reference map: not in the page, not in its scripts, not in an error message.
2. A teacher gets a reference map only with the right to see its question, also when a question is copied to another course.
3. An answer is shown as text to those who mark it, whatever it contains.
4. Who may see an attempt or a question is decided by Moodle.

What users cannot expect
------------------------

* The review option "Right answer" does not show the reference map. Reports name the number of its concepts and relations only.
* Moodle stores every answer that is sent, before the question can refuse it. The size of a request is limited by the server only (`post_max_size`).
* What counts is the answer as it is stored, with any spaces around the map. Up to 5,242,880 bytes it is shown and marked. Beyond that, or if it is no map, it gets no mark, and a message says so.
* While somebody is working, the editor then has the last answer that can be shown, no matter whether it was sent or saved by Moodle in between. If the learner had emptied the answer after that, it stays empty. A review never shows an earlier answer instead.
* An answer of nothing but spaces is an empty one. That is no fault. A map that breaks a rule of the question, such as another diagram type, is shown so that it can be corrected, but gets no mark.
* The mark compares words and connections. It does not understand them. A teacher can change it.

Likely threats, and what stands against them
--------------------------------------------

| Threat | Countermeasure | Where | Tests |
|---|---|---|---|
| Getting a reference map of somebody else through the form | the number of the question that is sent is not believed; Moodle's opened question and the right to view it count | `questiontype.php` | `reference_access_test`, `question_page_test` |
| Reading the reference map in an attempt or a preview | it is never handed to the output | `renderer.php` | `walkthrough_test`, story T4 |
| Points for an empty or broken answer | such answers are incomplete or invalid and get no mark | `question.php` | `walkthrough_test`, story S6 |
| Script in an answer | the editor draws text; everything else is escaped | `renderer.php` | `walkthrough_test`, story S5 |
| Huge or broken answers | Moodle stores them, but they get no mark and do not reach the page, which has the last map that can be shown and a message instead | `question.php`, `renderer.php` | `response_policy_test`, `response_limit_test` |

Untrusted are answers, settings that a form sends, uploaded files, Moodle XML and backups. The question type uses no cryptography
and stores no personal data of its own: answers belong to the question engine. How all this is checked is in CONTRIBUTING.md.
