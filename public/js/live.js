/* Darb Live — trainer → trainees WebRTC broadcast. Signalling + chat go through our own Laravel endpoints (polling). */
(function () {
    'use strict';
    var cfg = JSON.parse(document.getElementById('live-config').textContent);
    var T = cfg.i18n, U = cfg.urls, isTrainer = cfg.isTrainer;
    var csrf = document.querySelector('meta[name=csrf-token]') && document.querySelector('meta[name=csrf-token]').content;
    var $ = function (id) { return document.getElementById(id); };
    var stage = $('stage'), stageMsg = $('stage-msg'), badge = $('live-badge'), chat = $('chat');

    var sigCursor = 0, msgCursor = 0, epoch = null, status = 'idle', running = true, timer = null;
    var peers = {};            // trainer: viewerId -> {pc, sid, pending[]};  viewer: single entry under key 'trainer'
    var out = { cam: null, screen: null, audio: null };  // trainer media
    var ctx = null, mixDest = null, micDest = null, speakerId = null, speakerPeer = null, upstream = null; // audio mixing / floor

    function post(url, data) {
        return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf || '' }, body: JSON.stringify(data || {}) });
    }
    function sendSignal(to, type, payload) { return post(U.signal, { to: to, type: type, payload: JSON.stringify(payload) }).catch(function () {}); }
    function setBadge(kind) {
        badge.textContent = T[kind]; badge.className = 'chip ' + (kind === 'live' ? 'chip-warn' : 'chip-muted');
    }
    function msg(text) { stageMsg.textContent = text || ''; stageMsg.hidden = !text; }
    function newPC() { return new RTCPeerConnection({ iceServers: cfg.ice }); }
    function closePeer(p) { if (p && p.pc) { try { p.pc.close(); } catch (e) {} } }

    /* ---------------- trainer ---------------- */
    function videoTrack() { return out.screen ? out.screen.getVideoTracks()[0] : (out.cam ? out.cam.getVideoTracks()[0] : null); }
    function audioFor(id) { var d = (id !== undefined && id === speakerId) ? micDest : mixDest; return d ? d.stream.getAudioTracks()[0] : null; }
    function audioTrack() { return audioFor(); }
    function setupMix() {
        ctx = new (window.AudioContext || window.webkitAudioContext)();
        mixDest = ctx.createMediaStreamDestination(); micDest = ctx.createMediaStreamDestination();
        if (ctx.state === 'suspended') ctx.resume();
    }
    function connectMic() {
        if (!out.audio) return;
        var src = ctx.createMediaStreamSource(out.audio); src.connect(mixDest); src.connect(micDest);
    }
    /* The trainee holding the floor hears the trainer's mic only (never their own voice back); everyone else hears the mix. */
    function setSpeaker(id) {
        if (id === speakerId) return;
        var prev = speakerId; speakerId = id;
        [prev, id].forEach(function (k) { var p = k && peers[k]; if (p && p.senders && p.senders.audio) p.senders.audio.replaceTrack(audioFor(k)).catch(function () {}); });
        if (id === null) teardownSpeaker();
    }
    function teardownSpeaker() {
        if (speakerPeer) { closePeer(speakerPeer); try { speakerPeer.node && speakerPeer.node.disconnect(); } catch (e) {} speakerPeer = null; }
    }
    function trainerAcceptSpeaker(from, d) {
        setSpeaker(from); // server only relays uoffer from the trainee who holds the floor
        teardownSpeaker();
        var pc = newPC(), sp = speakerPeer = { pc: pc, sid: d.sid, from: from, pending: [], remote: false };
        pc.ontrack = function (e) {
            var stream = e.streams[0] || new MediaStream([e.track]);
            var a = new Audio(); a.srcObject = stream; a.muted = true; a.play().catch(function () {}); // keeps the remote stream flowing in Chrome
            sp.node = ctx.createMediaStreamSource(stream); sp.node.connect(mixDest); sp.node.connect(ctx.destination);
        };
        pc.onicecandidate = function (e) { if (e.candidate) sendSignal(from, 'uice', { sid: d.sid, c: e.candidate }); };
        pc.setRemoteDescription(d.sdp).then(function () {
            sp.remote = true; sp.pending.splice(0).forEach(function (c) { pc.addIceCandidate(c).catch(function () {}); });
            return pc.createAnswer();
        }).then(function (a) { return pc.setLocalDescription(a); })
          .then(function () { sendSignal(from, 'uanswer', { sid: d.sid, sdp: pc.localDescription }); }).catch(function () {});
    }

    function trainerAccept(viewerId, sid, low) {
        closePeer(peers[viewerId]);
        var pc = newPC(), p = peers[viewerId] = { pc: pc, sid: sid, pending: [], senders: {}, low: !!low };
        var stream = new MediaStream();
        ['audio', 'video'].forEach(function (kind) {
            var track = kind === 'audio' ? audioFor(viewerId) : (p.low ? null : videoTrack());
            var tr = pc.addTransceiver(track || kind, { direction: 'sendonly', streams: [stream] });
            p.senders[kind] = tr.sender;
        });
        pc.onicecandidate = function (e) { if (e.candidate) sendSignal(viewerId, 'ice', { sid: sid, c: e.candidate }); };
        pc.onconnectionstatechange = function () { if (pc.connectionState === 'closed' || pc.connectionState === 'failed') { if (peers[viewerId] === p) delete peers[viewerId]; } };
        pc.createOffer().then(function (o) { return pc.setLocalDescription(o); }).then(function () {
            sendSignal(viewerId, 'offer', { sid: sid, sdp: pc.localDescription });
            capBitrate(p);
        }).catch(function () {});
    }
    /* Audio-only for one viewer: stop (or resume) sending them video; audio keeps flowing. */
    function setLowData(p, on) {
        p.low = on; var s = p.senders && p.senders.video; if (!s) return;
        s.replaceTrack(on ? null : videoTrack()).then(function () { if (!on) capBitrate(p); }).catch(function () {});
    }
    function capBitrate(p) {
        var s = p.senders.video; if (!s || !s.getParameters) return;
        try { var prm = s.getParameters(); if (!prm.encodings || !prm.encodings.length) prm.encodings = [{}]; prm.encodings[0].maxBitrate = out.screen ? 1500000 : 900000; s.setParameters(prm); } catch (e) {}
    }
    function pushTracks() {
        Object.keys(peers).forEach(function (id) {
            var p = peers[id]; if (!p.senders) return;
            if (p.senders.video && !p.low) p.senders.video.replaceTrack(videoTrack()).then(function () { capBitrate(p); }).catch(function () {});
            if (p.senders.audio) p.senders.audio.replaceTrack(audioFor(Number(id))).catch(function () {});
        });
        var v = videoTrack();
        stage.srcObject = v ? new MediaStream([v]) : null;
        msg(v ? '' : T.camOff);
        recRestart();
    }
    function startMedia() {
        var tryGet = function (c) { return navigator.mediaDevices.getUserMedia(c); };
        return tryGet({ video: { width: { ideal: 1280 }, height: { ideal: 720 }, frameRate: { ideal: 24 } }, audio: { echoCancellation: true, noiseSuppression: true } })
            .catch(function () { return tryGet({ audio: true }); })
            .then(function (s) { out.cam = s.getVideoTracks().length ? s : null; out.audio = s.getAudioTracks().length ? s : null; connectMic(); });
    }
    function trainerStart() {
        $('btn-start').disabled = true;
        setupMix();
        startMedia().catch(function () { msg(T.noMedia); $('btn-start').disabled = false; throw 0; })
            .then(function () { return post(U.start); })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                epoch = d.epoch; status = 'live'; setBadge('live');
                $('btn-start').hidden = true;
                ['btn-mic', 'btn-cam', 'btn-screen', 'btn-rec', 'btn-end'].forEach(function (id) { $(id).hidden = false; });
                pushTracks(); msg(videoTrack() ? '' : T.camOff);
                var h = document.createElement('div'); h.className = 'stage-badge'; h.textContent = '🔴 ' + T.live2; stage.parentNode.appendChild(h);
            }).catch(function () { $('btn-start').disabled = false; });
    }
    function toggle(kind) {
        var tracks = kind === 'mic' ? (out.audio ? out.audio.getAudioTracks() : []) : (out.cam ? out.cam.getVideoTracks() : []);
        tracks.forEach(function (t) { t.enabled = !t.enabled; });
        var b = $(kind === 'mic' ? 'btn-mic' : 'btn-cam'); b.classList.toggle('is-off', tracks.length && !tracks[0].enabled);
    }
    function toggleScreen() {
        if (out.screen) { out.screen.getTracks().forEach(function (t) { t.stop(); }); out.screen = null; $('btn-screen').classList.remove('is-off'); pushTracks(); return; }
        navigator.mediaDevices.getDisplayMedia({ video: { frameRate: { ideal: 15 } }, audio: false }).then(function (s) {
            out.screen = s; var t = s.getVideoTracks()[0]; if ('contentHint' in t) t.contentHint = 'detail';
            t.onended = function () { if (out.screen === s) { out.screen = null; $('btn-screen').classList.remove('is-off'); pushTracks(); } };
            $('btn-screen').classList.add('is-off'); pushTracks();
        }).catch(function () {});
    }
    /* ---- local recording: the file never leaves the trainer's browser. A new segment starts whenever the video source changes. ---- */
    var rec = { on: false, recorder: null, parts: [], seq: 0 };
    function pickMime() {
        var c = ['video/webm;codecs=vp8,opus', 'video/webm', 'video/mp4'];
        for (var i = 0; i < c.length; i++) if (window.MediaRecorder && MediaRecorder.isTypeSupported(c[i])) return c[i];
        return '';
    }
    function recSegmentStart() {
        var tracks = []; var v = videoTrack(), a = audioFor(); if (v) tracks.push(v); if (a) tracks.push(a);
        if (!tracks.length) return;
        var mime = pickMime(), chunks = [], n = ++rec.seq;
        var r = new MediaRecorder(new MediaStream(tracks), mime ? { mimeType: mime, videoBitsPerSecond: 1000000, audioBitsPerSecond: 96000 } : {});
        r.ondataavailable = function (e) { if (e.data && e.data.size) chunks.push(e.data); };
        r.onstop = function () {
            var blob = new Blob(chunks, { type: (mime || 'video/webm').split(';')[0] }); chunks = [];
            if (blob.size) { rec.parts.push({ n: n, blob: blob, ext: blob.type.indexOf('mp4') > -1 ? 'mp4' : 'webm' }); recRenderFiles(); }
        };
        r.start(4000); rec.recorder = r;
    }
    function recSegmentStop() { var r = rec.recorder; rec.recorder = null; if (r && r.state !== 'inactive') r.stop(); }
    function recRestart() { if (rec.on) { recSegmentStop(); recSegmentStart(); } }
    function recRenderFiles(done) {
        var box = $('rec-files'); box.hidden = !rec.parts.length; box.innerHTML = '';
        if (done || !rec.on) { var p0 = document.createElement('p'); p0.textContent = T.recDone + ' '; var m = document.createElement('a'); m.href = U.materials; m.textContent = T.materials; p0.appendChild(m); box.appendChild(p0); }
        rec.parts.forEach(function (p) {
            var a = document.createElement('a'); a.className = 'btn btn-light btn-sm'; a.href = URL.createObjectURL(p.blob);
            a.download = 'darb-live-' + new Date().toISOString().slice(0, 10) + '-part' + p.n + '.' + p.ext;
            a.textContent = '⬇ ' + T.download + ' — ' + T.part + ' ' + p.n + ' (' + Math.round(p.blob.size / 1048576) + ' MB)'; box.appendChild(a);
        });
    }
    function recToggle() {
        if (!window.MediaRecorder) { alert(T.recUnsupported); return; }
        rec.on = !rec.on; var b = $('btn-rec');
        if (rec.on) { recSegmentStart(); } else { recSegmentStop(); }
        b.textContent = '⏺ ' + (rec.on ? T.recStop : T.recStart); b.classList.toggle('is-off', rec.on);
        post(U.recording, { on: rec.on });
        $('rec-badge').hidden = !rec.on;
        if (!rec.on) setTimeout(function () { recRenderFiles(true); }, 400);
    }
    function trainerEnd() {
        if (!confirm($('btn-end').textContent.trim() + ' ?')) return;
        if (rec.on) { rec.on = false; recSegmentStop(); setTimeout(function () { recRenderFiles(true); }, 600); }
        post(U.end).then(function () {
            running = false; Object.keys(peers).forEach(function (k) { closePeer(peers[k]); });
            [out.cam, out.screen, out.audio].forEach(function (s) { if (s) s.getTracks().forEach(function (t) { t.stop(); }); });
            teardownSpeaker(); stage.srcObject = null; setBadge('ended'); msg(T.endedMsg);
            ['btn-mic', 'btn-cam', 'btn-screen', 'btn-rec', 'btn-end'].forEach(function (id) { $(id).hidden = true; });
        });
    }

    /* ---------------- viewer ---------------- */
    var mySid = null, joinedAt = 0, lowData = false;
    function slowLink() { var c = navigator.connection; return !!(c && (c.saveData || /(^|-)2g$/.test(c.effectiveType || ''))); }
    function loadLowPref() {
        var v = null; try { v = localStorage.getItem('darb_low'); } catch (e) {}
        lowData = v === null ? slowLink() : v === '1';
    }
    function renderLow() {
        var b = $('btn-low'); if (b) { b.textContent = (lowData ? '🔊 ' : '📉 ') + (lowData ? T.lowOff : T.lowOn); b.setAttribute('aria-pressed', lowData ? 'true' : 'false'); }
        stage.parentNode.classList.toggle('audio-only', lowData);
        if (lowData && stage.srcObject) msg(T.audioOnly); else if (!lowData && stageMsg.textContent === T.audioOnly) msg('');
    }
    function setLow(on) {
        lowData = on; try { localStorage.setItem('darb_low', on ? '1' : '0'); } catch (e) {}
        if (mySid) sendSignal(cfg.trainerId, 'lowdata', { sid: mySid, on: on });
        renderLow();
    }
    function viewerJoin() {
        closePeer(peers.trainer); peers.trainer = null;
        mySid = Math.random().toString(36).slice(2) + Date.now().toString(36); joinedAt = Date.now();
        msg(T.connecting);
        sendSignal(cfg.trainerId, 'join', { sid: mySid, low: lowData });
    }
    function viewerOffer(from, d) {
        if (d.sid !== mySid) return;
        closePeer(peers.trainer);
        var pc = newPC(), p = peers.trainer = { pc: pc, pending: [], remote: false };
        pc.ontrack = function (e) { stage.srcObject = e.streams[0] || new MediaStream([e.track]); msg(''); renderLow(); tryPlay(); };
        pc.onicecandidate = function (e) { if (e.candidate) sendSignal(from, 'ice', { sid: mySid, c: e.candidate }); };
        pc.setRemoteDescription(d.sdp).then(function () {
            p.remote = true; p.pending.splice(0).forEach(function (c) { pc.addIceCandidate(c).catch(function () {}); });
            return pc.createAnswer();
        }).then(function (a) { return pc.setLocalDescription(a); })
          .then(function () { sendSignal(from, 'answer', { sid: mySid, sdp: pc.localDescription }); }).catch(function () {});
    }
    function viewerFloor(s) {
        var banner = $('speaker-banner'), rel = $('btn-release');
        if (s.speaking && !upstream) startSpeaking();
        else if (!s.speaking && upstream) stopSpeaking();
        if (upstream && upstream.pc && (upstream.pc.connectionState === 'failed' || upstream.pc.connectionState === 'closed')) stopSpeaking(true);
        banner.hidden = !s.speaker;
        banner.textContent = s.speaker ? (s.speaking ? '🎤 ' + T.youSpeak : '🎤 ' + s.speaker.name + ' ' + T.speaking) : '';
        rel.hidden = !s.speaking;
    }
    function startSpeaking() {
        var sid = Math.random().toString(36).slice(2) + Date.now().toString(36), mine = upstream = { sid: sid, pc: null, stream: null };
        navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } }).then(function (stream) {
            if (upstream !== mine) { stream.getTracks().forEach(function (t) { t.stop(); }); return; }
            var pc = mine.pc = newPC(); mine.stream = stream;
            stream.getTracks().forEach(function (t) { pc.addTrack(t, stream); });
            pc.onicecandidate = function (e) { if (e.candidate) sendSignal(cfg.trainerId, 'uice', { sid: sid, c: e.candidate }); };
            return pc.createOffer().then(function (o) { return pc.setLocalDescription(o); }).then(function () { sendSignal(cfg.trainerId, 'uoffer', { sid: sid, sdp: pc.localDescription }); });
        }).catch(function () { upstream = null; post(U.speaker, {}); msg(T.noMic); });
    }
    function stopSpeaking(retry) {
        var u = upstream; upstream = null; if (!u) return;
        closePeer(u); if (u.stream) u.stream.getTracks().forEach(function (t) { t.stop(); });
        if (!retry) return;
    }
    function tryPlay() {
        var pr = stage.play(); var b = $('btn-play');
        if (pr && pr.catch) pr.then(function () { if (b) b.hidden = true; }).catch(function () { if (b) b.hidden = false; });
    }
    function viewerWatchdog(s) {
        if (s.status !== 'live') return;
        var p = peers.trainer, st = p && p.pc.connectionState;
        var stale = !p ? (Date.now() - joinedAt > 6000) : (st === 'failed' || st === 'closed' || ((st === 'new' || st === 'connecting') && Date.now() - joinedAt > 25000));
        if (s.trainer_online && (mySid === null || stale)) viewerJoin();
        else if (st === 'disconnected' && Date.now() - joinedAt > 8000 && s.trainer_online) viewerJoin();
    }

    /* ---------------- shared signalling ---------------- */
    function handleSignal(s) {
        var d; try { d = JSON.parse(s.payload); } catch (e) { return; }
        if (isTrainer) {
            if (s.type === 'uoffer') trainerAcceptSpeaker(s.from, d);
            else if (s.type === 'uice') { var sp = speakerPeer; if (sp && sp.from === s.from && sp.sid === d.sid) { if (sp.remote) sp.pc.addIceCandidate(d.c).catch(function () {}); else sp.pending.push(d.c); } }
            else if (s.type === 'join') trainerAccept(s.from, d.sid, d.low);
            else if (s.type === 'lowdata') { var lp = peers[s.from]; if (lp && lp.sid === d.sid) setLowData(lp, !!d.on); }
            else {
                var p = peers[s.from]; if (!p || p.sid !== d.sid) return;
                if (s.type === 'answer') p.pc.setRemoteDescription(d.sdp).then(function () { p.remote = true; p.pending.splice(0).forEach(function (c) { p.pc.addIceCandidate(c).catch(function () {}); }); }).catch(function () {});
                else if (s.type === 'ice') { if (p.pc.remoteDescription) p.pc.addIceCandidate(d.c).catch(function () {}); else p.pending.push(d.c); }
            }
        } else {
            if (s.type === 'uanswer') { if (upstream && upstream.sid === d.sid) upstream.pc.setRemoteDescription(d.sdp).catch(function () {}); }
            else if (s.type === 'uice') { if (upstream && upstream.sid === d.sid) upstream.pc.addIceCandidate(d.c).catch(function () {}); }
            else if (s.type === 'offer') viewerOffer(s.from, d);
            else if (s.type === 'ice' && d.sid === mySid && peers.trainer) { var q = peers.trainer; if (q.remote) q.pc.addIceCandidate(d.c).catch(function () {}); else q.pending.push(d.c); }
        }
    }
    function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
    function addMessages(list) {
        var stick = chat.scrollTop + chat.clientHeight >= chat.scrollHeight - 30;
        list.forEach(function (m) {
            msgCursor = Math.max(msgCursor, m.id);
            var el = document.createElement('div'); el.className = 'chat-msg' + (m.trainer ? ' is-trainer' : ''); el.dir = 'auto';
            var b = document.createElement('b'); b.textContent = m.name + ': '; var s = document.createElement('span'); s.textContent = m.body;
            el.appendChild(b); el.appendChild(s); chat.appendChild(el);
        });
        if (stick) chat.scrollTop = chat.scrollHeight;
    }
    function renderPeople(people) {
        var ul = $('people'); if (!ul) return;
        $('people-count').textContent = people.length ? '(' + people.length + ')' : '';
        ul.innerHTML = '';
        if (!people.length) { var li0 = document.createElement('li'); li0.className = 'muted'; li0.textContent = T.noPeople; ul.appendChild(li0); return; }
        people.sort(function (a, b) { return (b.hand ? 1 : 0) - (a.hand ? 1 : 0); }).forEach(function (p) {
            var li = document.createElement('li'); var nm = document.createElement('span'); nm.textContent = (p.speaker ? '🎤 ' : p.hand ? '✋ ' : '') + p.name; li.appendChild(nm);
            var box = document.createElement('span'); box.className = 'row-actions'; li.appendChild(box);
            function btn(label, fn) { var b = document.createElement('button'); b.type = 'button'; b.className = 'link'; b.textContent = label; b.onclick = fn; box.appendChild(b); }
            if (p.speaker) { li.className = 'has-hand'; btn(T.revoke, function () { post(U.speaker, {}); }); }
            else if (p.hand) { li.className = 'has-hand'; btn(T.grant, function () { post(U.speaker, { user: p.id }); }); btn(T.lower, function () { post(U.hand, { user: p.id }); }); }
            ul.appendChild(li);
        });
    }

    function poll() {
        if (!running) return;
        var fast = false;
        fetch(U.poll + '?sig=' + sigCursor + '&msg=' + msgCursor, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) throw 0; return r.json(); })
            .then(function (s) {
                if (!cfg.trainerId) cfg.trainerId = s.trainer_id;
                s.signals.forEach(function (x) { sigCursor = Math.max(sigCursor, x.id); handleSignal(x); });
                addMessages(s.messages);
                $('live-viewers').textContent = s.viewers ? s.viewers + ' ' + T.viewers : '';
                if (isTrainer) {
                    var sp = s.people.filter(function (x) { return x.speaker; })[0]; setSpeaker(sp ? sp.id : null);
                    renderPeople(s.people); fast = status === 'live';
                }
                else {
                    var hb = $('btn-hand'); if (hb) hb.textContent = s.hand ? T.handUp : T.handDown;
                    if (epoch !== null && s.epoch !== epoch) { closePeer(peers.trainer); peers.trainer = null; mySid = null; stage.srcObject = null; }
                    epoch = s.epoch; $('rec-badge').hidden = !s.recording;
                    viewerFloor(s);
                    if (s.status !== status) { status = s.status; setBadge(status); }
                    if (status === 'idle') msg(T.waiting);
                    else if (status === 'ended') { closePeer(peers.trainer); stopSpeaking(); stage.srcObject = null; msg(T.endedMsg); running = false; }
                    else if (!s.trainer_online) { msg(T.offline); }
                    else if (!peers.trainer || !stage.srcObject) { if (stageMsg.hidden || stageMsg.textContent === T.waiting || stageMsg.textContent === T.offline) msg(T.connecting); }
                    viewerWatchdog(s);
                    fast = status === 'live' && (s.hand || s.speaking || !peers.trainer || peers.trainer.pc.connectionState !== 'connected');
                }
            }).catch(function () {})
            .then(function () { if (running) timer = setTimeout(poll, isTrainer ? 1000 : (fast ? 800 : 3000)); });
    }

    /* ---------------- wiring ---------------- */
    $('chat-form').addEventListener('submit', function (e) {
        e.preventDefault(); var i = $('chat-input'); var v = i.value.trim(); if (!v) return; i.value = '';
        post(U.message, { body: v }).then(function () { clearTimeout(timer); poll(); });
    });
    if (isTrainer) {
        $('btn-start').onclick = trainerStart; $('btn-mic').onclick = function () { toggle('mic'); }; $('btn-cam').onclick = function () { toggle('cam'); };
        $('btn-rec').onclick = recToggle; $('btn-screen').onclick = toggleScreen; $('btn-end').onclick = trainerEnd;
        window.addEventListener('beforeunload', function (e) { if ((status === 'live' && running) || rec.parts.length || rec.on) { e.preventDefault(); e.returnValue = T.recWarn; } });
    } else {
        var hand = false;
        loadLowPref(); renderLow();
        $('btn-low').onclick = function () { setLow(!lowData); };
        $('btn-hand').onclick = function () { hand = $('btn-hand').textContent !== T.handUp; post(U.hand, { raised: hand }).then(function () { $('btn-hand').textContent = hand ? T.handUp : T.handDown; }); };
        $('btn-release').onclick = function () { post(U.speaker, {}).then(function () { stopSpeaking(); }); };
        $('btn-play').onclick = function () { stage.muted = false; tryPlay(); };
        $('btn-full').onclick = function () { var el = stage.parentNode; (el.requestFullscreen || el.webkitRequestFullscreen || function () {}).call(el); };
        window.addEventListener('beforeunload', function () { running = false; });
    }
    poll();
})();
