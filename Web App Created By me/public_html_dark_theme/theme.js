/* ==========================================================================
   DGTechQA — Dark Theme + Animated Dots Canvas
   theme.js  (loaded on every page via <script src="theme.js">)
   ========================================================================== */

(function () {
    'use strict';

    /* ── 1. Apply saved theme ASAP to avoid flash ── */
    var saved = localStorage.getItem('dgtq-theme') || 'light';
    document.documentElement.setAttribute('data-theme', saved);

    /* ── 2. Inject canvas element ── */
    var canvas = document.createElement('canvas');
    canvas.id = 'dot-canvas';
    document.body ? document.body.prepend(canvas) :
        document.addEventListener('DOMContentLoaded', function () { document.body.prepend(canvas); });

    /* ── 3. Dot animation ── */
    var ctx, W, H, dots = [], lines = [], RAF;
    var DARK = false;

    var CFG = {
        count:      110,      // number of dots
        speed:      0.45,     // base speed
        radius:     2.2,      // dot radius
        lineLen:    130,      // max distance to draw a connection line
        dotAlpha:   0.65,
        lineAlpha:  0.18,
        colorA:     { r: 16,  g: 185, b: 129 },   // green
        colorB:     { r: 96,  g: 165, b: 250 },   // blue
        colorC:     { r: 245, g: 158, b: 11  },    // amber (rare)
    };

    function pick() {
        var r = Math.random();
        if (r < .65) return CFG.colorA;
        if (r < .92) return CFG.colorB;
        return CFG.colorC;
    }

    function rgba(c, a) {
        return 'rgba(' + c.r + ',' + c.g + ',' + c.b + ',' + a + ')';
    }

    function Dot() {
        this.reset();
    }
    Dot.prototype.reset = function () {
        this.x  = Math.random() * W;
        this.y  = Math.random() * H;
        this.vx = (Math.random() - 0.5) * CFG.speed * 2;
        this.vy = (Math.random() - 0.5) * CFG.speed * 2;
        this.r  = CFG.radius * (0.6 + Math.random() * 0.9);
        this.c  = pick();
        this.pulse = Math.random() * Math.PI * 2;
        this.pulseSpeed = 0.018 + Math.random() * 0.022;
    };
    Dot.prototype.update = function () {
        this.x += this.vx;
        this.y += this.vy;
        this.pulse += this.pulseSpeed;
        // Bounce off edges
        if (this.x < 0 || this.x > W) this.vx *= -1;
        if (this.y < 0 || this.y > H) this.vy *= -1;
        this.x = Math.max(0, Math.min(W, this.x));
        this.y = Math.max(0, Math.min(H, this.y));
    };
    Dot.prototype.draw = function () {
        var alpha = CFG.dotAlpha * (0.7 + 0.3 * Math.sin(this.pulse));
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.r * (0.85 + 0.15 * Math.sin(this.pulse)), 0, Math.PI * 2);
        ctx.fillStyle = rgba(this.c, alpha);
        ctx.fill();

        // Subtle glow ring
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.r * 3, 0, Math.PI * 2);
        var g = ctx.createRadialGradient(this.x, this.y, 0, this.x, this.y, this.r * 3);
        g.addColorStop(0, rgba(this.c, alpha * 0.3));
        g.addColorStop(1, rgba(this.c, 0));
        ctx.fillStyle = g;
        ctx.fill();
    };

    function resize() {
        W = canvas.width  = window.innerWidth;
        H = canvas.height = window.innerHeight;
    }

    function initDots() {
        dots = [];
        for (var i = 0; i < CFG.count; i++) dots.push(new Dot());
    }

    function drawLines() {
        var len2 = CFG.lineLen * CFG.lineLen;
        for (var i = 0; i < dots.length; i++) {
            for (var j = i + 1; j < dots.length; j++) {
                var dx = dots[i].x - dots[j].x;
                var dy = dots[i].y - dots[j].y;
                var d2 = dx * dx + dy * dy;
                if (d2 < len2) {
                    var alpha = CFG.lineAlpha * (1 - d2 / len2);
                    ctx.beginPath();
                    ctx.moveTo(dots[i].x, dots[i].y);
                    ctx.lineTo(dots[j].x, dots[j].y);
                    // blend colors of the two dots
                    var c = dots[i].c;
                    ctx.strokeStyle = rgba(c, alpha);
                    ctx.lineWidth = 0.7;
                    ctx.stroke();
                }
            }
        }
    }

    function frame() {
        ctx.clearRect(0, 0, W, H);
        drawLines();
        for (var i = 0; i < dots.length; i++) {
            dots[i].update();
            dots[i].draw();
        }
        RAF = requestAnimationFrame(frame);
    }

    function startCanvas() {
        if (!ctx) {
            ctx = canvas.getContext('2d');
            resize();
            initDots();
            window.addEventListener('resize', function () {
                resize();
                initDots();
            });
        }
        frame();
    }

    function stopCanvas() {
        if (RAF) { cancelAnimationFrame(RAF); RAF = null; }
        if (ctx) ctx.clearRect(0, 0, W, H);
    }

    /* ── 4. Toggle logic ── */
    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('dgtq-theme', theme);
        DARK = (theme === 'dark');

        // Update all toggle buttons on the page
        document.querySelectorAll('.theme-toggle').forEach(function (btn) {
            btn.title     = DARK ? 'Switch to light mode' : 'Switch to dark mode';
            btn.innerHTML = DARK ? '☀️' : '🌙';
            btn.setAttribute('aria-label', btn.title);
        });

        if (DARK) startCanvas(); else stopCanvas();
    }

    /* ── 5. Inject toggle button into navbar when DOM is ready ── */
    function injectToggle() {
        // Avoid double-inject
        if (document.querySelector('.theme-toggle')) return;

        var authArea = document.getElementById('navAuthArea');
        var btn = document.createElement('button');
        btn.className = 'theme-toggle';
        btn.type = 'button';

        btn.addEventListener('click', function () {
            var current = document.documentElement.getAttribute('data-theme') || 'light';
            applyTheme(current === 'dark' ? 'light' : 'dark');
        });

        if (authArea) {
            authArea.parentNode.insertBefore(btn, authArea);
        } else {
            // Fallback: append to navbar container
            var nav = document.querySelector('.navbar .container');
            if (nav) nav.appendChild(btn);
        }

        // Apply current theme to set button label
        applyTheme(localStorage.getItem('dgtq-theme') || 'light');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', injectToggle);
    } else {
        injectToggle();
    }

    /* ── 6. Also watch for navbar.js injecting auth area late ── */
    var observer = new MutationObserver(function () {
        if (!document.querySelector('.theme-toggle')) injectToggle();
    });
    document.addEventListener('DOMContentLoaded', function () {
        var nav = document.querySelector('.navbar');
        if (nav) observer.observe(nav, { childList: true, subtree: true });
    });

})();
