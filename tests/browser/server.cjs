// Isolated browser fixture: actual plugin templates, CSS and JS; synthetic server/AI responses.
const http = require('node:http');
const fs = require('node:fs');
const path = require('node:path');
const Mustache = require('mustache');
const plugin = path.resolve(__dirname, '../..');
const template = fs.readFileSync(path.join(plugin, 'templates/conversation.mustache'), 'utf8');
const fields = fs.readFileSync(path.join(plugin, 'templates/chat_fields.mustache'), 'utf8');
const states = new Map();
const words = {
    chatcoach: 'Coach IA', chatconversation: 'Conversation avec le coach', chatanswerlabel: 'Votre réponse (obligatoire)',
    chatsend: 'Envoyer', sendanswer: 'Envoyer ma réponse', chatanswerhelp: '4 000 caractères maximum.',
    chatshortcuts: 'Entrée pour envoyer · Maj+Entrée pour changer de ligne.',
    finishattempt: 'Terminer cette tentative maintenant', chatonestep: 'Une seule question à la fois.',
    chatthinking: 'Le coach analyse votre réponse…', nextquestion: 'Passer à la question suivante'
};
function page(url, state, error = '') {
    const coachname = url.searchParams.get('coachname') || 'Coach IA';
    const count = Number(url.searchParams.get('messages') || 12);
    const messages = Array.from({length: count}, (_, i) => ({key: `old-${i}`, bubble: true,
        speaker: i % 2 ? 'learner' : 'coach', author: i % 2 ? 'Vous' : coachname,
        text: i % 2 ? 'Une réponse antérieure.' : 'Comment reliez-vous ces éléments à la question initiale ?'}));
    const nextScenario = ['next', 'nextfail'].includes(url.searchParams.get('mode'));
    const question = state.position === 1 ? 'Quelle cause proposez-vous ?' : 'Quelle conséquence observez-vous ?';
    messages.push(...state.messages, {key: `current-${state.revision}`, bubble: true, speaker: 'coach',
        author: coachname, text: state.revision ? 'Votre raisonnement progresse. Quel lien explique cette conséquence ?' :
            'Quelle cause proposez-vous ?'});
    if (nextScenario) messages[messages.length - 1].text = question;
    messages.forEach(message => { if (message.speaker === 'coach') message.author = coachname; });
    if (url.searchParams.get('markers') === '1') {
        const current = messages[messages.length - 1];
        current.teachingmarker = 'Difficulté : 2/3 — Moyenne · Langage : Adulte';
        if (state.closed) messages.push({key: 'outcome', result: true, text: 'Notion comprise.',
            teachingmarker: 'Prochaine question prévue : niveau supérieur (2/3 → 3/3) · Progression : Adaptative'});
    }
    const content = Mustache.render(template, {
        coachname, cmid: 3, attempt: 7, revision: state.revision, sesskey: 'synthetic-session', actionurl: url.pathname + url.search,
        progress: `Question ${nextScenario ? state.position : 2} sur 10`, active: true,
        awaiting: !state.closed, next: !!state.closed, hasmessages: true, messages,
        str: () => (text) => words[text.split(',')[0].trim()] || text.split(',')[0].trim(), pix: () => () => '◉'
    }, {'mod_aicoach/chat_fields': fields});
    const footer = Number(url.searchParams.get('footer') ?? 64);
    const top = Number(url.searchParams.get('top') || 190);
    const internal = url.searchParams.has('internal');
    return `<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="/styles.css"><style>
    *{box-sizing:border-box}body{margin:0;background:#f8f9fa;font:16px Arial}p{margin:0 0 16px}
    button,textarea{font:inherit}button{cursor:pointer}button:disabled{cursor:wait}.btn{padding:8px 12px}
    .alert{padding:16px;background:#f8d7da}#page{padding:0 20px;${internal ? 'height:100vh;overflow-y:auto;' : ''}}
    #sticky-footer{position:fixed;bottom:0;left:0;right:0;height:${footer}px;background:white;border-top:1px solid #ccc;z-index:10}
    </style></head><body><div id="page"><div style="height:${top}px">Coach 1</div>
    <div id="aicoach-chat-root" data-chat-identity="${url.searchParams.get('mode') === 'identity' && state.posts ? '99:3:7' : '1:3:7'}"
    data-networkerror="Connexion interrompue. Votre texte reste dans le champ."
    data-servererror="Le serveur n’a pas pu traiter la demande."
    data-sessionerror="La session Moodle a expiré ou l’accès a changé."
    data-responseerror="Le serveur a répondu, mais le dialogue n’a pas pu être actualisé."
    data-refreshlabel="Actualiser le dialogue sans nouvel appel IA" data-thinking="Analyse en cours…" data-saving="Enregistrement…"
    data-preparing="Préparation de la question suivante…">
    <div role="status" data-chat-announcement class="aicoach-chat-announcement"></div>
    ${error ? `<p role="alert" tabindex="-1" data-chat-error>${error}</p>` : ''}
    <details class="aicoach-chat-about"><summary>Comment fonctionne le coach ?</summary><p>Une question à la fois.</p></details>
    ${content}</div></div>${footer ? '<div id="sticky-footer">Précédent / Suivant</div>' : ''}
    <script src="/session.js"></script></body></html>`;
}
http.createServer(async (req, res) => {
    const url = new URL(req.url, 'http://127.0.0.1:4173');
    if (['/styles.css', '/session.js'].includes(url.pathname)) {
        res.setHeader('Content-Type', url.pathname.endsWith('.js') ? 'application/javascript' : 'text/css');
        return res.end(fs.readFileSync(path.join(plugin, url.pathname.slice(1))));
    }
    const key = url.searchParams.get('case') || 'default';
    if (url.pathname === '/stats') {
        res.setHeader('Content-Type', 'application/json');
        return res.end(JSON.stringify(states.get(key)));
    }
    if (url.pathname === '/login/index.php') {
        return res.end('<form id="login">Please sign in. PRIVATE_RESPONSE</form>');
    }
    if (!['/', '/session.php'].includes(url.pathname)) {
        res.writeHead(404); return res.end('Unexpected form destination');
    }
    if (req.method === 'GET' && !states.has(key)) {
        states.set(key, {revision: 0, posts: 0, analyses: 0, generations: 0, position: 1, closed: false, messages: []});
    }
    const state = states.get(key);
    let error = '';
    if (req.method === 'POST') {
        state.posts++;
        const chunks = [];
        for await (const chunk of req) chunks.push(chunk);
        const data = await new Request(url, {method: 'POST', headers: req.headers, body: Buffer.concat(chunks)}).formData();
        state.payload = Object.fromEntries(data);
        if (data.get('id') !== '3' || data.get('attempt') !== '7' || data.get('sesskey') !== 'synthetic-session') {
            res.writeHead(403); return res.end('PRIVATE_RESPONSE');
        }
        const mode = url.searchParams.get('mode');
        if (mode === 'server') {res.writeHead(503); return res.end('PRIVATE_RESPONSE');}
        if (mode === 'login') {res.writeHead(303, {Location: '/login/index.php'}); return res.end();}
        if (mode === 'invalid') {return res.end('<html>PRIVATE_RESPONSE: redirect debug page</html>');}
        if (Number(data.get('revision')) !== state.revision) {
            error = 'Cette action a déjà été traitée. Le dialogue a été actualisé.';
        } else if (['next', 'nextfail'].includes(mode) && data.get('action') === 'next' && state.closed) {
            state.generations++;
            state.revision++;
            // Simulated server recovery: the rejected generation never reaches the response HTML.
            if (mode === 'nextfail') state.generations++;
            state.position++;
            state.closed = false;
        } else {
            state.analyses++;
            state.messages.push({key: `answer-${state.revision}`, bubble: true, speaker: 'learner',
                author: 'Vous', text: data.get('answer')});
            state.revision += 2;
            if (['next', 'nextfail'].includes(mode)) state.closed = true;
        }
        if (mode === 'slow') await new Promise(resolve => setTimeout(resolve, 600));
        // Reproduce Moodle's ordinary redirect response, which has no conversation region.
        if (!data.get('chatrequest')) return res.end('<html>Debug output prevented redirect.</html>');
    }
    res.setHeader('Content-Type', 'text/html; charset=utf-8');
    res.end(page(url, state, error));
}).listen(4173, '127.0.0.1');
