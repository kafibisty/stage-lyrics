document.addEventListener('DOMContentLoaded', () => {
    const data = window.STAGE_DATA;
    if (!data || !data.songs || data.songs.length === 0) return;

    try { localStorage.setItem(data.cacheKey, JSON.stringify(data.songs)); } catch (e) {}

    const songs = data.songs;
    let currentIndex = 0;

    // UI এলিমেন্টস
    const titleEl = document.getElementById('stageSongTitle');
    const artistEl = document.getElementById('stageSongArtist');
    const scaleEl = document.getElementById('stageSongScale');
    const lyricsEl = document.getElementById('lyricsBox');

    const btnLyricist = document.getElementById('btnLyricist');
    const btnComposer = document.getElementById('btnComposer');
    const creditPopup = document.getElementById('creditPopup');

    const scrollToggleBtn = document.getElementById('scrollToggleBtn');
    const speedRange = document.getElementById('speedRange');
    const speedVal = document.getElementById('speedVal');
    const fontIncBtn = document.getElementById('fontIncBtn');
    const fontDecBtn = document.getElementById('fontDecBtn');
    const themeToggleBtn = document.getElementById('themeToggleBtn');

    const musicCustomizeBtn = document.getElementById('musicCustomizeBtn');
    const musicDrawer = document.getElementById('musicDrawer');

    // তানপুরা ও তবলা কন্ট্রোলস
    const tanpuraToggleBtn = document.getElementById('tanpuraToggleBtn');
    const tanpuraNoteEl = document.getElementById('tanpuraNote');
    const tanpuraOctaveEl = document.getElementById('tanpuraOctave');
    const tanpuraFirstStrEl = document.getElementById('tanpuraFirstStr');
    const tanpuraVolEl = document.getElementById('tanpuraVol');

    const tablaToggleBtn = document.getElementById('tablaToggleBtn');
    const tablaTaalEl = document.getElementById('tablaTaal');
    const tablaBpmEl = document.getElementById('tablaBpm');
    const bpmValEl = document.getElementById('bpmVal');
    const tablaVolEl = document.getElementById('tablaVol');
    const beatIndicator = document.getElementById('beatIndicator');

    const prevSongBtn = document.getElementById('prevSongBtn');
    const nextSongBtn = document.getElementById('nextSongBtn');
    const songSelector = document.getElementById('songSelector');

    // ==========================================
    // ১. Web Audio API (তানপুরা ও তবলা ইঞ্জিন)
    // ==========================================
    let audioCtx = null;
    function getAudioCtx() {
        if (!audioCtx) {
            const AC = window.AudioContext || window.webkitAudioContext;
            audioCtx = new AC();
        }
        if (audioCtx.state === 'suspended') audioCtx.resume();
        return audioCtx;
    }

    const NOTE_FREQS = {
        'C': 130.81, 'C#': 138.59, 'D': 146.83, 'D#': 155.56,
        'E': 164.81, 'F': 174.61, 'F#': 185.00, 'G': 196.00,
        'G#': 207.65, 'A': 220.00, 'A#': 233.08, 'B': 246.94
    };

    function getSaFreq() {
        const base = NOTE_FREQS[tanpuraNoteEl.value] || 130.81;
        const oct = parseFloat(tanpuraOctaveEl.value) || 1;
        return base * oct;
    }

    let tanpuraRunning = false;
    let tablaRunning = false;

    // লাইভ নিওন ইকুয়ালাইজার আপডেট
    function updateEqVisual() {
        const eq = document.getElementById('neonEq');
        if (eq) eq.classList.toggle('active', tanpuraRunning || tablaRunning);
    }

    // --- তানপুরা ড্রোন ---
    let tanpuraTimer = null;
    let tanpuraStringStep = 0;

    function pluckTanpuraString() {
        if (!tanpuraRunning) return;
        const ctx = getAudioCtx();
        const sa = getSaFreq();
        const firstType = tanpuraFirstStrEl.value;
        let firstRatio = 1.4983; // Pa
        if (firstType === 'ma') firstRatio = 1.3333;
        if (firstType === 'ni') firstRatio = 1.875;

        // তানপুরার ৪ তার: [পা/মা/নি, সা (উচ্চ), সা (উচ্চ), সা (খরজ)]
        const ratios = [firstRatio, 2, 2.002, 1];
        const freq = sa * ratios[tanpuraStringStep % 4];
        tanpuraStringStep++;

        const now = ctx.currentTime;
        const vol = (parseInt(tanpuraVolEl.value) / 100) * 0.22;

        const osc1 = ctx.createOscillator();
        const osc2 = ctx.createOscillator();
        osc1.type = 'sawtooth';
        osc2.type = 'triangle';
        osc1.frequency.setValueAtTime(freq, now);
        osc2.frequency.setValueAtTime(freq * 1.001, now);

        const filter = ctx.createBiquadFilter();
        filter.type = 'lowpass';
        filter.frequency.setValueAtTime(freq * 5, now);
        filter.frequency.exponentialRampToValueAtTime(freq * 1.6, now + 2.2);
        filter.Q.value = 3.5;

        const gain = ctx.createGain();
        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.linearRampToValueAtTime(vol, now + 0.08);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 2.6);

        osc1.connect(filter);
        osc2.connect(filter);
        filter.connect(gain);
        gain.connect(ctx.destination);

        osc1.start(now);
        osc2.start(now);
        osc1.stop(now + 2.65);
        osc2.stop(now + 2.65);
    }

    function startTanpura() {
        getAudioCtx();
        tanpuraRunning = true;
        tanpuraStringStep = 0;
        tanpuraToggleBtn.classList.add('active-on');
        tanpuraToggleBtn.textContent = '🎻 তানপুরা ON';
        updateEqVisual();
        pluckTanpuraString();
        if (tanpuraTimer) clearInterval(tanpuraTimer);
        tanpuraTimer = setInterval(pluckTanpuraString, 750);
    }

    function stopTanpura() {
        tanpuraRunning = false;
        if (tanpuraTimer) clearInterval(tanpuraTimer);
        tanpuraToggleBtn.classList.remove('active-on');
        tanpuraToggleBtn.textContent = '🎻 তানপুরা';
        updateEqVisual();
    }

    tanpuraToggleBtn.addEventListener('click', () => {
        if (tanpuraRunning) stopTanpura();
        else startTanpura();
    });

    // --- তবলা রিদম ইঞ্জিন ---
    const TAALS = {
        'Kaharwa': ['Dha', 'Ge', 'Na', 'Ti', 'Na', 'Ka', 'Dhi', 'Na'],
        'Dadra':   ['Dha', 'Dhi', 'Na', 'Dha', 'Tu', 'Na'],
        'Teental': ['Dha', 'Dhin', 'Dhin', 'Dha', 'Dha', 'Dhin', 'Dhin', 'Dha', 'Dha', 'Tin', 'Tin', 'Ta', 'Ta', 'Dhin', 'Dhin', 'Dha'],
        'Rupak':   ['Tin', 'Tin', 'Na', 'Dhi', 'Na', 'Dhi', 'Na'],
        'Jhaptal': ['Dhi', 'Na', 'Dhi', 'Dhi', 'Na', 'Ti', 'Na', 'Dhi', 'Dhi', 'Na'],
        'Ektaal':  ['Dhin', 'Dhin', 'Dha', 'Ti', 'Tu', 'Na', 'Kat', 'Ta', 'Dha', 'Ti', 'Dhi', 'Na']
    };

    let tablaTimer = null;
    let beatStep = 0;

    function playBayan(ctx, vol, pitchBoost = false) {
        const now = ctx.currentTime;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(pitchBoost ? 135 : 115, now);
        osc.frequency.exponentialRampToValueAtTime(68, now + 0.24);

        gain.gain.setValueAtTime(vol * 0.75, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.34);

        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(now);
        osc.stop(now + 0.35);
    }

    function playDayan(ctx, vol, type) {
        const now = ctx.currentTime;
        const sa = getSaFreq() * 2; // ডায়া তানপুরার সা-তে টিউন করা
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();

        if (type === 'muted') {
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(sa * 1.4, now);
            gain.gain.setValueAtTime(vol * 0.35, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.06);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now);
            osc.stop(now + 0.07);
        } else {
            const sustain = type === 'open' ? 0.38 : 0.16;
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(sa * 1.08, now);
            osc.frequency.exponentialRampToValueAtTime(sa, now + 0.04);

            gain.gain.setValueAtTime(vol * 0.55, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + sustain);

            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now);
            osc.stop(now + sustain + 0.02);
        }
    }

    function triggerTablaBeat() {
        if (!tablaRunning) return;
        const taalName = tablaTaalEl.value;
        const pattern = TAALS[taalName];
        if (!pattern) { stopTabla(); return; }

        const ctx = getAudioCtx();
        const vol = (parseInt(tablaVolEl.value) / 100) * 0.55;
        const idx = beatStep % pattern.length;
        const bol = pattern[idx];

        // বোল অনুযায়ী তবলা ও বায়ার শব্দ
        if (bol === 'Dha' || bol === 'Dhin') {
            playBayan(ctx, vol, true);
            playDayan(ctx, vol, bol === 'Dhin' ? 'open' : 'crisp');
        } else if (bol === 'Dhi') {
            playBayan(ctx, vol * 0.85, false);
            playDayan(ctx, vol, 'open');
        } else if (bol === 'Ge') {
            playBayan(ctx, vol, false);
        } else if (bol === 'Tin' || bol === 'Tu') {
            playDayan(ctx, vol, 'open');
        } else if (bol === 'Na' || bol === 'Ta') {
            playDayan(ctx, vol, 'crisp');
        } else {
            playDayan(ctx, vol, 'muted');
        }

        // লাইভ বিট ও সম (১) ইন্ডিকেটর
        beatIndicator.style.display = 'inline-block';
        beatIndicator.textContent = `${bol} (${idx + 1}/${pattern.length})`;
        beatIndicator.classList.toggle('sam', idx === 0);

        beatStep++;
    }

    function startTabla() {
        if (tablaTaalEl.value === 'None') return;
        getAudioCtx();
        tablaRunning = true;
        beatStep = 0;
        tablaToggleBtn.classList.add('active-on');
        tablaToggleBtn.textContent = '🥁 তবলা ON';
        updateEqVisual();
        restartTablaInterval();
    }

    function restartTablaInterval() {
        if (tablaTimer) clearInterval(tablaTimer);
        if (!tablaRunning) return;
        const bpm = parseInt(tablaBpmEl.value) || 90;
        const ms = Math.round((60 / bpm) * 1000);
        triggerTablaBeat();
        tablaTimer = setInterval(triggerTablaBeat, ms);
    }

    function stopTabla() {
        tablaRunning = false;
        if (tablaTimer) clearInterval(tablaTimer);
        tablaToggleBtn.classList.remove('active-on');
        tablaToggleBtn.textContent = '🥁 তবলা';
        beatIndicator.style.display = 'none';
        updateEqVisual();
    }

    tablaToggleBtn.addEventListener('click', () => {
        if (tablaRunning) stopTabla();
        else startTabla();
    });

    tablaBpmEl.addEventListener('input', () => {
        bpmValEl.textContent = tablaBpmEl.value;
        if (tablaRunning) restartTablaInterval();
    });

    tablaTaalEl.addEventListener('change', () => {
        beatStep = 0;
        if (tablaTaalEl.value === 'None') stopTabla();
        else if (tablaRunning) restartTablaInterval();
    });

    musicCustomizeBtn.addEventListener('click', () => {
        musicDrawer.classList.toggle('open');
    });

    // ==========================================
    // ২. ফন্ট সাইজ, থিম ও অটো-স্ক্রল
    // ==========================================
    let fontSize = parseInt(localStorage.getItem('stage_font_size')) || 26;
    const applyFontSize = () => {
        lyricsEl.style.fontSize = fontSize + 'px';
        localStorage.setItem('stage_font_size', fontSize);
    };
    applyFontSize();

    fontIncBtn.addEventListener('click', () => { if (fontSize < 56) { fontSize += 2; applyFontSize(); } });
    fontDecBtn.addEventListener('click', () => { if (fontSize > 16) { fontSize -= 2; applyFontSize(); } });

    const themes = ['', 'theme-amber', 'theme-light'];
    const themeIcons = ['🌑', '🟡', '☀️'];
    let themeIdx = parseInt(localStorage.getItem('stage_theme_idx')) || 0;
    const applyTheme = () => {
        document.body.classList.remove('theme-amber', 'theme-light');
        if (themes[themeIdx]) document.body.classList.add(themes[themeIdx]);
        themeToggleBtn.textContent = themeIcons[themeIdx];
        localStorage.setItem('stage_theme_idx', themeIdx);
    };
    applyTheme();
    themeToggleBtn.addEventListener('click', () => { themeIdx = (themeIdx + 1) % themes.length; applyTheme(); });

    let isScrolling = false, scrollFrame = null, scrollAccumulator = 0;
    function stepScroll() {
        if (!isScrolling) return;
        const speed = parseInt(speedRange.value) || 3;
        scrollAccumulator += speed * 0.28;
        if (scrollAccumulator >= 1) {
            const step = Math.floor(scrollAccumulator);
            window.scrollBy(0, step);
            scrollAccumulator -= step;
        }
        scrollFrame = requestAnimationFrame(stepScroll);
    }
    function stopScrolling() {
        isScrolling = false;
        if (scrollFrame) cancelAnimationFrame(scrollFrame);
        scrollToggleBtn.textContent = '▶ স্ক্রল';
        scrollToggleBtn.classList.remove('playing');
        scrollToggleBtn.classList.add('active-on');
    }
    function startScrolling() {
        isScrolling = true;
        scrollToggleBtn.textContent = '⏸ থামুন';
        scrollToggleBtn.classList.remove('active-on');
        scrollToggleBtn.classList.add('playing');
        stepScroll();
    }
    scrollToggleBtn.addEventListener('click', () => isScrolling ? stopScrolling() : startScrolling());
    speedRange.addEventListener('input', () => speedVal.textContent = speedRange.value);

    // ==========================================
    // ৩. গান লোড (অটো স্কেল, তাল ও গীতিকার/সুরকার)
    // ==========================================
    if (songSelector) {
        songs.forEach((s, idx) => {
            const opt = document.createElement('option');
            opt.value = idx;
            opt.textContent = `${idx + 1}. ${s.title}`;
            songSelector.appendChild(opt);
        });
        songSelector.addEventListener('change', () => loadSong(parseInt(songSelector.value)));
    }

    function showCreditPopup(text) {
        if (creditPopup.style.display === 'block' && creditPopup.textContent === text) {
            creditPopup.style.display = 'none';
        } else {
            creditPopup.textContent = text;
            creditPopup.style.display = 'block';
        }
    }

    function loadSong(index) {
        if (index < 0 || index >= songs.length) return;
        stopScrolling();
        currentIndex = index;
        const song = songs[currentIndex];

        titleEl.textContent = song.title;
        artistEl.textContent = song.original_artist ? `🎙️ ${song.original_artist}` : '';

        if (song.scale) {
            scaleEl.textContent = `🎸 ${song.scale}`;
            scaleEl.style.display = 'inline-block';
        } else {
            scaleEl.style.display = 'none';
        }

        // গীতিকার ও সুরকারের আলাদা বাটন সেট করা
        creditPopup.style.display = 'none';
        if (song.lyricist) {
            btnLyricist.style.display = 'inline-flex';
            btnLyricist.onclick = () => showCreditPopup(`✍️ গীতিকার: ${song.lyricist}`);
        } else {
            btnLyricist.style.display = 'none';
        }

        if (song.composer) {
            btnComposer.style.display = 'inline-flex';
            btnComposer.onclick = () => showCreditPopup(`🎼 সুরকার: ${song.composer}`);
        } else {
            btnComposer.style.display = 'none';
        }

        lyricsEl.textContent = song.lyrics;

        // অটো-সেট: তানপুরার স্কেল, তবলার তাল, BPM এবং স্ক্রল স্পিড
        tanpuraNoteEl.value = song.tanpura_note || 'C';
        tablaTaalEl.value = song.taal || 'Kaharwa';
        const songBpm = parseInt(song.bpm) || 90;
        tablaBpmEl.value = songBpm;
        bpmValEl.textContent = songBpm;
        if (tablaRunning) restartTablaInterval();

        const savedSpeed = parseInt(song.scroll_speed) || 3;
        speedRange.value = savedSpeed;
        speedVal.textContent = savedSpeed;

        if (songSelector) songSelector.value = currentIndex;
        if (prevSongBtn) prevSongBtn.disabled = currentIndex === 0;
        if (nextSongBtn) nextSongBtn.disabled = currentIndex === songs.length - 1;

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    if (prevSongBtn) prevSongBtn.addEventListener('click', () => loadSong(currentIndex - 1));
    if (nextSongBtn) nextSongBtn.addEventListener('click', () => loadSong(currentIndex + 1));

    // Wake Lock API
    async function enableWakeLock() {
        if ('wakeLock' in navigator) {
            try { await navigator.wakeLock.request('screen'); } catch (e) {}
        }
    }
    enableWakeLock();

    loadSong(0);
});