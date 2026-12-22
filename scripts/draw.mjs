export const club = 'https://play.cricket.com.au/club/hay-park-cricket-club/807123ea-86d8-eb11-a7ad-2818780da0cc';

function side(lines) {
    const [name, score = ''] = lines;
    if (!name || lines.length > 2 || (score && !/^\d/.test(score))) {
        throw new Error('Unrecognised team or score');
    }
    return { name, score };
}

// Only consume visible match links, not video links or hidden application state.
export function parseDraw({ body, links, url }) {
    const grade = body.match(/\n([^\n]+)\nMatches\nStandings/)?.[1];
    const team = body.match(/\nTeam\n(Hay Park[^\n]*)\nRound/)?.[1];
    if (!grade || !team || !url.startsWith('https://play.cricket.com.au/grade/')) {
        throw new Error('Expected a Hay Park team draw');
    }

    const matches = [];
    for (const [text, href] of links) {
        if (!href.startsWith('https://play.cricket.com.au/match/') || !text.includes(team)) continue;

        const offset = body.indexOf(text);
        const round = body.slice(0, offset).trimEnd().split('\n').at(-1);
        const details = body.slice(offset + text.length).trimStart().split('\n')[0];
        const [, format, venue] = details.match(/^(One Day|T20|Two Day|Multi Day)(.+)$/) ?? [];
        const lines = text.split('\n');
        const date = lines.pop().replace(/ your time$/, '').replace(' at ', ' ');
        // PlayCricket shows times in the browser's zone, set to Perth (UTC+8).
        const start = Date.parse(date + ' GMT+0800');
        const split = lines.findIndex(line => /^[A-Z][A-Z ]+$/.test(line));
        if (offset < 0 || !round || !venue || !Number.isFinite(start) || split < 1) {
            throw new Error('Unrecognised fixture on ' + href);
        }

        const before = lines.slice(0, split);
        const result = before.length > 1 && !/^\d/.test(before[1]) ? before.shift() : '';
        const sides = [side(before), side(lines.slice(split + 1))];
        if (!sides.some(s => s.name === team)) throw new Error('Unexpected teams on ' + href);
        matches.push({ grade, team, round, status: lines[split], start: new Date(start).toISOString(),
            sides, format, venue, result, url: href });
    }

    const rounds = body.match(/^Round \d+$/gm)?.length ?? 0;
    const byes = body.match(/^Byes$/gm)?.length ?? 0;
    if (!matches.length || matches.length + byes < rounds) {
        throw new Error('Incomplete draw for ' + team);
    }
    return matches;
}
