// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/** Environment for the qtype_vimipad Playwright user stories. */

export interface TestUser { username: string; password: string; fullname: string; }

export interface QtypeEnv {
    baseURL: string;
    /** The quiz view path, e.g. /mod/quiz/view.php?id=42. */
    quizPath: string;
    /** The quiz course module id, for startattempt. */
    quizCmid: string;
    /** The question bank of the course. */
    bankPath: string;
    /** The preview of the question in the bank. */
    previewPath: string;
    teacher: TestUser;
    student: TestUser;
    /** The folder of the reference maps, and the attempt that has them as answers. */
    referenceDir: string;
    referenceAttempt: string;
    referenceCmid: string;
    /** Another student of the course, for the question what others can see. */
    other: TestUser;
}

/**
 * Read the environment, throwing a clear error if the seed step has not run.
 *
 * @returns The resolved environment.
 */
export function readEnv(): QtypeEnv {
    const need = (name: string): string => {
        const value = process.env[name];
        if (!value) {
            throw new Error(`Missing ${name}. Run tests/playwright/seed.php first (see README.md).`);
        }
        return value;
    };
    return {
        baseURL: process.env.VIMIQTYPE_BASE_URL ?? 'http://localhost:8000',
        quizPath: need('VIMIQTYPE_QUIZ_PATH'),
        quizCmid: need('VIMIQTYPE_QUIZ_CMID'),
        bankPath: need('VIMIQTYPE_BANK_PATH'),
        // Since Moodle 5.0 the bank is an activity, before it belonged to the course.
        previewPath: `/question/bank/previewquestion/preview.php?id=${need('VIMIQTYPE_QUESTION_ID')}`
            + (Number(process.env.VIMIQTYPE_BANK_CMID) > 0
                ? `&cmid=${process.env.VIMIQTYPE_BANK_CMID}` : `&courseid=${need('VIMIQTYPE_COURSE_ID')}`),
        referenceDir: need('VIMIPAD_REFERENCE_DIR'),
        referenceAttempt: need('VIMIQTYPE_REFERENCE_ATTEMPT'),
        referenceCmid: need('VIMIQTYPE_REFERENCE_CMID'),
        teacher: {
            username: need('VIMIQTYPE_TEACHER'),
            password: need('VIMIQTYPE_TEACHER_PASS'),
            fullname: process.env.VIMIQTYPE_TEACHER_NAME ?? 'Tay Teacher',
        },
        other: {username: need('VIMIQTYPE_OTHER'), password: need('VIMIQTYPE_OTHER_PASS'), fullname: 'Ola Other'},
        student: {
            username: need('VIMIQTYPE_STUDENT'),
            password: need('VIMIQTYPE_STUDENT_PASS'),
            fullname: process.env.VIMIQTYPE_STUDENT_NAME ?? 'Sam Student',
        },
    };
}

/**
 * Log a user in through the standard Moodle login form.
 *
 * @param page The Playwright page.
 * @param baseURL The site base URL.
 * @param user The user to log in as.
 */
export async function login(page: import('@playwright/test').Page, baseURL: string, user: TestUser): Promise<void> {
    for (let attempt = 1; attempt <= 3; attempt++) {
        await page.goto(`${baseURL}/login/index.php`);
        // The login page's own script empties the password field when it starts, so
        // typing before it has run submits a blank password.
        await scriptsReady(page);
        await page.locator('#username').fill(user.username);
        await page.locator('#password').fill(user.password);
        // Sometimes that script starts later still, and Moodle answers a blank password
        // with its error message. So look for either outcome, and try again at once.
        await page.locator('#loginbtn').click();
        await page.locator('#loginerrormessage, body:not(.pagelayout-login)').first()
            .waitFor({state: 'attached', timeout: 30_000});
        if (await page.locator('#loginerrormessage').count() === 0) {
            return;
        }
    }
    throw new Error(`Moodle refused to log in ${user.username}.`);
}

/**
 * Wait until Moodle's scripts have started, so that buttons they bind react.
 *
 * @param page The Playwright page.
 */
export async function scriptsReady(page: import('@playwright/test').Page): Promise<void> {
    await page.waitForFunction(() => {
        const pending = (window as unknown as {M?: {util?: {pending_js?: unknown[]}}}).M?.util?.pending_js;
        return document.readyState === 'complete' && Array.isArray(pending) && pending.length === 0;
    }, undefined, {timeout: 30_000});
}

/** A reference map of ViMi Pad, and how to compare a drawing with it. See its tests/fixtures/representation/browser.js. */
export interface ReferenceMap {id: string; profile: string; stored: {nodes: object[]}}
export interface Reference {
    maps: ReferenceMap[];
    deviationsOf: (svg: import('@playwright/test').Locator, map: ReferenceMap, suite: string, path: string) => Promise<string[]>;
}
