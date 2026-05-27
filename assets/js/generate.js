/**
 * generate.js - Viral Facebook Personality Quiz
 * 
 * হ্যান্ডেল করে: কুইজ লজিক, ফেসবুক লগইন, ক্যানভাস ইমেজ জেনারেশন, শেয়ারিং
 * ডিপেন্ডেন্সি: Facebook JS SDK (index.php এ লোড করা)
 */

'use strict';

const App = {
    // ---------- স্টেট ম্যানেজমেন্ট ----------
    state: {
        currentQuestion: 0,
        answers: [],
        userData: null,
        result: null,
        sharedImageUrl: null
    },

    // ---------- কনফিগারেশন (PHP থেকে আসে) ----------
    config: window.QUIZ_CONFIG || {},
    quizData: window.QUIZ_DATA || {},

    // ---------- ইনিশিয়ালাইজেশন ----------
    async init() {
        this.bindEvents();
        this.renderQuestion(0);
        this.showScreen('start');
    },

    // ---------- ইভেন্ট বাইন্ডিং ----------
    bindEvents() {
        const $ = (id) => document.getElementById(id);

        $('startBtn')?.addEventListener('click', () => this.startQuiz());
        // // $('fbLoginBtn')?.addEventListener('click', () => this.fbLogin()); // FB login removed
        $('submitNameBtn')?.addEventListener('click', () => this.submitName());
        $('userNameInput')?.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                this.submitName();
            }
        });
        $('shareResultBtn')?.addEventListener('click', () => this.shareResult());
        $('downloadBtn')?.addEventListener('click', () => this.downloadImage());
        $('retakeBtn')?.addEventListener('click', () => this.retake());

        // Option ক্লিক ইভেন্ট (ডেলিগেশন)
        document.getElementById('questionContainer')?.addEventListener('click', (e) => {
            const btn = e.target.closest('.option-btn');
            if (btn) {
                const idx = parseInt(btn.dataset.index);
                this.selectOption(idx);
            }
        });
    },

    // ---------- স্ক্রিন নেভিগেশন ----------
    showScreen(screenId) {
        document.querySelectorAll('.screen').forEach(el => el.classList.remove('active'));
        const target = document.getElementById(screenId + 'Screen');
        if (target) {
            target.classList.add('active');
            if (screenId === 'login') {
                setTimeout(() => document.getElementById('userNameInput')?.focus(), 100);
            }
        }
    },

    // ---------- কুইজ স্টার্ট ----------
    startQuiz() {
        this.state.currentQuestion = 0;
        this.state.answers = [];
        this.showScreen('quiz');
        this.renderQuestion(0);
    },

    // ---------- প্রশ্ন রেন্ডার ----------
    renderQuestion(index) {
        if (index >= this.quizData.questions.length) {
            this.showScreen('login');
            return;
        }

        const q = this.quizData.questions[index];
        const container = document.getElementById('questionContainer');
        const progress = ((index + 1) / this.quizData.questions.length) * 100;

        // প্রগ্রেস বার আপডেট
        const fill = document.getElementById('progressFill');
        if (fill) fill.style.width = progress + '%';

        // প্রশ্ন ও অপশন রেন্ডার
        container.innerHTML = `
            <div class="question-screen active">
                <div class="question-number">প্রশ্ন ${index + 1} / ${this.quizData.questions.length}</div>
                <div class="question-text">${q.q}</div>
                <div class="options">
                    ${q.options.map((opt, i) => `
                        <button class="option-btn" data-index="${i}">
                            <span class="option-indicator">${i + 1}</span>
                            <span>${opt.text}</span>
                        </button>
                    `).join('')}
                </div>
            </div>
        `;

        // স্ক্রিনে স্ক্রোল
        container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    },

    // ---------- অপশন সিলেক্ট ----------
    selectOption(index) {
        // ভিজুয়াল ফিডব্যাক
        const buttons = document.querySelectorAll('.option-btn');
        buttons.forEach(btn => btn.classList.remove('selected'));
        buttons[index]?.classList.add('selected');

        // সিলেক্ট করা অপশনের পয়েন্টস সেভ করুন
        const q = this.quizData.questions[this.state.currentQuestion];
        this.state.answers.push(q.options[index].points);

        // অটো এগিয়ে যান (ডিজাইন: ক্লিক করলেই পরবর্তী প্রশ্ন)
        setTimeout(() => {
            this.state.currentQuestion++;
            if (this.state.currentQuestion < this.quizData.questions.length) {
                this.renderQuestion(this.state.currentQuestion);
            } else {
                this.showScreen('login');
            }
        }, 300);
    },

    // ---------- নাম সাবমিট লজিক ----------
    submitName() {
        const nameInput = document.getElementById('userNameInput');
        const nameVal = nameInput ? nameInput.value.trim() : '';

        if (!nameVal) {
            alert('দয়া করে আপনার নাম লিখুন!');
            return;
        }

        // ইউজার ডাটা সেট করুন
        this.state.userData = {
            name: nameVal,
            picture: ''
        };

        // রেজাল্ট স্ক্রিনে যান
        this.generateResult();
    },



    // ---------- ফেসবুক লগইন লজিক ----------
// fbLogin method removed – no Facebook login needed


    // ---------- রেজাল্ট জেনারেট ----------
    async generateResult() {
        this.showScreen('loading');

        // Prefer fetching a random result from the database (server-side). If that fails,
        // fall back to client-side JSON-based result selection.
        let dbResult = null;
        try {
            const country = this.config && this.config.country ? this.config.country : '';
            const res = await fetch('includes/get_random_result.php?country=' + encodeURIComponent(country));
            if (res.ok) {
                const jr = await res.json();
                if (jr && jr.id) {
                    dbResult = jr;
                }
            }
        } catch (e) {
            console.warn('DB random result fetch failed, falling back to JSON:', e);
        }

        if (dbResult) {
            this.state.result = {
                id: dbResult.id,
                title: dbResult.title,
                description: dbResult.description,
                hashtag: dbResult.hashtag,
                image_file: dbResult.image_file
            };
            this.state.resultKey = String(dbResult.id);
        } else {
            // Fallback: compute result from local JSON data (score-based)
            const totalScore = this.state.answers.reduce((sum, val) => sum + val, 0);
            const results = this.quizData.results || [];

            let matchedIndex = results.findIndex(r => totalScore >= r.min && totalScore <= r.max);
            if (matchedIndex === -1) matchedIndex = results.length - 1;

            try {
                const last = localStorage.getItem('lastQuizResultIndex');
                const lastIdx = last !== null ? parseInt(last, 10) : null;
                if (lastIdx !== null && lastIdx === matchedIndex && results.length > 1) {
                    matchedIndex = (matchedIndex + 1) % results.length;
                }
            } catch (e) { console.warn('localStorage unavailable:', e); }

            this.state.result = results[matchedIndex];
            this.state.resultKey = (this.state.result && this.state.result.id) ? String(this.state.result.id) : ('json_' + String(matchedIndex));

            try { localStorage.setItem('lastQuizResultIndex', String(matchedIndex)); } catch (e) {}
        }

        // ক্যানভাস জেনারেট করুন
        setTimeout(() => this.generateCanvas(), 500);
    },

    // ---------- ক্যানভাসে ইমেজ জেনারেশন ----------
    async generateCanvas() {
        const canvas = document.getElementById('resultCanvas');
        const ctx = canvas.getContext('2d');
        const cfg = this.config;

        canvas.width = cfg.canvasWidth || 600;
        canvas.height = cfg.canvasHeight || 600;

        // স্টেপ ১: ব্যাকগ্রাউন্ড টেমপ্লেট লোড করুন
        let templateLoaded = false;
        try {
            const template = await this.loadImage('assets/images/template.jpg');
            ctx.drawImage(template, 0, 0, canvas.width, canvas.height);
            templateLoaded = true;
        } catch (e) {
            // টেমপ্লেট না থাকলে গ্রেডিয়েন্ট ব্যাকগ্রাউন্ড (ফলব্যাক)
            this.drawFallbackBackground(ctx, canvas.width, canvas.height);
        }

        // স্টেপ ২: প্রোফাইল পিকচার ড্র করুন (PHP প্রক্সির মাধ্যমে)
        try {
            const picUrl = this.state.userData ? this.state.userData.picture : '';
            if (picUrl) {
                const proxiedUrl = 'includes/proxy.php?url=' + encodeURIComponent(picUrl);
                const profileImg = await this.loadImage(proxiedUrl);

                // সার্কেল ক্লিপিং সহ প্রোফাইল পিক ড্র
                this.drawCircularImage(
                    ctx, profileImg,
                    cfg.profileX, cfg.profileY, cfg.profileRadius
                );
            } else {
                this.drawFallbackProfile(ctx, cfg.profileX, cfg.profileY, cfg.profileRadius);
            }
        } catch (e) {
            console.warn('Profile picture load failed, skipping:', e);
            // প্রোফাইল না থাকলে ডিফল্ট সার্কেল ড্র
            this.drawFallbackProfile(ctx, cfg.profileX, cfg.profileY, cfg.profileRadius);
        }

        // স্টেপ ৩: ইউজারের নাম ড্র করুন
        this.drawText(ctx, {
            text: (this.state.userData && this.state.userData.name) || 'Anonymous',
            x: cfg.nameX,
            y: cfg.nameY,
            fontSize: 20,
            fontFamily: "'Nirmala UI', 'Shonar Bangla', 'Segoe UI', sans-serif",
            color: '#ffffff',
            align: 'center',
            stroke: '#00000044',
            strokeWidth: 2,
            maxWidth: canvas.width - 40
        });

        // স্টেপ ৪: রেজাল্ট টাইটেল ড্র করুন
        this.drawText(ctx, {
            text: this.state.result.title,
            x: cfg.resultTitleX,
            y: cfg.resultTitleY,
            fontSize: 24,
            fontFamily: "'Nirmala UI', 'Shonar Bangla', 'Segoe UI', sans-serif",
            color: '#FFD700',
            align: 'center',
            stroke: '#00000066',
            strokeWidth: 3,
            maxWidth: canvas.width - 40
        });

        // স্টেপ ৫: রেজাল্ট ডেসক্রিপশন ড্র করুন (মাল্টি-লাইন)
        this.drawWrappedText(ctx, {
            text: this.state.result.description,
            x: cfg.resultDescX,
            y: cfg.resultDescY,
            fontSize: 14,
            fontFamily: "'Nirmala UI', 'Shonar Bangla', 'Segoe UI', sans-serif",
            color: '#ffffff',
            align: 'center',
            stroke: '#00000033',
            strokeWidth: 1,
            maxWidth: canvas.width - 70,
            lineHeight: 21
        });

        // ক্যানভাস তৈরি শেষ → ব্যাকগ্রাউন্ডে ইমেজ আপলোড শুরু (শেয়ার রেডি)
        this.preUploadImage();

        this.showResult();
    },

    // ---------- ব্যাকগ্রাউন্ডে ইমেজ প্রি-আপলোড (শেয়ার স্পিডর জন্য) ----------
    async preUploadImage() {
        try {
            const canvas = document.getElementById('resultCanvas');
            // JPEG ব্যবহার (PNG-র চেয়ে ৫-১০x ছোট → দ্রুত আপলোড)
            // Create 1200x630 offscreen canvas for OG image
            const dstW = 1200, dstH = 630;
            const off = document.createElement('canvas'); off.width = dstW; off.height = dstH;
            const octx = off.getContext('2d');
            octx.fillStyle = '#ffffff'; octx.fillRect(0,0,dstW,dstH);
            const sw = canvas.width, sh = canvas.height;
            const scale = Math.max(dstW / sw, dstH / sh);
            const nw = Math.round(sw * scale), nh = Math.round(sh * scale);
            const sx = Math.round((nw - dstW) / 2);
            const sy = Math.round((nh - dstH) / 2);
            const tmp = document.createElement('canvas'); tmp.width = nw; tmp.height = nh;
            const tctx = tmp.getContext('2d');
            tctx.drawImage(canvas, 0, 0, sw, sh, 0, 0, nw, nh);
            octx.drawImage(tmp, sx, sy, dstW, dstH, 0, 0, dstW, dstH);
            const blob = await new Promise(resolve => off.toBlob(resolve, 'image/jpeg', 0.85));
            const formData = new FormData();
            formData.append('image', blob, 'share.jpg');

            const res = await fetch('includes/save_image.php', {
                method: 'POST',
                body: formData
            });

            if (res.ok) {
                const data = await res.json();
                this.state.sharedImageUrl = data.url;
                this.state.sharedImageName = data.filename;
                if (data.og_url) this.state.sharedImageOgUrl = data.og_url;
                // Analytics hooks removed for Facebook pixel (fbq)
                if (window.gtag) try { gtag('event', 'image_preupload', { 'event_category':'share' }); } catch(e){}
            }
        } catch(e) {
            console.warn('Pre-upload failed, will upload on share:', e);
        }
    },

    async ensureResultSaved() {
        if (this.state.result && this.state.result.id) {
            return true;
        }

        if (!this.state.sharedImageName) {
            try {
                await this.uploadCanvasImage();
            } catch (e) {
                console.warn('Unable to upload image before saving result:', e);
            }
        }

        if (!this.state.sharedImageName) {
            return false;
        }

        const payload = {
            filename: this.state.sharedImageName,
            title: (this.state.result && this.state.result.title) ? this.state.result.title : undefined,
            description: (this.state.result && this.state.result.description) ? this.state.result.description : undefined,
            country: this.config && this.config.country ? this.config.country : undefined
        };

        try {
            const sr = await fetch('includes/save_result.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            if (!sr.ok) {
                return false;
            }
            const srj = await sr.json();
            if (srj && srj.id) {
                this.state.result = this.state.result || {};
                this.state.result.id = srj.id;
                this.state.resultKey = String(srj.id);
                console.log('🔖 Saved result to DB id=', srj.id);
                
                // 🚀 ক্লায়েন্ট সাইড থেকেও ফেসবুক প্রি-ক্যাশিং ট্রিগার করুন
                // (সার্ভার-সাইড ট্রিগার ছাড়াও, নিশ্চিত করার জন্য)
                this.triggerFacebookPrecaching(srj.id);
                
                return true;
            }
        } catch (e) {
            console.warn('Save result to DB failed:', e);
        }
        return false;
    },

    // ---------- ফেসবুক প্রি-ক্যাশিং (ক্লায়েন্ট সাইড) ----------
    async triggerFacebookPrecaching(resultId) {
        if (!resultId || resultId <= 0) {
            return;
        }

        try {
            // সার্ভারে প্রি-ক্যাশিং রিকোয়েস্ট পাঠান
            // সার্ভার সাইড থেকে Facebook API কল হবে
            const response = await fetch('includes/facebook_precache.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'result_id=' + encodeURIComponent(resultId)
            });

            if (response.ok) {
                const data = await response.json();
                if (data.success) {
                    console.log('✅ Facebook precache triggered for result ID:', resultId);
                } else {
                    console.warn('⚠️ Facebook precache warning:', data.message);
                }
            } else {
                console.warn('⚠️ Facebook precache HTTP error:', response.status);
            }
        } catch (e) {
            // নেটওয়ার্ক এরর লগ করুন কিন্তু মেইন ফ্লো ব্লক করবেন না
            console.warn('⚠️ Facebook precache trigger error (non-critical):', e.message);
        }
    },

    // ---------- ফলব্যাক ব্যাকগ্রাউন্ড (টেমপ্লেট না থাকলে) ----------
    drawFallbackBackground(ctx, w, h) {
        const gradient = ctx.createLinearGradient(0, 0, w, h);
        gradient.addColorStop(0, '#1a5c2a');   // গাঢ় সবুজ (ঈদ থিম)
        gradient.addColorStop(0.5, '#0d7377');
        gradient.addColorStop(1, '#0a3d62');
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, w, h);

        // ডেকোরেটিভ এলিমেন্টস
        ctx.fillStyle = '#ffffff15';
        for (let i = 0; i < 12; i++) {
            const x = Math.random() * w;
            const y = Math.random() * h;
            const r = 10 + Math.random() * 30;
            ctx.beginPath();
            ctx.arc(x, y, r, 0, Math.PI * 2);
            ctx.fill();
        }
    },

    // ---------- ফলব্যাক প্রোফাইল ----------
    drawFallbackProfile(ctx, x, y, radius) {
        ctx.beginPath();
        ctx.arc(x, y, radius, 0, Math.PI * 2);
        ctx.fillStyle = '#e0e0e0';
        ctx.fill();
        ctx.strokeStyle = '#ffffff';
        ctx.lineWidth = 4;
        ctx.stroke();

        // ইউজার আইকন (সিলুয়েট)
        ctx.fillStyle = '#999';
        ctx.font = (radius * 1.2) + 'px sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText('👤', x, y + 4);
    },

    // ---------- সার্কেল আকারে ইমেজ ড্র ----------
    drawCircularImage(ctx, img, x, y, radius) {
        ctx.save();
        ctx.beginPath();
        ctx.arc(x, y, radius, 0, Math.PI * 2);
        ctx.closePath();
        ctx.clip();

        // স্কেল এবং পজিশন অ্যাডজাস্ট
        const size = radius * 2;
        ctx.drawImage(img, x - radius, y - radius, size, size);

        // বর্ডার
        ctx.restore();
        ctx.beginPath();
        ctx.arc(x, y, radius, 0, Math.PI * 2);
        ctx.strokeStyle = '#ffffff';
        ctx.lineWidth = 4;
        ctx.stroke();
    },

    // ---------- টেক্সট ড্র (এক লাইন) ----------
    drawText(ctx, opts) {
        ctx.save();
        ctx.font = `bold ${opts.fontSize}px ${opts.fontFamily}`;
        ctx.textAlign = opts.align || 'left';
        ctx.textBaseline = 'middle';

        // ট্রিম করলে maxWidth এর বেশি হলে
        let text = opts.text;
        if (opts.maxWidth) {
            const metrics = ctx.measureText(text);
            if (metrics.width > opts.maxWidth) {
                while (ctx.measureText(text + '...').width > opts.maxWidth && text.length > 0) {
                    text = text.slice(0, -1);
                }
                text += '...';
            }
        }

        // স্ট্রোক (শ্যাডো ইফেক্ট)
        if (opts.stroke) {
            ctx.strokeStyle = opts.stroke;
            ctx.lineWidth = opts.strokeWidth || 2;
            ctx.lineJoin = 'round';
            ctx.strokeText(text, opts.x, opts.y);
        }

        // ফিল
        ctx.fillStyle = opts.color || '#ffffff';
        ctx.fillText(text, opts.x, opts.y);
        ctx.restore();
    },

    // ---------- মাল্টি-লাইন টেক্সট ড্র (ওয়ার্ড র‍্যাপ) ----------
    drawWrappedText(ctx, opts) {
        ctx.save();
        ctx.font = `${opts.fontSize}px ${opts.fontFamily}`;
        ctx.textAlign = opts.align || 'left';
        ctx.textBaseline = 'top';

        const words = opts.text.split(' ');
        const lines = [];
        let currentLine = '';

        for (const word of words) {
            const testLine = currentLine ? currentLine + ' ' + word : word;
            const metrics = ctx.measureText(testLine);

            if (metrics.width > opts.maxWidth && currentLine) {
                lines.push(currentLine);
                currentLine = word;
            } else {
                currentLine = testLine;
            }
        }
        if (currentLine) lines.push(currentLine);

        // স্ট্রোক + ফিল
        const lineHeight = opts.lineHeight || (opts.fontSize * 1.5);
        lines.forEach((line, i) => {
            const y = opts.y + (i * lineHeight);

            if (opts.stroke) {
                ctx.strokeStyle = opts.stroke;
                ctx.lineWidth = opts.strokeWidth || 1;
                ctx.lineJoin = 'round';
                ctx.strokeText(line, opts.x, y);
            }

            ctx.fillStyle = opts.color || '#ffffff';
            ctx.fillText(line, opts.x, y);
        });

        ctx.restore();
    },

    // ---------- ইমেজ লোডার (প্রমিসベース) ----------
    loadImage(src) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => resolve(img);
            img.onerror = () => reject(new Error('Failed to load: ' + src));
            img.src = src;
        });
    },

    // ---------- রেজাল্ট স্ক্রিন দেখান ----------
    showResult() {
        this.showScreen('result');

        // রেজাল্ট টেক্সট আপডেট
        const titleEl = document.getElementById('resultTitle');
        const descEl = document.getElementById('resultDesc');
        const nameEl = document.getElementById('userDisplayName');
        if (titleEl) titleEl.textContent = this.state.result.title;
        if (descEl) descEl.textContent = this.state.result.description;
        if (nameEl) nameEl.textContent = this.state.userData.name;

        // Fetch current share counts for this result and update UI
        try {
            const resKey = this.getResultKey();
            if (resKey) {
                fetch('share_record.php?res_id=' + encodeURIComponent(resKey))
                    .then(r => r.json())
                    .then(data => {
                        const el = document.getElementById('shareCounter');
                        if (el && data && typeof data.unique_shares !== 'undefined') {
                            const actual = Number(data.unique_shares) || 0;
                            const display = this.getDisplayShareCount(actual);
                            if (display < 10000) {
                                el.textContent = display.toLocaleString();
                            } else {
                                el.textContent = this.formatShareNumber(display);
                            }
                        }
                    }).catch(()=>{});
            }
        } catch(e) {}
    },

    // Format share counts for UI: full number for <2500, 2.5k style for 2500-9999, and '12k+' for 10000+
    formatShareNumber(n) {
        const num = Number(n) || 0;
        if (num < 2500) {
            // use locale thousands separator
            return num.toLocaleString();
        }
        if (num >= 10000) {
            return Math.floor(num / 1000) + 'k+';
        }
        // between 2500 and 9999: show one decimal if not round
        const k = (num / 1000);
        const one = Math.round(k * 10) / 10; // one decimal
        // drop .0
        return (one % 1 === 0 ? String(one.toFixed(0)) : String(one)) + 'k';
    },

    // Return displayed share count with baseline offset:
    // - if there are zero real shares, show baseline (e.g., 2500)
    // - if there are some real shares, show baseline + actual (e.g., 2501)
    getDisplayShareCount(n) {
        const baseline = (this.config && Number(this.config.shareBaseline)) ? Number(this.config.shareBaseline) : 2500;
        const num = Number(n) || 0;
        if (num === 0) return baseline;
        return baseline + num;
    },

    // Return a stable result identifier: DB id if present, otherwise slugified title
    getResultKey() {
        if (this.state.resultKey) return String(this.state.resultKey);
        if (this.state.result && this.state.result.id) return String(this.state.result.id);
        const title = (this.state.result && this.state.result.title) ? this.state.result.title : 'result';
        return 'json_' + title.toLowerCase().replace(/[^a-z0-9가-힣]+/g, '-').replace(/^-+|-+$/g, '');
    },

    // ---------- ক্যানভাস ইমেজ আপলোড (প্রি-আপলোডেড থাকলে সেটাই ইউজ) ----------
    async uploadCanvasImage() {
        // প্রি-আপলোডেড URL থাকলে সেটাই ইউজ কর (তাৎক্ষণিক শেয়ার)
        if (this.state.sharedImageUrl) {
            return this.state.sharedImageUrl;
        }

        // না থাকলে এখনই আপলোড — কিন্তু FB জন্য OG সাইজ 1200x630 দরকার, তাই
        // একটি offscreen ক্যানভাসে রিসাইজ করে আপলোড করা হবে (cover, center-crop)
        const srcCanvas = document.getElementById('resultCanvas');
        const dstW = 1200, dstH = 630;
        const off = document.createElement('canvas');
        off.width = dstW; off.height = dstH;
        const octx = off.getContext('2d');

        // background white
        octx.fillStyle = '#ffffff';
        octx.fillRect(0,0,dstW,dstH);

        // cover draw: scale src to cover dst, then center crop
        const sw = srcCanvas.width, sh = srcCanvas.height;
        const scale = Math.max(dstW / sw, dstH / sh);
        const nw = Math.round(sw * scale), nh = Math.round(sh * scale);
        const sx = Math.round((nw - dstW) / 2);
        const sy = Math.round((nh - dstH) / 2);

        // draw to temporary canvas to scale
        const tmp = document.createElement('canvas'); tmp.width = nw; tmp.height = nh;
        const tctx = tmp.getContext('2d');
        tctx.drawImage(srcCanvas, 0, 0, sw, sh, 0, 0, nw, nh);
        octx.drawImage(tmp, sx, sy, dstW, dstH, 0, 0, dstW, dstH);

        const blob = await new Promise(resolve => off.toBlob(resolve, 'image/jpeg', 0.85));
        const formData = new FormData();
        formData.append('image', blob, 'share.jpg');

        const res = await fetch('includes/save_image.php', {
            method: 'POST',
            body: formData
        });

        if (!res.ok) throw new Error('Upload failed');
        const data = await res.json();
        this.state.sharedImageUrl = data.url;
        this.state.sharedImageName = data.filename;
        if (data.og_url) this.state.sharedImageOgUrl = data.og_url;
        
        // Log OG generation status
        console.log('📸 Image upload response:', {
            og_generated: data.og_generated,
            og_url: data.og_url,
            filename: data.filename,
            gd_available: data.gd_available,
            uploads_writable: data.uploads_writable,
            og_generation_error: data.og_generation_error
        });
        
        return data.url;
    },

    // ---------- শেয়ার রেজাল্ট (ছবি পোস্ট আকারে Facebook-এ) ----------
    async shareResult() {
        const btn = document.getElementById('shareResultBtn');
        if (!btn) return;

        const originalText = btn.textContent;
        btn.disabled = true;
        btn.textContent = '⏳ Preparing...';
        btn.style.opacity = '0.7';

        const shareTitle = (this.state.result && this.state.result.title) ? this.state.result.title : 'My Personality';
        const shareDesc = this.quizData.sharing_text || 'Check this out!';

        btn.textContent = '⏳ Saving result...';
        const saved = await this.ensureResultSaved();
        if (!saved || !this.state.result || !this.state.result.id) {
            this.showError('রেজাল্ট সেভ করা যায়নি, দয়া করে আবার চেষ্টা করুন।');
            btn.disabled = false;
            btn.textContent = originalText;
            btn.style.opacity = '1';
            return;
        }

        let shareUrl = this.config.siteUrl.replace(/\/+$/,'') + '/share.php?res=' + encodeURIComponent(this.state.result.id);

        const isMobile = /Mobi|Android|iPhone|iPad/i.test(navigator.userAgent || '');
        if (isMobile && navigator.share) {
            try {
                const utm = (shareUrl.indexOf('?') === -1 ? '?' : '&') + 'utm_source=facebook&utm_medium=share&utm_campaign=quiz_share';
                await navigator.share({ title: shareTitle, text: shareDesc, url: shareUrl + utm });
                btn.disabled = false;
                btn.textContent = originalText;
                btn.style.opacity = '1';
                return;
            } catch(e) {
                console.warn('Native share failed, falling back to web sharer:', e);
            }
        }

        let popup = null;
        try {
            popup = window.open('about:blank', 'sharewin', 'width=600,height=500');
        } catch(e) { popup = null; }

        btn.textContent = '⏳ Opening Facebook...';
        const utm = (shareUrl.indexOf('?') === -1 ? '?' : '&') + 'utm_source=facebook&utm_medium=share&utm_campaign=quiz_share';
        const finalShareUrl = shareUrl + utm;
        const fbShareLink = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(finalShareUrl)}`;

        try {
            if (window.gtag) try { gtag('event', 'share', { 'method':'facebook', 'content_id': String(this.state.result.id) }); } catch(e){}
            if (popup) {
                popup.location = fbShareLink;
            } else {
                window.open(fbShareLink, '_blank', 'width=600,height=500');
            }
        } catch(e) {
            console.warn('Opening FB share failed, falling back to window.open:', e);
            window.open(fbShareLink, '_blank', 'width=600,height=500');
        }

        try {
            const resKey = this.getResultKey();
            if (resKey) {
                fetch('share_record.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'res_id=' + encodeURIComponent(resKey)
                }).then(r => r.json()).then(data => {
                    const el = document.getElementById('shareCounter');
                    if (el && data && typeof data.unique_shares !== 'undefined') {
                        const actual = Number(data.unique_shares) || 0;
                        const display = this.getDisplayShareCount(actual);
                        if (display < 10000) {
                            el.textContent = display.toLocaleString();
                        } else {
                            el.textContent = this.formatShareNumber(display);
                        }
                    }
                }).catch(() => {});
            }
        } catch(e) {}

        btn.disabled = false;
        btn.textContent = originalText;
        btn.style.opacity = '1';
    },

    // ---------- ইমেজ ডাউনলোড ----------
    downloadImage() {
        const canvas = document.getElementById('resultCanvas');
        const link = document.createElement('a');
        link.download = 'eid-personality-' + Date.now() + '.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    },

    // ---------- আবার খেলুন ----------
    retake() {
        this.state.currentQuestion = 0;
        this.state.answers = [];
        this.state.userData = null;
        this.state.result = null;
        this.showScreen('start');
    },

    // ---------- এরর দেখান ----------
    showError(msg) {
        const container = document.querySelector('.card') || document.body;
        const div = document.createElement('div');
        div.style.cssText = 'background:#ffebee;color:#c62828;padding:12px 16px;border-radius:8px;margin:12px 0;text-align:center;font-size:14px;';
        div.textContent = msg;
        container.prepend(div);
        setTimeout(() => div.remove(), 5000);
    }
};

// ---------- গ্লোবালি এক্সপোজ করুন ----------
window.App = App;

// ---------- DOM ও ডাটা রেডি হলে অ্যাপ ইনিশিয়ালাইজ ----------
(function boot() {
    function ready(fn) {
        if (document.readyState !== 'loading') {
            fn();
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    }

    ready(function() {
        if (!window.QUIZ_DATA || !window.QUIZ_DATA.questions) {
            document.body.innerHTML = [
                '<div style="text-align:center;padding:40px;font-family:sans-serif;">',
                '  <h2>⚠️ কনফিগারেশন এরর</h2>',
                '  <p>কুইজ ডাটা লোড হয়নি। PHP কনফিগারেশন চেক করুন।</p>',
                '</div>'
            ].join('');
            return;
        }
        App.init();
    });
})();
