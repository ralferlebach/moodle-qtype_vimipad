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
 * The reference maps of ViMi Pad as answers: resumed in an attempt, and in the review.
 */

import {createRequire} from 'module';
import {join} from 'path';
import {expect, Locator, Page, test} from '@playwright/test';
import {login, readEnv, Reference, ReferenceMap} from './support/env';

const env = readEnv();
const {maps, deviationsOf} = createRequire(__filename)(join(env.referenceDir, 'browser.js')) as Reference;
const suite = `playwright qtype_vimipad, Moodle ${process.env.VIMIPAD_MOODLE ?? ''}`.trim();
const canvas = (page: Page): Locator => page.locator('svg.vimipad-canvas');

const expectReference = async(svg: Locator, map: ReferenceMap, path: string): Promise<void> => {
    await expect(svg.locator('.vimipad-canvas-node')).toHaveCount(map.stored.nodes.length, {timeout: 60_000});
    expect.soft(await deviationsOf(svg, map, suite, path), `${map.id}, ${path}`).toEqual([]);
};
/** The answer as the form would send it. */
const answer = (page: Page): Promise<string> => page.locator('.qtype_vimipad_response input[type="hidden"]').first().inputValue();
const button = (page: Page, name: string): Locator => page.getByRole('button', {name, exact: true}).first();

test('M1 - every answer is drawn as it was, in the attempt and in the review', async({page}) => {
    test.setTimeout(600_000);
    await login(page, env.baseURL, env.student);
    const attempt = `attempt=${env.referenceAttempt}&cmid=${env.referenceCmid}&lang=en`;
    for (const [i, map] of maps.entries()) {
        await page.goto(`${env.baseURL}/mod/quiz/attempt.php?${attempt}&page=${i}`);
        await expectReference(canvas(page), map, 'attempt, resumed');
        expect(JSON.parse(await answer(page)), map.id).toEqual(map.stored);
    }

    // Looking around changes nothing of the answer. Tidying up is offered, and can be taken back.
    await page.goto(`${env.baseURL}/mod/quiz/attempt.php?${attempt}&page=${maps.findIndex(map => map.id === 'far')}`);
    await expect(canvas(page)).toBeVisible();
    const before = await answer(page);
    await button(page, 'Fit to view').click();
    await button(page, '100 % (regular size)').click();
    expect(await canvas(page).evaluate(el => (el as SVGSVGElement).getScreenCTM()!.a)).toBeCloseTo(1, 2);
    await canvas(page).focus();
    await page.keyboard.press('ArrowRight');
    await page.keyboard.press('+');
    expect(await answer(page)).toBe(before);
    await button(page, 'Tidy up').click();
    await page.locator('.vimipad-tidy-rebuild-all').click();
    await expect.poll(() => answer(page), {timeout: 30_000}).not.toBe(before);
    const places = (json: string): unknown => JSON.parse(JSON.parse(json).layoutjson).pos;
    await button(page, 'Undo').click();
    await expect.poll(async() => places(await answer(page))).toEqual((JSON.parse(before) as {layout: {pos: unknown}}).layout.pos);
    await expectReference(canvas(page), maps.find(map => map.id === 'far')!, 'attempt, tidied up and taken back');

    await page.goto(`${env.baseURL}/mod/quiz/summary.php?${attempt}`);
    await page.getByRole('button', {name: /Submit all and finish/}).first().click();
    await page.getByRole('dialog').getByRole('button', {name: /Submit all and finish/}).click();
    await expect(page).toHaveURL(/review\.php/);
    // All answers on one page. Their elements have the same ids, and every one of them is a drawing of its own.
    await expect(canvas(page)).toHaveCount(maps.length, {timeout: 60_000});
    for (const [i, map] of maps.entries()) {
        await expectReference(canvas(page).nth(i), map, 'review');
    }
    // In the review one can look around, and nothing else.
    await expect(button(page, 'Fit to view')).toBeVisible();
    await expect(page.getByRole('button', {name: 'Tidy up', exact: true})).toHaveCount(0);
    await expect(page.getByRole('button', {name: 'Undo', exact: true})).toHaveCount(0);
});
