import test from 'node:test';
import assert from 'node:assert/strict';
import { parseDraw } from './draw.mjs';

const url = 'https://play.cricket.com.au/grade/grade?teamId=team';
const href = 'https://play.cricket.com.au/match/game';
const header = "Club\nMen's 1st Grade\nMatches\nStandings\nStats\nTeam\nHay Park\nRound\nAll rounds\nRound 1\n";

function draw(text) {
    return { url, body: header + text + '\nOne DayHay Park 1', links: [[text, href]] };
}

test('imports time in Perth and keeps both scores and the official result', () => {
    const [match] = parseDraw(draw('Hay Park won by 2 runs\nHay Park\n4-102\nCOMPLETED\nVisitors\n100\nSaturday, 19 December 2026 at 10:00 am your time'));
    assert.equal(match.start, '2026-12-19T02:00:00.000Z');
    assert.equal(match.result, 'Hay Park won by 2 runs');
    assert.deepEqual(match.sides.map(s => s.score), ['4-102', '100']);
    assert.equal(match.venue, 'Hay Park 1');
    assert.equal(match.url, href);
});

test('imports upcoming matches and abandoned matches without inventing scores', () => {
    for (const status of ['UPCOMING', 'ABANDONED']) {
        const [match] = parseDraw(draw('Visitors\n' + status + '\nHay Park\nSaturday, 19 December 2026 at 1:30 pm'));
        assert.equal(match.status, status);
        assert.equal(match.result, '');
        assert.equal(match.sides[1].score, '');
    }
});

test('refuses a missing or malformed draw', () => {
    assert.throws(() => parseDraw({ url, body: header, links: [] }));
    assert.throws(() => parseDraw(draw('Hay Park\nunknown format')));
});
