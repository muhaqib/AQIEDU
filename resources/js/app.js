import Alpine from 'alpinejs';
import '@fontsource/amiri/arabic-400.css';
import '@fontsource/amiri/arabic-700.css';

const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

function post(url, data) {
    return fetch(url, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf()},
        body: JSON.stringify(data),
        signal: AbortSignal.timeout(10000),
    }).then(response => {
        if (!response.ok) throw new Error('Permintaan gagal');
        return response.json();
    });
}

function readLocal(key) {
    try {
        return JSON.parse(localStorage.getItem(key)) ?? {};
    } catch {
        return {};
    }
}

function writeLocal(key, data) {
    try {
        const value = JSON.stringify(data);
        if (value === '{}') localStorage.removeItem(key);
        else localStorage.setItem(key, value);
    } catch {
        // A restricted browser can still save answers directly to the server.
    }
}

Alpine.data('shareLink', () => ({
    label: 'Salin tautan',
    async copy() {
        try {
            await navigator.clipboard.writeText(this.$refs.link.href);
            this.label = 'Tautan disalin';
        } catch {
            this.label = 'Salin alamat dari halaman siswa';
        }
    },
}));

Alpine.data('monitor', (stats, rows, url, leaderboard, interval) => ({
    stats, rows, leaderboard, interval, rising: {}, label: '', busy: false,
    get pollingLabel() { return 'Diperbarui setiap ' + this.interval / 1000 + ' detik'; },
    init() {
        this.label = this.pollingLabel;
        this.poller = setInterval(() => this.refresh(), this.interval);
    },
    destroy() {
        clearInterval(this.poller);
        clearTimeout(this.highlightTimer);
    },
    async refresh() {
        if (document.hidden || this.busy) return;
        this.busy = true;
        try {
            const response = await fetch(url, {headers: {Accept: 'application/json'}, signal: AbortSignal.timeout(7000), cache: 'no-store'});
            if (!response.ok) throw new Error('Polling gagal');
            const result = await response.json();
            this.rows = result.rows;
            this.stats = result.stats;
            this.updateRanking(result.leaderboard ?? []);
            this.label = this.pollingLabel;
        } catch {
            this.label = 'Koneksi terputus. Mencoba kembali…';
        } finally {
            this.busy = false;
        }
    },
    updateRanking(ranking) {
        const previous = new Map(this.leaderboard.map(row => [row.id, row.rank]));
        const moved = ranking.filter(row => previous.has(row.id) && row.rank !== previous.get(row.id));
        const nodes = () => [...this.$root.querySelectorAll('[data-rank-id]')];
        const before = new Map(nodes().map(node => [Number(node.dataset.rankId), node.getBoundingClientRect().top]));
        this.leaderboard = ranking;
        if (!moved.length) return;
        this.rising = Object.fromEntries(moved.filter(row => row.rank < previous.get(row.id)).map(row => [row.id, true]));
        clearTimeout(this.highlightTimer);
        this.highlightTimer = setTimeout(() => { this.rising = {}; }, 1600);

        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        this.$nextTick(() => {
            for (const node of nodes()) {
                const oldTop = before.get(Number(node.dataset.rankId));
                if (oldTop === undefined) continue;
                const distance = oldTop - node.getBoundingClientRect().top;
                if (distance) node.animate([{transform: 'translateY(' + distance + 'px)'}, {transform: 'translateY(0)'}], {duration: 260, easing: 'ease-out'});
            }
        });
    },
}));

Alpine.data('reviewRelease', url => ({
    init() {
        this.poller = setInterval(() => this.check(), 8000);
    },
    destroy() {
        clearInterval(this.poller);
    },
    async check() {
        if (document.hidden) return;
        try {
            const response = await fetch(url, {headers: {Accept: 'application/json'}, cache: 'no-store', signal: AbortSignal.timeout(5000)});
            if (response.ok && (await response.json()).released) location.reload();
        } catch {
            // The next poll retries after a connection failure.
        }
    },
}));

Alpine.data('examSession', config => ({
    ...config, questionIndex: 0, seconds: 0, flags: {}, pending: {}, drafts: {}, pointFlash: '', saveStatus: '', submitting: false, syncing: null,
    get current() { return this.questions[this.questionIndex]; },
    get currentFeedback() { return this.feedback[this.current.id] ?? null; },
    get graded() { return Object.keys(this.feedback).length; },
    get hasDraft() {
        const draft = this.drafts[this.current.id];
        return Array.isArray(draft) ? draft.length > 0 : Boolean(draft?.trim());
    },
    get textValue() { return this.drafts[this.current.id] ?? this.answers[this.current.id] ?? ''; },
    get timer() {
        const minutes = String(Math.floor(this.seconds / 60)).padStart(2, '0');
        return minutes + ':' + String(this.seconds % 60).padStart(2, '0');
    },
    get answered() { return this.questions.filter(question => this.hasAnswer(question.id)).length; },
    get localKey() { return 'ruanguji:' + this.attempt; },
    init() {
        this.pending = readLocal(this.localKey + ':answers');
        this.flags = readLocal(this.localKey + ':flags');
        for (const [id, item] of Object.entries(this.pending)) {
            if (this.learning && this.feedback[id]) delete this.pending[id];
            else this.answers[id] = item.value;
        }
        writeLocal(this.localKey + ':answers', this.pending);
        this.baseline = performance.now();
        this.onOnline = () => this.seconds > 0 ? this.flush() : this.submit(true);
        this.onOffline = () => { this.saveStatus = 'Offline. Jawaban disimpan sementara di browser.'; };
        window.addEventListener('online', this.onOnline);
        window.addEventListener('offline', this.onOffline);
        this.tick();
        this.ticker = setInterval(() => this.tick(), 250);
        this.retry = setInterval(() => {
            if (navigator.onLine && !this.submitting && this.seconds > 0) this.flush();
        }, 3500);
    },
    destroy() {
        [this.ticker, this.retry, this.debounce, this.pointTimer].forEach(clearInterval);
        window.removeEventListener('online', this.onOnline);
        window.removeEventListener('offline', this.onOffline);
    },
    tick() {
        this.seconds = Math.max(0, Math.ceil((this.deadline - this.serverNow - (performance.now() - this.baseline)) / 1000));
        if (!this.seconds && navigator.onLine) this.submit(true);
    },
    hasAnswer(id) {
        const value = this.answers[id];
        return Array.isArray(value) ? value.length > 0 : value != null && String(value).trim() !== '';
    },
    selected(option) {
        const value = this.drafts[this.current.id] ?? this.answers[this.current.id];
        return Array.isArray(value) ? value.includes(option) : value === option;
    },
    select(option) {
        if (this.current.type !== 'multiple') return this.setAnswer(option);
        const values = this.drafts[this.current.id] ?? this.answers[this.current.id] ?? [];
        const selection = values.includes(option) ? values.filter(value => value !== option) : [...values, option];
        if (this.learning) this.drafts[this.current.id] = selection;
        else this.setAnswer(selection);
    },
    inputText(value) {
        if (this.learning) this.drafts[this.current.id] = value;
        else this.setAnswer(value, true);
    },
    sendDraft() {
        if (!this.hasDraft) return;
        const value = this.drafts[this.current.id];
        delete this.drafts[this.current.id];
        this.setAnswer(value);
    },
    isCorrectOption(option) {
        return this.currentFeedback?.correct_options.includes(option) ?? false;
    },
    optionClass(option) {
        if (this.currentFeedback) {
            if (this.isCorrectOption(option)) return 'border-emerald-600! bg-emerald-50 text-emerald-900';
            if (this.selected(option)) return 'border-red-500! bg-red-50 text-red-900';
            return '';
        }
        return this.selected(option) ? 'border-brand-500! bg-brand-50' : '';
    },
    setAnswer(value, delay = false) {
        const id = this.current.id;
        if (this.learning && (this.feedback[id] || this.pending[id])) return;
        this.answers[id] = value;
        this.pending[id] = {value, version: Date.now() + Math.random()};
        writeLocal(this.localKey + ':answers', this.pending);
        this.saveStatus = navigator.onLine ? 'Menyimpan jawaban…' : 'Offline. Jawaban disimpan sementara di browser.';
        clearTimeout(this.debounce);
        if (delay) this.debounce = setTimeout(() => this.flush(), 350);
        else this.flush();
    },
    toggleFlag() {
        if (this.flags[this.current.id]) delete this.flags[this.current.id];
        else this.flags[this.current.id] = true;
        writeLocal(this.localKey + ':flags', this.flags);
    },
    go(index) {
        this.flush();
        this.questionIndex = index;
    },
    async flush() {
        if (this.syncing) return this.syncing;
        if (!navigator.onLine) return false;
        if (!Object.keys(this.pending).length) return true;
        this.syncing = this.syncPending();
        try {
            return await this.syncing;
        } finally {
            this.syncing = null;
        }
    },
    async syncPending() {
        this.saveStatus = 'Menyimpan jawaban…';
        try {
            while (Object.keys(this.pending).length) {
                const [question, item] = Object.entries(this.pending)[0];
                const result = await post(this.saveUrl, {attempt: this.attempt, question: Number(question), value: item.value});
                if (result.closed) {
                    this.leave(this.workUrl);
                    return false;
                }
                if (this.learning && result.feedback) {
                    this.feedback[question] = result.feedback;
                    this.answers[question] = result.feedback.value;
                    const gain = result.points - this.points;
                    if (gain > 0) {
                        this.pointFlash = '+' + gain + ' poin';
                        clearTimeout(this.pointTimer);
                        this.pointTimer = setTimeout(() => { this.pointFlash = ''; }, 1600);
                    }
                    this.points = result.points;
                    this.correct = result.correct;
                }
                if (this.pending[question]?.version === item.version) delete this.pending[question];
                writeLocal(this.localKey + ':answers', this.pending);
            }
            this.saveStatus = 'Jawaban tersimpan';
            return true;
        } catch {
            this.saveStatus = 'Gagal menyimpan. Jawaban akan dikirim ulang saat koneksi pulih.';
            return false;
        }
    },
    leave(url) {
        this.submitting = true;
        writeLocal(this.localKey + ':answers', {});
        writeLocal(this.localKey + ':flags', {});
        window.location.assign(url);
    },
    async submit(expired = false) {
        if (this.submitting || !navigator.onLine || (expired && performance.now() < (this.nextSubmit ?? 0))) return;
        this.submitting = true;
        try {
            if (expired) {
                if (this.syncing) await this.syncing;
            } else if (!await this.flush()) {
                this.submitting = false;
                return;
            }
            const {url} = await post(this.submitUrl, {attempt: this.attempt});
            this.leave(url);
        } catch {
            this.nextSubmit = performance.now() + 3000;
            this.saveStatus = 'Gagal mengirim ujian. Coba kembali saat koneksi tersedia.';
            this.submitting = false;
        }
    },
}));

Alpine.data('gameReceipt', resultId => ({
    printing: false,
    init() {
        const key = 'aqiedu:celebrated-result:' + resultId;
        try {
            if (sessionStorage.getItem(key)) return;
            sessionStorage.setItem(key, '1');
        } catch {
            // The result still works when browser storage is unavailable.
        }
        this.showConfetti();
    },
    showConfetti() {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const canvas = document.createElement('canvas');
        canvas.className = 'pointer-events-none fixed inset-0 z-[100] print:hidden';
        canvas.setAttribute('aria-hidden', 'true');
        canvas.style.width = '100vw';
        canvas.style.height = '100vh';
        document.body.append(canvas);

        const context = canvas.getContext('2d');
        if (!context) {
            canvas.remove();
            return;
        }

        const colors = ['#2855df', '#10b981', '#f59e0b', '#e85d75', '#8b5cf6'];
        const pieces = Array.from({length: 110}, () => ({
            x: Math.random() * innerWidth,
            y: Math.random() * innerHeight * 0.35 - innerHeight * 0.12,
            width: 5 + Math.random() * 6,
            height: 7 + Math.random() * 9,
            speedX: (Math.random() - 0.5) * 150,
            speedY: 120 + Math.random() * 320,
            rotation: Math.random() * Math.PI,
            spin: (Math.random() - 0.5) * 8,
            color: colors[Math.floor(Math.random() * colors.length)],
        }));
        const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.round(innerWidth * pixelRatio);
        canvas.height = Math.round(innerHeight * pixelRatio);
        context.scale(pixelRatio, pixelRatio);

        const startedAt = performance.now();
        const duration = 1900;
        const animate = now => {
            const elapsed = now - startedAt;
            const seconds = Math.min(elapsed / 1000, duration / 1000);
            context.clearRect(0, 0, innerWidth, innerHeight);
            for (const piece of pieces) {
                const x = piece.x + piece.speedX * seconds;
                const y = piece.y + piece.speedY * seconds + 190 * seconds ** 2;
                context.save();
                context.translate(x, y);
                context.rotate(piece.rotation + piece.spin * seconds);
                context.globalAlpha = Math.max(0, 1 - elapsed / duration);
                context.fillStyle = piece.color;
                context.fillRect(-piece.width / 2, -piece.height / 2, piece.width, piece.height);
                context.restore();
            }
            if (elapsed < duration) requestAnimationFrame(animate);
            else canvas.remove();
        };
        requestAnimationFrame(animate);
    },
    printAndNext() {
        if (this.printing) return;
        this.printing = true;
        window.addEventListener('afterprint', () => this.$refs.next.requestSubmit(), {once: true});
        window.print();
    },
}));

window.addEventListener('pageshow', event => {
    if (event.persisted && document.querySelector('[data-game-page]')) window.location.reload();
});

window.Alpine = Alpine;
Alpine.start();
