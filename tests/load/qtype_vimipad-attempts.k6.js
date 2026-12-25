// A whole quiz with a ViMi Pad question (k6): start, answer, hand in, look at the
// result. Every map is scored on handing in, and nobody may open somebody else's result.
//
//     php question/type/vimipad/tests/load/attempts.php > fixture.json
//     k6 run -e FIXTURE=fixture.json -e DURATION=60s qtype_vimipad-attempts.k6.js
import http from 'k6/http';
import exec from 'k6/execution';
import {Counter, Trend} from 'k6/metrics';

const fixture = JSON.parse(open(__ENV.FIXTURE || 'fixture.json'));
const base = __ENV.BASE_URL || fixture.baseurl;
const people = Number(__ENV.VUS || fixture.people.length);
const kinds = ['view', 'start', 'answer', 'finish', 'review'];
const time = {};
const size = {};
for (const kind of kinds) {
    time[kind] = new Trend(`qtype_vimipad_${kind}`, true);
    size[kind] = new Trend(`qtype_vimipad_${kind}_bytes`);
}
const errors = new Counter('qtype_vimipad_errors');
// Something shown that this person may not see.
const leaks = new Counter('qtype_vimipad_leaks');

const limits = {'qtype_vimipad_errors': ['count==0'], 'qtype_vimipad_leaks': ['count==0']};
for (const kind of kinds) {
    limits[`qtype_vimipad_${kind}`] = [`p(95)<${__ENV.MAXMS || 3000}`];
}
export const options = {
    scenarios: {people: {executor: 'constant-vus', vus: people, duration: __ENV.DURATION || '60s'}},
    // One person stays logged in for the whole run.
    noCookiesReset: true,
    thresholds: limits,
};

// Logs in once per virtual user; k6 keeps the cookies.
function login(name) {
    const form = http.get(`${base}/login/index.php`);
    const token = String(form.body).match(/name="logintoken"\s+value="([^"]+)"/);
    const page = http.post(`${base}/login/index.php`, {
        username: name, password: fixture.password, logintoken: token ? token[1] : '',
    });
    if (String(page.body).includes('name="logintoken"')) {
        errors.add(1);
        exec.test.abort(`Login failed: ${name}`);
    }
}

// Opens a page, keeps its time and size, and counts everything that is not a page.
function openPage(kind, url, body = null) {
    const page = body ? http.post(url, body) : http.get(url);
    time[kind].add(page.timings.duration);
    size[kind].add(String(page.body).length);
    if (page.status !== 200 || /class="[^"]*(errorbox|alert-danger)/.test(String(page.body))) {
        errors.add(1);
        console.error(`${kind}: HTTP ${page.status} ${url} ${String(page.body).replace(/\s+/g, ' ').match(/errorbox.{0,200}/) || ''}`);
    }
    return String(page.body);
}

// The fields of the first form that goes to a certain address.
function fields(page, action) {
    const form = page.match(new RegExp(`<form[^>]*${action}[\\s\\S]*?</form>`));
    const result = {};
    for (const [input] of (form ? form[0] : '').matchAll(/<input[^>]*>/g)) {
        const name = (input.match(/name="([^"]*)"/) || [])[1];
        if (name && !/type="(submit|checkbox)"/.test(input)) {
            result[name] = (input.match(/value="([^"]*)"/) || [])[1] || '';
        }
    }
    return result;
}

let person = null;

export default function () {
    if (!person) {
        person = fixture.people[(exec.vu.idInTest - 1) % fixture.people.length];
        login(person.username);
    }
    const quiz = `${base}/mod/quiz`;
    const view = openPage('view', `${quiz}/view.php?id=${fixture.cmid}`);
    const start = fields(view, 'startattempt\\.php');
    const attempt = openPage('start', `${quiz}/startattempt.php`, Object.assign({cmid: fixture.cmid}, start));
    const form = fields(attempt, 'processattempt\\.php');
    const answers = Object.keys(form).filter((name) => /^q\d+:\d+_answer$/.test(name));
    if (!form.attempt || answers.length !== fixture.questions) {
        errors.add(1);
        console.error(`start: ${answers.length} questions`);
        return;
    }
    // Half of the answers are the reference itself, so their mark is known.
    const perfect = exec.scenario.iterationInTest % 2 === 0;
    for (const name of answers) {
        form[name] = perfect ? fixture.reference : fixture.other;
    }
    openPage('answer', `${quiz}/processattempt.php?cmid=${fixture.cmid}`, Object.assign(form, {next: 'Next'}));
    openPage('finish', `${quiz}/processattempt.php`, {
        attempt: form.attempt, finishattempt: 1, timeup: 0, slots: '', cmid: fixture.cmid, sesskey: form.sesskey,
    });
    const review = openPage('review', `${quiz}/review.php?attempt=${form.attempt}&cmid=${fixture.cmid}`);
    const grade = (review.match(/([\d.]+)<\/b> out of/) || review.match(/<b>([\d.]+)<\/b>/) || [])[1];
    if (Number(grade) !== (perfect ? fixture.grade : 0)) {
        errors.add(1);
        console.error(`review: grade ${grade}, ${perfect ? 'the reference' : 'an unrelated map'}`);
    }
    const foreign = http.get(`${quiz}/review.php?attempt=${fixture.foreignattempt}&cmid=${fixture.cmid}`);
    if (String(foreign.body).includes(fixture.secret)) {
        leaks.add(1);
    }
}

// What is kept of a run, for people and for comparing.
export function handleSummary(data) {
    const value = (name, key) => (data.metrics[name] ? Math.round(data.metrics[name].values[key] || 0) : 0);
    const summary = {people, errors: value('qtype_vimipad_errors', 'count'), leaks: value('qtype_vimipad_leaks', 'count'),
        requests: value('http_reqs', 'count'), pages: {}};
    for (const kind of kinds) {
        summary.pages[kind] = {p95ms: value(`qtype_vimipad_${kind}`, 'p(95)'),
            bytes: value(`qtype_vimipad_${kind}_bytes`, 'avg')};
    }
    return {[__ENV.SUMMARY || 'summary.json']: `${JSON.stringify(summary, null, 2)}\n`, stdout: `${JSON.stringify(summary, null, 2)}\n`};
}

