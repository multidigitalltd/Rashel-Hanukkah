/**
 * End-to-end: the dashboard, the courses and the leads mini CRM, as an
 * administrator, and the same doors as someone who is not allowed in.
 *
 * Run after landing.e2e.js: it reads the leads that script submitted.
 *
 * Usage: node admin.e2e.js <work-dir>   (after setup.sh and landing.e2e.js)
 */
'use strict';

const { BASE, LANDING, chromium, check, axe, watch, signIn, acknowledgePrivacy, privacyVersion, finish } = require('./lib');

const ADMIN = BASE + '/wp-admin/';
const DASHBOARD = ADMIN + 'admin.php?page=rsh-dashboard';
const LEADS = ADMIN + 'edit.php?post_type=rsh_lead';
const AUDIT = ADMIN + 'admin-post.php?action=e2e_audit';
const SECRET = 'e2e-webhook-secret-0123456789';

/**
 * Save the dashboard form on the current page and wait for the redirect.
 *
 * @param {import('playwright').Page} page Page.
 */
async function save(page) {
	await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.click('.rsh-admin__form #submit')]);
}

/**
 * The front page's HTML, fetched without a session.
 *
 * @param {import('playwright').Browser} browser Browser.
 * @return {Promise<string>}
 */
async function frontHtml(browser) {
	const context = await browser.newContext();
	const html = await (await context.request.get(LANDING)).text();
	await context.close();
	return html;
}

(async () => {
	const browser = await chromium.launch();

	/* ---------------------------------------------------------------- */
	console.log('\nDashboard (administrator)');
	const context = await browser.newContext({ viewport: { width: 1366, height: 900 }, acceptDownloads: true });
	const page = await context.newPage();
	const problems = watch(page);
	await signIn(page, 'e2e-admin', 'e2e-admin-password');

	const opened = await page.goto(DASHBOARD, { waitUntil: 'domcontentloaded' });
	check('the dashboard opens', opened.status() === 200 && (await page.locator('.rsh-admin h1').count()) === 1);
	check('it is in Hebrew, right to left, with an explanation beside the settings', (await page.getAttribute('.rsh-admin', 'dir')) === 'rtl' && (await page.locator('.rsh-admin .description').count()) >= 6);
	const dashboardViolations = (await axe(page)).filter((violation) => /rsh-/.test(violation.target));
	check('axe finds no violations in the dashboard screen', dashboardViolations.length === 0, JSON.stringify(dashboardViolations));

	await page.fill('#rsh-phone', '03-5550000');
	await save(page);
	check('a saved setting is confirmed', (await page.locator('.notice-success').count()) === 1);
	check('and reaches the front page', (await frontHtml(browser)).includes('03-5550000'));

	await page.fill('#rsh-phone', 'not a phone');
	// The browser would stop an out-of-range number itself; the server must refuse it too.
	await page.evaluate(() => document.getElementById('rsh-discount').removeAttribute('max'));
	await page.fill('#rsh-discount', '500');
	await save(page);
	check('invalid values are refused and reported, and the old values stay', (await page.locator('.notice-warning').count()) === 1 && (await page.inputValue('#rsh-phone')) === '03-5550000' && (await page.inputValue('#rsh-discount')) === '50');

	await page.fill('#rsh-phone', '054-9420423');
	await save(page);

	await page.fill('#rsh-coupon', 'light25');
	await save(page);
	const couponed = await frontHtml(browser);
	check('a new coupon code reaches the benefits and every card, in capitals', (await page.inputValue('#rsh-coupon')) === 'LIGHT25' && (couponed.match(/rsh-coupon__code/g) || []).length === 12 && couponed.includes('LIGHT25') && !couponed.includes('>H50<'));
	await page.fill('#rsh-coupon', 'H50 50%');
	await save(page);
	check('a coupon with anything but letters, digits and hyphens is refused', (await page.locator('.notice-warning').count()) === 1 && (await page.inputValue('#rsh-coupon')) === 'LIGHT25');
	await page.fill('#rsh-coupon', '');
	await save(page);
	check('an empty coupon removes every mention of it from the page', !(await frontHtml(browser)).includes('rsh-coupon'));
	await page.fill('#rsh-coupon', 'H50');
	await save(page);

	await page.goto(DASHBOARD + '&tab=texts', { waitUntil: 'domcontentloaded' });
	await page.fill('#rsh-cta', 'להרשמה <script>alert(1)</script>');
	await save(page);
	const changed = await frontHtml(browser);
	check('edited copy reaches the front page, escaped', changed.includes('להרשמה') && !changed.includes('<script>alert(1)</script>') && !changed.includes('אני רוצה לנצל את ההזדמנות!'));
	await page.fill('#rsh-cta', '');
	await save(page);
	check('an emptied field goes back to the design wording', (await frontHtml(browser)).includes('אני רוצה לנצל את ההזדמנות!') && (await page.inputValue('#rsh-cta')) === 'אני רוצה לנצל את ההזדמנות!');

	await page.goto(DASHBOARD + '&tab=connections', { waitUntil: 'domcontentloaded' });
	await page.fill('#rsh-webhook_url', 'https://crm.example.test/hook');
	await save(page);
	check('a webhook address saved without a signing key gets one generated, so every lead is signed', (await page.locator('.rsh-admin .notice-warning.inline').count()) === 0 && (await page.inputValue('#rsh-webhook_url')) === 'https://crm.example.test/hook' && /מפתח שמור/.test(await page.content()) && /webhook_secret: generated/.test(await (await context.request.get(AUDIT)).text()));
	await page.fill('#rsh-webhook_secret', 'e2e-webhook-signing-key');
	await save(page);
	check('leads go out as form fields unless JSON is chosen, and the choice is kept', (await page.inputValue('#rsh-webhook_format')) === 'form' && await (async () => { await page.selectOption('#rsh-webhook_format', 'json'); await save(page); const kept = (await page.inputValue('#rsh-webhook_format')) === 'json'; await page.selectOption('#rsh-webhook_format', 'form'); await save(page); return kept && (await page.inputValue('#rsh-webhook_format')) === 'form'; })());
	check('and a key agreed with the receiver can replace it', /webhook_secret: updated/.test(await (await context.request.get(AUDIT)).text()));
	await page.fill('#rsh-webhook_url', '');
	await page.check('input[name="rsh[webhook_secret_clear]"]');
	await save(page);
	await page.fill('#rsh-webhook_secret', SECRET);
	await page.fill('#rsh-webhook_url', 'http://insecure.example.test/hook');
	await save(page);
	const connections = await page.content();
	check('a saved secret is never sent back to the browser', !connections.includes(SECRET) && (await page.inputValue('#rsh-webhook_secret')) === '' && /מפתח שמור/.test(connections));
	check('a webhook address that is not https is refused', (await page.locator('.notice-warning').count()) === 1 && (await page.inputValue('#rsh-webhook_url')) === '');
	check('the front page does not carry the secret', !(await frontHtml(browser)).includes(SECRET));
	await page.check('input[name="rsh[webhook_secret_clear]"]');
	await save(page);
	check('a saved secret can be cleared', /לא הוגדר/.test(await page.evaluate(() => document.getElementById('rsh-webhook_secret').parentNode.textContent)));

	check('the dashboard has no log screen', (await page.locator('.nav-tab[href*="tab=log"]').count()) === 0 && (await page.locator('.nav-tab').count()) === 5);
	const log = await (await context.request.get(AUDIT)).text();
	check('the record names who changed which fields, without values', log.includes('e2e-admin') && log.includes('phone') && log.includes('cta') && log.includes('webhook_secret: updated') && !log.includes(SECRET) && !log.includes('03-5550000'));

	/* ---------------------------------------------------------------- */
	console.log('\nCourses');
	await page.goto(ADMIN + 'edit.php?post_type=rsh_course', { waitUntil: 'domcontentloaded' });
	check('the eleven courses are listed for editing', (await page.locator('#the-list tr.type-rsh_course').count()) === 11);
	await page.click('#the-list a.row-title:has-text("פינגר פוד")');
	await page.waitForSelector('#rsh-course-price');
	check('a course carries its syllabus for editing', (await page.inputValue('#rsh-course-syllabus')).includes('מאפים | ') && (await page.inputValue('#rsh-course-syllabus')).includes('* בונוס | '));
	await page.fill('#rsh-course-price', '500');
	await page.fill('#rsh-course-pay', 'https://evil.test/pay');
	await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.click('#publish')]);
	const priced = await frontHtml(browser);
	check('a new price shows on the front page at once, with its original price', priced.includes('500 ₪') && priced.includes('1,000 ₪'));
	check('a payment link outside the allowed host is not stored', !priced.includes('evil.test') && (await page.inputValue('#rsh-course-pay')) === '');
	await page.fill('#rsh-course-price', '480');
	await page.fill('#rsh-course-pay', 'https://secure.cardcom.solutions/e/7xawlDTOCUSOSJYdwCPVmA');
	await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.click('#publish')]);
	check('and can be put back', (await frontHtml(browser)).includes('https://secure.cardcom.solutions/e/7xawlDTOCUSOSJYdwCPVmA'));

	/* ---------------------------------------------------------------- */
	console.log('\nLeads mini CRM');
	await page.goto(LEADS, { waitUntil: 'domcontentloaded' });
	const rows = await page.locator('#the-list tr.type-rsh_lead').count();
	const list = await page.textContent('#the-list');
	// landing.e2e.js: the form, the form without JavaScript, one over REST, and two more before the rate limit closed the window.
	check('every accepted submission is stored, and the refused ones are not', rows === 5 && list.includes('בדיקה אוטומטית') && list.includes('בלי סקריפט') && !list.includes('HONEYPOT-BOT'), rows + ' rows');
	check('leads cannot be created by hand', (await page.locator('a.page-title-action').count()) === 0);
	check('a hostile name is shown as text, not run', (await page.locator('#the-list script').count()) === 0 && list.includes('=HYPERLINK'));

	await page.click('#the-list a.row-title:has-text("בדיקה אוטומטית")');
	await page.waitForSelector('#rsh-lead-status');
	const details = await page.textContent('#rsh-lead-details');
	check('a lead shows what was sent, its page, its campaign and the consent record', details.includes('054-1234567') && details.includes('visitor@example.test') && details.includes('facebook / cpc / hanukkah') && details.includes('גרסת המדיניות'));
	await page.selectOption('#rsh-lead-status', 'progress');
	await page.fill('#rsh-lead-notes', 'חזרנו אליה בטלפון');
	await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.click('#publish')]);
	check('status and notes are saved', (await page.inputValue('#rsh-lead-status')) === 'progress' && (await page.inputValue('#rsh-lead-notes')) === 'חזרנו אליה בטלפון');

	await page.goto(LEADS, { waitUntil: 'domcontentloaded' });
	const [download] = await Promise.all([page.waitForEvent('download'), page.click('.tablenav.top a.button:has-text("CSV")')]);
	const csv = require('fs').readFileSync(await download.path(), 'utf8');
	check('the export is a UTF-8 CSV with every lead', csv.charCodeAt(0) === 0xFEFF && csv.includes('בדיקה אוטומטית') && csv.includes('בטיפול') && csv.trim().split('\n').length === 6, csv.trim().split('\n').length + ' lines');
	check('a cell that starts like a formula is defused', csv.includes('"\'=HYPERLINK(""http://evil.test"")"'), csv.split('\n').find((line) => line.includes('HYPERLINK')));
	check('a source on another site and markup in the campaign were not stored', !csv.includes('evil.test/phish') && !csv.includes('<script>'));

	const leadLog = await (await context.request.get(AUDIT)).text();
	check('viewing, changing and exporting leads are still recorded, without personal details', / \| view \| /.test(leadLog) && / \| status \| /.test(leadLog) && / \| export \| /.test(leadLog) && !leadLog.includes('054-1234567'));
	check('no console errors or failed requests', problems.length === 0, problems.join('\n       '));

	const exportUrl = await (async () => {
		await page.goto(LEADS, { waitUntil: 'domcontentloaded' });
		return page.getAttribute('.tablenav.top a.button:has-text("CSV")', 'href');
	})();
	const forged = await context.request.get(ADMIN + 'admin-post.php?action=rsh_leads_export');
	check('an export without its nonce is refused, even for an administrator', forged.status() === 403);
	const forgedSave = await context.request.post(ADMIN + 'admin-post.php', { form: { action: 'rsh_save', rsh_tab: 'settings', 'rsh[phone]': '03-6660000' } });
	check('a settings save without its nonce is refused', forgedSave.status() === 403 && !(await frontHtml(browser)).includes('03-6660000'));

	/* ---------------------------------------------------------------- */
	console.log('\nThe page inside the site');
	await page.goto(DASHBOARD, { waitUntil: 'domcontentloaded' });
	check('the dashboard says where the landing page is live', (await page.locator('.rsh-admin .notice-info.inline a[href="' + LANDING + '"]').count()) === 1);
	const landingId = Number(await page.inputValue('#rsh-landing_page'));
	const ticked = await page.locator('input[name="rsh[blocked_plugins][]"]').evaluateAll((boxes) => boxes.filter((box) => box.checked).map((box) => box.value).sort().join());
	check('the page builder and the other accessibility toolbar are kept out by default, analytics is not', ticked === 'elementor,pojo-accessibility', ticked);
	check('the site\'s existing privacy page is used until another one is chosen', (await page.inputValue('#rsh-privacy_page')) === '0' && (await frontHtml(browser)).includes(BASE + '/privacy-policy/'));

	await page.uncheck('input[name="rsh[blocked_plugins][]"][value="elementor"]');
	await page.check('input[name="rsh[blocked_plugins][]"][value="site-analytics"]');
	await save(page);
	const reversed = await frontHtml(browser);
	check('the choice is the administrator\'s: a plugin can be let in, and another kept out', /plugins\/elementor\/style\.css/.test(reversed) && /fake-elementor-widget/.test(reversed) && !/plugins\/site-analytics|fake-analytics/.test(reversed));
	await page.check('input[name="rsh[blocked_plugins][]"][value="elementor"]');
	await page.uncheck('input[name="rsh[blocked_plugins][]"][value="site-analytics"]');
	await page.evaluate(() => {
		const forged = document.createElement('input');
		forged.type = 'hidden';
		forged.name = 'rsh[blocked_plugins][]';
		forged.value = '../../themes';
		document.querySelector('.rsh-admin__form').appendChild(forged);
	});
	await save(page);
	const restored = await frontHtml(browser);
	check('and put back; a folder name that is not an active plugin is ignored', !/plugins\/elementor|fake-elementor/.test(restored) && /fake-analytics-widget/.test(restored) && (await page.locator('input[name="rsh[blocked_plugins][]"]:checked').count()) === 2);

	const setStatus = (status) => page.evaluate(async ([id, value]) => {
		const nonce = await (await fetch('/wp-admin/admin-ajax.php?action=rest-nonce', { credentials: 'same-origin' })).text();
		const response = await fetch('/wp-json/wp/v2/pages/' + id, { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': nonce, 'Content-Type': 'application/json' }, body: JSON.stringify({ status: value }) });
		return response.status;
	}, [landingId, status]);
	await setStatus('draft');
	const hidden = await browser.newContext();
	check('while the page is a draft, visitors get the site\'s 404, in the site\'s own theme', await (async () => {
		const answer = await hidden.request.get(LANDING);
		const body = await answer.text();
		return answer.status() === 404 && !/rashel-hanukkah\/assets/.test(body);
	})());
	await hidden.close();
	await page.goto(DASHBOARD, { waitUntil: 'domcontentloaded' });
	check('and the dashboard says so, with a preview and a way to publish', (await page.locator('.rsh-admin .notice-warning.inline a').count()) === 2);
	const preview = await page.goto(await page.getAttribute('.rsh-admin .notice-warning.inline a', 'href'), { waitUntil: 'domcontentloaded' });
	check('the administrator can preview the draft as the landing page', preview.status() === 200 && (await page.locator('body.rsh-landing .rsh-open').count()) === 1);
	await page.goto(DASHBOARD, { waitUntil: 'domcontentloaded' });
	await setStatus('publish');

	const aboutId = await page.locator('#rsh-landing_page option', { hasText: 'About the school' }).getAttribute('value');
	await page.selectOption('#rsh-landing_page', aboutId);
	await save(page);
	const elsewhere = await browser.newContext();
	const atAbout = await (await elsewhere.request.get(BASE + '/about/')).text();
	const atOld = await (await elsewhere.request.get(LANDING)).text();
	check('choosing another page moves the landing page there, and the old page goes back to the site', /class="[^"]*rsh-landing/.test(atAbout) && /host-theme-header/.test(atOld) && !/rsh-landing/.test(atOld));
	await elsewhere.close();
	await page.selectOption('#rsh-landing_page', String(landingId));
	await save(page);
	check('and back', /class="[^"]*rsh-landing/.test(await frontHtml(browser)));
	await page.goto(ADMIN + 'edit.php?post_type=page', { waitUntil: 'domcontentloaded' });
	check('the list of pages marks which page is the landing page', (await page.locator('#post-' + landingId + ' .post-state', { hasText: 'דף הנחיתה של חנוכה' }).count()) === 1);

	/* ---------------------------------------------------------------- */
	console.log('\nThe countdown, before and after the deadline');
	// Regression (2026-12-14): these checks must not depend on today's date, and the page must stay whole once the deadline has passed.
	await page.goto(DASHBOARD, { waitUntil: 'domcontentloaded' });
	const liveDeadline = await page.inputValue('#rsh-deadline');
	const setDeadline = async (value) => {
		await page.goto(DASHBOARD, { waitUntil: 'domcontentloaded' });
		await page.evaluate((next) => { document.getElementById('rsh-deadline').value = next; }, value);
		await save(page);
	};
	const countdown = async () => {
		const fresh = await browser.newContext({ viewport: { width: 1280, height: 900 } });
		await acknowledgePrivacy(fresh, await privacyVersion(browser));
		const tab = await fresh.newPage();
		const tabProblems = watch(tab);
		await tab.goto(LANDING, { waitUntil: 'load' });
		const read = () => tab.evaluate(() => Array.from(document.querySelectorAll('[data-rsh-unit]')).map((node) => node.textContent));
		await tab.waitForTimeout(600);
		const first = await read();
		await tab.waitForTimeout(2100);
		const second = await read();
		const pay = await tab.locator('a[data-rsh-pay]').count();
		await fresh.close();
		return { first, second, pay, problems: tabProblems };
	};
	const soon = new Date(Date.now() + 21 * 86400000).toISOString().slice(0, 19);
	await setDeadline(soon);
	const running = await countdown();
	check('with a deadline three weeks ahead the countdown ticks', running.first.join() !== running.second.join() && running.first.some((value) => value !== '00'), running.first.join(':') + ' -> ' + running.second.join(':'));
	await setDeadline('2020-01-01T00:00:01');
	const ended = await countdown();
	check('a deadline in the past shows zeros everywhere, never a negative number, and nothing breaks', ended.second.length >= 8 && ended.second.every((value) => value === '00') && ended.problems.length === 0 && ended.pay >= 11, ended.second.join(':') + ' ' + ended.problems.join(' | '));
	await setDeadline(liveDeadline);
	check('and the live deadline is restored', (await page.inputValue('#rsh-deadline')) === liveDeadline);

	/* ---------------------------------------------------------------- */
	console.log('\nWhere the buyer came from');
	const payHrefs = async (address, referer) => {
		const fresh = await browser.newContext();
		const tab = await fresh.newPage();
		await tab.goto(address, { waitUntil: 'load', referer: referer });
		const hrefs = await tab.locator('a[data-rsh-pay]').evaluateAll((links) => links.map((link) => link.href));
		await fresh.close();
		return hrefs;
	};
	const plainLinks = await payHrefs(LANDING + '?utm_source=facebook&utm_medium=cpc&utm_campaign=hanukkah');
	check('until the switch is on, payment links carry nothing extra', plainLinks.length >= 11 && plainLinks.every((href) => !href.includes('?')), plainLinks[0]);
	await page.goto(DASHBOARD, { waitUntil: 'domcontentloaded' });
	await page.check('#rsh-pay_utm');
	await save(page);
	const tagged = await payHrefs(LANDING + '?utm_source=facebook&utm_medium=cpc&utm_campaign=' + encodeURIComponent('חנוכה <b>') + '&utm_content=video1&utm_term=cakes&other=x');
	const native = new URL(tagged[0]).searchParams;
	check('with the switch on, every payment link carries Cardcom\'s own utm parameters, as plain text, and nothing else from the address', tagged.length >= 11 && tagged.every((href) => new URL(href).search === new URL(tagged[0]).search) && ['source', 'medium', 'campaign', 'content', 'term'].map((key) => native.get('utm_' + key)).join() === 'facebook,cpc,חנוכה b,video1,cakes' && !native.has('other'), native.toString());
	check('and still points at the same payment page', tagged.every((href, n) => href.split('?')[0] === plainLinks[n]));
	const referred = new URL((await payHrefs(LANDING, 'https://www.google.com/'))[0]).searchParams;
	check('without an ad link, the site that sent the visitor is the source', referred.get('utm_source') === 'www.google.com' && [...referred.keys()].length === 1, referred.toString());
	const typed = new URL((await payHrefs(LANDING))[0]).searchParams;
	check('and a visitor who typed the address is utm_source=direct', typed.get('utm_source') === 'direct' && [...typed.keys()].length === 1, typed.toString());
	const sameSession = await browser.newContext();
	const keeper = await sameSession.newPage();
	await keeper.goto(LANDING + '?utm_source=instagram', { waitUntil: 'load' });
	await keeper.goto(LANDING, { waitUntil: 'load' });
	check('the source is kept for the rest of the browser session', new URL(await keeper.locator('a[data-rsh-pay]').first().getAttribute('href')).searchParams.get('utm_source') === 'instagram');
	await sameSession.close();
	await page.fill('#rsh-pay_campaign', 'bad&name=1');
	await save(page);
	check('a campaign name with anything but letters, digits, space and . _ - is refused', (await page.locator('.notice-warning').count()) === 1 && (await page.inputValue('#rsh-pay_campaign')) === '');
	await page.fill('#rsh-pay_campaign', 'hanukkah 2026');
	await save(page);
	const fixedDirect = new URL((await payHrefs(LANDING))[0]).searchParams;
	check('with a fixed campaign name, a visitor with no ad link carries it beside her source', fixedDirect.get('utm_source') === 'direct' && fixedDirect.get('utm_campaign') === 'hanukkah 2026' && [...fixedDirect.keys()].length === 2, fixedDirect.toString());
	const fixedPartial = new URL((await payHrefs(LANDING + '?utm_source=newsletter'))[0]).searchParams;
	check('and so does a link that names a source but no campaign', fixedPartial.get('utm_source') === 'newsletter' && fixedPartial.get('utm_campaign') === 'hanukkah 2026');
	const fixedAd = new URL((await payHrefs(LANDING + '?utm_source=facebook&utm_campaign=black-friday'))[0]).searchParams;
	check('a campaign from the ad link wins over the fixed name', fixedAd.get('utm_campaign') === 'black-friday');
	await page.fill('#rsh-pay_campaign', '');
	await page.uncheck('#rsh-pay_utm');
	await save(page);
	check('switching it off leaves the links as they were', (await payHrefs(LANDING + '?utm_source=facebook')).every((href) => !href.includes('?')));

	/* ---------------------------------------------------------------- */
	console.log('\nQuestions and answers');
	const FAQ = DASHBOARD + '&tab=faq';
	const firstFaq = await frontHtml(browser);
	check('before anything is saved, the page shows the client\'s six questions under their title', (firstFaq.match(/class="rsh-faq__item"/g) || []).length === 6 && firstFaq.includes('את שואלת, אנחנו עונות') && firstFaq.includes('אין לי ניסיון בתחום. הקורסים מתאימים גם לי?') && firstFaq.includes('אפשר להפוך את מה שאלמד למקור הכנסה?') && firstFaq.includes('השאירי פרטים בטופס שבהמשך או התקשרי ל־054-9420423'));
	await page.goto(FAQ, { waitUntil: 'domcontentloaded' });
	check('and the tab lists them for editing, with three empty rows after them', (await page.locator('.rsh-faq-row').count()) === 9 && (await page.inputValue('#rsh-faq-3-q')) === 'אפשר לשלם בתשלומים?');
	for (let row = 0; row < 6; row++) {
		await page.fill('#rsh-faq-' + row + '-q', '');
		await page.fill('#rsh-faq-' + row + '-a', '');
	}
	await save(page);
	check('emptying every row removes the section from the page, and it stays removed', !(await frontHtml(browser)).includes('rsh-faq__item') && (await page.locator('.rsh-faq-row').count()) === 3);
	const faqViolations = (await axe(page)).filter((violation) => /rsh-/.test(violation.target));
	check('the tab offers three empty rows, each field with a label, and axe finds no violations', (await page.locator('.rsh-faq-row').count()) === 3 && (await page.locator('.rsh-faq-row label').count()) === 9 && faqViolations.length === 0, JSON.stringify(faqViolations));
	await page.fill('#rsh-faq-0-q', 'איך נראה הקורס?');
	await page.fill('#rsh-faq-0-a', 'שיעורים מוקלטים, בזמן שנוח לך.\n\nהגישה נשארת לשנתיים.');
	await page.fill('#rsh-faq-1-q', 'צריך ניסיון <b>קודם</b>?');
	await page.fill('#rsh-faq-1-a', 'לא. <script>alert(1)</script>מתחילים מהבסיס.');
	await page.fill('#rsh-faq-2-q', 'שאלה בלי תשובה');
	await save(page);
	check('two questions are saved, and the row with no answer is refused and reported', (await page.locator('.notice-warning').count()) === 1 && (await page.inputValue('#rsh-faq-0-q')) === 'איך נראה הקורס?' && (await page.inputValue('#rsh-faq-1-q')).startsWith('צריך ניסיון') && (await page.locator('.rsh-faq-row').count()) === 5);
	const withFaq = await frontHtml(browser);
	check('the questions reach the page as text, never as markup', withFaq.includes('איך נראה הקורס?') && withFaq.includes('<p>הגישה נשארת לשנתיים.</p>') && !withFaq.includes('<script>alert(1)</script>') && !withFaq.includes('<b>קודם</b>'));
	check('and as FAQPage structured data', /"@type":"FAQPage"/.test(withFaq) && /"@type":"Question","name":"איך נראה הקורס\?"/.test(withFaq));
	await page.fill('#rsh-faq-1-pos', '5');
	await save(page);
	check('a position number reorders the list', (await page.inputValue('#rsh-faq-0-q')).startsWith('צריך ניסיון') && (await page.inputValue('#rsh-faq-1-q')) === 'איך נראה הקורס?');

	const asking = await browser.newContext({ viewport: { width: 1280, height: 900 } });
	await acknowledgePrivacy(asking, await privacyVersion(browser));
	const reader = await asking.newPage();
	await reader.goto(LANDING, { waitUntil: 'load' });
	await reader.locator('.rsh-faq').scrollIntoViewIfNeeded();
	await reader.waitForTimeout(1200);
	check('the section sits right before the consultation form, with every answer closed', await reader.evaluate(() => document.querySelector('.rsh-faq').nextElementSibling.classList.contains('rsh-consult')) && (await reader.locator('.rsh-faq__item[open]').count()) === 0 && (await reader.locator('.rsh-faq__item').count()) === 2);
	await reader.focus('.rsh-faq__item:first-of-type summary');
	await reader.keyboard.press('Enter');
	check('a question opens from the keyboard and shows its answer', (await reader.locator('.rsh-faq__item[open]').count()) === 1 && (await reader.locator('.rsh-faq__item[open] .rsh-faq__a').isVisible()));
	const askingViolations = await axe(reader);
	check('axe finds no violations with a question open', askingViolations.length === 0, JSON.stringify(askingViolations));
	await reader.setViewportSize({ width: 320, height: 640 });
	check('nothing overflows on a 320px screen', await reader.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
	await asking.close();

	await page.goto(FAQ, { waitUntil: 'domcontentloaded' });
	await page.fill('#rsh-faq-0-q', '');
	await page.fill('#rsh-faq-0-a', '');
	await save(page);
	check('emptying a row removes its question', (await page.locator('.rsh-faq-row').count()) === 4 && !(await frontHtml(browser)).includes('צריך ניסיון'));

	/* ---------------------------------------------------------------- */
	console.log('\nPhotos and galleries');
	const MEDIA = DASHBOARD + '&tab=media';
	await page.goto(MEDIA, { waitUntil: 'load' });
	check('the media tab lists every replaceable file and both galleries', (await page.locator('[data-rsh-media]').count()) === 14 && (await page.locator('[data-rsh-list]').count()) === 2);
	const mediaViolations = (await axe(page)).filter((violation) => /rsh-/.test(violation.target));
	check('axe finds no violations in the media tab', mediaViolations.length === 0, JSON.stringify(mediaViolations));
	check('with no photos chosen, the page has no graduates\' work section', !(await frontHtml(browser)).includes('rsh-works'));

	// Twelve small photos, uploaded through the REST API as the administrator, and the ID of a page (not a photo).
	const uploaded = await page.evaluate(async () => {
		const nonce = await (await fetch('/wp-admin/admin-ajax.php?action=rest-nonce', { credentials: 'same-origin' })).text();
		const send = async (blob, name, alt) => {
			const body = new FormData();
			body.append('file', blob, name);
			if (alt) {
				body.append('alt_text', alt);
			}
			const response = await fetch('/wp-json/wp/v2/media', { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': nonce }, body });
			return (await response.json()).id;
		};
		const ids = [];
		for (let n = 1; n <= 12; n++) {
			const canvas = document.createElement('canvas');
			canvas.width = 900;
			canvas.height = 700;
			const pen = canvas.getContext('2d');
			pen.fillStyle = 'hsl(' + n * 29 + ', 55%, 62%)';
			pen.fillRect(0, 0, 900, 700);
			pen.fillStyle = '#3a2a2e';
			pen.font = 'bold 240px sans-serif';
			pen.fillText(String(n), 320, 440);
			const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.8));
			ids.push(await send(blob, 'work-' + String(n).padStart(2, '0') + '.jpg', n === 6 ? 'עוגיות מעוצבות של תלמידה' : ''));
		}
		const pages = await (await fetch('/wp-json/wp/v2/pages?per_page=1', { credentials: 'same-origin' })).json();
		return { ids, page: pages[0].id };
	});
	check('the test photos were uploaded', uploaded.ids.length === 12 && uploaded.ids.every((id) => Number.isInteger(id)) && Number.isInteger(uploaded.page), JSON.stringify(uploaded));

	await page.goto(MEDIA, { waitUntil: 'load' });
	const works = page.locator('[data-rsh-list]').first();
	await works.locator('[data-rsh-list-add]').click();
	await page.click('.media-modal:visible #menu-item-browse');
	await page.waitForSelector('.media-modal .attachments .attachment');
	await page.locator('.media-modal .attachments .attachment').first().click();
	await page.locator('.media-modal .attachments .attachment').nth(11).click({ modifiers: ['Shift'] });
	await page.click('.media-modal .media-button-select');
	check('photos chosen in the media library join the gallery list', (await works.locator('[data-rsh-list-item]').count()) === 12);

	const listIds = () => works.locator('[data-rsh-list-id]').evaluateAll((inputs) => inputs.map((input) => Number(input.value)));
	const firstOrder = await listIds();
	await works.locator('[data-rsh-list-item]').first().locator('[data-rsh-list-down]').click();
	const moved = await listIds();
	check('a photo can be moved with a button, and focus stays on that button', moved[0] === firstOrder[1] && moved[1] === firstOrder[0] && await page.evaluate(() => document.activeElement.hasAttribute('data-rsh-list-down')));
	await works.locator('[data-rsh-list-item]').last().locator('[data-rsh-list-remove]').click();
	const kept = await listIds();
	check('and removed', kept.length === 11);

	const portrait = page.locator('[data-rsh-media]:has(#rsh-portrait)');
	await portrait.locator('[data-rsh-media-pick]').click();
	await page.click('.media-modal:visible #menu-item-browse');
	await page.waitForSelector('.media-modal:visible .attachments .attachment');
	await page.locator('.media-modal:visible .attachments .attachment').first().click();
	await page.click('.media-modal:visible .media-button-select');
	const portraitId = Number(await page.inputValue('#rsh-portrait'));
	check('a single photo can be replaced from the media library', uploaded.ids.includes(portraitId) && (await portrait.locator('[data-rsh-media-reset]').isVisible()));
	await save(page);
	check('the media form saves', (await page.locator('.notice-success').count()) === 1 && (await listIds()).join() === kept.join());

	const withWorks = await frontHtml(browser);
	const worksOrder = [...withWorks.matchAll(/<li class="rsh-work[^"]*" data-rsh-batch="\d">\s*<img[^>]+src="[^"]*\/work-(\d+)[^"]*"/g)].map((match) => Number(match[1]));
	const expectedOrder = kept.map((id) => uploaded.ids.indexOf(id) + 1);
	check('the gallery reaches the page in the saved order', worksOrder.join() === expectedOrder.join(), worksOrder.join() + ' / ' + expectedOrder.join());
	check('a photo\'s alt text comes from the media library, with a fallback for the rest', withWorks.includes('alt="עוגיות מעוצבות של תלמידה"') && withWorks.includes('alt="עבודה של תלמידה"'));
	check('the replaced portrait is served from the uploads folder', /class="rsh-about"[\s\S]{0,1500}wp-content\/uploads/.test(withWorks));

	await page.evaluate((id) => {
		document.getElementById('rsh-portrait').value = String(id);
		const forged = document.createElement('input');
		forged.type = 'hidden';
		forged.name = 'rsh[works][]';
		forged.value = '999999';
		document.querySelector('.rsh-admin__form').appendChild(forged);
	}, uploaded.page);
	await save(page);
	check('a file that is not a photo, and an ID that does not exist, are refused; the rest stays', (await page.locator('.notice-warning').count()) === 1 && Number(await page.inputValue('#rsh-portrait')) === portraitId && (await listIds()).join() === kept.join());

	await page.locator('[data-rsh-media]:has(#rsh-portrait) [data-rsh-media-reset]').click();
	await save(page);
	check('"back to the original file" restores the bundled photo', (await frontHtml(browser)).includes('rashel-portrait.webp'));
	check('media changes are recorded', / \| media \| /.test(await (await context.request.get(AUDIT)).text()));

	const gallery = await browser.newContext({ viewport: { width: 1280, height: 900 } });
	await acknowledgePrivacy(gallery, await privacyVersion(browser));
	const wide = await gallery.newPage();
	await wide.goto(LANDING, { waitUntil: 'load' });
	const visible = (target) => target.locator('.rsh-work').evaluateAll((items) => items.filter((item) => getComputedStyle(item).display !== 'none').length);
	await wide.locator('.rsh-works').scrollIntoViewIfNeeded();
	check('the section sits right after the testimonials, with nine photos and "show more"', await wide.evaluate(() => document.querySelector('.rsh-proof').nextElementSibling.classList.contains('rsh-works')) && (await visible(wide)) === 9 && (await wide.locator('[data-rsh-works-more]').isVisible()));
	// The heading fades in when it enters the viewport; measure it once it has.
	await wide.waitForTimeout(1200);
	const galleryViolations = await axe(wide);
	check('axe finds no violations with the gallery on the page', galleryViolations.length === 0, JSON.stringify(galleryViolations));
	await wide.click('[data-rsh-works-more]');
	check('"show more" opens the rest, moves focus to the first new photo and then leaves', (await visible(wide)) === 11 && await wide.evaluate(() => document.activeElement === document.querySelectorAll('.rsh-work')[9]) && !(await wide.locator('[data-rsh-works-more]').isVisible()));
	await wide.setViewportSize({ width: 375, height: 780 });
	await wide.reload({ waitUntil: 'load' });
	await wide.locator('.rsh-works').scrollIntoViewIfNeeded();
	check('on a phone the grid starts with six photos', (await visible(wide)) === 6);
	await wide.click('[data-rsh-works-more]');
	const second = await visible(wide);
	await wide.click('[data-rsh-works-more]');
	check('and opens in two more steps', second === 9 && (await visible(wide)) === 11 && !(await wide.locator('[data-rsh-works-more]').isVisible()));
	check('the grid never makes the phone page scroll sideways', await wide.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
	await gallery.close();

	const plainGallery = await browser.newContext({ javaScriptEnabled: false, viewport: { width: 1280, height: 900 } });
	const still = await plainGallery.newPage();
	await still.goto(LANDING, { waitUntil: 'load' });
	check('without JavaScript every photo is shown and there is no "show more"', (await still.locator('.rsh-work:visible').count()) === 11 && (await still.locator('[data-rsh-works-more]:visible').count()) === 0);
	await plainGallery.close();
	await context.close();

	/* ---------------------------------------------------------------- */
	console.log('\nNot allowed in: an editor');
	const editorContext = await browser.newContext();
	const editor = await editorContext.newPage();
	await signIn(editor, 'e2e-editor', 'e2e-editor-password');
	check('the dashboard is refused', (await editor.goto(DASHBOARD, { waitUntil: 'domcontentloaded' })).status() === 403);
	check('the leads list is refused', (await editor.goto(LEADS, { waitUntil: 'domcontentloaded' })).status() === 403);
	check('the menus do not offer them', (await editor.locator('#adminmenu a[href*="rsh-dashboard"], #adminmenu a[href*="rsh_lead"]').count()) === 0);
	check('the export is refused even with a nonce taken from an administrator', (await editorContext.request.get(exportUrl)).status() === 403);
	const editorSave = await editorContext.request.post(ADMIN + 'admin-post.php', { form: { action: 'rsh_save', rsh_tab: 'settings', 'rsh[phone]': '03-7770000' } });
	check('a settings save is refused', editorSave.status() === 403);
	const editorMedia = await editorContext.request.post(ADMIN + 'admin-post.php', { form: { action: 'rsh_save', rsh_tab: 'media', 'rsh[portrait]': '1' } });
	check('and so is a media save', editorMedia.status() === 403);
	const editorFaq = await editorContext.request.post(ADMIN + 'admin-post.php', { form: { action: 'rsh_save', rsh_tab: 'faq', 'rsh[faq][0][q]': 'x', 'rsh[faq][0][a]': 'y' } });
	check('and a questions save', editorFaq.status() === 403);
	const types = await editorContext.request.get(BASE + '/wp-json/wp/v2/types');
	check('leads and courses are not exposed over the REST API', types.status() === 200 && !(await types.text()).includes('rsh_'));
	await editorContext.close();

	/* ---------------------------------------------------------------- */
	console.log('\nNot allowed in: a visitor');
	const anonymous = await browser.newContext();
	const visitorDashboard = await anonymous.request.get(DASHBOARD, { maxRedirects: 0 });
	check('the dashboard sends a visitor to the sign-in page', visitorDashboard.status() === 302 && /wp-login\.php/.test(visitorDashboard.headers().location || ''));
	const visitorExport = await anonymous.request.get(ADMIN + 'admin-post.php?action=rsh_leads_export', { maxRedirects: 0 });
	const visitorExportBody = await visitorExport.text();
	check('the export gives a visitor nothing', visitorExport.status() !== 200 || !visitorExportBody.includes('054-'), String(visitorExport.status()));
	const visitorSave = await anonymous.request.post(ADMIN + 'admin-post.php', { form: { action: 'rsh_save', rsh_tab: 'settings', 'rsh[phone]': '03-8880000' }, maxRedirects: 0 });
	check('a settings save from a visitor changes nothing', visitorSave.status() !== 200 && !(await frontHtml(browser)).includes('03-8880000'), String(visitorSave.status()));
	const leadPage = await anonymous.request.get(BASE + '/?post_type=rsh_lead&p=1');
	check('a lead has no public address', !(await leadPage.text()).includes('054-1234567'));
	await anonymous.close();

	await finish(browser);
})().catch((error) => {
	console.error(error);
	process.exit(1);
});
