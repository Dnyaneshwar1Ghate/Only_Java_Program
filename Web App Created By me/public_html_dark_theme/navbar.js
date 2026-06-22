/**
 * navbar.js — DGTechQA v3.0
 *
 * Handles:
 * 1. Session check / redirect
 * 2. Renders correct navbar: guest = Login+Register, logged-in = avatar + Logout
 * 3. Animated mobile menu toggle (3-bar → X morphing)
 * 4. Practice dropdown submenu toggle
 * 5. When logged in on blogs.html or interviews.html, injects "+ Add" button
 *    and a modal form — saves to MySQL via blogs-api.php / interviews-api.php
 * 6. Pings activity-api.php to keep last_seen fresh (active tester tracking)
 */

/**
 * window.openReadModal(opts) — shared "view full post" modal.
 * Used by blogs.html / interviews.html / jobs.html so testers can read
 * the entire text a tester submitted, not just the truncated card preview.
 *
 * opts: {
 *   icon: '📚',                 // emoji shown in the header
 *   title: 'Already-escaped title HTML',
 *   meta: '<b>Author:</b> Priya N. &nbsp; <b>Posted:</b> 3 Jun 2026',  // already-escaped HTML, optional
 *   bodyHtml: 'Already-escaped full text (line breaks preserved)',
 *   tagsHtml: '<span>#automation</span>',   // optional, already-escaped
 *   actionLabel: 'Apply / View link', actionHref: 'https://...'        // optional CTA, opens new tab
 * }
 * Callers are responsible for HTML-escaping any tester-submitted text
 * before passing it in (every page already has an escHtml() helper).
 */
window.openReadModal = function (opts) {
    opts = opts || {};
    const overlay = document.createElement('div');
    overlay.className = 'modal-overlay';
    overlay.innerHTML = `
        <div class="modal-box">
            <div class="modal-header">
                <h3>${opts.icon || '📄'} ${opts.title || ''}</h3>
                <button class="modal-close" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                ${opts.meta ? `<div class="read-meta">${opts.meta}</div>` : ''}
                <div class="read-body">${opts.bodyHtml || ''}</div>
                ${opts.tagsHtml ? `<div class="read-tags">${opts.tagsHtml}</div>` : ''}
            </div>
            ${opts.actionLabel && opts.actionHref ? `
            <div class="modal-actions">
                <a class="modal-submit" style="text-decoration:none;display:inline-block;" href="${opts.actionHref}" target="_blank" rel="noopener">${opts.actionLabel}</a>
            </div>` : ''}
        </div>`;
    document.body.appendChild(overlay);
    requestAnimationFrame(() => overlay.classList.add('open'));

    function close() {
        overlay.classList.remove('open');
        document.removeEventListener('keydown', onKey);
        setTimeout(() => overlay.remove(), 250);
    }
    function onKey(e) { if (e.key === 'Escape') close(); }

    overlay.querySelector('.modal-close').addEventListener('click', close);
    overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
    document.addEventListener('keydown', onKey);

    return overlay;
};

(async function () {
// ── SAFETY: remove any legacy bgCanvas from older navbar versions ──
(function(){
    var old = document.getElementById('bgCanvas');
    if (old) old.remove();
    // Also remove any canvas inserted as first body child
    var first = document.body && document.body.firstChild;
    if (first && first.tagName === 'CANVAS') first.remove();
})();


    const script   = document.currentScript || document.querySelector('script[src="navbar.js"]');
    const pageType = script ? script.getAttribute('data-page') : 'protected';

    let user = null;
    try {
        const res  = await fetch('get-user.php');
        const data = await res.json();
        if (data.status === 'success') user = data.user;
    } catch (e) { /* network error */ }

    // Redirect logic
    if (pageType === 'protected' && !user) {
        window.location.href = 'login.html';
        return;  // body stays hidden (db-loading) — redirect fires before user sees content
    }
    if (pageType === 'auth' && user) {
        window.location.href = 'index.html';
        return;
    }

    // Auth confirmed — reveal page if it was hidden while we checked
    document.body.classList.remove('db-loading');

    // --- Build auth area ---
    const authDiv = document.getElementById('navAuthArea');
    if (authDiv) {
        if (user) {
            authDiv.innerHTML = `
                <div class="nav-user-wrap">
                    <div class="nav-avatar">${user.name.charAt(0).toUpperCase()}</div>
                    <div class="nav-user-info">
                        <span class="nav-user-name">${user.name}</span>
                        <span class="nav-user-role">${user.role}</span>
                    </div>
                    <a href="logout.php" class="logout-btn" title="Log out">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                        Logout
                    </a>
                </div>`;
        } else {
            authDiv.innerHTML = `
                <a href="login.html" class="login-btn">Log in</a>
                <a href="register.html" class="register-btn">Register</a>`;
        }
    }

    window.currentUser = user;
    // PERFORMANCE FIX: pages used to poll window.currentUser every 80ms
    // (up to 4s worst case) to know when auth finished. Dispatch an event
    // instead so listeners fire the instant it's ready.
    window.dispatchEvent(new CustomEvent('dgUserReady', { detail: user }));

    // --- Animated mobile toggle ---
    const toggle  = document.getElementById('menuToggle');
    const menu    = document.getElementById('navMenu');

    if (toggle) {
        toggle.innerHTML = `
            <span class="bar bar1"></span>
            <span class="bar bar2"></span>
            <span class="bar bar3"></span>`;
    }

    // Create overlay element
    const overlay = document.createElement('div');
    overlay.className = 'nav-overlay';
    document.body.appendChild(overlay);

    function openMenu() {
        if (!menu || !toggle) return;
        menu.classList.add('open');
        toggle.setAttribute('aria-expanded', 'true');
        overlay.classList.add('visible');
        document.body.style.overflow = 'hidden';
    }
    function closeMenu() {
        if (!menu || !toggle) return;
        menu.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
        overlay.classList.remove('visible');
        document.body.style.overflow = '';
    }

    if (toggle && menu) {
        toggle.addEventListener('click', () => {
            const isOpen = menu.classList.contains('open');
            isOpen ? closeMenu() : openMenu();
        });
        // Close on non-dropdown link click
        menu.querySelectorAll('a:not(.has-dropdown > a)').forEach(a =>
            a.addEventListener('click', closeMenu)
        );
    }
    overlay.addEventListener('click', closeMenu);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeMenu(); });

    // --- Practice dropdown toggle ---
    const practiceItem = document.querySelector('.menu li.has-dropdown');
    if (practiceItem) {
        const practiceLink = practiceItem.querySelector(':scope > a');
        // Mark parent active if a sub-page link is active
        if (practiceItem.querySelector('.dropdown-menu a.active')) {
            practiceLink.classList.add('active');
        }
        practiceLink.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            practiceItem.classList.toggle('open');
        });
        document.addEventListener('click', function(e) {
            if (!practiceItem.contains(e.target)) practiceItem.classList.remove('open');
        });
    }

    // --- Clock ---
    function tick() {
        const el = document.getElementById('clock');
        if (el) el.textContent = new Date().toLocaleTimeString();
    }
    tick();
    setInterval(tick, 1000);

    // --- Inject "+ Add" button on blogs / interviews / jobs / discussions pages (only when logged in) ---
    if (user) {
        const path        = window.location.pathname;
        const isBlog      = path.includes('blogs.html');
        const isInterview = path.includes('interviews.html');
        const isJob       = path.includes('jobs.html');
        const isDiscussion = path.includes('discussions.html');

        if (isBlog || isInterview || isJob || isDiscussion) {
            const label   = isBlog ? '+ Add Blog' : isInterview ? '+ Add Interview Q' : isJob ? '+ Post Job' : '+ New Discussion';
            const modalId = isBlog ? 'addBlogModal' : isInterview ? 'addInterviewModal' : isJob ? 'addJobModal' : 'addDiscussionModal';

            const headerTop = document.querySelector('.page-header-top');
            if (headerTop) {
                const btn = document.createElement('button');
                btn.className   = 'add-content-btn';
                btn.textContent = label;
                btn.setAttribute('aria-haspopup', 'dialog');
                headerTop.appendChild(btn);

                const modal = buildModal(isBlog ? 'blog' : isInterview ? 'interview' : isJob ? 'job' : 'discussion', modalId);
                document.body.appendChild(modal);

                btn.addEventListener('click', () => modal.classList.add('open'));
            }
        }
    }

    // ----------------------------------------------------------------
    // Modal builder — saves to MySQL, not localStorage
    // ----------------------------------------------------------------
    function buildModal(type, id) {
        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay';
        overlay.id = id;
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');

        const closeModal = () => overlay.classList.remove('open');

        if (type === 'blog') {
            overlay.innerHTML = `
            <div class="modal-box">
                <div class="modal-header">
                    <h3>📚 Add a Blog Post</h3>
                    <button class="modal-close" aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="modal-field">
                        <label>Title *</label>
                        <input type="text" id="blogTitle" placeholder="e.g. 10 Selenium tricks I wish I knew earlier">
                    </div>
                    <div class="modal-field">
                        <label>Category</label>
                        <select id="blogCategory">
                            <option value="">— Select category —</option>
                            <option>Automation Testing</option>
                            <option>Manual Testing</option>
                            <option>API Testing</option>
                            <option>Performance Testing</option>
                            <option>Career & Tips</option>
                            <option>Tools & Frameworks</option>
                            <option>Opinion</option>
                            <option>Other</option>
                        </select>
                    </div>
                    <div class="modal-field">
                        <label>Content / Summary *</label>
                        <textarea id="blogContent" placeholder="Write your blog content or paste a link…"></textarea>
                    </div>
                    <div class="modal-field">
                        <label>Tags (comma-separated)</label>
                        <input type="text" id="blogTags" placeholder="e.g. selenium, java, webdriver">
                    </div>
                </div>
                <div class="modal-actions">
                    <button class="modal-cancel">Cancel</button>
                    <button class="modal-submit">Publish Blog</button>
                </div>
            </div>`;
        } else if (type === 'interview') {
            overlay.innerHTML = `
            <div class="modal-box">
                <div class="modal-header">
                    <h3>🎯 Add Interview Question</h3>
                    <button class="modal-close" aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="modal-field">
                        <label>Question *</label>
                        <input type="text" id="iqQuestion" placeholder="e.g. What is the difference between findElement and findElements?">
                    </div>
                    <div class="modal-field">
                        <label>Category</label>
                        <select id="iqCategory">
                            <option value="">— Select category —</option>
                            <option>Manual Testing</option>
                            <option>Selenium</option>
                            <option>Playwright</option>
                            <option>API Testing</option>
                            <option>SQL</option>
                            <option>Cypress</option>
                            <option>Behavioral</option>
                            <option>Other</option>
                        </select>
                    </div>
                    <div class="modal-field">
                        <label>Answer / Explanation *</label>
                        <textarea id="iqAnswer" placeholder="Provide a clear, concise answer…"></textarea>
                    </div>
                    <div class="modal-field">
                        <label>Difficulty</label>
                        <select id="iqDifficulty">
                            <option value="">— Select difficulty —</option>
                            <option>Beginner</option>
                            <option>Intermediate</option>
                            <option>Advanced</option>
                        </select>
                    </div>
                </div>
                <div class="modal-actions">
                    <button class="modal-cancel">Cancel</button>
                    <button class="modal-submit">Submit Question</button>
                </div>
            </div>`;
        } else if (type === 'discussion') {
            overlay.innerHTML = `
            <div class="modal-box">
                <div class="modal-header">
                    <h3>👨‍💻 Start a Discussion</h3>
                    <button class="modal-close" aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="modal-field">
                        <label>Title *</label>
                        <input type="text" id="discTitle" placeholder="e.g. How do you handle StaleElementReferenceException?">
                    </div>
                    <div class="modal-field">
                        <label>Category</label>
                        <select id="discCategory">
                            <option value="">— Select category —</option>
                            <option>Selenium</option>
                            <option>Playwright</option>
                            <option>API Testing</option>
                            <option>Career</option>
                            <option>Tools</option>
                            <option>General</option>
                        </select>
                    </div>
                    <div class="modal-field">
                        <label>Message *</label>
                        <textarea id="discBody" placeholder="Share details, context, or your question…"></textarea>
                    </div>
                </div>
                <div class="modal-actions">
                    <button class="modal-cancel">Cancel</button>
                    <button class="modal-submit">Post Discussion</button>
                </div>
            </div>`;
        } else {
            overlay.innerHTML = `
            <div class="modal-box">
                <div class="modal-header">
                    <h3>💼 Post a Job</h3>
                    <button class="modal-close" aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="modal-field">
                        <label>Job Title *</label>
                        <input type="text" id="jobTitle" placeholder="e.g. SDET — Playwright & TypeScript">
                    </div>
                    <div class="modal-field">
                        <label>Company</label>
                        <input type="text" id="jobCompany" placeholder="e.g. Infosys, TCS, Startup…">
                    </div>
                    <div class="modal-field">
                        <label>Location</label>
                        <input type="text" id="jobLocation" placeholder="e.g. Pune · Hybrid">
                    </div>
                    <div class="modal-field">
                        <label>Type</label>
                        <select id="jobType">
                            <option value="Remote">Remote</option>
                            <option value="Hybrid">Hybrid</option>
                            <option value="On-site">On-site</option>
                            <option value="Contract">Contract</option>
                        </select>
                    </div>
                    <div class="modal-field">
                        <label>Experience Required</label>
                        <input type="text" id="jobExperience" placeholder="e.g. 3–6 yrs">
                    </div>
                    <div class="modal-field">
                        <label>Description / Link</label>
                        <textarea id="jobDescription" placeholder="Paste job description or link…"></textarea>
                    </div>
                </div>
                <div class="modal-actions">
                    <button class="modal-cancel">Cancel</button>
                    <button class="modal-submit">Post Job</button>
                </div>
            </div>`;
        }
        overlay.querySelector('.modal-close').addEventListener('click', closeModal);
        overlay.querySelector('.modal-cancel').addEventListener('click', closeModal);
        overlay.addEventListener('click', e => { if (e.target === overlay) closeModal(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

        const submitBtn = overlay.querySelector('.modal-submit');
        submitBtn.addEventListener('click', async function () {
            // Basic validation
            const requiredFields = overlay.querySelectorAll('input[id$="Title"], input[id$="Question"], textarea');
            let valid = true;
            requiredFields.forEach(inp => {
                if (!inp.value.trim()) { inp.style.borderColor = 'var(--red)'; valid = false; }
                else inp.style.borderColor = '';
            });
            if (!valid) return;

            submitBtn.textContent = 'Saving…';
            submitBtn.disabled = true;

            try {
                const fd = new FormData();
                let endpoint = '';

                if (type === 'blog') {
                    endpoint = 'blogs-api.php';
                    fd.append('title',    overlay.querySelector('#blogTitle').value.trim());
                    fd.append('category', overlay.querySelector('#blogCategory').value || 'General');
                    fd.append('content',  overlay.querySelector('#blogContent').value.trim());
                    fd.append('tags',     overlay.querySelector('#blogTags').value.trim());
                } else if (type === 'interview') {
                    endpoint = 'interviews-api.php';
                    fd.append('question',   overlay.querySelector('#iqQuestion').value.trim());
                    fd.append('answer',     overlay.querySelector('#iqAnswer').value.trim());
                    fd.append('category',   overlay.querySelector('#iqCategory').value || 'General');
                    fd.append('difficulty', overlay.querySelector('#iqDifficulty').value || 'Beginner');
                } else if (type === 'discussion') {
                    endpoint = 'discussions-api.php';
                    fd.append('title',    overlay.querySelector('#discTitle').value.trim());
                    fd.append('category', overlay.querySelector('#discCategory').value || 'General');
                    fd.append('body',     overlay.querySelector('#discBody').value.trim());
                } else {
                    endpoint = 'jobs-api.php';
                    fd.append('title',       overlay.querySelector('#jobTitle').value.trim());
                    fd.append('company',     overlay.querySelector('#jobCompany').value.trim());
                    fd.append('location',    overlay.querySelector('#jobLocation').value.trim());
                    fd.append('job_type',    overlay.querySelector('#jobType').value);
                    fd.append('experience',  overlay.querySelector('#jobExperience').value.trim());
                    fd.append('description', overlay.querySelector('#jobDescription').value.trim());
                }

                const res  = await fetch(endpoint, { method: 'POST', body: fd });
                const data = await res.json();

                if (data.status === 'success') {
                    submitBtn.textContent = '✓ Saved!';
                    submitBtn.style.background = 'var(--green-dim)';
                    submitBtn.style.color = 'var(--green)';

                    // Notify page to reload its content
                    if (type === 'blog')      window.dispatchEvent(new CustomEvent('blogAdded'));
                    else if (type === 'interview') window.dispatchEvent(new CustomEvent('questionAdded'));
                    else if (type === 'discussion') window.dispatchEvent(new CustomEvent('threadAdded', { detail: data.thread }));
                    else                      window.dispatchEvent(new CustomEvent('jobAdded'));

                    const defLabel = type === 'blog' ? 'Publish Blog' : type === 'interview' ? 'Submit Question' : type === 'discussion' ? 'Post Discussion' : 'Post Job';
                    setTimeout(() => {
                        closeModal();
                        overlay.querySelectorAll('input, textarea, select').forEach(el => el.value = '');
                        submitBtn.textContent = defLabel;
                        submitBtn.style.background = '';
                        submitBtn.style.color = '';
                        submitBtn.disabled = false;
                    }, 1200);
                } else {
                    submitBtn.textContent = '✗ Error — try again';
                    submitBtn.style.color = 'var(--red)';
                    const defLabel2 = type === 'blog' ? 'Publish Blog' : type === 'interview' ? 'Submit Question' : type === 'discussion' ? 'Post Discussion' : 'Post Job';
                    setTimeout(() => {
                        submitBtn.textContent = defLabel2;
                        submitBtn.style.color = '';
                        submitBtn.disabled = false;
                    }, 2000);
                }
            } catch (err) {
                submitBtn.textContent = '✗ Network error';
                const defLabel3 = type === 'blog' ? 'Publish Blog' : type === 'interview' ? 'Submit Question' : type === 'discussion' ? 'Post Discussion' : 'Post Job';
                setTimeout(() => {
                    submitBtn.textContent = defLabel3;
                    submitBtn.disabled = false;
                }, 2000);
            }
        });


        return overlay;
    }

})();
