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

/**
 * User-story browser tests for qtype_vimipad, grouped by role. Each test records
 * a video on every run - see playwright.config.ts. Requires a seeded,
 * running site (see seed.php).
 */

import {test, expect, Page} from '@playwright/test';
import {readEnv, login, scriptsReady} from './support/env';

const env = readEnv();

test.describe('qtype_vimipad - Teacher stories', () => {
    // T1: the seeded question shows in the course question bank.
    test('T1 - a ViMi Pad question appears in the question bank', async ({page}) => {
        await login(page, env.baseURL, env.teacher);
        await page.goto(`${env.baseURL}${env.bankPath}&lang=en`);
        await expect(page.getByText('States of water').first()).toBeVisible({timeout: 20_000});
    });

    // T2: the quiz built from that question is visible to the teacher.
    test('T2 - the quiz with the ViMi Pad question is available', async ({page}) => {
        await login(page, env.baseURL, env.teacher);
        await page.goto(`${env.baseURL}${env.quizPath}&lang=en`);
        await expect(page).not.toHaveURL(/\/login\//);
        await expect(page.getByRole('heading', {name: /Water quiz/i}).first()).toBeVisible({timeout: 20_000});
    });

    // T3: a teacher writes a question through the form and finds its settings again.
    test('T3 - a question created through the form keeps its settings', async ({page}) => {
        await login(page, env.baseURL, env.teacher);
        await page.goto(`${env.baseURL}${env.bankPath}&lang=en`);
        await scriptsReady(page);
        const name = 'Made by hand ' + Date.now();
        await page.getByRole('button', {name: /Create a new question/}).click();
        const chooser = page.getByRole('dialog', {name: /Choose a question type/});
        await chooser.getByText('ViMi Pad', {exact: true}).first().click();
        await chooser.getByRole('button', {name: 'Add', exact: true}).click();

        await page.locator('#id_name').fill(name);
        await scriptsReady(page);
        await page.frameLocator('#id_questiontext_ifr').locator('body').fill('Draw a process.');
        const expand = page.getByRole('button', {name: 'Expand all'});
        if (await expand.count() > 0) {
            await expand.click();
        }
        await page.locator('#id_profile').selectOption('flow');
        await page.locator('select[name="allowedshapes[]"]').selectOption(['rect', 'diamond']);
        await page.locator('#id_minnodes').fill('2');
        await page.locator('#id_submitbutton').click();

        await expect(page.getByText(name).first()).toBeVisible({timeout: 20_000});
        await scriptsReady(page);
        const row = page.getByRole('row', {name: new RegExp(name)});
        await row.getByRole('button', {name: 'Edit'}).first().click();
        await page.getByRole('menuitem', {name: 'Edit question'}).click();
        await expect(page.locator('#id_name')).toHaveValue(name);
        await expect(page.locator('#id_profile')).toHaveValue('flow');
        await expect(page.locator('select[name="allowedshapes[]"]')).toHaveValues(['rect', 'diamond']);
        await expect(page.locator('#id_minnodes')).toHaveValue('2');
    });
});

/**
 * Start or continue the attempt and wait until the answer editor takes input.
 *
 * @param page The page.
 * @param user The learner.
 */
async function openAttempt(page: Page, user = env.student): Promise<void> {
    await login(page, env.baseURL, user);
    await page.goto(`${env.baseURL}${env.quizPath}&lang=en`);
    await page.getByRole('button', {name: /Attempt quiz( now)?|Re-attempt|Continue your attempt/i}).first().click();
    await expect(page.getByRole('group', {name: /Add concept/i})).toBeVisible({timeout: 30_000});
}

/**
 * Add a concept through the editor's add form.
 *
 * @param page The page.
 * @param label The concept label.
 */
async function addConcept(page: Page, label: string): Promise<void> {
    const group = page.getByRole('group', {name: /Add concept/i});
    await group.getByLabel(/Concept label/i).fill(label);
    await group.getByRole('button', {name: /^Add$/}).click();
}

test.describe('qtype_vimipad - drawing an answer', () => {
    // Guards the regression where the value transport minted no ids: the
    // second concept never appeared and the answer held an empty map.
    test('S3 - two concepts both appear and are in the answer', async ({page}) => {
        await openAttempt(page);
        const stamp = Date.now().toString(36);
        const first = `Ice ${stamp}`;
        const second = `Steam ${stamp}`;
        await addConcept(page, first);
        await addConcept(page, second);

        const node = (label: string) => page.locator('.vimipad-canvas-node', {hasText: label}).first();
        await expect(node(first)).toBeVisible();
        await expect(node(second)).toBeVisible();

        // The field name contains a colon (q1:1_answer), so look the input up by
        // attribute rather than with an id selector.
        const editorId = await page.locator('.qtype_vimipad_editor').first().getAttribute('id');
        const valueId = editorId!.replace(/_editor$/, '_value');
        const answer = JSON.parse(await page.locator(`[id="${valueId}"]`).inputValue());
        const labels = answer.nodes.map((n: {label: string}) => n.label);
        expect(labels).toEqual(expect.arrayContaining([first, second]));
        for (const n of answer.nodes) {
            expect(n.stableid).toMatch(/^node_[0-9a-f]{12}$/);
        }

        // A copy lies on nothing either, and every place is in the answer.
        await node(first).click();
        await page.locator('.vimipad-node-dock').getByRole('button', {name: 'Duplicate node'}).click();
        const copies = page.locator('.vimipad-canvas-node', {hasText: first});
        await expect(copies).toHaveCount(2);
        const boxes = await Promise.all([copies.nth(0), copies.nth(1), node(second)].map(async one => (await one.boundingBox())!));
        boxes.forEach((a, i) => boxes.slice(i + 1).forEach(b => {
            expect(a.x < b.x + b.width && b.x < a.x + a.width && a.y < b.y + b.height && b.y < a.y + a.height).toBe(false);
        }));
        const after = JSON.parse(await page.locator(`[id="${valueId}"]`).inputValue());
        expect(Object.keys(JSON.parse(after.layoutjson).pos)).toEqual(
            expect.arrayContaining(after.nodes.slice(-3).map((n: {stableid: string}) => n.stableid)));
    });

    // Guards the regression where every drag was refused before it began.
    test('S4 - a concept in the answer can be dragged', async ({page}) => {
        await openAttempt(page);
        const label = `Water ${Date.now().toString(36)}`;
        await addConcept(page, label);
        const target = page.locator('.vimipad-canvas-node', {hasText: label}).first();
        await expect(target).toBeVisible();

        // Hovering waits until the page has stopped scrolling and the concept is under the pointer.
        await target.hover();
        const before = (await target.boundingBox())!;
        await page.mouse.down();
        await page.mouse.move(before.x + before.width / 2 + 160, before.y + before.height / 2 + 60, {steps: 12});
        await page.mouse.up();

        const after = (await target.boundingBox())!;
        expect(after.x - before.x).toBeGreaterThan(80);
    });
});


test.describe('qtype_vimipad - from the attempt to the mark', () => {
    // The model map is Water -> Ice. The learner draws Water and something else,
    // so the answer is partly right: neither nothing nor everything.
    test('S5 - an answer is saved, reopened, submitted, marked and reviewed', async ({browser}) => {
        test.setTimeout(120_000);
        const page = await (await browser.newContext()).newPage();
        const node = (label: string) => page.locator('.vimipad-canvas-node', {hasText: label});
        // Whatever a learner writes, it is text for those who read it.
        const second = 'Vapour <img src="x" onerror="window.vimiattack = 1"> & a<b 水';
        const harmless = async (p: Page) => {
            await expect(p.locator('.vimipad-canvas-node', {hasText: second})).toHaveCount(1, {timeout: 30_000});
            await expect(p.locator('img[src="x"]')).toHaveCount(0);
            expect(await p.evaluate(() => (window as unknown as {vimiattack?: number}).vimiattack)).toBeUndefined();
        };
        await openAttempt(page);
        // Earlier stories continue the same attempt, so start from what is there.
        const before = await page.locator('.vimipad-canvas-node').count();
        await addConcept(page, 'Water');
        await addConcept(page, second);
        await expect(page.locator('.vimipad-canvas-node')).toHaveCount(before + 2);
        const relation = page.getByRole('group', {name: /Add relation/i});
        await relation.getByLabel('Subject').selectOption({label: 'Water'});
        await relation.getByPlaceholder('Relation').fill('becomes');
        await relation.getByLabel('Object').selectOption({label: second});
        await relation.getByRole('button', {name: /^Add$/}).click();
        await expect(page.locator('.vimipad-canvas-relation')).not.toHaveCount(0);
        const value = page.locator('input[type="hidden"][name$="_answer"]');
        const drawn = JSON.parse(await value.inputValue());

        // Leave the page and come back: the same map, by identity and place.
        await page.getByRole('button', {name: 'Finish attempt ...'}).click();
        await expect(page.getByText('Summary of attempt').first()).toBeVisible();
        await page.getByRole('button', {name: 'Return to attempt'}).click();
        await expect(node('Vapour').first()).toBeVisible({timeout: 30_000});
        const reopened = JSON.parse(await value.inputValue());
        const ids = (map: {nodes: {stableid: string}[]}) => map.nodes.map(n => n.stableid).sort();
        expect(ids(reopened)).toEqual(ids(drawn));
        expect(reopened.layoutjson).toEqual(drawn.layoutjson);
        expect(reopened.nodes).toEqual(drawn.nodes);
        await harmless(page);

        await page.getByRole('button', {name: 'Finish attempt ...'}).click();
        // Without the scripts of the page the button does nothing.
        await scriptsReady(page);
        await page.getByRole('button', {name: 'Submit all and finish'}).click();
        await page.getByRole('dialog').getByRole('button', {name: 'Submit all and finish'}).click();

        // The review shows the map, takes no input and gives part of the mark.
        await expect(page).toHaveURL(/review\.php/);
        await expect(node('Vapour').first()).toBeVisible({timeout: 30_000});
        await expect(page.locator('.vimipad-canvas-node')).toHaveCount(before + 2);
        await expect(page.getByRole('group', {name: /Add concept/i})).toHaveCount(0);
        await expect(value).toHaveCount(0);
        await harmless(page);

        // The list says the same in words and offers no way to change it either.
        await page.getByRole('button', {name: 'List', exact: true}).click();
        const list = page.locator('.vimipad-listview');
        const concepts = list.locator('.vimipad-node-chips li');
        await expect(concepts).toHaveCount(before + 2);
        await expect(concepts.filter({hasText: 'Water'}).first()).toBeVisible();
        await expect(concepts.filter({hasText: 'Vapour'})).toHaveCount(1);
        await expect(list.getByRole('row', {name: /Water becomes Vapour/})).toHaveCount(1);
        await expect(list.getByRole('button', {disabled: false})).toHaveCount(0);
        await expect(list.getByRole('button', {name: /concept/i})).toHaveCount(0);
        await page.getByRole('button', {name: 'Canvas', exact: true}).click();
        const mark = await page.locator('.que.vimipad .grade').innerText();
        const points = Number(/Mark ([\d.]+) out of 1/.exec(mark)?.[1]);
        expect(points).toBeGreaterThan(0);
        expect(points).toBeLessThan(1);

        // Another student cannot open this attempt; the teacher sees the same mark.
        const review = page.url();
        const other = await (await browser.newContext()).newPage();
        await login(other, env.baseURL, env.other);
        await other.goto(review);
        await expect(other.locator('.vimipad-canvas-node')).toHaveCount(0);
        await expect(other.locator('body')).toContainText(/not your|cannot|permission|not allowed/i);
        const teacher = await (await browser.newContext()).newPage();
        await login(teacher, env.baseURL, env.teacher);
        await teacher.goto(review);
        await expect(teacher.locator('.vimipad-canvas-node', {hasText: 'Vapour'}).first()).toBeVisible({timeout: 30_000});
        await expect(teacher.locator('.que.vimipad .grade')).toContainText(mark.trim());
        await harmless(teacher);
        for (const p of [page, other, teacher]) {
            await p.context().close();
        }
    });

    // S6: somebody draws, changes their mind and hands in nothing. That is no answer, and there
    // is no mark for it, although the map in the page still has its profile and its settings.
    test('S6 - a map with everything deleted is no answer', async ({page}) => {
        await openAttempt(page, env.other);
        const value = page.locator('input[type="hidden"][name$="_answer"]');
        await addConcept(page, 'Water');
        await expect(page.locator('.vimipad-canvas-node')).toHaveCount(1);
        await page.getByRole('button', {name: 'Finish attempt ...'}).click();
        await expect(page.getByRole('cell', {name: 'Answer saved'})).toBeVisible();
        await page.getByRole('button', {name: 'Return to attempt'}).click();
        await expect(page.locator('.vimipad-canvas-node', {hasText: 'Water'})).toHaveCount(1, {timeout: 30_000});
        await page.getByRole('button', {name: 'List', exact: true}).click();
        await page.getByRole('button', {name: /^Delete concept/}).click();
        await expect.poll(async() => JSON.parse(await value.inputValue()).nodes).toEqual([]);
        await page.getByRole('button', {name: 'Finish attempt ...'}).click();
        await expect(page.getByRole('cell', {name: 'Not yet answered'})).toBeVisible();
        await expect(page.getByRole('cell', {name: 'Answer saved'})).toHaveCount(0);
        // Without the scripts of the page the button does nothing.
        await scriptsReady(page);
        await page.getByRole('button', {name: 'Submit all and finish'}).click();
        await page.getByRole('dialog').getByRole('button', {name: 'Submit all and finish'}).click();
        await expect(page).toHaveURL(/review\.php/);
        await expect(page.locator('.que.vimipad .state')).toHaveText('Not answered');
        await expect(page.locator('.que.vimipad .grade')).toHaveText('Marked out of 1.00');
        await expect(page.locator('.vimipad-canvas-node')).toHaveCount(0);
        await expect(page.getByRole('group', {name: /Add concept/i})).toHaveCount(0);
    });

    // S7: a copy belongs to the container of its original, here as in the activity. Where there is no room, nothing
    // gets into the answer.
    test('S7 - a copy stays in the container of its original, or there is none', async ({page}) => {
        await openAttempt(page, env.other);
        const value = page.locator('input[type="hidden"][name$="_answer"]');
        const nodes = (label: string) => page.locator('.vimipad-canvas-node', {hasText: label});
        const box = (x: number, y: number, w: number, h: number): string => JSON.stringify({x, y, w, h});
        const map = {
            profile: 'conceptmap', revision: 1, relations: [],
            nodes: [
                {stableid: 'node_000000000001', type: 'concept', label: 'Tight', metadatajson: '{"locked":true}'},
                {stableid: 'node_000000000002', type: 'concept', label: 'Roomy', metadatajson: ''},
            ],
            containers: [
                {stableid: 'cont_000000000001', type: 'group', label: '', geometryjson: box(930, 560, 140, 80), metadatajson: ''},
                {stableid: 'cont_000000000002', type: 'group', label: 'Large', geometryjson: box(1150, 400, 400, 400), metadatajson: ''},
            ],
            layoutjson: '{"v":1,"pos":{"node_000000000001":{"x":1000,"y":600},"node_000000000002":{"x":1350,"y":600}},"size":{}}',
        };
        // Drawn by somebody earlier: stored with the answer, and opened again.
        await value.evaluate((input, json) => { (input as HTMLInputElement).value = json; }, JSON.stringify(map));
        await page.getByRole('button', {name: 'Finish attempt ...'}).click();
        await expect(page.getByRole('cell', {name: 'Answer saved'})).toBeVisible();
        await page.getByRole('button', {name: 'Return to attempt'}).click();
        await expect(nodes('Roomy')).toHaveCount(1, {timeout: 30_000});
        const copy = async (label: string): Promise<void> => {
            await nodes(label).first().click();
            await page.locator('.vimipad-node-dock').getByRole('button', {name: 'Duplicate node'}).click();
        };
        const before = await value.inputValue();
        await copy('Tight');
        await expect(page.locator('.alert-danger')).toContainText('There is no room for a copy of “Tight” in its container');
        await expect(nodes('Tight')).toHaveCount(1);
        expect(await value.inputValue()).toBe(before);
        await expect(page.getByRole('button', {name: 'Undo', exact: true})).toBeDisabled();

        // Another press on the same node soon after would open the text, so the other one is taken.
        await copy('Roomy');
        await expect(nodes('Roomy')).toHaveCount(2);
        const places = () => nodes('Roomy').evaluateAll(all => all.map(one => one.getAttribute('transform')).sort());
        const shown = await places();
        for (const place of shown) {
            const [x, y] = place!.match(/-?[\d.]+/g)!.map(Number);
            expect(x > 1150 && x < 1550 && y > 400 && y < 800).toBe(true);
        }
        await page.getByRole('button', {name: 'Finish attempt ...'}).click();
        await expect(page.getByRole('cell', {name: 'Answer saved'})).toBeVisible();
        await page.getByRole('button', {name: 'Return to attempt'}).click();
        await expect(nodes('Roomy')).toHaveCount(2, {timeout: 30_000});
        expect(await places()).toEqual(shown);
        await expect(nodes('Tight')).toHaveCount(1);
    });

    // T4: the preview in the question bank has the same editor, turns read-only the same way and
    // does not give away the model solution on its own.
    test('T4 - the preview works like the quiz and is for teachers only', async ({browser}) => {
        const page = await (await browser.newContext()).newPage();
        const received: Promise<string>[] = [];
        page.on('response', response => {
            if (/json|html/.test(response.headers()['content-type'] ?? '')) {
                received.push(response.text().catch(() => ''));
            }
        });
        await login(page, env.baseURL, env.teacher);
        await page.goto(`${env.baseURL}${env.previewPath}&lang=en`);
        await expect(page.getByRole('group', {name: /Add concept/i})).toBeVisible({timeout: 30_000});
        const label = 'Vapour <img src="x" onerror="window.vimiattack = 1"> & a<b';
        const node = page.locator('.vimipad-canvas-node');
        await addConcept(page, label);
        await expect(node.filter({hasText: label})).toHaveCount(1);
        await page.getByRole('button', {name: 'Save', exact: true}).click();
        await expect(node.filter({hasText: label})).toHaveCount(1, {timeout: 30_000});
        await page.getByRole('button', {name: 'Submit and finish'}).click();
        await expect(node.filter({hasText: label})).toHaveCount(1, {timeout: 30_000});
        await expect(page.getByRole('group', {name: /Add concept/i})).toHaveCount(0);
        await expect(page.locator('input[type="hidden"][name$="_answer"]')).toHaveCount(0);
        await expect(page.locator('img[src="x"]')).toHaveCount(0);
        expect(await page.evaluate(() => (window as unknown as {vimiattack?: number}).vimiattack)).toBeUndefined();
        expect((await Promise.all(received)).join('\n')).not.toContain('freezes to');

        // A learner of the same course gets neither the question nor its solution.
        const other = await (await browser.newContext()).newPage();
        await login(other, env.baseURL, env.other);
        await other.goto(`${env.baseURL}${env.previewPath}&lang=en`);
        await expect(other.locator('.que')).toHaveCount(0);
        await expect(other.locator('.vimipad-canvas-node')).toHaveCount(0);
        expect(await other.content()).not.toContain('freezes to');
        await expect(other.locator('body')).toContainText(/permission|not allowed|cannot/i);
        await page.context().close();
        await other.context().close();
    });
});
